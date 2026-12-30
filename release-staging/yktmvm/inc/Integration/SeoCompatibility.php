<?php
/**
 * FOWNIX 501 Theme — Non-Conflicting SEO, Faceted Catalog Hygiene & Structured Data Compatibility.
 *
 * Architectural responsibilities:
 * - Single-owner compatibility with Rank Math, Yoast SEO, SEOPress, and All in One SEO
 *   (including granular module-level Schema ownership checks where exposed).
 * - Faceted & sorted WooCommerce catalog protection (`brand`, `sales_type`, `orderby`):
 *   - Clean Shop (`/cars/`), clean pagination (`/cars/page/2/`), clean `product_brand`, and clean
 *     `product_cat` archives remain indexable with self-referencing canonical URLs.
 *   - Filtered and sorted catalog URLs (page 1 or paginated) receive `noindex, follow` and a
 *     clean base-archive `rel="canonical"` both natively (plugin-free) and via verified SEO-plugin hooks.
 * - Transactional/search/404 isolation when no SEO plugin manages robots/metadata.
 * - Zero-fabrication, XSS-hardened fallback JSON-LD (`AutoDealer` on front page; `CollectionPage` +
 *   `BreadcrumbList` on clean indexable catalog archives matching the visible breadcrumb trail) strictly
 *   when no SEO plugin owns Schema. Never emits archive `Product` or fabricated `Offer` schema.
 *
 * @package Yktmvm\Integration
 */

declare(strict_types=1);

namespace Yktmvm\Integration;

