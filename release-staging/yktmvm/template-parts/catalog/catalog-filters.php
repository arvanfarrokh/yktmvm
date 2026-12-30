<?php
/**
 * FOWNIX 501 — Catalog Template Part: Brand & Sales-Type Filter Bar (Section 03).
 *
 * Pure crawlable GET links powered strictly by Phase 02 `CatalogService` through `CoreAdapter`.
 * Zero AJAX, zero JavaScript dependency, full browser back/forward and pagination compatibility.
 *
 * Expected `$args`:
 *   - `brands`          (array<int, array{term_id: int, slug: string, name: string, count: int, url: string}>)
 *   - `sales_types`     (array<string, array{slug: string, label: string, tone: string}>)
 *   - `active_filters`  (array{brand: string, sales_type: string, has_filters: bool, has_get_brand: bool, has_sales_type: bool})
 *   - `base_url`        (string) Clean current archive URL (Shop or Taxonomy term archive)
 *   - `shop_url`        (string) Main Shop archive URL
 *   - `is_brand_archive`(bool)   True when viewing a native `product_brand` taxonomy archive
 *   - `current_term`    (\WP_Term|null)
 *
 * @package Yktmvm\Presentation
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$core           = yktmvm_core_adapter();
$brands         = isset($args['brands']) && is_array($args['brands']) ? $args['brands'] : [];
$salesTypes     = isset($args['sales_types']) && is_array($args['sales_types']) ? $args['sales_types'] : [];
$activeFilters  = isset($args['active_filters']) && is_array($args['active_filters']) ? $args['active_filters'] : [];
$baseUrl        = isset($args['base_url']) && is_string($args['base_url']) && $args['base_url'] !== ''
    ? $args['base_url']
    : $core->getShopUrl();
$shopUrl        = isset($args['shop_url']) && is_string($args['shop_url']) && $args['shop_url'] !== ''
    ? $args['shop_url']
    : $core->getShopUrl();
$isBrandArchive = ! empty($args['is_brand_archive']);
$currentTerm    = ($args['current_term'] ?? null) instanceof \WP_Term ? $args['current_term'] : null;

$activeBrand    = isset($activeFilters['brand']) ? (string) $activeFilters['brand'] : '';
$activeSales    = isset($activeFilters['sales_type']) ? (string) $activeFilters['sales_type'] : '';
$hasGetBrand    = ! empty($activeFilters['has_get_brand']);
$hasSalesType   = ! empty($activeFilters['has_sales_type']);
$hasAnyFilter   = ! empty($activeFilters['has_filters']);

if (empty($brands) && empty($salesTypes)) {
    return;
}

// Resolve human-readable labels for active filter summary chips
$activeBrandLabel = '';
if ($hasGetBrand && $activeBrand !== '') {
    foreach ($brands as $bItem) {
        if (isset($bItem['slug'], $bItem['name']) && (string) $bItem['slug'] === $activeBrand) {
            $activeBrandLabel = (string) $bItem['name'];
            break;
        }
    }
}

$activeSalesLabel = '';
if ($hasSalesType && $activeSales !== '' && isset($salesTypes[$activeSales]['label'])) {
    $activeSalesLabel = (string) $salesTypes[$activeSales]['label'];
}

$salesPreserveBrand = (! $isBrandArchive && $hasGetBrand) ? $activeBrand : '';
?>
<section class="yktmvm-catalog-filters-band" aria-labelledby="yktmvm-catalog-filters-heading">
    <div class="yktmvm-container">
        <div class="yktmvm-catalog-filters-card">
            <h2 id="yktmvm-catalog-filters-heading" class="yktmvm-sr-only">
                <?php esc_html_e('فیلتر برند و شرایط فروش خودروها', 'yktmvm'); ?>
            </h2>

            <nav
                class="yktmvm-catalog-filters"
                aria-label="<?php esc_attr_e('فیلتر برند و شرایط فروش خودروها', 'yktmvm'); ?>"
            >
                <?php if (! empty($brands)) : ?>
                    <div class="yktmvm-filter-group" role="group" aria-labelledby="yktmvm-filter-brand-label">
                        <span id="yktmvm-filter-brand-label" class="yktmvm-filter-group__label">
                            <?php esc_html_e('برند خودرو:', 'yktmvm'); ?>
                        </span>

                        <div class="yktmvm-filter-group__options">
                            <?php
                            if ($isBrandArchive) {
                                // On a native product_brand archive, "همه برندها" navigates cleanly to Shop (preserving sales_type if set)
                                $allBrandsUrl = $core->buildCatalogFilterUrl($shopUrl, [
                                    'sales_type' => $activeSales,
                                ]);
                                $isAllBrandsActive = false;
                            } else {
                                $allBrandsUrl = $core->buildCatalogFilterUrl($baseUrl, [
                                    'sales_type' => $activeSales,
                                ]);
                                $isAllBrandsActive = ! $hasGetBrand;
                            }
                            ?>
                            <a
                                class="yktmvm-filter-chip<?php echo $isAllBrandsActive ? ' is-active' : ''; ?>"
                                href="<?php echo esc_url($allBrandsUrl); ?>"
                                <?php echo $isAllBrandsActive ? 'aria-current="true"' : ''; ?>
                            >
                                <?php esc_html_e('همه برندها', 'yktmvm'); ?>
                            </a>

                            <?php foreach ($brands as $brandItem) :
                                $bSlug = isset($brandItem['slug']) ? (string) $brandItem['slug'] : '';
                                $bName = isset($brandItem['name']) ? (string) $brandItem['name'] : '';
                                $bUrl  = isset($brandItem['url']) ? (string) $brandItem['url'] : '';
                                if ($bSlug === '' || $bName === '') {
                                    continue;
                                }

                                if ($isBrandArchive) {
                                    // Preserve native brand taxonomy archive navigation without appending redundant ?brand=
                                    $brandTargetBase = $bUrl !== '' ? $bUrl : $shopUrl;
                                    $brandFilterUrl  = $core->buildCatalogFilterUrl($brandTargetBase, [
                                        'sales_type' => $activeSales,
                                    ]);
                                    $isBrandActive = ($currentTerm instanceof \WP_Term && $currentTerm->slug === $bSlug);
                                } else {
                                    $brandFilterUrl = $core->buildCatalogFilterUrl($baseUrl, [
                                        'brand'      => $bSlug,
                                        'sales_type' => $activeSales,
                                    ]);
                                    $isBrandActive = ($hasGetBrand && $activeBrand === $bSlug);
                                }
                                ?>
                                <a
                                    class="yktmvm-filter-chip<?php echo $isBrandActive ? ' is-active' : ''; ?>"
                                    href="<?php echo esc_url($brandFilterUrl); ?>"
                                    <?php echo $isBrandActive ? 'aria-current="true"' : ''; ?>
                                >
                                    <span><?php echo esc_html($bName); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (! empty($salesTypes)) : ?>
                    <div class="yktmvm-filter-group" role="group" aria-labelledby="yktmvm-filter-sales-label">
                        <span id="yktmvm-filter-sales-label" class="yktmvm-filter-group__label">
                            <?php esc_html_e('شرایط فروش:', 'yktmvm'); ?>
                        </span>

                        <div class="yktmvm-filter-group__options">
                            <?php
                            $allSalesUrl = $core->buildCatalogFilterUrl($baseUrl, [
                                'brand' => $salesPreserveBrand,
                            ]);
                            $isAllSalesActive = ! $hasSalesType;
                            ?>
                            <a
                                class="yktmvm-filter-chip<?php echo $isAllSalesActive ? ' is-active' : ''; ?>"
                                href="<?php echo esc_url($allSalesUrl); ?>"
                                <?php echo $isAllSalesActive ? 'aria-current="true"' : ''; ?>
                            >
                                <?php esc_html_e('همه شرایط', 'yktmvm'); ?>
                            </a>

                            <?php foreach ($salesTypes as $stKey => $stConfig) :
                                $stSlug  = isset($stConfig['slug']) ? sanitize_key((string) $stConfig['slug']) : sanitize_key((string) $stKey);
                                $stLabel = isset($stConfig['label']) ? trim((string) $stConfig['label']) : '';
                                if ($stSlug === '' || $stLabel === '') {
                                    continue;
                                }

                                $salesFilterUrl = $core->buildCatalogFilterUrl($baseUrl, [
                                    'brand'      => $salesPreserveBrand,
                                    'sales_type' => $stSlug,
                                ]);
                                $isSalesActive = ($hasSalesType && $activeSales === $stSlug);
                                ?>
                                <a
                                    class="yktmvm-filter-chip yktmvm-filter-chip--sales yktmvm-filter-chip--<?php echo esc_attr(sanitize_html_class($stSlug)); ?><?php echo $isSalesActive ? ' is-active' : ''; ?>"
                                    href="<?php echo esc_url($salesFilterUrl); ?>"
                                    <?php echo $isSalesActive ? 'aria-current="true"' : ''; ?>
                                >
                                    <span class="yktmvm-filter-chip__dot" aria-hidden="true"></span>
                                    <span><?php echo esc_html($stLabel); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </nav>

            <?php if ($hasAnyFilter) : ?>
                <div class="yktmvm-active-filters" aria-label="<?php esc_attr_e('فیلترهای فعال', 'yktmvm'); ?>">
                    <span class="yktmvm-active-filters__label"><?php esc_html_e('فیلترهای فعال:', 'yktmvm'); ?></span>

                    <div class="yktmvm-active-filters__chips">
                        <?php if ($hasGetBrand && $activeBrandLabel !== '') :
                            $clearBrandUrl = $core->buildCatalogFilterUrl($baseUrl, [
                                'sales_type' => $activeSales,
                            ]);
                            ?>
                            <a
                                class="yktmvm-active-filter-tag"
                                href="<?php echo esc_url($clearBrandUrl); ?>"
                                aria-label="<?php echo esc_attr(sprintf(__('حذف فیلتر برند %s', 'yktmvm'), $activeBrandLabel)); ?>"
                            >
                                <span><?php echo esc_html(sprintf(__('برند: %s', 'yktmvm'), $activeBrandLabel)); ?></span>
                                <?php echo ComponentRenderer::icon('close', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </a>
                        <?php endif; ?>

                        <?php if ($hasSalesType && $activeSalesLabel !== '') :
                            $clearSalesUrl = $core->buildCatalogFilterUrl($baseUrl, [
                                'brand' => $salesPreserveBrand,
                            ]);
                            ?>
                            <a
                                class="yktmvm-active-filter-tag"
                                href="<?php echo esc_url($clearSalesUrl); ?>"
                                aria-label="<?php echo esc_attr(sprintf(__('حذف فیلتر شرایط فروش %s', 'yktmvm'), $activeSalesLabel)); ?>"
                            >
                                <span><?php echo esc_html(sprintf(__('شرایط فروش: %s', 'yktmvm'), $activeSalesLabel)); ?></span>
                                <?php echo ComponentRenderer::icon('close', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </a>
                        <?php endif; ?>
                    </div>

                    <a
                        class="yktmvm-active-filters__reset"
                        href="<?php echo esc_url($core->buildCatalogFilterUrl($baseUrl, [])); ?>"
                    >
                        <?php esc_html_e('پاک‌سازی فیلترها', 'yktmvm'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
