<?php
/**
 * FOWNIX 501 Core — Transactional Request & WooCommerce Order Creation Engine.
 *
 * Theme-independent business engine creating authentic HPOS-compatible `WC_Order` records
 * via `wc_create_order()`. Enforces server-side Mod-11 National ID validation, exact 4-option
 * Request Type validation, idempotency token + concurrency locking, and post-save cart clearing.
 *
 * @package YktmvmCore\Domain\Request
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Request;

use YktmvmCore\Domain\Cart\CartEngine;
use YktmvmCore\Domain\Security\SecurityGuard;
use YktmvmCore\Domain\Validation\NationalIdValidator;
use YktmvmCore\Domain\Validation\RequestTypeValidator;
use YktmvmCore\Settings\CoreSettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class RequestCheckoutEngine
{
    public const NONCE_ACTION      = 'yktmvm_submit_request_order';
    public const NONCE_FIELD       = 'yktmvm_request_nonce';
    public const META_REQUEST_TYPE = '_yktmvm_request_type';
    public const META_REQUEST_KEY  = '_yktmvm_request_type_key';
    public const META_NATIONAL_ID  = '_yktmvm_national_id';
    public const META_TOKEN        = '_yktmvm_submission_token';

    public function __construct(
        private readonly CartEngine $cartEngine,
        private readonly CoreSettingsRepository $settings
    ) {
    }

    /**
     * @return array{full_name: string, phone: string, request_type: string, national_id: string, submission_token: string}
     */
    public function getInitialFormState(): array
    {
        $fullName = '';
        $phone    = '';

        if (is_user_logged_in()) {
            $userId   = get_current_user_id();
            $first    = trim((string) get_user_meta($userId, 'billing_first_name', true));
            $last     = trim((string) get_user_meta($userId, 'billing_last_name', true));
            $fullName = trim($first . ' ' . $last);
            if ($fullName === '') {
                $user = wp_get_current_user();
                if ($user instanceof \WP_User) {
                    $fullName = trim($user->display_name);
                }
            }
            $phone = trim((string) get_user_meta($userId, 'billing_phone', true));
        }

        return [
            'full_name'        => $fullName,
            'phone'            => $phone,
            'request_type'     => RequestTypeValidator::DEFAULT_KEY,
            'national_id'      => '',
            'submission_token' => SecurityGuard::generateSubmissionToken(),
        ];
    }

    /**
     * @param array<string, mixed> $rawPayload
     * @return array{
     *   success: bool,
     *   duplicate: bool,
     *   order_id: int,
     *   order_number: string,
     *   request_type_label: string,
     *   message: string,
     *   field_errors: array<string, string>,
     *   http_status: int,
     *   next_token: string
     * }
     */
    public function processSubmission(array $rawPayload): array
    {
        $fallbackToken = SecurityGuard::generateSubmissionToken();

        if (! $this->cartEngine->isWooCommerceReady() || ! function_exists('wc_create_order')) {
            return $this->errorResult(
                __('سیستم ثبت درخواست ووکامرس در حال حاضر فعال نیست. لطفاً با پشتیبانی نمایندگی تماس بگیرید.', 'yktmvm-core'),
                [],
                503,
                $fallbackToken
            );
        }

        $nonce = isset($rawPayload[self::NONCE_FIELD])
            ? sanitize_text_field(wp_unslash((string) $rawPayload[self::NONCE_FIELD]))
            : '';
        if ($nonce === '' || ! wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            return $this->errorResult(
                __('نشست امنیتی صفحه منقضی شده است. لطفاً صفحه را تازه‌سازی کنید و دوباره تلاش نمایید.', 'yktmvm-core'),
                [],
                403,
                $fallbackToken
            );
        }

        $honeypot = isset($rawPayload['yktmvm_hp_ref'])
            ? trim((string) wp_unslash((string) $rawPayload['yktmvm_hp_ref']))
            : '';
        if ($honeypot !== '') {
            return $this->errorResult(
                __('درخواست نامعتبر شناسایی شد.', 'yktmvm-core'),
                [],
                400,
                $fallbackToken
            );
        }

        $rawToken = isset($rawPayload['yktmvm_submission_token'])
            ? (string) wp_unslash((string) $rawPayload['yktmvm_submission_token'])
            : '';
        $token = SecurityGuard::sanitizeToken($rawToken);
        if ($token === '') {
            return $this->errorResult(
                __('شناسه امنیتی ارسال فرم نامعتبر است. لطفاً صفحه را تازه‌سازی کنید.', 'yktmvm-core'),
                [],
                400,
                $fallbackToken
            );
        }

        $existingOrderId = SecurityGuard::getCompletedOrderIdForToken($token);
        if ($existingOrderId > 0) {
            $existingOrder = wc_get_order($existingOrderId);
            $orderNum      = $existingOrder instanceof \WC_Order ? $existingOrder->get_order_number() : (string) $existingOrderId;
            $reqTypeLabel  = $existingOrder instanceof \WC_Order
                ? (string) $existingOrder->get_meta(self::META_REQUEST_TYPE, true)
                : '';

            return [
                'success'            => true,
                'duplicate'          => true,
                'order_id'           => $existingOrderId,
                'order_number'       => $orderNum,
                'request_type_label' => $reqTypeLabel,
                'message'            => sprintf(
                    /* translators: %s: order number */
                    __('درخواست شما پیش‌تر با شماره #%s با موفقیت ثبت شده است. نیازی به ارسال مجدد نیست.', 'yktmvm-core'),
                    $orderNum
                ),
                'field_errors'       => [],
                'http_status'        => 200,
                'next_token'         => SecurityGuard::generateSubmissionToken(),
            ];
        }

        if (SecurityGuard::isRateLimited('request_checkout', 10, 600)) {
            return $this->errorResult(
                __('تعداد تلاش‌های ثبت درخواست بیش از حد مجاز است. لطفاً چند دقیقه دیگر مجدداً تلاش کنید.', 'yktmvm-core'),
                [],
                429,
                $token
            );
        }

        $cart = $this->cartEngine->ensureCartInitialized();
        if ($cart === null || $cart->is_empty()) {
            return $this->errorResult(
                __('فهرست خودروها یا خدمات انتخابی شما خالی است. لطفاً ابتدا مدل یا خدمت مورد نظر را انتخاب کنید.', 'yktmvm-core'),
                [],
                422,
                $token
            );
        }

        $rawFullName    = isset($rawPayload['yktmvm_full_name']) ? sanitize_text_field(wp_unslash((string) $rawPayload['yktmvm_full_name'])) : '';
        $rawPhone       = isset($rawPayload['yktmvm_phone']) ? (string) wp_unslash((string) $rawPayload['yktmvm_phone']) : '';
        $rawRequestType = isset($rawPayload['yktmvm_request_type']) ? (string) wp_unslash((string) $rawPayload['yktmvm_request_type']) : '';
        $rawNationalId  = isset($rawPayload['yktmvm_national_id']) ? (string) wp_unslash((string) $rawPayload['yktmvm_national_id']) : '';

        $fieldErrors = [];

        $cleanFullName = trim((string) preg_replace('/\s+/u', ' ', $rawFullName));
        if ($cleanFullName === '' || mb_strlen($cleanFullName, 'UTF-8') < 2) {
            $fieldErrors['yktmvm_full_name'] = __('لطفاً نام و نام خانوادگی معتبر خود را وارد کنید.', 'yktmvm-core');
        } elseif (mb_strlen($cleanFullName, 'UTF-8') > 120) {
            $fieldErrors['yktmvm_full_name'] = __('نام و نام خانوادگی نباید بیشتر از ۱۲۰ کاراکتر باشد.', 'yktmvm-core');
        }

        $phoneCheck = SecurityGuard::validateIranianPhone($rawPhone);
        if (! $phoneCheck['valid']) {
            $fieldErrors['yktmvm_phone'] = $phoneCheck['error'];
        }

        $typeCheck = RequestTypeValidator::validate($rawRequestType);
        if (! $typeCheck['valid']) {
            $fieldErrors['yktmvm_request_type'] = $typeCheck['error'];
        }

        $nationalIdCheck = NationalIdValidator::validate($rawNationalId);
        if (! $nationalIdCheck['valid']) {
            $fieldErrors['yktmvm_national_id'] = $nationalIdCheck['error'];
        }

        if (! empty($fieldErrors)) {
            return $this->errorResult(
                __('لطفاً خطاهای مشخص‌شده در فرم را اصلاح کنید و دوباره تلاش نمایید.', 'yktmvm-core'),
                $fieldErrors,
                422,
                $token
            );
        }

        if (! SecurityGuard::acquireSubmissionLock($token, 30)) {
            return $this->errorResult(
                __('درخواست شما در حال پردازش است. لطفاً چند لحظه صبر کنید و دکمه را مجدداً کلیک نکنید.', 'yktmvm-core'),
                [],
                409,
                $token
            );
        }

        try {
            $cartItems  = $cart->get_cart();
            $validItems = [];
            foreach ($cartItems as $item) {
                $product = $item['data'] ?? null;
                $qty     = max(1, (int) ($item['quantity'] ?? 1));
                if (! ($product instanceof \WC_Product) || ! $product->exists() || $product->get_status() !== 'publish') {
                    continue;
                }
                $validItems[] = [
                    'product'   => $product,
                    'quantity'  => $qty,
                    'variation' => is_array($item['variation'] ?? null) ? $item['variation'] : [],
                ];
            }

            if (empty($validItems)) {
                SecurityGuard::releaseSubmissionLock($token);
                return $this->errorResult(
                    __('هیچ محصول یا خودروی معتبری در سبد درخواست یافت نشد.', 'yktmvm-core'),
                    [],
                    422,
                    $token
                );
            }

            $nameParts = explode(' ', $cleanFullName, 2);
            $firstName = $nameParts[0];
            $lastName  = $nameParts[1] ?? '';

            $customerId = is_user_logged_in() ? get_current_user_id() : 0;
            $email      = '';
            if ($customerId > 0) {
                $user = get_userdata($customerId);
                if ($user instanceof \WP_User && is_email($user->user_email)) {
                    $email = $user->user_email;
                }
            }

            $order = wc_create_order([
                'customer_id' => $customerId,
                'created_via' => 'yktmvm_request_checkout',
            ]);

            if (is_wp_error($order) || ! ($order instanceof \WC_Order)) {
                SecurityGuard::releaseSubmissionLock($token);
                SecurityGuard::logEvent('error', 'Failed to initialize WC_Order during request submission.');
                return $this->errorResult(
                    __('در ایجاد سفارش ووکامرس خطایی رخ داد. سبد درخواست شما حفظ شده است؛ لطفاً دوباره تلاش کنید.', 'yktmvm-core'),
                    [],
                    500,
                    $token
                );
            }

            foreach ($validItems as $entry) {
                $args = [];
                if (! empty($entry['variation'])) {
                    $args['variation'] = $entry['variation'];
                }
                $order->add_product($entry['product'], $entry['quantity'], $args);
            }

            $order->set_address([
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'phone'      => $phoneCheck['normalized'],
                'email'      => $email,
                'city'       => (string) $this->settings->get('dealership.city', 'اصفهان'),
                'country'    => 'IR',
            ], 'billing');

            $order->update_meta_data(self::META_REQUEST_KEY, $typeCheck['key']);
            $order->update_meta_data(self::META_REQUEST_TYPE, $typeCheck['label']);
            $order->update_meta_data(self::META_NATIONAL_ID, $nationalIdCheck['normalized']);
            $order->update_meta_data(self::META_TOKEN, $token);

            $order->set_payment_method('yktmvm_dealership_request');
            $order->set_payment_method_title(__('ثبت درخواست نمایندگی فونیکس ۵۰۱ (بدون پرداخت آنلاین)', 'yktmvm-core'));

            $order->calculate_totals(false);

            $orderStatus = (string) $this->settings->get('request.order_status', 'on-hold');
            if (! in_array($orderStatus, ['on-hold', 'pending'], true)) {
                $orderStatus = 'on-hold';
            }

            $order->set_status(
                $orderStatus,
                sprintf(
                    /* translators: %s: request type label */
                    __('درخواست نمایندگی فونیکس ۵۰۱ ثبت شد — نوع درخواست: %s', 'yktmvm-core'),
                    $typeCheck['label']
                )
            );

            $orderId = (int) $order->save();
            if ($orderId <= 0) {
                SecurityGuard::releaseSubmissionLock($token);
                SecurityGuard::logEvent('error', 'WC_Order save returned invalid order ID.');
                return $this->errorResult(
                    __('ذخیره نهایی درخواست انجام نشد. سبد شما حفظ شده است؛ لطفاً مجدداً تلاش نمایید.', 'yktmvm-core'),
                    [],
                    500,
                    $token
                );
            }

            if ($customerId > 0) {
                if ((string) get_user_meta($customerId, 'billing_phone', true) === '') {
                    update_user_meta($customerId, 'billing_phone', $phoneCheck['normalized']);
                }
                if ((string) get_user_meta($customerId, 'billing_first_name', true) === '') {
                    update_user_meta($customerId, 'billing_first_name', $firstName);
                }
                if ($lastName !== '' && (string) get_user_meta($customerId, 'billing_last_name', true) === '') {
                    update_user_meta($customerId, 'billing_last_name', $lastName);
                }
            }

            SecurityGuard::markTokenCompleted($token, $orderId);
            $this->cartEngine->clearAfterOrder();

            do_action('yktmvm_request_order_created', $orderId, $order, $typeCheck['key']);

            SecurityGuard::logEvent('info', 'Dealership request order created successfully.', [
                'order_id'     => $orderId,
                'request_type' => $typeCheck['key'],
                'item_count'   => count($validItems),
            ]);

            $orderNumber = $order->get_order_number();
            $successMsg  = (string) $this->settings->get(
                'request.success_message',
                'درخواست شما با موفقیت ثبت شد. کارشناسان فروش و خدمات نمایندگی فونیکس ۵۰۱ اصفهان در کوتاه‌ترین زمان با شما تماس می‌گیرند.'
            );

            return [
                'success'            => true,
                'duplicate'          => false,
                'order_id'           => $orderId,
                'order_number'       => $orderNumber,
                'request_type_label' => $typeCheck['label'],
                'message'            => $successMsg,
                'field_errors'       => [],
                'http_status'        => 200,
                'next_token'         => SecurityGuard::generateSubmissionToken(),
            ];
        } catch (\Throwable $e) {
            SecurityGuard::releaseSubmissionLock($token);
            SecurityGuard::logEvent('error', 'Exception during dealership request order creation.', [
                'error_code' => (string) $e->getCode(),
            ]);

            return $this->errorResult(
                __('خطای غیرمنتظره‌ای در ثبت درخواست رخ داد. فهرست انتخابی شما حفظ شده است؛ لطفاً دوباره تلاش کنید.', 'yktmvm-core'),
                [],
                500,
                $token
            );
        }
    }

    /**
     * @param array<string, string> $fieldErrors
     * @return array{
     *   success: bool,
     *   duplicate: bool,
     *   order_id: int,
     *   order_number: string,
     *   request_type_label: string,
     *   message: string,
     *   field_errors: array<string, string>,
     *   http_status: int,
     *   next_token: string
     * }
     */
    private function errorResult(string $message, array $fieldErrors, int $httpStatus, string $token): array
    {
        return [
            'success'            => false,
            'duplicate'          => false,
            'order_id'           => 0,
            'order_number'       => '',
            'request_type_label' => '',
            'message'            => $message,
            'field_errors'       => $fieldErrors,
            'http_status'        => $httpStatus,
            'next_token'         => $token,
        ];
    }
}