use Yktmvm\Admin\SettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class SeoCompatibility
{
    private const JSON_LD_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly CoreAdapter $core
    ) {
    }

    public function register(): void
    {
        // Always register faceted/sorted catalog SEO protection across native WP & supported SEO plugins.
        // Native callbacks check `hasExternalSeoMetadataOwner()` at runtime so lazily-initialized plugins
        // still take single ownership cleanly without duplicate tags.
        add_filter('wp_robots', [$this, 'filterNativeRobots'], 20);
        add_action('wp_head', [$this, 'outputCatalogArchiveCanonical'], 5);
        $this->registerExternalSeoPluginCatalogHooks();

        if (! (bool) $this->settings->get('seo.enable_native_meta', true)) {
            return;
        }

        add_action('wp_head', [$this, 'outputFallbackMetaAndOpenGraph'], 6);
        add_action('wp_head', [$this, 'outputFallbackStructuredData'], 7);
    }

    /**
     * Detects whether a supported external SEO plugin owns head metadata, robots, and canonicals.
     */
    public function hasExternalSeoMetadataOwner(): bool
    {
        return defined('WPSEO_VERSION')
            || defined('RANK_MATH_VERSION')
            || defined('SEOPRESS_VERSION')
            || defined('AIOSEO_VERSION');
    }

    /**
     * Granular Schema ownership check so disabling an SEO plugin's Schema sub-module
     * does not silently strip essential fallback JSON-LD.
     */
    public function hasExternalSeoSchemaOwner(): bool
    {
        if (defined('RANK_MATH_VERSION')) {
            if (class_exists('\RankMath\Helper') && method_exists('\RankMath\Helper', 'is_module_active')) {
                return (bool) \RankMath\Helper::is_module_active('rich-snippet');
            }
            return true;
        }

        if (defined('WPSEO_VERSION') || defined('AIOSEO_VERSION')) {
            return true;
        }

        if (defined('SEOPRESS_VERSION')) {
            if (defined('SEOPRESS_PRO_VERSION')) {
                if (function_exists('seopress_get_toggle_option')) {
                    return (string) seopress_get_toggle_option('rich-snippets') === '1';
                }
                return true;
            }
            // Free SEOPress does not output full rich-snippet schemas by default; allow non-conflicting fallback.
            return false;
        }

        return false;
    }

    /**
     * Registers verified robots and canonical filters for supported SEO plugins so faceted
     * and sorted catalog URLs receive `noindex, follow` + clean base-archive canonicals
     * without duplicate head tags. Clean Shop, pagination, and brand/category archives remain untouched.
     */
    private function registerExternalSeoPluginCatalogHooks(): void
    {
        // Rank Math
        add_filter('rank_math/frontend/robots', [$this, 'filterRankMathRobots'], 20);
        add_filter('rank_math/frontend/canonical', [$this, 'filterStringCanonical'], 20);

        // Yoast SEO
        add_filter('wpseo_robots', [$this, 'filterYoastRobots'], 20);
        add_filter('wpseo_canonical', [$this, 'filterStringCanonical'], 20);

        // SEOPress
        add_filter('seopress_titles_noindex', [$this, 'filterSeoPressNoindex'], 20);
        add_filter('seopress_titles_canonical', [$this, 'filterSeoPressCanonical'], 20);

        // All in One SEO
        add_filter('aioseo_robots_meta', [$this, 'filterAioseoRobots'], 20);
        add_filter('aioseo_canonical_url', [$this, 'filterStringCanonical'], 20);
    }

    /**
     * Native WordPress `wp_robots` directives when no external SEO plugin owns robots.
     *
     * Accepts untyped/mixed input defensively for PHP 8 strict_types hook safety.
     *
     * @param mixed $robots
     * @return array<string, bool|string>
     */
    public function filterNativeRobots(mixed $robots): array
    {
        $directives = is_array($robots) ? $robots : [];

        if ($this->hasExternalSeoMetadataOwner()) {
            return $directives;
        }

        if ($this->isTransactionalRoute()) {
            unset($directives['index'], $directives['follow']);
            $directives['noindex']  = true;
            $directives['nofollow'] = true;
            return $directives;
        }

        if (is_search() || $this->isCatalogFilteredOrSorted()) {
            unset($directives['index'], $directives['nofollow']);
            $directives['noindex'] = true;
            $directives['follow']  = true;
            return $directives;
        }

        return $directives;
    }

    /**
     * Outputs a single authoritative `<link rel="canonical">` on WooCommerce catalog archives
     * strictly when no external SEO plugin owns canonicals.
     *
     * WordPress core's `rel_canonical()` exits early on `! is_singular()`, so this closes the
     * native non-singular archive canonical gap with zero duplicate output.
     */
    public function outputCatalogArchiveCanonical(): void
    {
        if ($this->hasExternalSeoMetadataOwner() || is_singular() || ! $this->isCatalogArchive()) {
            return;
        }

        $canonical = $this->resolveCatalogCanonicalUrl();
        if ($canonical !== '') {
            echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
        }
    }

    /**
     * Rank Math `rank_math/frontend/robots` callback (PHP 8 strict-type defensive signature).
     *
     * @param mixed $robots
     * @return mixed
     */
    public function filterRankMathRobots(mixed $robots): mixed
    {
        if (! $this->isCatalogFilteredOrSorted() || ! is_array($robots)) {
            return $robots;
        }

        $robots['index']  = 'noindex';
        $robots['follow'] = 'follow';
        unset($robots['nofollow']);

        return $robots;
    }

    /**
     * Yoast SEO `wpseo_robots` callback (PHP 8 strict-type defensive signature).
     *
     * @param mixed $robots
     * @return mixed
     */
    public function filterYoastRobots(mixed $robots): mixed
    {
        if (! $this->isCatalogFilteredOrSorted()) {
            return $robots;
        }

        return 'noindex, follow';
    }

    /**
     * SEOPress `seopress_titles_noindex` callback.
     *
     * @param mixed $noindex
     * @return mixed
     */
    public function filterSeoPressNoindex(mixed $noindex): mixed
    {
        if (! $this->isCatalogFilteredOrSorted()) {
            return $noindex;
        }

        return true;
    }

    /**
     * SEOPress `seopress_titles_canonical` callback (filters the full `<link>` HTML tag).
     *
     * @param mixed $canonicalTag
     * @return mixed
     */
    public function filterSeoPressCanonical(mixed $canonicalTag): mixed
    {
        if (! $this->isCatalogFilteredOrSorted() || ! is_string($canonicalTag) || $canonicalTag === '') {
            return $canonicalTag;
        }

        $cleanBase = $this->resolveCatalogBaseArchiveUrl();
        if ($cleanBase === '') {
            return $canonicalTag;
        }

        return '<link rel="canonical" href="' . esc_url($cleanBase) . '" />';
    }

    /**
     * All in One SEO `aioseo_robots_meta` callback.
     *
     * @param mixed $attributes
     * @return mixed
     */
    public function filterAioseoRobots(mixed $attributes): mixed
    {
        if (! $this->isCatalogFilteredOrSorted() || ! is_array($attributes)) {
            return $attributes;
        }

        unset($attributes['index'], $attributes['nofollow']);
        $attributes['noindex'] = 'noindex';
        $attributes['follow']  = 'follow';

        return $attributes;
    }

    /**
     * Shared canonical URL callback for Rank Math (`rank_math/frontend/canonical`),
     * Yoast SEO (`wpseo_canonical`), and AIOSEO (`aioseo_canonical_url`).
     *
     * Leaves clean Shop, clean pagination, clean brand archives, and clean category archives untouched.
     *
     * @param mixed $canonical
     * @return mixed
     */
    public function filterStringCanonical(mixed $canonical): mixed
    {
        if (! $this->isCatalogFilteredOrSorted()) {
            return $canonical;
        }

        $cleanBase = $this->resolveCatalogBaseArchiveUrl();
        return $cleanBase !== '' ? $cleanBase : $canonical;
    }

    /**
     * Native fallback meta description & Open Graph metadata strictly when no external SEO plugin
     * owns metadata and the current route is public and indexable.
     */
    public function outputFallbackMetaAndOpenGraph(): void
    {
        if ($this->hasExternalSeoMetadataOwner() || $this->shouldSuppressPublicMeta()) {
            return;
        }

        $siteName = trim((string) $this->settings->get('branding.brand_name', get_bloginfo('name') ?: 'فونیکس ۵۰۱'));
        $desc     = $this->resolveMetaDescription();

        if ($desc !== '') {
            echo '<meta name="description" content="' . esc_attr($desc) . '" />' . "\n";
            echo '<meta property="og:description" content="' . esc_attr($desc) . '" />' . "\n";
        }

        echo '<meta property="og:site_name" content="' . esc_attr($siteName) . '" />' . "\n";
        echo '<meta property="og:locale" content="fa_IR" />' . "\n";
        echo '<meta property="og:type" content="' . esc_attr(is_singular('product') ? 'product' : (is_singular('post') ? 'article' : 'website')) . '" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr(wp_get_document_title()) . '" />' . "\n";

        $ogUrl = $this->resolveCurrentPublicUrl();
        if ($ogUrl !== '') {
            echo '<meta property="og:url" content="' . esc_url($ogUrl) . '" />' . "\n";
        }
    }

    /**
     * Granular fallback JSON-LD strictly when no external SEO plugin owns Schema
     * and the current route is public and indexable.
     *
     * - Front page: `AutoDealer` entity with verified `yktmvm-core` contact fields only.
     * - Clean indexable catalog archives: `CollectionPage` + `BreadcrumbList` matching the exact
     *   visible breadcrumb trail (never generates archive `Product` or fabricated `Offer` schema).
     */
    public function outputFallbackStructuredData(): void
    {
        if ($this->hasExternalSeoSchemaOwner() || $this->shouldSuppressPublicMeta()) {
            return;
        }

        if (is_front_page()) {
            $this->outputFrontPageSchema();
            return;
        }

        if ($this->isCatalogArchive()) {
            $this->outputCatalogArchiveSchema();
        }
    }

    private function outputFrontPageSchema(): void
    {
        $siteName = trim((string) $this->settings->get('branding.brand_name', get_bloginfo('name') ?: 'فونیکس ۵۰۱'));
        $homeUrl  = home_url('/');

        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'AutoDealer',
            '@id'      => $homeUrl . '#organization',
            'name'     => $siteName,
            'url'      => $homeUrl,
            'address'  => [
                '@type'           => 'PostalAddress',
                'addressLocality' => (string) $this->core->coreSetting('dealership.city', 'اصفهان'),
                'addressCountry'  => 'IR',
            ],
        ];

        $phone = trim((string) $this->core->coreSetting('contact.phone', ''));
        if ($phone !== '') {
            $schema['telephone'] = $phone;
        }

        $street = trim((string) $this->core->coreSetting('contact.address', ''));
        if ($street !== '') {
            $schema['address']['streetAddress'] = $street;
        }

        $json = wp_json_encode($schema, self::JSON_LD_FLAGS);
        if (is_string($json) && $json !== '') {
            echo '<script type="application/ld+json">' . $json . "</script>\n";
        }
    }

    private function outputCatalogArchiveSchema(): void
    {
        $canonicalUrl = $this->resolveCatalogCanonicalUrl();
        if ($canonicalUrl === '') {
            return;
        }

        $homeUrl     = home_url('/');
        $shopUrl     = $this->core->getShopUrl();
        $isTax       = function_exists('is_product_taxonomy') && is_product_taxonomy();
        $queriedObj  = $isTax ? get_queried_object() : null;
        $currentTerm = ($queriedObj instanceof \WP_Term) ? $queriedObj : null;

        $archiveTitle = ($currentTerm instanceof \WP_Term)
            ? trim((string) $currentTerm->name)
            : (function_exists('woocommerce_page_title') ? trim((string) woocommerce_page_title(false)) : __('خودروها', 'yktmvm'));

        if ($archiveTitle === '') {
            $archiveTitle = __('خودروها', 'yktmvm');
        }

        // Breadcrumb items mirroring Section 01 of `woocommerce/archive-product.php`
        $breadcrumbElements = [
            [
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => __('خانه', 'yktmvm'),
                'item'     => $homeUrl,
            ],
        ];

        if ($currentTerm instanceof \WP_Term) {
            $breadcrumbElements[] = [
                '@type'    => 'ListItem',
                'position' => 2,
                'name'     => __('خودروها', 'yktmvm'),
                'item'     => $shopUrl,
            ];
            $breadcrumbElements[] = [
                '@type'    => 'ListItem',
                'position' => 3,
                'name'     => $archiveTitle,
                'item'     => $this->resolveCatalogBaseArchiveUrl(),
            ];
        } else {
            $breadcrumbElements[] = [
                '@type'    => 'ListItem',
                'position' => 2,
                'name'     => __('خودروها', 'yktmvm'),
                'item'     => $shopUrl,
            ];
        }

        $siteName = trim((string) $this->settings->get('branding.brand_name', get_bloginfo('name') ?: 'فونیکس ۵۰۱'));

        $websiteNode = [
            '@type'      => 'WebSite',
            '@id'        => $homeUrl . '#website',
            'url'        => $homeUrl,
            'name'       => $siteName,
            'inLanguage' => 'fa-IR',
        ];

        $collectionPage = [
            '@type'      => 'CollectionPage',
            '@id'        => $canonicalUrl . '#webpage',
            'url'        => $canonicalUrl,
            'name'       => $archiveTitle,
            'inLanguage' => 'fa-IR',
            'isPartOf'   => ['@id' => $homeUrl . '#website'],
            'breadcrumb' => ['@id' => $canonicalUrl . '#breadcrumb'],
        ];

        $desc = $this->resolveCatalogDescription($currentTerm);
        if ($desc !== '') {
            $collectionPage['description'] = $desc;
        }

        $graph = [
            '@context' => 'https://schema.org',
            '@graph'   => [
                $websiteNode,
                $collectionPage,
                [
                    '@type'           => 'BreadcrumbList',
                    '@id'             => $canonicalUrl . '#breadcrumb',
                    'itemListElement' => $breadcrumbElements,
                ],
            ],
        ];

        $json = wp_json_encode($graph, self::JSON_LD_FLAGS);
        if (is_string($json) && $json !== '') {
            echo '<script type="application/ld+json">' . $json . "</script>\n";
        }
    }

    /**
     * True when viewing the WooCommerce Shop archive or any WooCommerce product taxonomy archive.
     */
    private function isCatalogArchive(): bool
    {
        if (function_exists('is_shop') && is_shop()) {
            return true;
        }

        if (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
            return true;
        }

        return false;
    }

    /**
     * True when the current catalog archive URL includes active filter or sorting GET parameters
     * (`brand`, `sales_type`, or `orderby`).
     *
     * Clean Shop (`/cars/`), clean pagination (`/cars/page/2/`), clean `product_brand` archives,
     * and clean `product_cat` archives return `false` and remain indexable.
     */
    private function isCatalogFilteredOrSorted(): bool
    {
        if (! $this->isCatalogArchive()) {
            return false;
        }

        $activeFilters = $this->core->getActiveCatalogFilters();
        if (! empty($activeFilters['has_filters'])) {
            return true;
        }

        // Also catch sorting (`orderby`) and unrecognized/polluted filter query parameters without trusting values.
        foreach (['brand', 'sales_type', 'orderby'] as $param) {
            if ($this->hasNonEmptyQueryParam($param)) {
                return true;
            }
        }

        return false;
    }

    private function hasNonEmptyQueryParam(string $key): bool
    {
        if (! isset($_GET[$key]) || ! is_scalar($_GET[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only SEO state inspection.
            return false;
        }

        $raw = trim((string) wp_unslash($_GET[$key])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return $raw !== '';
    }

    /**
     * Resolves the clean base archive URL (page 1, no filter/sort/tracking query params)
     * using authoritative WordPress/WooCommerce APIs. Never hardcodes domains or echoes untrusted input.
     */
    private function resolveCatalogBaseArchiveUrl(): string
    {
        if (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
            $queried = get_queried_object();
            if ($queried instanceof \WP_Term) {
                $termLink = get_term_link($queried);
                if (is_string($termLink) && $termLink !== '') {
                    return $termLink;
                }
            }
        }

        return $this->core->getShopUrl();
    }

    /**
     * Resolves the authoritative canonical URL for the current catalog archive request:
     * - Filtered or sorted catalog URLs (page 1 or paginated): clean base archive URL.
     * - Clean paginated catalog archives (`/cars/page/2/`, `/product-brand/<slug>/page/2/`):
     *   self-referencing clean paginated URL built from WordPress rewrite rules (never echoing untrusted GET args).
     * - Clean page 1 Shop or taxonomy archive: clean base archive URL.
     */
    private function resolveCatalogCanonicalUrl(): string
    {
        $baseUrl = $this->resolveCatalogBaseArchiveUrl();
        if ($baseUrl === '') {
            return '';
        }

        if ($this->isCatalogFilteredOrSorted()) {
            return $baseUrl;
        }

        $currentPage = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
        if ($currentPage <= 1) {
            return $baseUrl;
        }

        global $wp_rewrite;
        if (isset($wp_rewrite) && $wp_rewrite instanceof \WP_Rewrite && $wp_rewrite->using_permalinks()) {
            $paginationBase = ! empty($wp_rewrite->pagination_base) ? (string) $wp_rewrite->pagination_base : 'page';
            return trailingslashit($baseUrl) . user_trailingslashit($paginationBase . '/' . $currentPage, 'paged');
        }

        return add_query_arg('paged', $currentPage, $baseUrl);
    }

    private function resolveCurrentPublicUrl(): string
    {
        if (is_front_page()) {
            return home_url('/');
        }

        if ($this->isCatalogArchive()) {
            return $this->resolveCatalogCanonicalUrl();
        }

        if (is_singular()) {
            $canonical = function_exists('wp_get_canonical_url') ? wp_get_canonical_url() : get_permalink();
            return is_string($canonical) ? $canonical : '';
        }

        return '';
    }

    private function resolveMetaDescription(): string
    {
        if (is_front_page()) {
            return trim((string) $this->settings->get(
                'seo.home_description',
                'نمایندگی فونیکس ۵۰۱ اصفهان — معرفی خودروهای فونیکس، ثبت درخواست خرید، سرویس دوره‌ای و طرح جایگزینی.'
            ));
        }

        if ($this->isCatalogArchive()) {
            $isTax       = function_exists('is_product_taxonomy') && is_product_taxonomy();
            $queriedObj  = $isTax ? get_queried_object() : null;
            $currentTerm = ($queriedObj instanceof \WP_Term) ? $queriedObj : null;
            $catalogDesc = $this->resolveCatalogDescription($currentTerm);
            if ($catalogDesc !== '') {
                return $catalogDesc;
            }
        }

        if (is_singular()) {
            $excerpt = trim(wp_strip_all_tags((string) get_the_excerpt()));
            if ($excerpt !== '') {
                return wp_trim_words($excerpt, 28, '…');
            }
        }

        return trim((string) get_bloginfo('description'));
    }

    private function resolveCatalogDescription(?\WP_Term $currentTerm): string
    {
        if ($currentTerm instanceof \WP_Term) {
            $rawTermDesc = trim(wp_strip_all_tags(strip_shortcodes((string) $currentTerm->description)));
            if ($rawTermDesc !== '') {
                return wp_trim_words($rawTermDesc, 28, '…');
            }
            return '';
        }

        if (function_exists('wc_get_page_id')) {
            $shopPageId = (int) wc_get_page_id('shop');
            $shopPost   = $shopPageId > 0 ? get_post($shopPageId) : null;
            if ($shopPost instanceof \WP_Post) {
                $rawShopText = trim((string) $shopPost->post_excerpt);
                if ($rawShopText === '') {
                    $rawShopText = trim(wp_strip_all_tags(strip_shortcodes((string) $shopPost->post_content)));
                }
                if ($rawShopText !== '') {
                    return wp_trim_words($rawShopText, 28, '…');
                }
            }
        }

        return '';
    }

    private function isTransactionalRoute(): bool
    {
        if (function_exists('is_cart') && is_cart()) {
            return true;
        }
        if (function_exists('is_checkout') && is_checkout()) {
            return true;
        }
        if (function_exists('is_account_page') && is_account_page()) {
            return true;
        }
        return is_page_template([
            'page-templates/template-request-checkout.php',
            'page-templates/template-account.php',
        ]);
    }

    private function shouldSuppressPublicMeta(): bool
    {
        return is_404()
            || is_search()
            || $this->isTransactionalRoute()
            || $this->isCatalogFilteredOrSorted();
    }
}
