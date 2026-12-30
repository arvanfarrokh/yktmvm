<?php
/**
 * FOWNIX 501 — Dedicated Brand Archive Template (`product_brand` term slug: `fownix`).
 *
 * Dispatched exclusively from `woocommerce/archive-product.php` when the active queried
 * taxonomy term is `product_brand` with exact slug `fownix`. Preserves WooCommerce's native
 * main query, pagination, and SEO compatibility while delivering the six-section FOWNIX
 * Light Premium archive experience:
 *
 *   1. Section 01 — Brand Hero / Introduction
 *   2. Section 02 — Vehicle Catalog (`#fownix-vehicles`, native main loop + pagination)
 *   3. Section 03 — Sales Conditions (shown ONLY when a valid published page URL is configured)
 *   4. Section 04 — Dealership Advantages (shown ONLY when verified owner-approved items exist)
 *   5. Section 05 — FAQ (shown ONLY when approved FAQ items are configured, page 1)
 *   6. Section 06 — Final CTA (links to existing Request Page & Contact Page)
 *
 * Expected `$args`:
 *   - `term` (\WP_Term) Verified `product_brand` term with slug `fownix`.
 *
 * @package Yktmvm\Presentation\Brand
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$term = $args['term'] ?? get_queried_object();
if (! ($term instanceof \WP_Term) || $term->taxonomy !== 'product_brand' || $term->slug !== 'fownix') {
    return;
}

get_header();

$core     = yktmvm_core_adapter();
$settings = yktmvm_kernel()->settings();

$shopUrl            = $core->getShopUrl();
$salesConditionsUrl = $core->getSalesConditionsPageUrl();
$requestUrl         = $core->getRequestPageUrl();
$contactUrl         = $core->resolveThemePageUrl('pages.contact_id', 'page-templates/template-contact.php', '/contact/');

$currentPage = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
$isPaged     = is_paged() || $currentPage > 1;
$brandName   = trim((string) $term->name);
if ($brandName === '') {
    $brandName = __('فونیکس', 'yktmvm');
}

// Section 01 Hero content: configured Theme Settings -> verified term fallback -> restrained factual line
$configuredHeroIntro = trim((string) $settings->get('brand_archive.fownix_hero_intro', ''));
$heroIntroHtml       = '';
if ($configuredHeroIntro !== '') {
    $heroIntroHtml = wpautop(esc_html($configuredHeroIntro));
} else {
    $rawTermDesc = trim((string) $term->description);
    if (trim(wp_strip_all_tags($rawTermDesc)) !== '') {
        $safeTermDesc  = wp_kses_post($rawTermDesc);
        $heroIntroHtml = function_exists('wc_format_content')
            ? (string) wc_format_content($safeTermDesc)
            : wpautop($safeTermDesc);
    }
}

if ($heroIntroHtml === '') {
    $heroIntroHtml = '<p>' . esc_html(sprintf(
        /* translators: %s: brand name */
        __('مشاهده مدل‌های برند %s، بررسی وضعیت عرضه و مشخصات فنی هر خودرو و ثبت درخواست آنلاین در نمایندگی ۵۰۱ اصفهان.', 'yktmvm'),
        $brandName
    )) . '</p>';
}

// Section 01 Hero image: configured Theme Settings URL -> verified term thumbnail -> no-media editorial layout
$configuredHeroImageUrl = trim((string) $settings->get('brand_archive.fownix_hero_image_url', ''));
$heroImageHtml          = '';
$lcpImageAssigned       = false;

if ($configuredHeroImageUrl !== '') {
    $heroImageId = function_exists('attachment_url_to_postid')
        ? (int) attachment_url_to_postid($configuredHeroImageUrl)
        : 0;

    if ($heroImageId > 0) {
        $heroAlt = trim((string) get_post_meta($heroImageId, '_wp_attachment_image_alt', true));
        if ($heroAlt === '') {
            $heroAlt = sprintf(
                /* translators: %s: brand name */
                __('نمای رسمی خودروهای %s', 'yktmvm'),
                $brandName
            );
        }
        $heroImageHtml = (string) wp_get_attachment_image($heroImageId, 'large', false, [
            'class'         => 'yktmvm-fownix-hero__img',
            'alt'           => $heroAlt,
            'sizes'         => '(max-width: 1024px) calc(100vw - 32px), 560px',
            'loading'       => 'eager',
            'decoding'      => 'sync',
            'fetchpriority' => 'high',
        ]);
    } else {
        $safeHeroUrl = \Yktmvm\Integration\CoreAdapter::sanitizeSafeUrl($configuredHeroImageUrl);
        if ($safeHeroUrl !== '') {
            $heroImageHtml = sprintf(
                '<img class="yktmvm-fownix-hero__img" src="%1$s" alt="%2$s" loading="eager" decoding="sync" fetchpriority="high" />',
                esc_url($safeHeroUrl),
                esc_attr(sprintf(
                    /* translators: %s: brand name */
                    __('نمای رسمی خودروهای %s', 'yktmvm'),
                    $brandName
                ))
            );
        }
    }
}

