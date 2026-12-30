<?php
/**
 * FOWNIX 501 — WooCommerce Vehicle Catalog Archive (`woocommerce/archive-product.php`).
 *
 * Full Phase 04 catalog composition (Section 05 Promotional Banner intentionally omitted):
 *   1. Section 01 — Page Introduction (Shop, `product_brand`, `product_cat`, or product taxonomy)
 *   2. Section 02 — Featured Registration Vehicles (unfiltered Shop page 1 only, vertical stack)
 *   3. Section 03 — Catalog Filters (`template-parts/catalog/catalog-filters.php`)
 *   4. Section 04 — Main Vehicle Catalog (native WooCommerce main query, ordering & pagination)
 *   5. Section 06 — Editorial Content (Shop `post_content` or term description, page 1 unfiltered only)
 *   6. Section 07 — Expert Consultation (`template-parts/catalog/catalog-consultation.php`)
 *
 * Note on Featured/Grid Duplication: WooCommerce's native main archive query and pagination
 * counts are preserved untouched without custom exclusion queries.
 *
 * @package Yktmvm\WooCommerce
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

// Phase 03 FOWNIX Brand Archive: apply exclusively to `product_brand` term slug `fownix`.
if (function_exists('is_tax') && is_tax('product_brand', 'fownix')) {
    $fownixQueriedTerm = get_queried_object();
    if (
        $fownixQueriedTerm instanceof \WP_Term
        && $fownixQueriedTerm->taxonomy === 'product_brand'
        && $fownixQueriedTerm->slug === 'fownix'
    ) {
        get_template_part('template-parts/brand/fownix-archive', null, [
            'term' => $fownixQueriedTerm,
        ]);
        return;
    }
}

get_header();

$core = yktmvm_core_adapter();

// Explicit archive context detection
$isShopArchive   = function_exists('is_shop') && is_shop();
$isProductTax    = function_exists('is_product_taxonomy') && is_product_taxonomy();
$queriedObj      = $isProductTax ? get_queried_object() : null;
$currentTerm     = ($queriedObj instanceof \WP_Term) ? $queriedObj : null;
$currentTaxonomy = ($currentTerm instanceof \WP_Term) ? (string) $currentTerm->taxonomy : '';
$isBrandArchive  = ($currentTerm instanceof \WP_Term && $currentTaxonomy === 'product_brand');
$isCatArchive    = ($currentTerm instanceof \WP_Term && $currentTaxonomy === 'product_cat');
$currentPage     = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
$isPaged         = is_paged() || $currentPage > 1;

$shopUrl        = $core->getShopUrl();
$baseArchiveUrl = $shopUrl;
if ($currentTerm instanceof \WP_Term) {
    $resolvedTermLink = get_term_link($currentTerm);
    if (is_string($resolvedTermLink) && $resolvedTermLink !== '') {
        $baseArchiveUrl = $resolvedTermLink;
    }
}

$activeFilters       = $core->getActiveCatalogFilters();
$hasActiveGetFilters = ! empty($activeFilters['has_filters']);
$availableBrands     = $core->getAvailableBrands(true);
$availableSalesTypes = $core->getAvailableSalesTypes();

// Resolve Section 01 titles and context-aware natural Persian intro (no duplicate term description)
$archiveName = ($currentTerm instanceof \WP_Term)
    ? $currentTerm->name
    : (function_exists('woocommerce_page_title') ? (string) woocommerce_page_title(false) : __('خودروها', 'yktmvm'));

if ($isBrandArchive && $currentTerm instanceof \WP_Term) {
    $heroEyebrow = __('خودروهای برند', 'yktmvm');
    $heroIntro   = sprintf(
        /* translators: %s: product brand name */
        __('فهرست مدل‌های عرضه‌شده از برند %s همراه با شرایط فروش فعال و امکان ثبت درخواست آنلاین.', 'yktmvm'),
        $currentTerm->name
    );
} elseif ($isCatArchive && $currentTerm instanceof \WP_Term) {
    $heroEyebrow = __('دسته‌بندی خودروها', 'yktmvm');
    $heroIntro   = sprintf(
        /* translators: %s: product category name */
        __('مشاهده مدل‌ها و شرایط فروش فعال در دسته %s نمایندگی فونیکس ۵۰۱ اصفهان.', 'yktmvm'),
        $currentTerm->name
    );
} elseif ($currentTerm instanceof \WP_Term) {
    $heroEyebrow = __('کاتالوگ خودروها', 'yktmvm');
    $heroIntro   = sprintf(
        /* translators: %s: taxonomy term name */
        __('بررسی خودروهای مرتبط با %s و ثبت درخواست آنلاین در نمایندگی فونیکس ۵۰۱ اصفهان.', 'yktmvm'),
        $currentTerm->name
    );
} else {
    $heroEyebrow = __('کاتالوگ رسمی نمایندگی ۵۰۱ اصفهان', 'yktmvm');
    $heroIntro   = __('مدل‌های عرضه‌شده در نمایندگی فونیکس ۵۰۱ اصفهان را مقایسه کنید، شرایط فروش فعال را ببینید و درخواست خود را به‌صورت آنلاین ثبت نمایید.', 'yktmvm');
}

