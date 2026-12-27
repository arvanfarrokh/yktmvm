<?php
/**
 * FOWNIX 501 Core — Theme-Independent WooCommerce Business Bridge.
 *
 * Owns all operational WooCommerce behaviors that MUST remain active regardless of the active theme:
 * - Replaces add-to-cart action text with «درخواست» globally.
 * - Auto-redirects after genuine add-to-cart to the configured Unified Request Page.
 * - Registers authorized Admin Order Meta Box (HPOS + Legacy) showing Request Type & confidential National ID.
 * - Adds «نوع درخواست» column to WooCommerce Orders table (HPOS + Legacy).
 * - Appends Request Type (never National ID) to WooCommerce order emails.
 *
 * @package YktmvmCore\Integration
 */

declare(strict_types=1);

namespace YktmvmCore\Integration;

use YktmvmCore\Domain\Request\RequestCheckoutEngine;
use YktmvmCore\Settings\CoreSettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class WooCommerceBusinessBridge
{
    public function __construct(
        private readonly CoreSettingsRepository $settings,
        private readonly RequestCheckoutEngine $requestEngine
    ) {
    }

    public function register(): void
    {
        if (! class_exists('WooCommerce')) {
            return;
        }

        // 1. Replace «افزودن به سبد خرید» with «درخواست» globally
        add_filter('woocommerce_product_single_add_to_cart_text', [$this, 'filterRequestActionLabel'], 20, 2);
        add_filter('woocommerce_product_add_to_cart_text', [$this, 'filterRequestActionLabel'], 20, 2);

        // 2. Automatic redirect to the unified Request Page after genuine add-to-cart
        add_filter('woocommerce_add_to_cart_redirect', [$this, 'filterAddToCartRedirect'], 20, 2);

        if ((bool) $this->settings->get('request.auto_redirect', true)) {
            add_filter('woocommerce_loop_add_to_cart_args', [$this, 'adjustLoopAddToCartArgs'], 20, 2);
        }

        // 3. Authorized Admin Order Meta Box (HPOS + Classic Post Order Screen)
        add_action('add_meta_boxes', [$this, 'registerOrderMetaBox']);

        // 4. HPOS + Legacy Admin Orders List Column for «نوع درخواست»
        add_filter('manage_edit-shop_order_columns', [$this, 'addRequestTypeColumn'], 20);
        add_action('manage_shop_order_posts_custom_column', [$this, 'renderLegacyOrderColumn'], 20, 2);
        add_filter('manage_woocommerce_page_wc-orders_columns', [$this, 'addRequestTypeColumn'], 20);
        add_action('manage_woocommerce_page_wc-orders_custom_column', [$this, 'renderHposOrderColumn'], 20, 2);

        // 5. Append Request Type (never National ID) to WooCommerce order emails
        add_action('woocommerce_email_order_meta', [$this, 'renderEmailRequestMeta'], 20, 3);
    }

    public function filterRequestActionLabel(string $label, mixed $product = null): string
    {
        $custom = trim((string) $this->settings->get('request.action_label', 'درخواست'));
        return $custom !== '' ? $custom : 'درخواست';
    }

    public function filterAddToCartRedirect(string $url, mixed $product = null): string
    {
        if (! (bool) $this->settings->get('request.auto_redirect', true)) {
            return $url;
        }

        if (function_exists('wc_notice_count') && wc_notice_count('error') > 0) {
            return $url;
        }

        $target = $this->getRequestPageUrl();
        return $target !== '' ? $target : $url;
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public function adjustLoopAddToCartArgs(array $args, mixed $product = null): array
    {
        if (isset($args['class']) && is_string($args['class'])) {
            $args['class'] = trim(str_replace('ajax_add_to_cart', '', $args['class']));
        }
        return $args;
    }

    public function registerOrderMetaBox(): void
    {
        if (! current_user_can('edit_shop_orders') && ! current_user_can('manage_woocommerce')) {
            return;
        }

        $screens = ['shop_order'];
        if (function_exists('wc_get_page_screen_id')) {
            $hposScreen = wc_get_page_screen_id('shop-order');
            if (is_string($hposScreen) && $hposScreen !== '') {
                $screens[] = $hposScreen;
            }
        }

        foreach (array_unique($screens) as $screen) {
            add_meta_box(
                'yktmvm-order-request-meta',
                __('اطلاعات درخواست نمایندگی فونیکس ۵۰۱', 'yktmvm-core'),
                [$this, 'renderOrderMetaBox'],
                $screen,
                'side',
                'high'
            );
        }
    }

    public function renderOrderMetaBox(mixed $postOrOrder): void
    {
        if (! current_user_can('edit_shop_orders') && ! current_user_can('manage_woocommerce')) {
            return;
        }

        $order = ($postOrOrder instanceof \WC_Order)
            ? $postOrOrder
            : (($postOrOrder instanceof \WP_Post && function_exists('wc_get_order')) ? wc_get_order($postOrOrder->ID) : null);

        if (! ($order instanceof \WC_Order)) {
            echo '<p>' . esc_html__('اطلاعات سفارش در دسترس نیست.', 'yktmvm-core') . '</p>';
            return;
        }

        $requestType = trim((string) $order->get_meta(RequestCheckoutEngine::META_REQUEST_TYPE, true));
        $nationalId  = trim((string) $order->get_meta(RequestCheckoutEngine::META_NATIONAL_ID, true));

        echo '<div class="yktmvm-admin-order-box">';
        echo '<p><strong>' . esc_html__('نوع درخواست:', 'yktmvm-core') . '</strong><br />';
        echo esc_html($requestType !== '' ? $requestType : __('ثبت نشده', 'yktmvm-core')) . '</p>';

        echo '<p><strong>' . esc_html__('کد ملی متقاضی (محرمانه):', 'yktmvm-core') . '</strong><br />';
        if ($nationalId !== '') {
            echo '<code dir="ltr">' . esc_html($nationalId) . '</code>';
        } else {
            echo esc_html__('ثبت نشده', 'yktmvm-core');
        }
        echo '</p>';
        echo '</div>';
    }

    /**
     * @param array<string, string> $columns
     * @return array<string, string>
     */
    public function addRequestTypeColumn(array $columns): array
    {
        $updated = [];
        foreach ($columns as $key => $label) {
            $updated[$key] = $label;
            if ($key === 'order_status') {
                $updated['yktmvm_request_type'] = __('نوع درخواست', 'yktmvm-core');
            }
        }
        if (! isset($updated['yktmvm_request_type'])) {
            $updated['yktmvm_request_type'] = __('نوع درخواست', 'yktmvm-core');
        }
        return $updated;
    }

    public function renderLegacyOrderColumn(string $column, int $postId): void
    {
        if ($column !== 'yktmvm_request_type' || ! function_exists('wc_get_order')) {
            return;
        }
        $order = wc_get_order($postId);
        if ($order instanceof \WC_Order) {
            $type = (string) $order->get_meta(RequestCheckoutEngine::META_REQUEST_TYPE, true);
            echo esc_html($type !== '' ? $type : '—');
        }
    }

    public function renderHposOrderColumn(string $column, mixed $order): void
    {
        if ($column !== 'yktmvm_request_type' || ! ($order instanceof \WC_Order)) {
            return;
        }
        $type = (string) $order->get_meta(RequestCheckoutEngine::META_REQUEST_TYPE, true);
        echo esc_html($type !== '' ? $type : '—');
    }

    public function renderEmailRequestMeta(mixed $order, bool $sentToAdmin, bool $plainText): void
    {
        if (! ($order instanceof \WC_Order)) {
            return;
        }
        $type = trim((string) $order->get_meta(RequestCheckoutEngine::META_REQUEST_TYPE, true));
        if ($type === '') {
            return;
        }

        if ($plainText) {
            echo "\n" . esc_html__('نوع درخواست:', 'yktmvm-core') . ' ' . esc_html($type) . "\n";
        } else {
            echo '<p><strong>' . esc_html__('نوع درخواست:', 'yktmvm-core') . '</strong> ' . esc_html($type) . '</p>';
        }
    }

    public function getRequestPageUrl(): string
    {
        $pageId = (int) $this->settings->get('request.page_id', 0);
        if ($pageId > 0 && get_post_status($pageId) === 'publish') {
            $link = get_permalink($pageId);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }

        $matched = get_pages([
            'meta_key'   => '_wp_page_template',
            'meta_value' => 'page-templates/template-request-checkout.php',
            'number'     => 1,
        ]);
        if (is_array($matched) && ! empty($matched) && $matched[0] instanceof \WP_Post) {
            $link = get_permalink($matched[0]->ID);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }

        if (function_exists('wc_get_checkout_url')) {
            return (string) wc_get_checkout_url();
        }
        if (function_exists('wc_get_cart_url')) {
            return (string) wc_get_cart_url();
        }

        return home_url('/request/');
    }

    public function getShopUrl(): string
    {
        if (function_exists('wc_get_page_permalink')) {
            $url = (string) wc_get_page_permalink('shop');
            if ($url !== '') {
                return $url;
            }
        }
        return home_url('/shop/');
    }

    public function getAccountUrl(): string
    {
        if (function_exists('wc_get_page_permalink')) {
            $url = (string) wc_get_page_permalink('myaccount');
            if ($url !== '') {
                return $url;
            }
        }
        return home_url('/my-account/');
    }
}
