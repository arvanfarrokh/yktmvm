<?php
/**
 * FOWNIX 501 — Layer C Component: Reusable Automotive Vehicle / Product Card.
 *
 * Hierarchy:
 *   1. Responsive vehicle image (`wp_get_attachment_image`, `yktmvm-vehicle-card`)
 *   2. Authoritative brand label (`product_brand` via `yktmvm-core` `CatalogService`)
 *   3. Vehicle title
 *   4. Available vehicle metadata (alternative model name, category, SKU)
 *   5. Explicit color-coded sales-type badges (omitted when unassigned)
 *   6. Real price or inquiry fallback
 *   7. Primary request CTA (preserving WooCommerce unified request workflow) + vehicle details CTA
 *
 * Optional `$args`:
 *   - `product`      (\WC_Product|null)
 *   - `product_id`   (int)
 *   - `catalog_data` (array|null) Pre-resolved DTO from `CoreAdapter::getProductCatalogData()`
 *   - `eager`        (bool) Set true ONLY for genuinely above-the-fold LCP cards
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
$permalink   = (string) $productObj->get_permalink();
$title       = $productObj->get_name();
$imageId     = (int) $productObj->get_image_id();
$isEager     = ! empty($args['eager']);
$headingTag  = isset($args['heading_tag']) && in_array($args['heading_tag'], ['h2', 'h3', 'h4'], true)
    ? (string) $args['heading_tag']
    : 'h3';

$catalogData = (isset($args['catalog_data']) && is_array($args['catalog_data']))
    ? $args['catalog_data']
    : $core->getProductCatalogData($productId);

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

// Assemble clean secondary metadata without repeating brand name or product title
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
        'class'    => 'yktmvm-vehicle-card__img',
        'alt'      => $altText,
        'sizes'    => '(max-width: 720px) calc(100vw - 32px), (max-width: 1024px) calc(50vw - 36px), 400px',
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
<article class="yktmvm-vehicle-card">
    <a
        class="yktmvm-vehicle-card__media"
        href="<?php echo esc_url($permalink); ?>"
        <?php if ($imageHtml === '') : ?>
            aria-label="<?php echo esc_attr($detailsAriaLabel); ?>"
        <?php endif; ?>
    >
        <?php if ($imageHtml !== '') : ?>
            <?php echo $imageHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php else : ?>
            <div class="yktmvm-vehicle-card__fallback" aria-hidden="true">
                <?php echo ComponentRenderer::icon('car', 32); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <span><?php echo esc_html($title); ?></span>
            </div>
        <?php endif; ?>
    </a>

    <div class="yktmvm-vehicle-card__body">
        <?php if ($brandName !== '') : ?>
            <p class="yktmvm-vehicle-card__brand"><?php echo esc_html($brandName); ?></p>
        <?php endif; ?>

        <<?php echo $headingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="yktmvm-vehicle-card__title">
            <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
        </<?php echo $headingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

        <?php if (! empty($metaItems)) : ?>
            <div class="yktmvm-meta-row yktmvm-vehicle-card__meta">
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

        <?php if (! empty($salesTypes)) : ?>
            <ul class="yktmvm-sales-badges" aria-label="<?php esc_attr_e('شرایط فروش فعال', 'yktmvm'); ?>">
                <?php foreach ($salesTypes as $badge) : ?>
                    <li class="yktmvm-sales-badge yktmvm-sales-badge--<?php echo esc_attr(sanitize_html_class($badge['slug'])); ?>">
                        <span class="yktmvm-sales-badge__dot" aria-hidden="true"></span>
                        <span><?php echo esc_html($badge['label']); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($hasPrice) : ?>
            <p class="yktmvm-vehicle-card__price">
                <?php echo wp_kses_post($productObj->get_price_html()); ?>
            </p>
        <?php else : ?>
            <p class="yktmvm-vehicle-card__price yktmvm-vehicle-card__price--inquiry">
                <?php esc_html_e('استعلام شرایط و ثبت درخواست', 'yktmvm'); ?>
            </p>
        <?php endif; ?>

        <div class="yktmvm-vehicle-card__actions">
            <a
                class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--sm yktmvm-vehicle-card__cta-primary"
                href="<?php echo esc_url($actionUrl); ?>"
                aria-label="<?php echo esc_attr($primaryAriaLabel); ?>"
            >
                <?php echo esc_html($primaryLabel); ?>
            </a>
            <a
                class="yktmvm-btn yktmvm-btn--ghost yktmvm-btn--sm yktmvm-vehicle-card__cta-details"
                href="<?php echo esc_url($permalink); ?>"
                aria-label="<?php echo esc_attr($detailsAriaLabel); ?>"
            >
                <span><?php esc_html_e('مشاهده مشخصات خودرو', 'yktmvm'); ?></span>
                <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </a>
        </div>
    </div>
</article>