// Section 02 eligibility: ONLY page 1 of unfiltered main Shop archive
$showFeaturedSection = ($isShopArchive && ! $isProductTax && ! $isPaged && ! $hasActiveGetFilters);
$featuredProducts    = [];
if ($showFeaturedSection && function_exists('wc_get_product')) {
    foreach ($core->getFeaturedRegistrationProductIds(12) as $featuredId) {
        $fProduct = wc_get_product($featuredId);
        if ($fProduct instanceof \WC_Product && $fProduct->is_visible()) {
            $featuredProducts[] = $fProduct;
        }
    }
}

// Ensure strictly at most ONE top-most above-the-fold vehicle image uses eager + high fetchpriority
$lcpImageAssigned = false;

$totalFound = isset($GLOBALS['wp_query']) && $GLOBALS['wp_query'] instanceof \WP_Query
    ? (int) $GLOBALS['wp_query']->found_posts
    : 0;
?>

<!-- Section 01: Page Introduction -->
<section class="yktmvm-page-hero yktmvm-catalog-hero">
    <div class="yktmvm-container">
        <?php
        $crumbs = [
            ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
            [
                'label' => __('خودروها', 'yktmvm'),
                'url'   => ($currentTerm instanceof \WP_Term) ? $shopUrl : '',
            ],
        ];
        if ($currentTerm instanceof \WP_Term) {
            $crumbs[] = ['label' => $currentTerm->name, 'url' => ''];
        }
        ComponentRenderer::renderBreadcrumbs($crumbs);
        ?>

        <div class="yktmvm-catalog-hero__content">
            <p class="yktmvm-eyebrow"><?php echo esc_html($heroEyebrow); ?></p>
            <h1 class="yktmvm-page-hero__title"><?php echo esc_html($archiveName); ?></h1>
            <p class="yktmvm-page-hero__desc"><?php echo esc_html($heroIntro); ?></p>
        </div>
    </div>
</section>

<?php if (! empty($featuredProducts)) : ?>
    <!-- Section 02: Featured Registration Vehicles (Vertically Stacked Horizontal Cards) -->
    <section class="yktmvm-section yktmvm-catalog-featured" aria-labelledby="yktmvm-featured-reg-title">
        <div class="yktmvm-container">
            <header class="yktmvm-section-head yktmvm-catalog-section-head">
                <div>
                    <p class="yktmvm-eyebrow"><?php esc_html_e('طرح‌های ثبت‌نام فعال', 'yktmvm'); ?></p>
                    <h2 id="yktmvm-featured-reg-title" class="yktmvm-section-head__title">
                        <?php esc_html_e('خودروهای قابل ثبت‌نام', 'yktmvm'); ?>
                    </h2>
                </div>
            </header>

            <div class="yktmvm-featured-reg-list">
                <?php foreach ($featuredProducts as $featuredProduct) :
                    $isEagerCard = false;
                    if (! $lcpImageAssigned && (int) $featuredProduct->get_image_id() > 0) {
                        $isEagerCard      = true;
                        $lcpImageAssigned = true;
                    }
                    yktmvm_component('featured-registration-card', [
                        'product'     => $featuredProduct,
                        'eager'       => $isEagerCard,
                        'heading_tag' => 'h3',
                    ]);
                endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Section 03: Vehicle Catalog Filters -->
