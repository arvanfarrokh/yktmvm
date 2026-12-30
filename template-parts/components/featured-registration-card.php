<?php
/**
 * FOWNIX 501 — Layer C Component: Reusable Featured Registration Vehicle Card.
 *
 * Full-width horizontal desktop card (gracefully stacking vertically on tablet/mobile)
 * for WooCommerce vehicles explicitly marked registration-open in `yktmvm-core`.
 *
 * Strictly static vertical-stack presentation (no carousel, no slider, no horizontal scroll,
 * no JavaScript layout behavior). Consumes canonical catalog DTO via `CoreAdapter`.
 *
 * Expected `$args`:
 *   - `product`      (\WC_Product|null)
 *   - `product_id`   (int)
 *   - `catalog_data` (array|null) Pre-resolved DTO from `CoreAdapter::getProductCatalogData()`
 *   - `eager`        (bool) Set true ONLY for the first genuinely above-the-fold featured card
 *   - `heading_tag`  (string) One of `h2`, `h3`, `h4` (default `h3`)
 *
 * @package Yktmvm\Presentation
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$productObj = $args['product'] ?? null;
if (! ($productObj instanceof \WC_Product)) {
    $pid = (int) ($args['product_id'] ?? get_the_ID());
    if ($pid > 0 && function_exists('wc_get_product')) {
        $productObj = wc_get_product($pid);
    }
}

if (! ($productObj instanceof \WC_Product) || ! $productObj->is_visible()) {
    return;
}

$core        = yktmvm_core_adapter();
$productId   = $productObj->get_id();
$catalogData = (isset($args['catalog_data']) && is_array($args['catalog_data']))
    ? $args['catalog_data']
    : $core->getProductCatalogData($productId);

// Guard: render only vehicles explicitly marked registration-open in yktmvm-core
if (empty($catalogData['registration_open'])) {
    return;
}

$permalink  = (string) $productObj->get_permalink();
$title      = $productObj->get_name();
$imageId    = (int) $productObj->get_image_id();
$isEager    = ! empty($args['eager']);
$headingTag = isset($args['heading_tag']) && in_array($args['heading_tag'], ['h2', 'h3', 'h4'], true)
    ? (string) $args['heading_tag']
    : 'h3';

$brand     = (isset($catalogData['brand']) && is_array($catalogData['brand'])) ? $catalogData['brand'] : null;
$brandName = ($brand !== null && isset($brand['name']) && is_string($brand['name'])) ? trim($brand['name']) : '';
$otherName = (isset($catalogData['other_name']) && is_string($catalogData['other_name'])) ? trim($catalogData['other_name']) : '';

$salesTypes = [];
if (isset($catalogData['sales_types']) && is_array($catalogData['sales_types'])) {
    foreach ($catalogData['sales_types'] as $st) {
        if (! is_array($st) || empty($st['slug']) || empty($st['label'])) {
            continue;
        }
        $slug  = sanitize_key((string) $st['slug']);
        $label = trim((string) $st['label']);
        if ($slug !== '' && $label !== '') {
            $salesTypes[] = [
                'slug'  => $slug,
                'label' => $label,
            ];
        }
    }
}

$cats    = get_the_terms($productId, 'product_cat');
$catName = (is_array($cats) && ! is_wp_error($cats) && isset($cats[0]) && $cats[0] instanceof \WP_Term)
    ? trim($cats[0]->name)
    : '';
$sku     = trim((string) $productObj->get_sku());

$toLower = static fn (string $v): string => function_exists('mb_strtolower') ? mb_strtolower($v, 'UTF-8') : strtolower($v);

$metaItems = [];
if ($otherName !== '' && $toLower($otherName) !== $toLower($title)) {
    $metaItems[] = ['text' => $otherName, 'ltr' => false];
}
if ($catName !== '' && ($brandName === '' || $toLower($catName) !== $toLower($brandName))) {
    $metaItems[] = ['text' => $catName, 'ltr' => false];
}
if ($sku !== '') {
    $metaItems[] = ['text' => $sku, 'ltr' => true];
}

// Concise real excerpt only when product short description exists (zero fabricated text)
$rawExcerpt = trim(wp_strip_all_tags(strip_shortcodes((string) $productObj->get_short_description())));
$summary    = $rawExcerpt !== '' ? wp_trim_words($rawExcerpt, 28, '…') : '';

$rawPrice       = $productObj->get_price();
$hasPrice       = ($rawPrice !== '' && (float) $rawPrice > 0);
$rawActionLabel = $core->getActionLabel();
$primaryLabel   = ($rawActionLabel === 'درخواست') ? __('ثبت درخواست', 'yktmvm') : $rawActionLabel;
$isDirectAdd    = $productObj->is_type('simple') && $productObj->is_purchasable() && $productObj->is_in_stock();
$actionUrl      = $isDirectAdd ? $productObj->add_to_cart_url() : $permalink;

$imageHtml = '';
if ($imageId > 0) {
    $altText = trim((string) get_post_meta($imageId, '_wp_attachment_image_alt', true));
    if ($altText === '') {
        $altText = $title;
    }

    $imgAttrs = [
        'class'    => 'yktmvm-featured-reg-card__img',
        'alt'      => $altText,
        'sizes'    => '(max-width: 900px) calc(100vw - 32px), 520px',
        'loading'  => $isEager ? 'eager' : 'lazy',
        'decoding' => $isEager ? 'sync' : 'async',
    ];
    if ($isEager) {
        $imgAttrs['fetchpriority'] = 'high';
    }

    $imageHtml = wp_get_attachment_image($imageId, 'yktmvm-vehicle-card', false, $imgAttrs);
}

$primaryAriaLabel = sprintf(
    /* translators: 1: action label, 2: vehicle title */
    __('%1$s — %2$s', 'yktmvm'),
    $primaryLabel,
    $title
);
$detailsAriaLabel = sprintf(
    /* translators: %s: vehicle title */
    __('مشاهده مشخصات خودرو %s', 'yktmvm'),
    $title
);
?>
<article class="yktmvm-featured-reg-card">
    <a
        class="yktmvm-featured-reg-card__media"
        href="<?php echo esc_url($permalink); ?>"
        <?php if ($imageHtml === '') : ?>
            aria-label="<?php echo esc_attr($detailsAriaLabel); ?>"
        <?php endif; ?>
    >
        <?php if ($imageHtml !== '') : ?>
            <?php echo $imageHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php else : ?>
            <div class="yktmvm-vehicle-card__fallback yktmvm-featured-reg-card__fallback" aria-hidden="true">
                <?php echo ComponentRenderer::icon('car', 32); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <span><?php echo esc_html($title); ?></span>
            </div>
        <?php endif; ?>
    </a>

    <div class="yktmvm-featured-reg-card__body">
        <div class="yktmvm-featured-reg-card__top">
            <span class="yktmvm-reg-status">
                <span class="yktmvm-reg-status__dot" aria-hidden="true"></span>
                <span><?php esc_html_e('ثبت‌نام فعال', 'yktmvm'); ?></span>
            </span>

            <?php if ($brandName !== '') : ?>
                <span class="yktmvm-featured-reg-card__brand"><?php echo esc_html($brandName); ?></span>
            <?php endif; ?>
        </div>

        <<?php echo $headingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="yktmvm-featured-reg-card__title">
            <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
        </<?php echo $headingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

        <?php if (! empty($metaItems)) : ?>
            <div class="yktmvm-meta-row yktmvm-featured-reg-card__meta">
                <?php foreach ($metaItems as $idx => $metaItem) : ?>
                    <?php if ($idx > 0) : ?>
                        <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                    <?php endif; ?>
                    <span
                        class="yktmvm-meta-muted<?php echo $metaItem['ltr'] ? ' yktmvm-ltr-inline' : ''; ?>"
                        <?php echo $metaItem['ltr'] ? 'dir="ltr"' : ''; ?>
                    >
                        <?php echo esc_html($metaItem['text']); ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($summary !== '') : ?>
            <p class="yktmvm-featured-reg-card__summary"><?php echo esc_html($summary); ?></p>
        <?php endif; ?>

        <?php if (! empty($salesTypes)) : ?>
            <ul class="yktmvm-sales-badges yktmvm-featured-reg-card__badges" aria-label="<?php esc_attr_e('شرایط فروش فعال', 'yktmvm'); ?>">
                <?php foreach ($salesTypes as $badge) : ?>
                    <li class="yktmvm-sales-badge yktmvm-sales-badge--<?php echo esc_attr(sanitize_html_class($badge['slug'])); ?>">
                        <span class="yktmvm-sales-badge__dot" aria-hidden="true"></span>
                        <span><?php echo esc_html($badge['label']); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="yktmvm-featured-reg-card__footer">
            <div class="yktmvm-featured-reg-card__price-wrap">
                <?php if ($hasPrice) : ?>
                    <p class="yktmvm-featured-reg-card__price">
                        <?php echo wp_kses_post($productObj->get_price_html()); ?>
                    </p>
                <?php else : ?>
                    <p class="yktmvm-featured-reg-card__price yktmvm-featured-reg-card__price--inquiry">
                        <?php esc_html_e('استعلام شرایط و ثبت درخواست', 'yktmvm'); ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="yktmvm-featured-reg-card__actions">
                <a
                    class="yktmvm-btn yktmvm-btn--primary"
                    href="<?php echo esc_url($actionUrl); ?>"
                    aria-label="<?php echo esc_attr($primaryAriaLabel); ?>"
                >
                    <?php echo esc_html($primaryLabel); ?>
                </a>
                <a
                    class="yktmvm-btn yktmvm-btn--ghost"
                    href="<?php echo esc_url($permalink); ?>"
                    aria-label="<?php echo esc_attr($detailsAriaLabel); ?>"
                >
                    <span><?php esc_html_e('مشاهده مشخصات خودرو', 'yktmvm'); ?></span>
                    <?php echo ComponentRenderer::icon('arrow-left', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </a>
            </div>
        </div>
    </div>
</article>
