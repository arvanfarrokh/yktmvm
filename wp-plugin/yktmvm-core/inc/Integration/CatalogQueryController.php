<?php
/**
 * FOWNIX 501 Core — WooCommerce Vehicle Catalog Query Controller.
 *
 * Hooks into WooCommerce's native `woocommerce_product_query` to apply validated
 * `brand` (`product_brand` taxonomy) and `sales_type` (`_yktmvm_car_sales_type` meta)
 * filters individually or combined while preserving native sorting (`orderby`) and
 * pagination (`paged`).
 *
 * @package YktmvmCore\Integration
 */

declare(strict_types=1);

namespace YktmvmCore\Integration;

use YktmvmCore\Domain\Car\CarProductMeta;
use YktmvmCore\Domain\Catalog\CatalogService;

if (! defined('ABSPATH')) {
    exit;
}

final class CatalogQueryController
{
    public function __construct(private readonly CatalogService $catalogService)
    {
    }

    public function register(): void
    {
        add_action('woocommerce_product_query', [$this, 'filterProductQuery'], 20, 2);
    }

    /**
     * Applies validated catalog GET filters to the frontend WooCommerce main product query.
     *
     * @param \WP_Query $query
     * @param mixed     $wcQuery Optional WC_Query instance passed by WooCommerce.
     */
    public function filterProductQuery(\WP_Query $query, mixed $wcQuery = null): void
    {
        if (is_admin() || ! $query->is_main_query()) {
            return;
        }

        if (! $this->isCatalogArchiveQuery($query)) {
            return;
        }

        $this->applyFiltersToQuery($query);
    }

    /**
     * Applies validated `brand` and `sales_type` clauses to a WooCommerce product query
     * without clobbering existing `tax_query`, `meta_query`, `orderby`, or `paged` settings.
     *
     * @param \WP_Query                 $query
     * @param array<string, mixed>|null $source Optional input map (defaults to `$_GET`).
     */
    public function applyFiltersToQuery(\WP_Query $query, ?array $source = null): void
    {
        $active = $this->catalogService->getActiveFiltersFromRequest($source);

        if ($active['has_get_brand'] && $active['brand'] !== '') {
            $queriedTerm                = $query->get_queried_object();
            $alreadyMatchedBrandArchive = $query->is_tax(CatalogService::BRAND_TAXONOMY) && (
                (string) $query->get(CatalogService::BRAND_TAXONOMY) === $active['brand']
                || ($queriedTerm instanceof \WP_Term && $queriedTerm->taxonomy === CatalogService::BRAND_TAXONOMY && $queriedTerm->slug === $active['brand'])
            );

            if (! $alreadyMatchedBrandArchive) {
                $existingTax = $query->get('tax_query');
                $taxQuery    = is_array($existingTax) ? $existingTax : [];

                $brandClause = [
                    'taxonomy' => CatalogService::BRAND_TAXONOMY,
                    'field'    => 'slug',
                    'terms'    => [$active['brand']],
                ];

                $query->set('tax_query', self::appendAndClause($taxQuery, $brandClause));
            }
        }

        if ($active['has_sales_type'] && $active['sales_type'] !== '') {
            $existingMeta = $query->get('meta_query');
            $metaQuery    = is_array($existingMeta) ? $existingMeta : [];

            $salesClause = [
                'key'     => CarProductMeta::META_SALES_TYPE,
                'value'   => $active['sales_type'],
                'compare' => '=',
            ];

            $query->set('meta_query', self::appendAndClause($metaQuery, $salesClause));
        }
    }

    /**
     * Appends a clause using strict AND semantics without altering an existing OR relation.
     *
     * @param array<int|string, mixed> $existing
     * @param array<string, mixed>     $clause
     * @return array<int|string, mixed>
     */
    private static function appendAndClause(array $existing, array $clause): array
    {
        if (empty($existing)) {
            return [$clause];
        }

        if (
            isset($existing['relation'])
            && is_string($existing['relation'])
            && strtoupper($existing['relation']) !== 'AND'
        ) {
            return [
                'relation' => 'AND',
                $existing,
                $clause,
            ];
        }

        if (! isset($existing['relation'])) {
            $existing['relation'] = 'AND';
        }

        $existing[] = $clause;
        return $existing;
    }

    private function isCatalogArchiveQuery(\WP_Query $query): bool
    {
        if ($query->is_post_type_archive('product')) {
            return true;
        }

        if (function_exists('is_shop') && is_shop()) {
            return true;
        }

        if (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
            return true;
        }

        $productTaxonomies = get_object_taxonomies('product');
        if (is_array($productTaxonomies) && ! empty($productTaxonomies) && $query->is_tax($productTaxonomies)) {
            return true;
        }

        return false;
    }
}
