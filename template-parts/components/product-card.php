<?php
/**
 * FOWNIX 501 — Layer C Component: Reusable Automotive Vehicle / Product Card.
 *
 * Leads with clean 4:3 vehicle imagery, quiet unboxed category metadata, title, real price (when set),
 * and genuine WooCommerce «درخواست» action URL.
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

$productId   = $productObj->get_id();
$permalink   = (string) $productObj->get_permalink();
$title       = $productObj->get_name();
$imageId     = (int) $productObj->get_image_id();
$imageUrl    = $imageId > 0 ? (string) wp_get_attachment_image_url($imageId, 'yktmvm-vehicle-card') : '';
$cats        = get_the_terms($productId, 'product_cat');
$catName     = (is_array($cats) && ! is_wp_error($cats) && $cats[0] instanceof \WP_Term) ? $cats[0]->name : '';
$rawPrice    = $productObj->get_price();
$hasPrice    = ($rawPrice !== '' && (float) $rawPrice > 0);
$actionLabel = yktmvm_core_adapter()->getActionLabel();
$isDirectAdd = $productObj->is_type('simple') && $productObj->is_purchasable() && $productObj->is_in_stock();
$actionUrl   = $isDirectAdd ? $productObj->add_to_cart_url() : $permalink;
?>
<article class="yktmvm-vehicle-card">
    <a class="yktmvm-vehicle-card__media" href="<?php echo esc_url($permalink); ?>">
        <?php if ($imageUrl !== '') : ?>
            <img
                src="<?php echo esc_url($imageUrl); ?>"
                alt="<?php echo esc_attr($title); ?>"
                class="yktmvm-vehicle-card__img"
                loading="lazy"
                referrerpolicy="no-referrer"
            />
        <?php else : ?>
            <div class="yktmvm-vehicle-card__fallback" aria-hidden="true">
                <?php echo ComponentRenderer::icon('car', 32); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <span><?php echo esc_html($title); ?></span>
            </div>
        <?php endif; ?>
    </a>

    <div class="yktmvm-vehicle-card__body">
        <?php if ($catName !== '' || $productObj->get_sku() !== '') : ?>
            <div class="yktmvm-meta-row">
                <?php if ($catName !== '') : ?>
                    <span class="yktmvm-meta-accent"><?php echo esc_html($catName); ?></span>
                <?php endif; ?>
                <?php if ($catName !== '' && $productObj->get_sku() !== '') : ?>
                    <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                <?php endif; ?>
                <?php if ($productObj->get_sku() !== '') : ?>
                    <span class="yktmvm-meta-muted yktmvm-ltr-inline" dir="ltr"><?php echo esc_html($productObj->get_sku()); ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <h3 class="yktmvm-vehicle-card__title">
            <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
        </h3>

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
                class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--sm"
                href="<?php echo esc_url($actionUrl); ?>"
            >
                <?php echo esc_html($actionLabel); ?>
            </a>
            <a class="yktmvm-link-inline" href="<?php echo esc_url($permalink); ?>">
                <span><?php esc_html_e('مشخصات', 'yktmvm'); ?></span>
                <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </a>
        </div>
    </div>
</article>
