<?php
/**
 * FOWNIX 501 Core — Theme-Independent `[yktmvm_request_checkout]` Shortcode Controller.
 *
 * Architectural contract:
 * 1. Prepares immutable DTOs from `CartEngine`, `RequestCheckoutEngine`, and `CoreSettingsRepository`.
 * 2. Checks if the active theme supplies `template-parts/request/unified-checkout.php` via `locate_template()`.
 *    - When FOWNIX 501 theme (`yktmvm`) is active, delegates rendering to its custom presentation template.
 *    - When another WordPress theme is active, renders the plugin's self-contained fallback view
 *      (`templates/request-checkout-fallback.php`) with minimal fallback CSS/JS so business functionality
 *      never breaks on theme switch.
 *
 * @package YktmvmCore\Shortcodes
 */

declare(strict_types=1);

namespace YktmvmCore\Shortcodes;

use YktmvmCore\Domain\Cart\CartEngine;
use YktmvmCore\Domain\Request\RequestCheckoutEngine;
use YktmvmCore\Domain\Security\SecurityGuard;
use YktmvmCore\Domain\Validation\RequestTypeValidator;
use YktmvmCore\Settings\CoreSettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class RequestCheckoutShortcode
{
    public const TAG = 'yktmvm_request_checkout';

    public function __construct(
        private readonly CartEngine $cartEngine,
        private readonly RequestCheckoutEngine $requestEngine,
        private readonly CoreSettingsRepository $settings
    ) {
    }

    public function register(): void
    {
        add_shortcode(self::TAG, [$this, 'renderShortcode']);
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function renderShortcode(array|string $atts = []): string
    {
        $form        = $this->requestEngine->getInitialFormState();
        $defaultType = RequestTypeValidator::DEFAULT_KEY;
        $fallbackMsg = isset($_GET['yktmvm_req_msg']) ? sanitize_text_field(wp_unslash((string) $_GET['yktmvm_req_msg'])) : '';
        $fieldErrors = [];

        // Restore non-sensitive submitted values & selected request_type after no-JS validation failure
        if (isset($_GET['yktmvm_flash'])) {
            $flash = SecurityGuard::consumeNoJsFlashState(sanitize_text_field(wp_unslash((string) $_GET['yktmvm_flash'])));
            if (is_array($flash)) {
                if (($flash['full_name'] ?? '') !== '') {
                    $form['full_name'] = (string) $flash['full_name'];
                }
                if (($flash['phone'] ?? '') !== '') {
                    $form['phone'] = (string) $flash['phone'];
                }
                if (($flash['request_type'] ?? '') !== '') {
                    $defaultType          = (string) $flash['request_type'];
                    $form['request_type'] = $defaultType;
                }
                if (($flash['message'] ?? '') !== '') {
                    $fallbackMsg = (string) $flash['message'];
                }
                if (is_array($flash['field_errors'] ?? null)) {
                    $fieldErrors = $flash['field_errors'];
                }
            }
        }

        $viewData = [
            'cart'            => $this->cartEngine->getSnapshot(),
            'form'            => $form,
            'request_options' => RequestTypeValidator::options(),
            'default_type'    => $defaultType,
            'nonce_action'    => RequestCheckoutEngine::NONCE_ACTION,
            'nonce_field'     => RequestCheckoutEngine::NONCE_FIELD,
            'page_title'      => (string) $this->settings->get('request.page_title', 'ثبت درخواست خودرو و خدمات'),
            'page_intro'      => (string) $this->settings->get('request.page_intro', 'مدل یا خدمت انتخاب‌شده خود را بررسی کنید و با تکمیل اطلاعات زیر، درخواست رسمی خود را در نمایندگی فونیکس ۵۰۱ اصفهان ثبت نمایید.'),
            'submit_label'    => (string) $this->settings->get('request.submit_label', 'ثبت نهایی درخواست'),
            'privacy_notice'  => (string) $this->settings->get('request.privacy_notice', 'اطلاعات هویتی و کد ملی شما صرفاً برای ثبت رسمی درخواست در نمایندگی فونیکس ۵۰۱ استفاده می‌شود و محرمانه باقی می‌ماند.'),
            'fallback_status' => isset($_GET['yktmvm_req_status']) ? sanitize_key(wp_unslash((string) $_GET['yktmvm_req_status'])) : '',
            'fallback_order'  => isset($_GET['yktmvm_order_num']) ? sanitize_text_field(wp_unslash((string) $_GET['yktmvm_order_num'])) : '',
            'fallback_msg'    => $fallbackMsg,
            'field_errors'    => $fieldErrors,
        ];

        /** @var array<string, mixed> $viewData */
        $viewData = apply_filters('yktmvm_request_checkout_view_data', $viewData);

        $themeTemplate = locate_template(['template-parts/request/unified-checkout.php']);

        ob_start();
        if (is_string($themeTemplate) && $themeTemplate !== '' && is_readable($themeTemplate)) {
            $args = $viewData;
            require $themeTemplate;
        } else {
            $this->enqueueFallbackAssets();
            $args = $viewData;
            require YKTMVM_CORE_DIR . 'templates/request-checkout-fallback.php';
        }
        return (string) ob_get_clean();
    }

    private function enqueueFallbackAssets(): void
    {
        wp_enqueue_style(
            'yktmvm-core-fallback-request',
            YKTMVM_CORE_URI . 'assets/css/fallback-request.css',
            [],
            YKTMVM_CORE_VERSION
        );
        wp_enqueue_script(
            'yktmvm-core-fallback-request',
            YKTMVM_CORE_URI . 'assets/js/fallback-request.js',
            [],
            YKTMVM_CORE_VERSION,
            ['in_footer' => true, 'strategy' => 'defer']
        );
    }
}
