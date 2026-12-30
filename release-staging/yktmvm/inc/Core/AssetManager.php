<?php
/**
 * FOWNIX 501 Theme — Conditional Asset Manager & Selective Gutenberg Support.
 *
 * - 100% local Vazirmatn WOFF2 typography with preload.
 * - Modular CSS loaded conditionally for request checkout and customer account contexts.
 * - Selective Gutenberg CSS (§13): preserves native `wp-block-library` styles on editorial
 *   blog posts (`is_singular('post')`) and standard editorial pages (`is_page()` without
 *   custom app templates), while omitting unused block stylesheets on classic storefront,
 *   front page, WooCommerce catalog, request checkout, and account templates.
 *
 * @package Yktmvm\Core
 */

declare(strict_types=1);

namespace Yktmvm\Core;

use Yktmvm\Admin\SettingsRepository;
use Yktmvm\Integration\CoreAdapter;
use Yktmvm\Presentation\Slider\SliderRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class AssetManager
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly CoreAdapter $core,
        private readonly SliderRepository $sliders
    ) {
    }

    public function register(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueueFrontend'], 25);
        add_action('wp_head', [$this, 'preloadPrimaryFonts'], 1);
        add_action('wp_head', [$this, 'outputFaviconFallback'], 2);
        add_action('init', [$this, 'optimizeCoreOverhead']);
    }

    public function preloadPrimaryFonts(): void
    {
        $regular = YKTMVM_URI . '/assets/fonts/Vazirmatn-Regular.woff2';
        $bold    = YKTMVM_URI . '/assets/fonts/Vazirmatn-Bold.woff2';
        echo '<link rel="preload" href="' . esc_url($regular) . '" as="font" type="font/woff2" crossorigin="anonymous" />' . "\n";
        echo '<link rel="preload" href="' . esc_url($bold) . '" as="font" type="font/woff2" crossorigin="anonymous" />' . "\n";
    }

    public function outputFaviconFallback(): void
    {
        if (function_exists('has_site_icon') && has_site_icon()) {
            return;
        }
        echo '<link rel="icon" type="image/svg+xml" href="' . esc_url(YKTMVM_URI . '/assets/images/favicon.svg') . '" />' . "\n";
    }

    public function enqueueFrontend(): void
    {
        // Selective Gutenberg Support: omit unused block CSS ONLY on non-editorial classic templates
        if (
            (bool) $this->settings->get('performance.disable_block_styles', true)
            && ! is_admin()
            && ! $this->isEditorialGutenbergContext()
        ) {
            wp_dequeue_style('wp-block-library');
            wp_dequeue_style('wp-block-library-theme');
            wp_dequeue_style('wc-blocks-style');
        }

        // Core stylesheet chain
        wp_enqueue_style('yktmvm-fonts', YKTMVM_URI . '/assets/fonts/fonts.css', [], YKTMVM_VERSION);
        wp_enqueue_style('yktmvm-tokens', YKTMVM_URI . '/assets/css/tokens.css', ['yktmvm-fonts'], YKTMVM_VERSION);
        wp_enqueue_style('yktmvm-base', YKTMVM_URI . '/assets/css/base.css', ['yktmvm-tokens'], YKTMVM_VERSION);
        wp_enqueue_style('yktmvm-components', YKTMVM_URI . '/assets/css/components.css', ['yktmvm-base'], YKTMVM_VERSION);
        wp_enqueue_style('yktmvm-pages', YKTMVM_URI . '/assets/css/pages.css', ['yktmvm-components'], YKTMVM_VERSION);

        // Conditional module stylesheets
        if ($this->isFownixBrandArchiveContext()) {
            wp_enqueue_style('yktmvm-brand-archive', YKTMVM_URI . '/assets/css/brand-archive.css', ['yktmvm-components'], YKTMVM_VERSION);
        } elseif ($this->isCatalogContext()) {
            wp_enqueue_style('yktmvm-catalog', YKTMVM_URI . '/assets/css/catalog.css', ['yktmvm-components'], YKTMVM_VERSION);
        }

        if ($this->isRequestCheckoutContext()) {
            wp_enqueue_style('yktmvm-request', YKTMVM_URI . '/assets/css/request-checkout.css', ['yktmvm-components'], YKTMVM_VERSION);
        }

        if ($this->isAccountContext()) {
            wp_enqueue_style('yktmvm-account', YKTMVM_URI . '/assets/css/account.css', ['yktmvm-components'], YKTMVM_VERSION);
        }

        // Reusable Image Slider: register once and preload in <head> for active slider collections
        wp_register_style('yktmvm-slider', YKTMVM_URI . '/assets/css/slider.css', ['yktmvm-tokens'], YKTMVM_VERSION);
        wp_register_script(
            'yktmvm-slider',
            YKTMVM_URI . '/assets/js/yktmvm-slider.js',
            [],
            YKTMVM_VERSION,
            ['in_footer' => true, 'strategy' => 'defer']
        );

        $maxSlideCount = 0;
        foreach ($this->getPreloadSliderIds() as $sliderId) {
            $count = $this->sliders->countPreparedSlides($sliderId);
            if ($count > $maxSlideCount) {
                $maxSlideCount = $count;
            }
        }

        if ($maxSlideCount > 0) {
            wp_enqueue_style('yktmvm-slider');
        }
        if ($maxSlideCount > 1) {
            wp_enqueue_script('yktmvm-slider');
        }

        // Core lightweight vanilla JS (header, mobile drawer, bottom bar keyboard awareness, search overlay)
        wp_enqueue_script(
            'yktmvm-app',
            YKTMVM_URI . '/assets/js/yktmvm-app.js',
            [],
            YKTMVM_VERSION,
            ['in_footer' => true, 'strategy' => 'defer']
        );

        wp_localize_script('yktmvm-app', 'YktmvmConfig', [
            'ajaxUrl'        => admin_url('admin-ajax.php'),
            'coreActive'     => $this->core->isCoreActive(),
            'searchNonce'    => wp_create_nonce('yktmvm_live_search'),
            'requestNonce'   => wp_create_nonce($this->core->getRequestNonceAction()),
            'cartNonce'      => wp_create_nonce('yktmvm_cart_action'),
            'accountNonce'   => wp_create_nonce('yktmvm_account_action'),
            'searchMinChars' => (int) $this->core->coreSetting('search.min_chars', 2),
            'searchDebounce' => (int) $this->core->coreSetting('search.debounce_ms', 260),
            'searchUrl'      => home_url('/?s='),
            'i18n'           => [
                'searching'          => __('در حال جستجو در مدل‌ها و خدمات…', 'yktmvm'),
                'noResults'          => __('نتیجه‌ای برای عبارت واردشده یافت نشد.', 'yktmvm'),
                'searchError'        => __('خطا در دریافت نتایج جستجو. لطفاً دوباره تلاش کنید.', 'yktmvm'),
                'viewAllResults'     => __('مشاهده همه نتایج', 'yktmvm'),
                'requestAction'      => $this->core->getActionLabel(),
                'submitting'         => __('در حال ثبت نهایی درخواست…', 'yktmvm'),
                'submitDefault'      => (string) $this->core->coreSetting('request.submit_label', 'ثبت نهایی درخواست'),
                'networkError'       => __('خطا در برقراری ارتباط با سرور. لطفاً مجدداً تلاش کنید.', 'yktmvm'),
                'fullNameRequired'   => __('لطفاً نام و نام خانوادگی خود را وارد کنید.', 'yktmvm'),
                'phoneRequired'      => __('لطفاً شماره تلفن همراه معتبر ایران (۱۱ رقم با شروع ۰۹) وارد کنید.', 'yktmvm'),
                'nationalIdRequired' => __('لطفاً کد ملی ۱۰ رقمی خود را وارد کنید.', 'yktmvm'),
                'nationalIdNumeric'  => __('کد ملی فقط باید شامل ارقام باشد.', 'yktmvm'),
                'nationalIdLength'   => __('کد ملی باید دقیقاً ۱۰ رقم باشد.', 'yktmvm'),
                'nationalIdInvalid'  => __('کد ملی واردشده معتبر نیست. لطفاً مجدداً بررسی کنید.', 'yktmvm'),
                'cartUpdated'        => __('تعداد خودرو / خدمت با موفقیت به‌روزرسانی شد.', 'yktmvm'),
                'itemRemoved'        => __('آیتم از فهرست درخواست حذف شد.', 'yktmvm'),
            ],
        ]);

        // Conditional JS: Unified Request Checkout UI Controller
        if ($this->isRequestCheckoutContext()) {
            wp_enqueue_script(
                'yktmvm-request-checkout',
                YKTMVM_URI . '/assets/js/yktmvm-request-checkout.js',
                ['yktmvm-app'],
                YKTMVM_VERSION,
                ['in_footer' => true, 'strategy' => 'defer']
            );
        }

        // Conditional JS: Customer Account Profile UI Controller
        if ($this->isAccountContext()) {
            wp_enqueue_script(
                'yktmvm-account',
                YKTMVM_URI . '/assets/js/yktmvm-account.js',
                ['yktmvm-app'],
                YKTMVM_VERSION,
                ['in_footer' => true, 'strategy' => 'defer']
            );
        }
    }

    public function optimizeCoreOverhead(): void
    {
        if ((bool) $this->settings->get('performance.disable_emojis', true)) {
            remove_action('wp_head', 'print_emoji_detection_script', 7);
            remove_action('wp_print_styles', 'print_emoji_styles');
        }
    }

    /**
     * Preserve Gutenberg block styles strictly on editorial blog posts and standard content pages
     * (never on front page, WooCommerce storefront/cart/checkout/account, or custom app templates).
     */
    private function isEditorialGutenbergContext(): bool
    {
        if (is_singular('post')) {
            return true;
        }

        if (is_page() && ! is_front_page()) {
            if ($this->isRequestCheckoutContext() || $this->isAccountContext()) {
                return false;
            }
            if (is_page_template([
                'page-templates/template-request-checkout.php',
                'page-templates/template-account.php',
                'page-templates/template-services.php',
                'page-templates/template-about.php',
                'page-templates/template-contact.php',
            ])) {
                return false;
            }
            return true;
        }

        return false;
    }

    private function isRequestCheckoutContext(): bool
    {
        if (is_page_template('page-templates/template-request-checkout.php')) {
            return true;
        }
        if (function_exists('is_cart') && is_cart()) {
            return true;
        }
        if (function_exists('is_checkout') && is_checkout()) {
            return true;
        }
        global $post;
        if ($post instanceof \WP_Post && has_shortcode((string) $post->post_content, 'yktmvm_request_checkout')) {
            return true;
        }
        return false;
    }

    private function isFownixBrandArchiveContext(): bool
    {
        if (! function_exists('is_tax') || ! is_tax('product_brand', 'fownix')) {
            return false;
        }
        $queried = get_queried_object();
        return $queried instanceof \WP_Term
            && $queried->taxonomy === 'product_brand'
            && $queried->slug === 'fownix';
    }

    private function isCatalogContext(): bool
    {
        if (function_exists('is_shop') && is_shop()) {
            return true;
        }
        if (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
            return true;
        }
        return false;
    }

    private function isAccountContext(): bool
    {
        if (function_exists('is_account_page') && is_account_page()) {
            return true;
        }
        return is_page_template('page-templates/template-account.php');
    }

    /**
     * Resolve slider collection IDs whose CSS/JS should be enqueued during `wp_enqueue_scripts`
     * so `slider.css` prints in `<head>` rather than late in `wp_footer()`.
     *
     * Automatically includes `homepage` on the front page. Future templates or theme components
     * rendering a slider via `yktmvm_render_slider( 'my_slider' )` should declare their slider
     * ID before `wp_enqueue_scripts` (priority 25) via the `yktmvm_preload_slider_ids` filter:
     *
     *     add_filter( 'yktmvm_preload_slider_ids', static function ( array $ids ): array {
     *         if ( is_page_template( 'page-templates/template-services.php' ) ) {
     *             $ids[] = 'services';
     *         }
     *         return $ids;
     *     } );
     *
     * @return array<int, string>
     */
    private function getPreloadSliderIds(): array
    {
        $sliderIds = is_front_page() ? [SliderRepository::HOMEPAGE_ID] : [];

        /**
         * Filter slider collection IDs to preload assets for in `<head>`.
         *
         * @param array<int, string> $sliderIds Active slider IDs for the current request.
         */
        $filtered = apply_filters('yktmvm_preload_slider_ids', $sliderIds);
        if (! is_array($filtered)) {
            return $sliderIds;
        }

        $unique = [];
        foreach ($filtered as $rawId) {
            if (! is_scalar($rawId)) {
                continue;
            }
            $cleanId = SliderRepository::sanitizeSliderId((string) $rawId);
            if ($cleanId !== '') {
                $unique[$cleanId] = $cleanId;
            }
        }

        return array_values($unique);
    }
}
