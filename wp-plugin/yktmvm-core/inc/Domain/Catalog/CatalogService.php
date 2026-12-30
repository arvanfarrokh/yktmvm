<?php
/**
 * FOWNIX 501 Core — Vehicle Catalog Domain Service.
 *
 * Theme-independent catalog service providing:
 * - Authoritative `product_brand` term discovery and per-product brand resolution
 * - Canonical sales-type registry and strict filter input validation
 * - Registration-eligible vehicle lookup (`_yktmvm_car_registration_open = '1'`)
 * - Deterministic filter URL and pagination query-argument helpers
 *
 * Contains zero HTML markup and preserves full separation from the presentation layer.
 *
 * @package YktmvmCore\Domain\Catalog
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Catalog;

use YktmvmCore\Domain\Car\CarProductMeta;

if (! defined('ABSPATH')) {
    exit;
}

final class CatalogService
{
    public const BRAND_TAXONOMY        = 'product_brand';
    public const QUERY_VAR_BRAND       = 'brand';
    public const QUERY_VAR_SALES_TYPE  = 'sales_type';
    public const CUSTOM_ATTR_CACHE_KEY = 'yktmvm_core_discovered_custom_attrs';

    /** @var array<int, string> */
    private const DEFAULT_BRAND_ORDER = ['fownix', 'fownix-nev', 'mvm', 'xtrim'];

    public function __construct(private readonly CarProductMeta $carMeta)
    {
    }

    /**
     * Returns canonical brand display order slugs.
     *
     * @return array<int, string>
     */
    public function getBrandOrder(): array
    {
        /** @var mixed $filtered */
        $filtered = apply_filters('yktmvm_catalog_brand_order', self::DEFAULT_BRAND_ORDER);
        if (! is_array($filtered)) {
            return self::DEFAULT_BRAND_ORDER;
        }

        $order = [];
        foreach ($filtered as $slug) {
            if (! is_scalar($slug)) {
                continue;
            }
            $clean = sanitize_title((string) $slug);
            if ($clean !== '') {
                $order[] = $clean;
            }
        }

        return ! empty($order) ? array_values(array_unique($order)) : self::DEFAULT_BRAND_ORDER;
    }

    /**
     * Lists available WooCommerce `product_brand` terms in canonical dealership priority order.
     *
     * @return array<int, array{term_id: int, slug: string, name: string, count: int, url: string}>
     */
    public function getAvailableBrands(bool $hideEmpty = true): array
    {
        if (! taxonomy_exists(self::BRAND_TAXONOMY)) {
            return [];
        }

        $terms = get_terms([
            'taxonomy'   => self::BRAND_TAXONOMY,
            'hide_empty' => $hideEmpty,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);

        if (! is_array($terms) || is_wp_error($terms) || empty($terms)) {
            return [];
        }

        $brands = [];
        foreach ($terms as $term) {
            if (! ($term instanceof \WP_Term)) {
                continue;
            }
            $link = get_term_link($term);
            $brands[] = [
                'term_id' => (int) $term->term_id,
                'slug'    => (string) $term->slug,
                'name'    => (string) $term->name,
                'count'   => (int) $term->count,
                'url'     => is_string($link) ? $link : '',
            ];
        }

        $brandOrder = $this->getBrandOrder();
        usort($brands, static function (array $a, array $b) use ($brandOrder): int {
            $posA  = array_search($a['slug'], $brandOrder, true);
            $posB  = array_search($b['slug'], $brandOrder, true);
            $rankA = $posA === false ? 999 : (int) $posA;
            $rankB = $posB === false ? 999 : (int) $posB;

            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            return strcasecmp($a['name'], $b['name']);
        });

        return $brands;
    }

    /**
     * Returns canonical sales-type filter options from `CarProductMeta`.
     *
     * @return array<string, array{slug: string, label: string, tone: string}>
     */
    public function getAvailableSalesTypes(): array
    {
        return CarProductMeta::getAllowedSalesTypes();
    }

    /**
     * Validates a requested brand slug against existing `product_brand` taxonomy terms.
     * Returns canonical term slug or empty string if invalid/non-existent.
     */
    public function resolveBrandSlug(string $rawSlug): string
    {
        if (! taxonomy_exists(self::BRAND_TAXONOMY)) {
            return '';
        }

        $clean = sanitize_title(trim($rawSlug));
        if ($clean === '') {
            return '';
        }

        $term = get_term_by('slug', $clean, self::BRAND_TAXONOMY);
        if (! ($term instanceof \WP_Term)) {
            return '';
        }

        return (string) $term->slug;
    }

    /**
     * Validates a requested sales-type slug strictly against the canonical whitelist.
     * Returns canonical slug or empty string if invalid.
     */
    public function resolveSalesTypeSlug(string $rawSlug): string
    {
        $clean = sanitize_key(trim($rawSlug));
        if ($clean === '' || ! CarProductMeta::isValidSalesType($clean)) {
            return '';
        }

        return $clean;
    }

    /**
     * Extracts and validates active catalog filters from GET parameters (or an injected map).
     *
     * @param array<string, mixed>|null $source Optional input source; defaults to `$_GET`.
     * @return array{
     *   brand: string,
     *   sales_type: string,
     *   has_filters: bool,
     *   has_get_brand: bool,
     *   has_sales_type: bool
     * }
     */
    public function getActiveFiltersFromRequest(?array $source = null): array
    {
        $usingSuperglobal = ($source === null);
        $input            = $usingSuperglobal ? $_GET : $source;

        $rawBrand = '';
        if (isset($input[self::QUERY_VAR_BRAND]) && is_scalar($input[self::QUERY_VAR_BRAND])) {
            $rawBrand = (string) $input[self::QUERY_VAR_BRAND];
            if ($usingSuperglobal) {
                $rawBrand = (string) wp_unslash($rawBrand);
            }
        }

        $rawSalesType = '';
        if (isset($input[self::QUERY_VAR_SALES_TYPE]) && is_scalar($input[self::QUERY_VAR_SALES_TYPE])) {
            $rawSalesType = (string) $input[self::QUERY_VAR_SALES_TYPE];
            if ($usingSuperglobal) {
                $rawSalesType = (string) wp_unslash($rawSalesType);
            }
        }

        $getBrand  = $this->resolveBrandSlug($rawBrand);
        $salesType = $this->resolveSalesTypeSlug($rawSalesType);

        $effectiveBrand = $getBrand;
        if ($effectiveBrand === '' && $usingSuperglobal && function_exists('is_tax') && is_tax(self::BRAND_TAXONOMY)) {
            $queried = get_queried_object();
            if ($queried instanceof \WP_Term && $queried->taxonomy === self::BRAND_TAXONOMY) {
                $effectiveBrand = (string) $queried->slug;
            }
        }

        return [
            'brand'          => $effectiveBrand,
            'sales_type'     => $salesType,
            'has_filters'    => ($getBrand !== '' || $salesType !== ''),
            'has_get_brand'  => ($getBrand !== ''),
            'has_sales_type' => ($salesType !== ''),
        ];
    }

    /**
     * Returns validated query arguments to preserve across catalog pagination links.
     *
     * @param array<string, mixed>|null $source Optional input source; defaults to `$_GET`.
     * @return array<string, string>
     */
    public function getPaginationQueryArgs(?array $source = null): array
    {
        $usingSuperglobal = ($source === null);
        $input            = $usingSuperglobal ? $_GET : $source;
        $active           = $this->getActiveFiltersFromRequest($source);
        $args             = [];

        if ($active['has_get_brand'] && $active['brand'] !== '') {
            $args[self::QUERY_VAR_BRAND] = $active['brand'];
        }

        if ($active['has_sales_type'] && $active['sales_type'] !== '') {
            $args[self::QUERY_VAR_SALES_TYPE] = $active['sales_type'];
        }

        if (isset($input['orderby']) && is_scalar($input['orderby'])) {
            $rawOrderby = (string) $input['orderby'];
            if ($usingSuperglobal) {
                $rawOrderby = (string) wp_unslash($rawOrderby);
            }
            $orderby = sanitize_key($rawOrderby);
            if ($orderby !== '') {
                $args['orderby'] = $orderby;
            }
        }

        return $args;
    }

    /**
     * Builds a clean, crawlable catalog filter URL while resetting pagination and omitting empty/invalid params.
     *
     * @param array{brand?: string, sales_type?: string} $filters
     * @param array<int, string>                         $preserveParams Whitelisted extra params (e.g. `orderby`).
     * @param array<string, mixed>|null                  $currentSource  Optional current query map; defaults to `$_GET`.
     */
    public function buildFilterUrl(
        string $baseUrl,
        array $filters = [],
        array $preserveParams = ['orderby'],
        ?array $currentSource = null
    ): string {
        $usingSuperglobal = ($currentSource === null);
        $input            = $usingSuperglobal ? $_GET : $currentSource;

        $cleanBase = remove_query_arg(
            [self::QUERY_VAR_BRAND, self::QUERY_VAR_SALES_TYPE, 'paged', 'product-page'],
            $baseUrl
        );

        $queryArgs = [];

        if (isset($filters['brand']) && is_string($filters['brand']) && $filters['brand'] !== '') {
            $resolvedBrand = $this->resolveBrandSlug($filters['brand']);
            if ($resolvedBrand !== '') {
                $queryArgs[self::QUERY_VAR_BRAND] = $resolvedBrand;
            }
        }

        if (isset($filters['sales_type']) && is_string($filters['sales_type']) && $filters['sales_type'] !== '') {
            $resolvedSales = $this->resolveSalesTypeSlug($filters['sales_type']);
            if ($resolvedSales !== '') {
                $queryArgs[self::QUERY_VAR_SALES_TYPE] = $resolvedSales;
            }
        }

        foreach ($preserveParams as $param) {
            $paramKey = sanitize_key($param);
            if ($paramKey === '' || in_array($paramKey, [self::QUERY_VAR_BRAND, self::QUERY_VAR_SALES_TYPE, 'paged', 'product-page'], true)) {
                continue;
            }
            if (isset($input[$paramKey]) && is_scalar($input[$paramKey])) {
                $val = (string) $input[$paramKey];
                if ($usingSuperglobal) {
                    $val = (string) wp_unslash($val);
                }
                $cleanVal = sanitize_key($val);
                if ($cleanVal !== '') {
                    $queryArgs[$paramKey] = $cleanVal;
                }
            }
        }

        if (empty($queryArgs)) {
            return $cleanBase;
        }

        return add_query_arg($queryArgs, $cleanBase);
    }

    /**
     * Queries published, catalog-visible WooCommerce products explicitly marked as registration-open
     * (`_yktmvm_car_registration_open = '1'`).
     *
     * @return array<int, int>
     */
    public function getFeaturedRegistrationProductIds(int $limit = 12, string $brandSlug = ''): array
    {
        $clampedLimit = max(1, min(50, $limit));
        $taxQuery     = [];

        if (taxonomy_exists('product_visibility')) {
            $taxQuery[] = [
                'taxonomy' => 'product_visibility',
                'field'    => 'name',
                'terms'    => ['exclude-from-catalog'],
                'operator' => 'NOT IN',
            ];
        }

        $resolvedBrand = $brandSlug !== '' ? $this->resolveBrandSlug($brandSlug) : '';
        if ($resolvedBrand !== '') {
            $taxQuery[] = [
                'taxonomy' => self::BRAND_TAXONOMY,
                'field'    => 'slug',
                'terms'    => [$resolvedBrand],
            ];
        }

        $args = [
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => $clampedLimit,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'orderby'                => [
                'menu_order' => 'ASC',
                'date'       => 'DESC',
            ],
            'meta_query'             => [
                [
                    'key'     => CarProductMeta::META_REGISTRATION_OPEN,
                    'value'   => '1',
                    'compare' => '=',
                ],
            ],
        ];

        if (! empty($taxQuery)) {
            if (count($taxQuery) > 1) {
                $taxQuery['relation'] = 'AND';
            }
            $args['tax_query'] = $taxQuery;
        }

        $query = new \WP_Query($args);
        if (! is_array($query->posts) || empty($query->posts)) {
            return [];
        }

        return array_values(array_map('intval', $query->posts));
    }

    /**
     * Returns the authoritative `product_brand` term for a given vehicle product,
     * leveraging WordPress's primed post-term cache.
     *
     * @return array{term_id: int, slug: string, name: string, url: string}|null
     */
    public function getProductBrand(int $productId): ?array
    {
        if ($productId <= 0 || ! taxonomy_exists(self::BRAND_TAXONOMY)) {
            return null;
        }

        $terms = get_the_terms($productId, self::BRAND_TAXONOMY);
        if (! is_array($terms) || is_wp_error($terms) || empty($terms)) {
            return null;
        }

        $validTerms = array_values(array_filter(
            $terms,
            static fn (mixed $t): bool => $t instanceof \WP_Term
        ));
        if (empty($validTerms)) {
            return null;
        }

        if (count($validTerms) > 1) {
            $brandOrder = $this->getBrandOrder();
            usort($validTerms, static function (\WP_Term $a, \WP_Term $b) use ($brandOrder): int {
                $posA  = array_search($a->slug, $brandOrder, true);
                $posB  = array_search($b->slug, $brandOrder, true);
                $rankA = $posA === false ? 999 : (int) $posA;
                $rankB = $posB === false ? 999 : (int) $posB;

                if ($rankA !== $rankB) {
                    return $rankA <=> $rankB;
                }

                return strcasecmp($a->name, $b->name);
            });
        }

        $primary = $validTerms[0];
        $link    = get_term_link($primary);

        return [
            'term_id' => (int) $primary->term_id,
            'slug'    => (string) $primary->slug,
            'name'    => (string) $primary->name,
            'url'     => is_string($link) ? $link : '',
        ];
    }

    /**
     * Returns canonical vehicle offering availability options from `CarProductMeta`.
     *
     * @return array<string, array{slug: string, label: string}>
     */
    public function getAvailableAvailabilityStatuses(): array
    {
        return CarProductMeta::getAllowedAvailabilityStatuses();
    }

    /**
     * Returns canonical independent price-status options from `CarProductMeta`.
     *
     * @return array<string, array{slug: string, label: string}>
     */
    public function getAvailablePriceStatuses(): array
    {
        return CarProductMeta::getAllowedPriceStatuses();
    }

    /**
     * Builds a deterministic canonical key for a custom (non-taxonomy) WooCommerce product attribute.
     */
    public static function buildCustomAttributeKey(string $rawName): string
    {
        $slug = sanitize_title(trim($rawName));
        if ($slug === '') {
            return '';
        }

        return 'custom:' . $slug;
    }

    /**
     * Dynamically discovers registered WooCommerce global product attribute taxonomies (`pa_*`).
     * Never hardcodes attribute slugs.
     *
     * @return array<int, array{key: string, slug: string, label: string, source: string}>
     */
    public function getRegisteredGlobalAttributes(): array
    {
        if (! function_exists('wc_get_attribute_taxonomies')) {
            return [];
        }

        $taxonomies = wc_get_attribute_taxonomies();
        if (! is_array($taxonomies) || empty($taxonomies)) {
            return [];
        }

        $out  = [];
        $seen = [];

        foreach ($taxonomies as $tax) {
            if (! is_object($tax) || empty($tax->attribute_name)) {
                continue;
            }

            $rawSlug = sanitize_title((string) $tax->attribute_name);
            if ($rawSlug === '') {
                continue;
            }

            $key = function_exists('wc_attribute_taxonomy_name')
                ? (string) wc_attribute_taxonomy_name($rawSlug)
                : ('pa_' . $rawSlug);

            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $label = isset($tax->attribute_label) && trim((string) $tax->attribute_label) !== ''
                ? trim((string) $tax->attribute_label)
                : $rawSlug;

            $seen[$key] = true;
            $out[]      = [
                'key'    => $key,
                'slug'   => $rawSlug,
                'label'  => $label,
                'source' => 'global',
            ];
        }

        return $out;
    }

    /**
     * Dynamically discovers custom per-product WooCommerce attributes across published products
     * using native WooCommerce CRUD APIs (no direct SQL, no raw `_product_attributes` unserialization).
     *
     * Intended for administrative configuration screens; bounded and transient-cached.
     *
     * @return array<int, array{key: string, slug: string, label: string, source: string}>
     */
    public function getDiscoveredCustomAttributes(int $productScanLimit = 100): array
    {
        if (! function_exists('wc_get_products')) {
            return [];
        }

        $cached = get_transient(self::CUSTOM_ATTR_CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        $limit    = max(1, min(250, $productScanLimit));
        $products = wc_get_products([
            'status' => 'publish',
            'limit'  => $limit,
            'return' => 'objects',
        ]);

        if (! is_array($products) || empty($products)) {
            set_transient(self::CUSTOM_ATTR_CACHE_KEY, [], 300);
            return [];
        }

        $discovered = [];
        foreach ($products as $product) {
            if (! ($product instanceof \WC_Product)) {
                continue;
            }

            $attributes = $product->get_attributes();
            if (! is_array($attributes) || empty($attributes)) {
                continue;
            }

            foreach ($attributes as $attribute) {
                if (! ($attribute instanceof \WC_Product_Attribute) || $attribute->is_taxonomy()) {
                    continue;
                }

                $rawName = trim((string) $attribute->get_name());
                if ($rawName === '') {
                    continue;
                }

                $key = self::buildCustomAttributeKey($rawName);
                if ($key === '' || isset($discovered[$key])) {
                    continue;
                }

                $slug  = substr($key, strlen('custom:'));
                $label = function_exists('wc_attribute_label')
                    ? trim((string) wc_attribute_label($rawName, $product))
                    : $rawName;

                if ($label === '') {
                    $label = $rawName;
                }

                $discovered[$key] = [
                    'key'    => $key,
                    'slug'   => $slug,
                    'label'  => $label,
                    'source' => 'custom',
                ];
            }
        }

        $result = array_values($discovered);
        set_transient(self::CUSTOM_ATTR_CACHE_KEY, $result, 300);

        return $result;
    }

    /**
     * Returns a deduplicated list of available WooCommerce product attributes (global `pa_*`
     * taxonomies and optionally discovered custom per-product attributes) for theme configuration.
     *
     * @return array<int, array{key: string, slug: string, label: string, source: string}>
     */
    public function getAvailableSpecificationAttributes(bool $includeDiscoveredCustom = true): array
    {
        $combined = [];
        $seen     = [];

        foreach ($this->getRegisteredGlobalAttributes() as $attr) {
            $seen[$attr['key']] = true;
            $combined[]         = $attr;
        }

        if ($includeDiscoveredCustom) {
            foreach ($this->getDiscoveredCustomAttributes() as $attr) {
                if (isset($seen[$attr['key']])) {
                    continue;
                }
                $seen[$attr['key']] = true;
                $combined[]         = $attr;
            }
        }

        return $combined;
    }

    /**
     * Extracts normalized, presentation-independent native WooCommerce product specifications
     * supporting both global (`pa_*`) taxonomy attributes and custom per-product attributes.
     *
     * Uses WooCommerce native CRUD/attribute APIs exclusively (zero direct SQL, zero manual
     * `_product_attributes` deserialization). Never decides frontend visibility, ordering, or markup.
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
        $product = null;
        if ($productOrId instanceof \WC_Product) {
            $product = $productOrId;
        } elseif ($productOrId > 0 && function_exists('wc_get_product')) {
            $resolved = wc_get_product($productOrId);
            if ($resolved instanceof \WC_Product) {
                $product = $resolved;
            }
        }

        if (! ($product instanceof \WC_Product)) {
            return [];
        }

        $productId  = (int) $product->get_id();
        $attributes = $product->get_attributes();
        if (! is_array($attributes) || empty($attributes)) {
            return [];
        }

        $normalized = [];
        $seenKeys   = [];

        foreach ($attributes as $attribute) {
            if (! ($attribute instanceof \WC_Product_Attribute)) {
                continue;
            }

            $rawName = trim((string) $attribute->get_name());
            if ($rawName === '') {
                continue;
            }

            $isTaxonomy = (bool) $attribute->is_taxonomy();
            $values     = [];

            if ($isTaxonomy) {
                $key  = $rawName;
                $slug = str_starts_with($rawName, 'pa_') ? substr($rawName, 3) : $rawName;

                if (function_exists('wc_get_product_terms')) {
                    $terms = wc_get_product_terms($productId, $rawName, ['fields' => 'names']);
                    if (is_array($terms)) {
                        $values = $terms;
                    }
                }
            } else {
                $key  = self::buildCustomAttributeKey($rawName);
                $slug = $key !== '' ? substr($key, strlen('custom:')) : '';
                $opts = $attribute->get_options();
                if (is_array($opts)) {
                    $values = $opts;
                }
            }

            if ($key === '' || isset($seenKeys[$key])) {
                continue;
            }

            $cleanValues = [];
            foreach ($values as $entry) {
                if (! is_scalar($entry)) {
                    continue;
                }
                $text = trim(wp_strip_all_tags((string) $entry));
                if ($text !== '') {
                    $cleanValues[] = $text;
                }
            }
            $cleanValues = array_values(array_unique($cleanValues));

            if (empty($cleanValues)) {
                continue;
            }

            $label = function_exists('wc_attribute_label')
                ? trim((string) wc_attribute_label($rawName, $product))
                : $rawName;
            if ($label === '') {
                $label = $rawName;
            }

            $seenKeys[$key] = true;
            $normalized[]   = [
                'key'           => $key,
                'slug'          => $slug,
                'label'         => $label,
                'values'        => $cleanValues,
                'display_value' => implode('، ', $cleanValues),
                'source'        => $isTaxonomy ? 'global' : 'custom',
                'is_taxonomy'   => $isTaxonomy,
                'is_visible'    => (bool) $attribute->get_visible(),
                'position'      => (int) $attribute->get_position(),
            ];
        }

        usort($normalized, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        return $normalized;
    }

    /**
     * Builds the stable, presentation-independent read-only catalog DTO for a single vehicle product.
     *
     * Preserves all pre-existing keys (`brand`, `sales_types`, `sales_type_slugs`,
     * `registration_open`, `other_name`) for full backward compatibility while additively exposing
     * availability status, independent price status & integrity diagnostics, Market Price, and
     * normalized native WooCommerce product specifications.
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
        if ($product === null && $productId > 0 && function_exists('wc_get_product')) {
            $resolved = wc_get_product($productId);
            if ($resolved instanceof \WC_Product) {
                $product = $resolved;
            }
        }

        $availability = $this->carMeta->getAvailabilityStatusDetail($productId);
        $priceEval    = $this->carMeta->evaluateNativePriceIntegrity($productId, $product);
        $marketPrice  = $this->carMeta->getMarketPrice($productId);

        return [
            'product_id'              => $productId,
            'brand'                   => $this->getProductBrand($productId),
            'sales_types'             => $this->carMeta->getSalesTypeDetails($productId),
            'sales_type_slugs'        => $this->carMeta->getSalesTypes($productId),
            'registration_open'       => $this->carMeta->isRegistrationOpen($productId),
            'other_name'              => $this->carMeta->getOtherName($productId),
            'availability_status'     => $availability['slug'],
            'availability_label'      => $availability['label'],
            'price_status'            => $priceEval['status'],
            'price_status_label'      => $priceEval['status_label'],
            'native_price'            => $priceEval['native_price'],
            'price_is_displayable'    => $priceEval['is_displayable'],
            'price_integrity_error'   => $priceEval['has_integrity_error'],
            'price_integrity_code'    => $priceEval['integrity_error_code'],
            'price_integrity_message' => $priceEval['integrity_error_message'],
            'market_price'            => $marketPrice,
            'has_market_price'        => ($marketPrice !== '' && (float) $marketPrice > 0.0),
            'specifications'          => $product instanceof \WC_Product
                ? $this->getProductSpecifications($product)
                : $this->getProductSpecifications($productId),
        ];
    }
}