if ($heroImageHtml === '') {
    $termThumbId = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
    if ($termThumbId > 0) {
        $termAlt = trim((string) get_post_meta($termThumbId, '_wp_attachment_image_alt', true));
        if ($termAlt === '') {
            $termAlt = $brandName;
        }
        $heroImageHtml = (string) wp_get_attachment_image($termThumbId, 'large', false, [
            'class'         => 'yktmvm-fownix-hero__img',
            'alt'           => $termAlt,
            'sizes'         => '(max-width: 1024px) calc(100vw - 32px), 560px',
            'loading'       => 'eager',
            'decoding'      => 'sync',
            'fetchpriority' => 'high',
        ]);
    }
}

if ($heroImageHtml !== '') {
    $lcpImageAssigned = true;
}

// Resolve catalog totals from native WP main query (zero duplicate product query)
global $wp_query;
$foundPosts      = ($wp_query instanceof \WP_Query) ? max(0, (int) $wp_query->found_posts) : 0;
$maxNumPages     = ($wp_query instanceof \WP_Query) ? max(1, (int) $wp_query->max_num_pages) : 1;
$configuredSpecs = $settings->getConfiguredBrandArchiveSpecs();

// Breadcrumbs aligned strictly with SeoCompatibility::buildBreadcrumbItems()
$crumbs = [
    ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
    ['label' => __('خودروها', 'yktmvm'), 'url' => $shopUrl],
    ['label' => $brandName, 'url' => ''],
];

// Section 04: Verified Dealership Advantages (zero fabrication — empty by default until owner supplies approved items)
$rawAdvantages      = apply_filters('yktmvm_fownix_verified_advantages', []);
$verifiedAdvantages = [];
if (is_array($rawAdvantages)) {
    foreach ($rawAdvantages as $adv) {
        if (! is_array($adv)) {
            continue;
        }
        $advTitle = (isset($adv['title']) && is_scalar($adv['title']))
            ? trim((string) $adv['title'])
            : '';
        $advDesc  = (isset($adv['description']) && is_scalar($adv['description']))
            ? trim((string) $adv['description'])
            : '';
        if ($advTitle !== '' && $advDesc !== '') {
            $verifiedAdvantages[] = [
                'title'       => $advTitle,
                'description' => $advDesc,
            ];
        }
    }
}

// Section 05: Configured FAQ items from Phase 02 Theme Settings
$rawFaqItems = $settings->get('brand_archive.fownix_faq_items', []);
$faqItems    = is_array($rawFaqItems) ? $rawFaqItems : [];
?>

