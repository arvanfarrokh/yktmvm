<?php
/**
 * FOWNIX 501 Core — Independent Customer Account Domain Engine.
 *
 * Wraps native WordPress users & WooCommerce customer/order APIs cleanly without HTML.
 * Enforces strict customer ownership (`$order->get_customer_id() === $userId`) and never
 * exposes National ID on customer-facing views.
 *
 * @package YktmvmCore\Domain\Account
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Account;

use YktmvmCore\Domain\Request\RequestCheckoutEngine;
use YktmvmCore\Domain\Security\SecurityGuard;
use YktmvmCore\Settings\CoreSettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class AccountEngine
{
    public function __construct(private readonly CoreSettingsRepository $settings)
    {
    }

    /**
     * @return array<int, array{endpoint: string, label: string, url: string, is_active: bool}>
     */
    public function getNavigationItems(): array
    {
        if (! function_exists('wc_get_account_endpoint_url')) {
            return [];
        }

        $current = $this->getCurrentEndpoint();
        $items   = [
            'dashboard'    => __('پیشخوان کاربری', 'yktmvm-core'),
            'orders'       => __('سوابق درخواست‌ها و سفارش‌ها', 'yktmvm-core'),
            'edit-account' => __('اطلاعات حساب کاربری', 'yktmvm-core'),
        ];

        if ((bool) $this->settings->get('account.show_addresses', true)) {
            $items['edit-address'] = __('نشانی‌ها', 'yktmvm-core');
        }

        $items['customer-logout'] = __('خروج از حساب', 'yktmvm-core');

        $out = [];
        foreach ($items as $endpoint => $label) {
            $url = $endpoint === 'customer-logout'
                ? wc_logout_url()
                : wc_get_account_endpoint_url($endpoint);

            $out[] = [
                'endpoint'  => $endpoint,
                'label'     => $label,
                'url'       => $url,
                'is_active' => ($current === $endpoint) || ($endpoint === 'orders' && $current === 'view-order'),
            ];
        }

        return $out;
    }

    public function getCurrentEndpoint(): string
    {
        if (! function_exists('WC') || ! WC()->query) {
            return 'dashboard';
        }
        $ep = (string) WC()->query->get_current_endpoint();
        return $ep !== '' ? $ep : 'dashboard';
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardData(int $userId): array
    {
        $user = get_userdata($userId);
        if (! ($user instanceof \WP_User)) {
            return ['authenticated' => false];
        }

        $firstName = trim((string) get_user_meta($userId, 'billing_first_name', true));
        $lastName  = trim((string) get_user_meta($userId, 'billing_last_name', true));
        $fullName  = trim($firstName . ' ' . $lastName);
        if ($fullName === '') {
            $fullName = $user->display_name;
        }

        $orders      = $this->getCustomerOrders($userId, 5);
        $totalOrders = $this->countCustomerOrders($userId);
        $activeCount = 0;
        foreach ($orders as $ord) {
            if (in_array($ord['status'], ['on-hold', 'pending', 'processing'], true)) {
                $activeCount++;
            }
        }

        return [
            'authenticated' => true,
            'user_id'       => $userId,
            'full_name'     => $fullName,
            'email'         => $user->user_email,
            'phone'         => trim((string) get_user_meta($userId, 'billing_phone', true)),
            'total_orders'  => $totalOrders,
            'active_recent' => $activeCount,
            'recent_orders' => $orders,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCustomerOrders(int $userId, int $limit = 20): array
    {
        if ($userId <= 0 || ! function_exists('wc_get_orders')) {
            return [];
        }

        $orders = wc_get_orders([
            'customer_id' => $userId,
            'limit'       => max(1, min(50, $limit)),
            'orderby'     => 'date',
            'order'       => 'DESC',
            'return'      => 'objects',
        ]);

        if (! is_array($orders)) {
            return [];
        }

        $out = [];
        foreach ($orders as $order) {
            if (! ($order instanceof \WC_Order)) {
                continue;
            }
            if ((int) $order->get_customer_id() !== $userId) {
                continue;
            }
            $out[] = $this->formatOrderSummary($order);
        }

        return $out;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCustomerOrderDetail(int $userId, int $orderId): ?array
    {
        if ($userId <= 0 || $orderId <= 0 || ! function_exists('wc_get_order')) {
            return null;
        }

        $order = wc_get_order($orderId);
        if (! ($order instanceof \WC_Order)) {
            return null;
        }

        if ((int) $order->get_customer_id() !== $userId && ! current_user_can('manage_woocommerce')) {
            return null;
        }

        $items = [];
        foreach ($order->get_items() as $item) {
            if (! ($item instanceof \WC_Order_Item_Product)) {
                continue;
            }
            $product = $item->get_product();
            $items[] = [
                'name'      => $item->get_name(),
                'quantity'  => (int) $item->get_quantity(),
                'total'     => (float) $item->get_total() > 0 ? wp_strip_all_tags(wc_price((float) $item->get_total())) : '',
                'permalink' => ($product instanceof \WC_Product && $product->is_visible()) ? (string) $product->get_permalink() : '',
            ];
        }

        $summary          = $this->formatOrderSummary($order);
        $summary['items'] = $items;
        $summary['phone'] = $order->get_billing_phone();
        $summary['name']  = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());

        return $summary;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{success: bool, message: string, field_errors: array<string, string>}
     */
    public function updateProfile(int $userId, array $payload): array
    {
        if ($userId <= 0 || get_current_user_id() !== $userId) {
            return [
                'success'      => false,
                'message'      => __('شما مجوز ویرایش این حساب کاربری را ندارید.', 'yktmvm-core'),
                'field_errors' => [],
            ];
        }

        $firstName = isset($payload['first_name']) ? sanitize_text_field(wp_unslash((string) $payload['first_name'])) : '';
        $lastName  = isset($payload['last_name']) ? sanitize_text_field(wp_unslash((string) $payload['last_name'])) : '';
        $rawPhone  = isset($payload['phone']) ? (string) wp_unslash((string) $payload['phone']) : '';

        $errors = [];
        if ($firstName === '' || mb_strlen($firstName, 'UTF-8') < 2) {
            $errors['first_name'] = __('لطفاً نام معتبر وارد کنید.', 'yktmvm-core');
        }
        if ($rawPhone !== '') {
            $phoneCheck = SecurityGuard::validateIranianPhone($rawPhone);
            if (! $phoneCheck['valid']) {
                $errors['phone'] = $phoneCheck['error'];
            } else {
                $rawPhone = $phoneCheck['normalized'];
            }
        }

        if (! empty($errors)) {
            return [
                'success'      => false,
                'message'      => __('لطفاً خطاهای فرم را اصلاح کنید.', 'yktmvm-core'),
                'field_errors' => $errors,
            ];
        }

        wp_update_user([
            'ID'           => $userId,
            'first_name'   => $firstName,
            'last_name'    => $lastName,
            'display_name' => trim($firstName . ' ' . $lastName),
        ]);

        update_user_meta($userId, 'billing_first_name', $firstName);
        update_user_meta($userId, 'billing_last_name', $lastName);
        if ($rawPhone !== '') {
            update_user_meta($userId, 'billing_phone', $rawPhone);
        }

        return [
            'success'      => true,
            'message'      => __('اطلاعات حساب کاربری شما با موفقیت ذخیره شد.', 'yktmvm-core'),
            'field_errors' => [],
        ];
    }

    public static function translateStatus(string $status): string
    {
        return match ($status) {
            'on-hold'    => __('ثبت‌شده — در انتظار بررسی کارشناس', 'yktmvm-core'),
            'pending'    => __('در انتظار پیگیری', 'yktmvm-core'),
            'processing' => __('در حال انجام', 'yktmvm-core'),
            'completed'  => __('تکمیل‌شده', 'yktmvm-core'),
            'cancelled'  => __('لغوشده', 'yktmvm-core'),
            'failed'     => __('ناموفق', 'yktmvm-core'),
            'refunded'   => __('مستردشده', 'yktmvm-core'),
            default      => function_exists('wc_get_order_status_name') ? wc_get_order_status_name($status) : $status,
        };
    }

    private function countCustomerOrders(int $userId): int
    {
        if (! function_exists('wc_get_customer_order_count')) {
            return 0;
        }
        return (int) wc_get_customer_order_count($userId);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOrderSummary(\WC_Order $order): array
    {
        $created = $order->get_date_created();
        $total   = (float) $order->get_total();
        $status  = $order->get_status();
        $reqType = (string) $order->get_meta(RequestCheckoutEngine::META_REQUEST_TYPE, true);

        return [
            'id'           => $order->get_id(),
            'number'       => $order->get_order_number(),
            'date'         => $created ? wp_date('Y/m/d', $created->getTimestamp()) : '',
            'status'       => $status,
            'status_label' => self::translateStatus($status),
            'request_type' => $reqType !== '' ? $reqType : __('درخواست نمایندگی', 'yktmvm-core'),
            'item_count'   => (int) $order->get_item_count(),
            'has_total'    => $total > 0,
            'total_text'   => $total > 0 ? wp_strip_all_tags($order->get_formatted_order_total()) : '',
            'view_url'     => $order->get_view_order_url(),
        ];
    }
}
