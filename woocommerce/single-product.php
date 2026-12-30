<?php
/**
 * FOWNIX 501 — Single Vehicle / Product Detail Page (`woocommerce/single-product.php`).
 *
 * Contiguous automotive purchase/request module preserving native WooCommerce variations,
 * genuine add-to-cart («درخواست») + auto-redirect, real gallery, real attributes table, and related models.
 * Zero invented specifications, warranties, or prices.
 *
 * @package Yktmvm\WooCommerce
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

get_header();

while (have_posts()) :
    the_post();
    global $product;
    if (! ($product instanceof \WC_Product) && function_exists('wc_get_product')) {
        $product = wc_get_product(get_the_ID());
    }
    if (! ($product instanceof \WC_Product)) {
        continue;
    }

    $productId   = $product->get_id();
    $cats        = get_the_terms($productId, 'product_cat');
    $primaryCat  = (is_array($cats) && ! is_wp_error($cats) && $cats[0] instanceof \WP_Term) ? $cats[0] : null;
    $rawPrice    = $product->get_price();
    $hasPrice    = ($rawPrice !== '' && (float) $rawPrice > 0);
    $attributes  = $product->get_attributes();
    $description = trim((string) get_the_content());
    $relatedIds  = function_exists('wc_get_related_products') ? wc_get_related_products($productId, 3) : [];
    ?>

    <article id="product-<?php echo esc_attr((string) $productId); ?>" <?php wc_product_class('yktmvm-pdp', $product); ?>>
        <section class="yktmvm-pdp__top">
            <div class="yktmvm-container">
                <?php
                $crumbs = [
                    ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
                    ['label' => __('خودروها', 'yktmvm'), 'url' => yktmvm_core_adapter()->getShopUrl()],
                ];
                if ($primaryCat instanceof \WP_Term) {
                    $catLink = get_term_link($primaryCat);
                    if (is_string($catLink)) {
                        $crumbs[] = ['label' => $primaryCat->name, 'url' => $catLink];
                    }
                }
                $crumbs[] = ['label' => $product->get_name(), 'url' => ''];
                ComponentRenderer::renderBreadcrumbs($crumbs);

                if (function_exists('wc_print_notices')) {
                    wc_print_notices();
                }
                ?>

                <div class="yktmvm-pdp__grid">
                    <!-- Gallery Column -->
                    <div class="yktmvm-pdp__gallery">
                        <?php
                        if (function_exists('woocommerce_show_product_images')) {
                            woocommerce_show_product_images();
                        }
                        ?>
                    </div>

                    <!-- Contiguous Request & Summary Module -->
                    <div class="yktmvm-pdp__summary">
                        <div class="yktmvm-meta-row">
                            <?php if ($primaryCat instanceof \WP_Term) : ?>
                                <span class="yktmvm-meta-accent"><?php echo esc_html($primaryCat->name); ?></span>
                            <?php endif; ?>
                            <?php if ($primaryCat instanceof \WP_Term && $product->get_sku() !== '') : ?>
                                <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                            <?php endif; ?>
                            <?php if ($product->get_sku() !== '') : ?>
                                <span class="yktmvm-meta-muted yktmvm-ltr-inline" dir="ltr">
                                    <?php echo esc_html__('کد:', 'yktmvm') . ' ' . esc_html($product->get_sku()); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h1 class="yktmvm-pdp__title"><?php echo esc_html($product->get_name()); ?></h1>

                        <?php if ($hasPrice) : ?>
                            <div class="yktmvm-pdp__price">
                                <?php echo wp_kses_post($product->get_price_html()); ?>
                            </div>
                        <?php else : ?>
                            <p class="yktmvm-pdp__inquiry">
                                <?php esc_html_e('ثبت درخواست رسمی جهت استعلام شرایط فروش، ثبت‌نام یا خدمات در نمایندگی فونیکس ۵۰۱', 'yktmvm'); ?>
                            </p>
                        <?php endif; ?>

                        <?php
                        ComponentRenderer::render('market-price', [
                            'product'    => $product,
                            'product_id' => $productId,
                        ]);
                        ?>

                        <?php if ($product->get_short_description() !== '') : ?>
                            <div class="yktmvm-pdp__excerpt yktmvm-prose">
                                <?php echo wp_kses_post(apply_filters('woocommerce_short_description', $product->get_short_description())); ?>
                            </div>
                        <?php endif; ?>

                        <!-- Genuine WooCommerce Add-to-Cart («درخواست») Form supporting Simple & Variable products -->
                        <div class="yktmvm-pdp__form-wrap">
                            <?php
                            if (function_exists('woocommerce_template_single_add_to_cart')) {
                                woocommerce_template_single_add_to_cart();
                            }
                            ?>
                        </div>

                        <p class="yktmvm-pdp__note">
                            <?php esc_html_e('پس از کلیک روی «درخواست»، به صفحه یکپارچه ثبت درخواست هدایت می‌شوید تا نوع درخواست (ثبت نام، سرویس، خرید و فروش یا طرح جایگزینی) را انتخاب و نهایی کنید.', 'yktmvm'); ?>
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <?php if (! empty($attributes) || $description !== '') : ?>
            <section class="yktmvm-section yktmvm-section--surface">
                <div class="yktmvm-container yktmvm-pdp__details">
                    <?php if (! empty($attributes)) : ?>
                        <div class="yktmvm-pdp__specs">
                            <h2 class="yktmvm-section-head__title"><?php esc_html_e('مشخصات و ویژگی‌ها', 'yktmvm'); ?></h2>
                            <dl class="yktmvm-specs-table">
                                <?php foreach ($attributes as $attribute) :
                                    if (! ($attribute instanceof \WC_Product_Attribute) || ! $attribute->get_visible()) {
                                        continue;
                                    }
                                    $attrName = wc_attribute_label($attribute->get_name(), $product);
                                    $values   = $attribute->is_taxonomy()
                                        ? wc_get_product_terms($productId, $attribute->get_name(), ['fields' => 'names'])
                                        : $attribute->get_options();
                                    $valText  = is_array($values) ? implode('، ', array_map('strval', $values)) : '';
                                    if ($valText === '') {
                                        continue;
                                    }
                                    ?>
                                    <div class="yktmvm-specs-table__row">
                                        <dt><?php echo esc_html($attrName); ?></dt>
                                        <dd><?php echo esc_html($valText); ?></dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                        </div>
                    <?php endif; ?>

                    <?php if ($description !== '') : ?>
                        <div class="yktmvm-pdp__description">
                            <h2 class="yktmvm-section-head__title"><?php esc_html_e('توضیحات تکمیلی', 'yktmvm'); ?></h2>
                            <div class="yktmvm-prose">
                                <?php the_content(); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (! empty($relatedIds)) : ?>
            <section class="yktmvm-section" aria-labelledby="yktmvm-related-title">
                <div class="yktmvm-container">
                    <header class="yktmvm-section-head">
                        <p class="yktmvm-eyebrow"><?php esc_html_e('پیشنهادهای مشابه', 'yktmvm'); ?></p>
                        <h2 id="yktmvm-related-title" class="yktmvm-section-head__title">
                            <?php esc_html_e('سایر مدل‌ها و خدمات مرتبط', 'yktmvm'); ?>
                        </h2>
                    </header>
                    <div class="yktmvm-grid yktmvm-grid--3">
                        <?php foreach ($relatedIds as $relId) : ?>
                            <?php yktmvm_component('product-card', ['product_id' => (int) $relId]); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </article>
<?php
endwhile;

get_footer();
