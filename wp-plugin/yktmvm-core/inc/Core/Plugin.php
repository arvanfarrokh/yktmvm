<?php
/**
 * FOWNIX 501 Core — Central Plugin Kernel & Public Service Facade.
 *
 * Owns all theme-independent business logic, WooCommerce operational bridges,
 * AJAX/POST controllers, operational settings, and `[yktmvm_request_checkout]`.
 * Switching or deactivating the active WordPress theme NEVER breaks business rules,
 * order metadata, or request processing.
 *
 * @package YktmvmCore\Core
 */

declare(strict_types=1);

namespace YktmvmCore\Core;

use YktmvmCore\Admin\CarProductMetaBox;
use YktmvmCore\Admin\CoreAdminPage;
use YktmvmCore\Domain\Account\AccountEngine;
use YktmvmCore\Domain\Car\CarProductMeta;
use YktmvmCore\Domain\Car\InstallmentCalculatorEngine;
use YktmvmCore\Domain\Cart\CartEngine;
use YktmvmCore\Domain\Catalog\CatalogService;
use YktmvmCore\Domain\Request\RequestCheckoutEngine;
use YktmvmCore\Domain\Search\SearchEngine;
use YktmvmCore\Integration\AjaxController;
use YktmvmCore\Integration\CatalogQueryController;
use YktmvmCore\Integration\WooCommerceBusinessBridge;
use YktmvmCore\Settings\CoreSettingsRepository;
use YktmvmCore\Shortcodes\CarCalculatorShortcodes;
use YktmvmCore\Shortcodes\CarProductShortcodes;
use YktmvmCore\Shortcodes\RequestCheckoutShortcode;

if (! defined('ABSPATH')) {
    exit;
}

final class Plugin
{
    private static ?self $instance = null;
    private bool $booted = false;

    private CoreSettingsRepository $settings;
    private CartEngine $cartEngine;
    private RequestCheckoutEngine $requestEngine;
    private SearchEngine $searchEngine;
    private AccountEngine $accountEngine;
    private WooCommerceBusinessBridge $wcBridge;
    private CarProductMeta $carMeta;
    private InstallmentCalculatorEngine $calculatorEngine;
    private CatalogService $catalogService;

    private function __construct()
    {
        $this->settings         = new CoreSettingsRepository();
        $this->cartEngine       = new CartEngine();
        $this->requestEngine    = new RequestCheckoutEngine($this->cartEngine, $this->settings);
        $this->searchEngine     = new SearchEngine($this->settings);
        $this->accountEngine    = new AccountEngine($this->settings);
        $this->wcBridge         = new WooCommerceBusinessBridge($this->settings, $this->requestEngine);
        $this->carMeta          = new CarProductMeta();
        $this->calculatorEngine = new InstallmentCalculatorEngine($this->settings, $this->carMeta);
        $this->catalogService   = new CatalogService($this->carMeta);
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

        load_plugin_textdomain('yktmvm-core', false, dirname(plugin_basename(YKTMVM_CORE_FILE)) . '/languages');

        // Declare WooCommerce HPOS (custom_order_tables) compatibility at plugin level
        add_action('before_woocommerce_init', [$this, 'declareHposCompatibility']);

        // Register operational admin panel
        (new CoreAdminPage($this->settings))->register();

        // Register theme-independent WooCommerce business bridge & AJAX endpoints
        $this->wcBridge->register();
        (new CatalogQueryController($this->catalogService))->register();
        (new AjaxController(
            $this->searchEngine,
            $this->cartEngine,
            $this->requestEngine,
            $this->accountEngine
        ))->register();

        // Register [yktmvm_request_checkout] with theme override + self-contained fallback
        (new RequestCheckoutShortcode(
            $this->cartEngine,
            $this->requestEngine,
            $this->settings
        ))->register();

        // Register integrated Vehicle Metadata & Installment Calculator module
        (new CarProductMetaBox($this->carMeta))->register();
        (new CarProductShortcodes($this->carMeta))->register();
        (new CarCalculatorShortcodes($this->calculatorEngine))->register();

        add_action('admin_notices', [$this, 'maybeShowWooCommerceNotice']);

        do_action('yktmvm_core_booted', $this);
    }

    public function declareHposCompatibility(): void
    {
        if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'custom_order_tables',
                YKTMVM_CORE_FILE,
                true
            );
        }
    }

    public function maybeShowWooCommerceNotice(): void
    {
        if (class_exists('WooCommerce') || ! current_user_can('activate_plugins')) {
            return;
        }
        echo '<div class="notice notice-warning"><p>';
        esc_html_e(
            'افزونه «هسته اختصاصی نمایندگی فونیکس ۵۰۱ (yktmvm-core)» برای ثبت درخواست‌های خودرو، مدیریت سفارش‌ها، جستجوی محصولات و پنل مشتریان به افزونه WooCommerce نیاز دارد.',
            'yktmvm-core'
        );
        echo '</p></div>';
    }

    public function settings(): CoreSettingsRepository
    {
        return $this->settings;
    }

    public function cart(): CartEngine
    {
        return $this->cartEngine;
    }

    public function requestCheckout(): RequestCheckoutEngine
    {
        return $this->requestEngine;
    }

    public function search(): SearchEngine
    {
        return $this->searchEngine;
    }

    public function account(): AccountEngine
    {
        return $this->accountEngine;
    }

    public function wooCommerce(): WooCommerceBusinessBridge
    {
        return $this->wcBridge;
    }

    public function carMeta(): CarProductMeta
    {
        return $this->carMeta;
    }

    public function calculator(): InstallmentCalculatorEngine
    {
        return $this->calculatorEngine;
    }

    public function catalog(): CatalogService
    {
        return $this->catalogService;
    }
}