<?php
get_template_part('template-parts/catalog/catalog-filters', null, [
    'brands'           => $availableBrands,
    'sales_types'      => $availableSalesTypes,
    'active_filters'   => $activeFilters,
    'base_url'         => $baseArchiveUrl,
    'shop_url'         => $shopUrl,
    'is_brand_archive' => $isBrandArchive,
    'current_term'     => $currentTerm,
]);
?>

<!-- Section 04: Main Vehicle Catalog -->
<section class="yktmvm-section yktmvm-section--surface yktmvm-catalog-main" aria-labelledby="yktmvm-catalog-list-title">
    <div class="yktmvm-container">
        <?php
        if (function_exists('wc_print_notices')) {
            wc_print_notices();
        }
        ?>

        <header class="yktmvm-catalog-list-head">
            <div class="yktmvm-catalog-list-head__info">
                <h2 id="yktmvm-catalog-list-title" class="yktmvm-catalog-list-head__title">
                    <?php
                    if ($hasActiveGetFilters) {
                        esc_html_e('خودروهای منطبق با فیلترها', 'yktmvm');
                    } elseif ($currentTerm instanceof \WP_Term) {
                        printf(
                            /* translators: %s: brand or category name */
                            esc_html__('فهرست خودروهای %s', 'yktmvm'),
                            esc_html($currentTerm->name)
                        );
                    } else {
                        esc_html_e('همه خودروها', 'yktmvm');
                    }
                    ?>
                </h2>
                <?php if ($totalFound > 0) : ?>
                    <p class="yktmvm-catalog-list-head__count">
                        <?php
                        printf(
                            /* translators: %d: real matched product count */
                            esc_html__('%d خودرو', 'yktmvm'),
                            $totalFound
                        );
                        ?>
                    </p>
                <?php endif; ?>
            </div>

            <?php if (have_posts() && function_exists('woocommerce_catalog_ordering')) : ?>
                <div class="yktmvm-archive-toolbar">
                    <div class="yktmvm-archive-ordering">
                        <?php woocommerce_catalog_ordering(); ?>
                    </div>
                </div>
            <?php endif; ?>
        </header>

        <?php if (have_posts()) : ?>
            <div class="yktmvm-grid yktmvm-grid--3">
                <?php
                while (have_posts()) :
                    the_post();
                    $loopProductId = (int) get_the_ID();
                    $loopProduct   = function_exists('wc_get_product') ? wc_get_product($loopProductId) : null;
                    $isEagerCard   = false;
                    if (! $lcpImageAssigned && $loopProduct instanceof \WC_Product && (int) $loopProduct->get_image_id() > 0) {
                        $isEagerCard      = true;
                        $lcpImageAssigned = true;
                    }

                    yktmvm_component('product-card', [
                        'product'     => ($loopProduct instanceof \WC_Product) ? $loopProduct : null,
                        'product_id'  => $loopProductId,
                        'eager'       => $isEagerCard,
                        'heading_tag' => 'h3',
                    ]);
                endwhile;
                ?>
            </div>

            <?php
            $paginationArgs = $core->getCatalogPaginationQueryArgs();
            the_posts_pagination([
                'mid_size'           => 2,
                'prev_text'          => __('صفحه قبل', 'yktmvm'),
                'next_text'          => __('صفحه بعد', 'yktmvm'),
                'screen_reader_text' => __('صفحه‌بندی کاتالوگ خودروها', 'yktmvm'),
                'aria_label'         => __('صفحه‌بندی کاتالوگ خودروها', 'yktmvm'),
                'class'              => 'yktmvm-pagination',
                'add_args'           => ! empty($paginationArgs) ? $paginationArgs : false,
            ]);
            ?>
        <?php else : ?>
            <div class="yktmvm-empty-box yktmvm-catalog-empty" role="status">
                <h3 class="yktmvm-empty-box__title">
                    <?php
                    if ($hasActiveGetFilters) {
                        esc_html_e('خودرویی با فیلترهای انتخاب‌شده یافت نشد', 'yktmvm');
                    } else {
                        esc_html_e('در حال حاضر خودرویی در این بخش ثبت نشده است', 'yktmvm');
                    }
                    ?>
                </h3>
                <p class="yktmvm-empty-box__desc">
                    <?php
                    if ($hasActiveGetFilters) {
                        esc_html_e('برای مشاهده مدل‌های بیشتر، فیلترهای فعال را تغییر دهید یا پاک‌سازی کنید.', 'yktmvm');
                    } elseif ($currentTerm instanceof \WP_Term) {
                        esc_html_e('می‌توانید فهرست کامل خودروها را مشاهده کنید یا برای دریافت راهنمایی با کارشناسان فروش در ارتباط باشید.', 'yktmvm');
                    } else {
                        esc_html_e('برای اطلاع از موجودی و شرایط فروش روز می‌توانید با کارشناسان فروش نمایندگی در ارتباط باشید.', 'yktmvm');
                    }
                    ?>
                </p>
                <?php if ($hasActiveGetFilters || $currentTerm instanceof \WP_Term) : ?>
                    <div class="yktmvm-catalog-empty__actions">
                        <?php if ($hasActiveGetFilters) : ?>
                            <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($baseArchiveUrl); ?>">
                                <?php esc_html_e('پاک‌سازی فیلترها', 'yktmvm'); ?>
                            </a>
                        <?php endif; ?>
                        <?php if ($currentTerm instanceof \WP_Term) : ?>
                            <a class="yktmvm-btn <?php echo $hasActiveGetFilters ? 'yktmvm-btn--ghost' : 'yktmvm-btn--primary'; ?>" href="<?php echo esc_url($shopUrl); ?>">
                                <?php esc_html_e('مشاهده همه خودروها', 'yktmvm'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
// Section 05 (Promotional Banner) is intentionally omitted per approved Phase 04 scope.

// Section 06: Editorial Content (Page 1 unfiltered only — zero duplication across pagination/filters)
$editorialHtml  = '';
$editorialTitle = '';

if (! $isPaged && ! $hasActiveGetFilters) {
    if ($isShopArchive && ! $isProductTax && function_exists('wc_get_page_id')) {
        $shopPageId = (int) wc_get_page_id('shop');
        $shopPost   = $shopPageId > 0 ? get_post($shopPageId) : null;
        if ($shopPost instanceof \WP_Post) {
            $rawShopContent = (string) $shopPost->post_content;
            if (trim(wp_strip_all_tags($rawShopContent)) !== '') {
                $rendered = apply_filters('the_content', $rawShopContent);
                $rendered = str_replace(']]>', ']]&gt;', (string) $rendered);
                if (trim(wp_strip_all_tags($rendered)) !== '') {
                    $editorialHtml  = $rendered;
                    $editorialTitle = __('معرفی و راهنمای خرید خودرو', 'yktmvm');
                }
            }
        }
    } elseif ($isProductTax && $currentTerm instanceof \WP_Term) {
        $rawTermDesc = trim((string) $currentTerm->description);
        if (trim(wp_strip_all_tags($rawTermDesc)) !== '') {
            $safeTermDesc  = wp_kses_post($rawTermDesc);
            $formattedTerm = function_exists('wc_format_content')
                ? (string) wc_format_content($safeTermDesc)
                : wpautop($safeTermDesc);
            if (trim(wp_strip_all_tags($formattedTerm)) !== '') {
                $editorialHtml  = $formattedTerm;
                $editorialTitle = sprintf(
                    /* translators: %s: brand or category name */
                    __('درباره %s', 'yktmvm'),
                    $currentTerm->name
                );
            }
        }
    }
}

if ($editorialHtml !== '') :
    $hasInnerH2 = (bool) preg_match('/<h2\b/i', $editorialHtml);
    ?>
    <!-- Section 06: Editorial Content -->
    <section class="yktmvm-section yktmvm-section--white yktmvm-catalog-editorial-section" aria-labelledby="yktmvm-catalog-editorial-title">
        <div class="yktmvm-container">
            <div class="yktmvm-catalog-editorial">
                <h2
                    id="yktmvm-catalog-editorial-title"
                    class="<?php echo $hasInnerH2 ? 'yktmvm-sr-only' : 'yktmvm-catalog-editorial__title'; ?>"
                >
                    <?php echo esc_html($editorialTitle); ?>
                </h2>
                <div class="yktmvm-prose yktmvm-catalog-editorial__body">
                    <?php echo $editorialHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered via trusted WordPress `the_content` or sanitized `wc_format_content(wp_kses_post())`. ?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Section 07: Expert Consultation -->
<?php
get_template_part('template-parts/catalog/catalog-consultation');

get_footer();