<!-- Section 01: Brand Hero / Introduction -->
<section class="yktmvm-fownix-hero" aria-labelledby="yktmvm-fownix-page-title">
    <div class="yktmvm-container">
        <?php ComponentRenderer::renderBreadcrumbs($crumbs); ?>

        <div class="yktmvm-fownix-hero__grid<?php echo $heroImageHtml === '' ? ' yktmvm-fownix-hero__grid--single' : ''; ?>">
            <div class="yktmvm-fownix-hero__content">
                <p class="yktmvm-eyebrow yktmvm-fownix-hero__eyebrow">
                    <?php esc_html_e('کاتالوگ رسمی برند', 'yktmvm'); ?>
                </p>

                <h1 id="yktmvm-fownix-page-title" class="yktmvm-fownix-hero__title">
                    <?php
                    echo esc_html(sprintf(
                        /* translators: %s: brand name */
                        __('خودروهای %s', 'yktmvm'),
                        $brandName
                    ));
                    ?>
                </h1>

                <div class="yktmvm-fownix-hero__intro yktmvm-prose">
                    <?php echo $heroIntroHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized via wpautop(esc_html()) or wc_format_content(wp_kses_post()). ?>
                </div>

                <div class="yktmvm-fownix-hero__actions">
                    <a class="yktmvm-btn yktmvm-btn--primary" href="#fownix-vehicles">
                        <span><?php esc_html_e('مشاهده خودروها', 'yktmvm'); ?></span>
                        <?php echo ComponentRenderer::icon('arrow-left', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </a>

                    <?php if ($salesConditionsUrl !== '') : ?>
                        <a class="yktmvm-btn yktmvm-btn--ghost" href="<?php echo esc_url($salesConditionsUrl); ?>">
                            <span><?php esc_html_e('شرایط فروش', 'yktmvm'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($heroImageHtml !== '') : ?>
                <figure class="yktmvm-fownix-hero__media">
                    <?php echo $heroImageHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </figure>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Section 02: Vehicle Catalog (Native WooCommerce Main Loop & Pagination) -->
<section
    id="fownix-vehicles"
    class="yktmvm-section yktmvm-fownix-catalog"
    aria-labelledby="yktmvm-fownix-catalog-heading"
>
    <div class="yktmvm-container">
        <header class="yktmvm-fownix-section-head">
            <div class="yktmvm-fownix-section-head__text">
                <p class="yktmvm-eyebrow"><?php esc_html_e('سبد محصولات', 'yktmvm'); ?></p>
                <h2 id="yktmvm-fownix-catalog-heading" class="yktmvm-fownix-section-head__title">
                    <?php
                    echo esc_html(sprintf(
                        /* translators: %s: brand name */
                        __('مدل‌های %s', 'yktmvm'),
                        $brandName
                    ));
                    ?>
                </h2>
            </div>

            <?php if ($foundPosts > 0) : ?>
                <p class="yktmvm-fownix-catalog__count" role="status">
                    <?php
                    if ($isPaged && $maxNumPages > 1) {
                        echo esc_html(sprintf(
                            /* translators: 1: total vehicle count, 2: current page, 3: total pages */
                            __('%1$s مدل — صفحه %2$s از %3$s', 'yktmvm'),
                            number_format_i18n($foundPosts),
                            number_format_i18n($currentPage),
                            number_format_i18n($maxNumPages)
                        ));
                    } else {
                        echo esc_html(sprintf(
                            /* translators: %s: total vehicle count */
                            __('%s مدل ثبت‌شده', 'yktmvm'),
                            number_format_i18n($foundPosts)
                        ));
                    }
                    ?>
                </p>
            <?php endif; ?>
        </header>

        <?php if (function_exists('wc_print_notices')) : ?>
            <div class="yktmvm-fownix-catalog__notices">
                <?php wc_print_notices(); ?>
            </div>
        <?php endif; ?>

        <?php if (have_posts()) : ?>
            <div class="yktmvm-fownix-grid">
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

                    get_template_part('template-parts/brand/fownix-vehicle-card', null, [
                        'product'          => ($loopProduct instanceof \WC_Product) ? $loopProduct : null,
                        'product_id'       => $loopProductId,
                        'configured_specs' => $configuredSpecs,
                        'eager'            => $isEagerCard,
                        'heading_tag'      => 'h3',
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
                'screen_reader_text' => __('صفحه‌بندی خودروهای فونیکس', 'yktmvm'),
                'aria_label'         => __('صفحه‌بندی خودروهای فونیکس', 'yktmvm'),
                'class'              => 'yktmvm-pagination',
                'add_args'           => ! empty($paginationArgs) ? $paginationArgs : false,
            ]);
            ?>
        <?php else : ?>
            <div class="yktmvm-empty-box yktmvm-fownix-empty" role="status">
                <h3 class="yktmvm-empty-box__title">
                    <?php esc_html_e('در حال حاضر خودرویی در این بخش ثبت نشده است', 'yktmvm'); ?>
                </h3>
                <p class="yktmvm-empty-box__desc">
                    <?php esc_html_e('می‌توانید فهرست کامل خودروهای نمایندگی را مشاهده کنید یا برای دریافت اطلاعات بیشتر درخواست خود را ثبت نمایید.', 'yktmvm'); ?>
                </p>
                <div class="yktmvm-fownix-empty__actions">
                    <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($shopUrl); ?>">
                        <?php esc_html_e('مشاهده همه خودروها', 'yktmvm'); ?>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($salesConditionsUrl !== '') : ?>
<!-- Section 03: Sales Conditions (Rendered strictly when a valid published page URL is configured) -->
<section
    class="yktmvm-section yktmvm-section--white yktmvm-fownix-sales"
    aria-labelledby="yktmvm-fownix-sales-heading"
>
    <div class="yktmvm-container">
        <div class="yktmvm-fownix-sales__card">
            <div class="yktmvm-fownix-sales__body">
                <p class="yktmvm-eyebrow"><?php esc_html_e('اطلاعات فروش', 'yktmvm'); ?></p>
                <h2 id="yktmvm-fownix-sales-heading" class="yktmvm-fownix-sales__title">
                    <?php esc_html_e('شرایط فروش خودروهای فونیکس', 'yktmvm'); ?>
                </h2>
                <p class="yktmvm-fownix-sales__desc">
                    <?php esc_html_e('برای مشاهده جزئیات به‌روز بخشنامه‌ها و شرایط فروش رسمی، به صفحه اختصاصی شرایط فروش مراجعه کنید.', 'yktmvm'); ?>
                </p>
            </div>
            <div class="yktmvm-fownix-sales__action">
                <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($salesConditionsUrl); ?>">
                    <span><?php esc_html_e('مشاهده شرایط فروش', 'yktmvm'); ?></span>
                    <?php echo ComponentRenderer::icon('arrow-left', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (! empty($verifiedAdvantages) && ! $isPaged) : ?>
<!-- Section 04: Dealership Advantages (Rendered strictly when verified owner-approved items exist) -->
<section
    class="yktmvm-section yktmvm-section--surface yktmvm-fownix-advantages"
    aria-labelledby="yktmvm-fownix-advantages-heading"
>
    <div class="yktmvm-container">
        <header class="yktmvm-fownix-section-head">
            <div class="yktmvm-fownix-section-head__text">
                <p class="yktmvm-eyebrow"><?php esc_html_e('نمایندگی رسمی ۵۰۱ اصفهان', 'yktmvm'); ?></p>
                <h2 id="yktmvm-fownix-advantages-heading" class="yktmvm-fownix-section-head__title">
                    <?php esc_html_e('مزایای خرید از نمایندگی فونیکس ۵۰۱', 'yktmvm'); ?>
                </h2>
            </div>
        </header>

        <div class="yktmvm-fownix-advantages__grid">
            <?php foreach ($verifiedAdvantages as $advItem) : ?>
                <article class="yktmvm-fownix-adv-card">
                    <span class="yktmvm-fownix-adv-card__icon" aria-hidden="true">
                        <?php echo ComponentRenderer::icon('shield-check', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                    <h3 class="yktmvm-fownix-adv-card__title"><?php echo esc_html($advItem['title']); ?></h3>
                    <p class="yktmvm-fownix-adv-card__desc"><?php echo esc_html($advItem['description']); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
// Section 05: FAQ (Rendered strictly when approved items are configured in Theme Settings, page 1 only)
if (! $isPaged && ! empty($faqItems)) {
    get_template_part('template-parts/brand/fownix-faq', null, [
        'items'      => $faqItems,
        'brand_name' => $brandName,
    ]);
}
?>

<!-- Section 06: Final CTA (Unified Request Page & Contact Page) -->
<section
    class="yktmvm-section yktmvm-section--white yktmvm-fownix-cta"
    aria-labelledby="yktmvm-fownix-cta-heading"
>
    <div class="yktmvm-container">
        <div class="yktmvm-fownix-cta__box">
            <div class="yktmvm-fownix-cta__content">
                <p class="yktmvm-eyebrow"><?php esc_html_e('ثبت درخواست و مشاوره', 'yktmvm'); ?></p>
                <h2 id="yktmvm-fownix-cta-heading" class="yktmvm-fownix-cta__title">
                    <?php esc_html_e('آماده ثبت درخواست یا دریافت راهنمایی تخصصی هستید؟', 'yktmvm'); ?>
                </h2>
                <p class="yktmvm-fownix-cta__desc">
                    <?php esc_html_e('درخواست خود را به‌صورت آنلاین ثبت کنید یا از طریق صفحه تماس با کارشناسان فروش نمایندگی فونیکس ۵۰۱ در ارتباط باشید.', 'yktmvm'); ?>
                </p>
            </div>

            <div class="yktmvm-fownix-cta__actions">
                <?php if ($requestUrl !== '') : ?>
                    <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($requestUrl); ?>">
                        <?php echo ComponentRenderer::icon('request', 17); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <span><?php esc_html_e('ثبت درخواست', 'yktmvm'); ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($contactUrl !== '') : ?>
                    <a class="yktmvm-btn yktmvm-btn--ghost" href="<?php echo esc_url($contactUrl); ?>">
                        <?php echo ComponentRenderer::icon('phone', 17); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <span><?php esc_html_e('تماس با نمایندگی', 'yktmvm'); ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php
get_footer();
