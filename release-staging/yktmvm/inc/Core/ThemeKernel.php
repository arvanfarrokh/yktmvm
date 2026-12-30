<?php
/**
 * FOWNIX 501 — Presentation ThemeKernel.
 *
 * Boots ONLY theme-owned presentation responsibilities:
 *   - ThemeSetup (WordPress capabilities, menus, image sizes, selective Gutenberg support)
 *   - AssetManager (conditional CSS/JS & selective Gutenberg block CSS)
 *   - AdminPage (visual/design-system theme settings)
 *   - TokenCssGenerator (live CSS custom properties)
 *   - SeoCompatibility (non-conflicting AutoDealer JSON-LD & Open Graph)
 *   - CoreAdapter (thin graceful-degradation bridge to `yktmvm-core` companion plugin)
 *
 * All theme-independent business logic (cart/request processing, validation, Persian search,
 * WooCommerce operational hooks, AJAX endpoints, `[yktmvm_request_checkout]`) lives in `yktmvm-core`.
 *
 * @package Yktmvm\Core
 */

declare(strict_types=1);

namespace Yktmvm\Core;

use Yktmvm\Admin\AdminPage;
use Yktmvm\Admin\SettingsRepository;
use Yktmvm\Admin\SliderAdminPage;
use Yktmvm\Admin\TokenCssGenerator;
use Yktmvm\Integration\CoreAdapter;
use Yktmvm\Integration\SeoCompatibility;
use Yktmvm\Presentation\Slider\SliderRenderer;
use Yktmvm\Presentation\Slider\SliderRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class ThemeKernel
{
    private static ?self $instance = null;
    private bool $booted = false;

    private SettingsRepository $settings;
    private CoreAdapter $coreAdapter;
    private SliderRepository $sliderRepository;
    private SliderRenderer $sliderRenderer;

    private function __construct()
    {
        $this->settings         = new SettingsRepository();
        $this->coreAdapter      = new CoreAdapter($this->settings);
        $this->sliderRepository = new SliderRepository();
        $this->sliderRenderer   = new SliderRenderer($this->sliderRepository);
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        // Core WordPress Theme Setup & Conditional Presentation Assets
        (new ThemeSetup($this->settings))->register();
        (new AssetManager($this->settings, $this->coreAdapter, $this->sliderRepository))->register();

        // Theme Visual Administration, Homepage Slider Admin & Dynamic CSS Design Tokens
        (new AdminPage($this->settings, $this->coreAdapter))->register();
        (new SliderAdminPage($this->sliderRepository, $this->coreAdapter))->register();
        (new TokenCssGenerator($this->settings))->register();

        // Non-Conflicting SEO & Structured Data Presentation
        (new SeoCompatibility($this->settings, $this->coreAdapter))->register();

        // Helpful admin notices if companion plugin or WooCommerce is inactive
        add_action('admin_notices', [$this, 'maybeShowDependencyNotices']);
    }

    public function settings(): SettingsRepository
    {
        return $this->settings;
    }

    public function core(): CoreAdapter
    {
        return $this->coreAdapter;
    }

    public function sliders(): SliderRepository
    {
        return $this->sliderRepository;
    }

    public function sliderRenderer(): SliderRenderer
    {
        return $this->sliderRenderer;
    }

    public function maybeShowDependencyNotices(): void
    {
        if (! current_user_can('activate_plugins')) {
            return;
        }

        if (! $this->coreAdapter->isCoreActive()) {
            echo '<div class="notice notice-warning"><p>';
            esc_html_e(
                'قالب اختصاصی نمایندگی فونیکس ۵۰۱ برای فعال‌سازی موتور درخواست یکپارچه، جستجوی اختصاصی فارسی، پنل کاربری و تنظیمات عملیاتی به افزونه همراه «هسته اختصاصی نمایندگی فونیکس ۵۰۱ (yktmvm-core)» نیاز دارد. لطفاً افزونه yktmvm-core را نصب و فعال کنید.',
                'yktmvm'
            );
            echo '</p></div>';
        }

        if (! class_exists('WooCommerce')) {
            echo '<div class="notice notice-warning"><p>';
            esc_html_e(
                'قالب اختصاصی نمایندگی فونیکس ۵۰۱ برای نمایش کاتالوگ خودروها، فرم درخواست یکپارچه و حساب کاربری به افزونه WooCommerce نیاز دارد.',
                'yktmvm'
            );
            echo '</p></div>';
        }
    }
}
