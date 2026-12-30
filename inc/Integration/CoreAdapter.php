<?php
/**
 * FOWNIX 501 Theme — Graceful-Degradation Adapter to `yktmvm-core` Companion Plugin.
 *
 * Enforces clean separation between the Theme Presentation Layer (`Yktmvm\`) and the
 * Business Logic Plugin (`YktmvmCore\`). Templates and presentation components interact
 * with operational services strictly through this adapter so deactivating `yktmvm-core`
 * never causes fatal errors.
 *
 * @package Yktmvm\Integration
 */

declare(strict_types=1);

namespace Yktmvm\Integration;

use Yktmvm\Admin\SettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class CoreAdapter
{
    public function __construct(private readonly SettingsRepository $themeSettings)
    {
    }

    public function isCoreActive(): bool
    {
        return function_exists('yktmvm_core') && class_exists('\YktmvmCore\Core\Plugin');
    }

    /**
     * Read an operational setting owned by `yktmvm-core`, falling back gracefully if inactive.
     */
    public function coreSetting(string $path, mixed $default = null): mixed
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->settings()->get($path, $default);
        }

        // Graceful fallback: inspect legacy option if a site upgraded without activating yktmvm-core yet
        $raw = get_option(SettingsRepository::OPTION_KEY, []);
        if (is_array($raw)) {
            $cursor = $raw;
            $found  = true;
            foreach (explode('.', $path) as $seg) {
                if (is_array($cursor) && array_key_exists($seg, $cursor)) {
                    $cursor = $cursor[$seg];
                } else {
                    $found = false;
                    break;
                }
            }
            if ($found) {
                return $cursor;
            }
        }

        return $default;
    }

    public function getCartItemCount(): int
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->cart()->getItemCount();
        }
        if (function_exists('WC') && WC()->cart) {
            return (int) WC()->cart->get_cart_contents_count();
        }
        return 0;
    }

    /**
     * @param array<string, mixed> $params
     * @return array{
     *   query: string,
     *   normalized_query: string,
     *   category: string,
     *   sort: string,
     *   page: int,
     *   per_page: int,
     *   total: int,
     *   total_pages: int,
     *   items: array<int, array<string, mixed>>,
     *   categories: array<int, array{slug: string, name: string, count: int}>
     * }
     */
    public function searchProducts(array $params): array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->search()->search($params);
        }

        return [
            'query'            => isset($params['query']) ? sanitize_text_field((string) $params['query']) : '',
            'normalized_query' => '',
            'category'         => isset($params['category']) ? sanitize_title((string) $params['category']) : '',
            'sort'             => 'relevance',
            'page'             => 1,
            'per_page'         => 12,
            'total'            => 0,
            'total_pages'      => 0,
            'items'            => [],
            'categories'       => [],
        ];
    }

    /**
     * @return array<int, array{slug: string, name: string, count: int}>
     */
    public function getAvailableCategories(): array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->search()->getAvailableCategories();
        }
        return [];
    }

    /**
     * Read-only catalog presentation DTO for a single vehicle product.
     * Strictly delegates to `yktmvm-core` `CatalogService::getProductCatalogData()`.
     *
     * @return array{
     *   product_id: int,
     *   brand: array{term_id: int, slug: string, name: string, url: string}|null,
     *   sales_types: array<int, array{slug: string, label: string, tone: string}>,
     *   sales_type_slugs: array<int, string>,
     *   registration_open: bool,
     *   other_name: string,
     *   availability_status: string,
     *   availability_label: string,
     *   price_status: string,
     *   price_status_label: string,
     *   native_price: ?string,
     *   price_is_displayable: bool,
     *   price_integrity_error: bool,
     *   price_integrity_code: string,
     *   price_integrity_message: string,
     *   market_price: string,
     *   has_market_price: bool,
     *   specifications: array<int, array{
     *     key: string,
     *     slug: string,
     *     label: string,
     *     values: array<int, string>,
     *     display_value: string,
     *     source: string,
     *     is_taxonomy: bool,
     *     is_visible: bool,
     *     position: int
     *   }>
     * }
     */
    public function getProductCatalogData(int $productId, ?\WC_Product $product = null): array
    {
        if ($productId > 0 && $this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            $catalog = yktmvm_core()->catalog();
            if (is_object($catalog) && method_exists($catalog, 'getProductCatalogData')) {
                return $catalog->getProductCatalogData($productId, $product);
            }
        }

        return [
            'product_id'              => $productId,
            'brand'                   => null,
            'sales_types'             => [],
            'sales_type_slugs'        => [],
            'registration_open'       => false,
            'other_name'              => '',
            'availability_status'     => 'unknown',
            'availability_label'      => __('وضعیت عرضه نامشخص', 'yktmvm'),
            'price_status'            => 'not_updated',
            'price_status_label'      => __('قیمت به‌روزرسانی نشده', 'yktmvm'),
            'native_price'            => null,
            'price_is_displayable'    => false,
            'price_integrity_error'   => false,
            'price_integrity_code'    => '',
            'price_integrity_message' => '',
            'market_price'            => '',
            'has_market_price'        => false,
            'specifications'          => [],
        ];
    }

    /**
     * Read-only normalized WooCommerce product specifications delegated to `yktmvm-core`.
     *
     * @param int|\WC_Product $productOrId
     * @return array<int, array{
     *   key: string,
     *   slug: string,
     *   label: string,
     *   values: array<int, string>,
     *   display_value: string,
     *   source: string,
     *   is_taxonomy: bool,
     *   is_visible: bool,
     *   position: int
     * }>
     */
    public function getProductSpecifications(int|\WC_Product $productOrId): array
    {
        if ($this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            $catalog = yktmvm_core()->catalog();
            if (is_object($catalog) && method_exists($catalog, 'getProductSpecifications')) {
                return $catalog->getProductSpecifications($productOrId);
            }
        }

        return [];
    }

    /**
     * Read-only list of available WooCommerce product attributes (global `pa_*` + discovered custom)
     * delegated to `yktmvm-core` for Theme Settings configuration.
     *
     * @return array<int, array{key: string, slug: string, label: string, source: string}>
     */
    public function getAvailableSpecificationAttributes(bool $includeDiscoveredCustom = true): array
    {
        if ($this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            $catalog = yktmvm_core()->catalog();
            if (is_object($catalog) && method_exists($catalog, 'getAvailableSpecificationAttributes')) {
                return $catalog->getAvailableSpecificationAttributes($includeDiscoveredCustom);
            }
        }

        return [];
    }

    /**
     * Read-only canonical vehicle offering availability options from `yktmvm-core`.
     *
     * @return array<string, array{slug: string, label: string}>
     */
    public function getAvailableAvailabilityStatuses(): array
    {
        if ($this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            $catalog = yktmvm_core()->catalog();
            if (is_object($catalog) && method_exists($catalog, 'getAvailableAvailabilityStatuses')) {
                return $catalog->getAvailableAvailabilityStatuses();
            }
        }

        return [];
    }

    /**
     * Read-only canonical independent price-status options from `yktmvm-core`.
     *
     * @return array<string, array{slug: string, label: string}>
     */
    public function getAvailablePriceStatuses(): array
    {
        if ($this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            $catalog = yktmvm_core()->catalog();
            if (is_object($catalog) && method_exists($catalog, 'getAvailablePriceStatuses')) {
                return $catalog->getAvailablePriceStatuses();
            }
        }

        return [];
    }

    /**
     * Returns the validated permalink of the configured Sales Conditions page, or empty string
     * if unconfigured, deleted, or unpublished. Never falls back to `/cars/` or request page.
     */
    public function getSalesConditionsPageUrl(): string
    {
        return $this->themeSettings->getSalesConditionsPageUrl();
    }

    /**
     * Read-only list of available WooCommerce `product_brand` terms in canonical dealership order.
     *
     * @return array<int, array{term_id: int, slug: string, name: string, count: int, url: string}>
     */
    public function getAvailableBrands(bool $hideEmpty = true): array
    {
        if ($this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            return yktmvm_core()->catalog()->getAvailableBrands($hideEmpty);
        }

        return [];
    }

    /**
     * Read-only canonical sales-type filter options from `yktmvm-core`.
     *
     * @return array<string, array{slug: string, label: string, tone: string}>
     */
    public function getAvailableSalesTypes(): array
    {
        if ($this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            return yktmvm_core()->catalog()->getAvailableSalesTypes();
        }

        return [];
    }

    /**
     * Read-only validated active catalog filters from the current request.
     *
     * @return array{
     *   brand: string,
     *   sales_type: string,
     *   has_filters: bool,
     *   has_get_brand: bool,
     *   has_sales_type: bool
     * }
     */
    public function getActiveCatalogFilters(): array
    {
        if ($this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            return yktmvm_core()->catalog()->getActiveFiltersFromRequest();
        }

        return [
            'brand'          => '',
            'sales_type'     => '',
            'has_filters'    => false,
            'has_get_brand'  => false,
            'has_sales_type' => false,
        ];
    }

    /**
     * Builds a deterministic, crawlable catalog filter URL via `yktmvm-core` `CatalogService`.
     *
     * @param array{brand?: string, sales_type?: string} $filters
     * @param array<int, string>                         $preserveParams
     */
    public function buildCatalogFilterUrl(
        string $baseUrl,
        array $filters = [],
        array $preserveParams = ['orderby']
    ): string {
        if ($this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            return yktmvm_core()->catalog()->buildFilterUrl($baseUrl, $filters, $preserveParams);
        }

        return $baseUrl;
    }

    /**
     * Returns validated catalog query arguments to preserve across pagination links.
     *
     * @return array<string, string>
     */
    public function getCatalogPaginationQueryArgs(): array
    {
        if ($this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            return yktmvm_core()->catalog()->getPaginationQueryArgs();
        }

        return [];
    }

    /**
     * Returns published, catalog-visible product IDs marked registration-open in `yktmvm-core`.
     *
     * @return array<int, int>
     */
    public function getFeaturedRegistrationProductIds(int $limit = 12, string $brandSlug = ''): array
    {
        if ($this->isCoreActive() && method_exists(yktmvm_core(), 'catalog')) {
            return yktmvm_core()->catalog()->getFeaturedRegistrationProductIds($limit, $brandSlug);
        }

        return [];
    }

    /**
     * @return array<int, array{endpoint: string, label: string, url: string, is_active: bool}>
     */
    public function getAccountNavItems(): array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->account()->getNavigationItems();
        }
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAccountDashboardData(int $userId): array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->account()->getDashboardData($userId);
        }
        return ['authenticated' => false];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCustomerOrders(int $userId, int $limit = 20): array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->account()->getCustomerOrders($userId, $limit);
        }
        return [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCustomerOrderDetail(int $userId, int $orderId): ?array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->account()->getCustomerOrderDetail($userId, $orderId);
        }
        return null;
    }

    public function getRequestPageUrl(): string
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->wooCommerce()->getRequestPageUrl();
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
        return home_url('/request/');
    }

    public function getShopUrl(): string
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->wooCommerce()->getShopUrl();
        }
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
        if ($this->isCoreActive()) {
            return yktmvm_core()->wooCommerce()->getAccountUrl();
        }
        if (function_exists('wc_get_page_permalink')) {
            $url = (string) wc_get_page_permalink('myaccount');
            if ($url !== '') {
                return $url;
            }
        }
        return home_url('/my-account/');
    }

    /**
     * Resolve a theme-owned marketing/corporate page URL by saved page ID or assigned page template.
     */
    public function resolveThemePageUrl(string $settingPath, string $templateFile, string $fallbackPath): string
    {
        $pageId = (int) $this->themeSettings->get($settingPath, 0);
        if ($pageId > 0 && get_post_status($pageId) === 'publish') {
            $link = get_permalink($pageId);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }

        $matched = get_pages([
            'meta_key'   => '_wp_page_template',
            'meta_value' => $templateFile,
            'number'     => 1,
        ]);
        if (is_array($matched) && ! empty($matched) && $matched[0] instanceof \WP_Post) {
            $link = get_permalink($matched[0]->ID);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }

        return home_url($fallbackPath);
    }

    public function getRequestNonceAction(): string
    {
        if (class_exists('\YktmvmCore\Domain\Request\RequestCheckoutEngine')) {
            return \YktmvmCore\Domain\Request\RequestCheckoutEngine::NONCE_ACTION;
        }
        return 'yktmvm_submit_request';
    }

    public function getActionLabel(): string
    {
        $label = trim((string) $this->coreSetting('request.action_label', 'درخواست'));
        return $label !== '' ? $label : 'درخواست';
    }

    public static function sanitizeSafeUrl(string $rawUrl): string
    {
        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            return '';
        }
        $clean  = esc_url_raw($trimmed, ['http', 'https']);
        $scheme = wp_parse_url($clean, PHP_URL_SCHEME);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return '';
        }
        return $clean;
    }
}
