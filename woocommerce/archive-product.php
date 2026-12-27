<?php
/**
 * FOWNIX 501 — WooCommerce Vehicle & Product Archive (`woocommerce/archive-product.php`).
 *
 * Uses Layer A `SearchEngine` category discovery + reusable `product-card` component.
 *
 * @package Yktmvm\WooCommerce
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$core        = yktmvm_core_adapter();
$shopUrl     = $core->getShopUrl();
$currentTerm = is_product_taxonomy() ? get_queried_object() : null;
$categories  = $core->getAvailableCategories();
$archiveName = ($currentTerm instanceof \WP_Term)
    ? $currentTerm->name
    : (function_exists('woocommerce_page_title') ? woocommerce_page_title(false) : __('خودروهای فونیکس', 'yktmvm'));
?>

<section class="yktmvm-page-hero">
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

        <div class="yktmvm-page-hero__split">
            <div>
                <p class="yktmvm-eyebrow"><?php esc_html_e('کاتالوگ رسمی نمایندگی ۵۰۱ اصفهان', 'yktmvm'); ?></p>
                <h1 class="yktmvm-page-hero__title"><?php echo esc_html((string) $archiveName); ?></h1>
                <?php if ($currentTerm instanceof \WP_Term && trim($currentTerm->description) !== '') : ?>
                    <p class="yktmvm-page-hero__desc"><?php echo esc_html(wp_strip_all_tags($currentTerm->description)); ?></p>
                <?php else : ?>
                    <p class="yktmvm-page-hero__desc">
                        <?php esc_html_e('مدل‌های فونیکس و خدمات نمایندگی را بررسی کنید و با انتخاب گزینه «درخواست»، فرایند ثبت سفارش خود را در یک صفحه تکمیل نمایید.', 'yktmvm'); ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="yktmvm-archive-toolbar">
                <?php if (function_exists('woocommerce_catalog_ordering')) : ?>
                    <div class="yktmvm-archive-ordering">
                        <?php woocommerce_catalog_ordering(); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (! empty($categories)) : ?>
            <nav class="yktmvm-filter-bar" aria-label="<?php esc_attr_e('دسته‌بندی خودروها و خدمات', 'yktmvm'); ?>">
                <a
                    class="yktmvm-seg-btn<?php echo ! ($currentTerm instanceof \WP_Term) ? ' is-active' : ''; ?>"
                    href="<?php echo esc_url($shopUrl); ?>"
                >
                    <?php esc_html_e('همه مدل‌ها', 'yktmvm'); ?>
                </a>
                <?php foreach ($categories as $cat) :
                    $termObj  = get_term_by('slug', $cat['slug'], 'product_cat');
                    $termLink = ($termObj instanceof \WP_Term) ? get_term_link($termObj) : '';
                    if (! is_string($termLink) || $termLink === '') {
                        continue;
                    }
                    $isActive = ($currentTerm instanceof \WP_Term && $currentTerm->slug === $cat['slug']);
                    ?>
                    <a
                        class="yktmvm-seg-btn<?php echo $isActive ? ' is-active' : ''; ?>"
                        href="<?php echo esc_url($termLink); ?>"
                    >
                        <?php echo esc_html($cat['name']); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>

<section class="yktmvm-section yktmvm-section--surface">
    <div class="yktmvm-container">
        <?php
        if (function_exists('wc_print_notices')) {
            wc_print_notices();
        }
        ?>

        <?php if (have_posts()) : ?>
            <div class="yktmvm-grid yktmvm-grid--3">
                <?php
                while (have_posts()) :
                    the_post();
                    yktmvm_component('product-card', ['product_id' => get_the_ID()]);
                endwhile;
                ?>
            </div>

            <?php
            the_posts_pagination([
                'mid_size'  => 2,
                'prev_text' => __('صفحه قبل', 'yktmvm'),
                'next_text' => __('صفحه بعد', 'yktmvm'),
                'class'     => 'yktmvm-pagination',
            ]);
            ?>
        <?php else : ?>
            <div class="yktmvm-empty-box">
                <h2 class="yktmvm-empty-box__title"><?php esc_html_e('در حال حاضر خودرویی در این دسته ثبت نشده است', 'yktmvm'); ?></h2>
                <p class="yktmvm-empty-box__desc"><?php esc_html_e('می‌توانید به فهرست کامل مدل‌ها بازگردید یا از جستجوی تخصصی استفاده کنید.', 'yktmvm'); ?></p>
                <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($shopUrl); ?>">
                    <?php esc_html_e('مشاهده همه مدل‌ها', 'yktmvm'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
get_footer();
