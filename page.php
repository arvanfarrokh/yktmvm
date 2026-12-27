<?php
/**
 * FOWNIX 501 — Standard Page Template (`page.php`).
 *
 * Cleanly hosts standard WordPress pages, WooCommerce My Account, and unified Request Checkout
 * (if embedded via `[yktmvm_request_checkout]` or assigned as WooCommerce Cart/Checkout page).
 *
 * @package Yktmvm
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$isWcAccount  = function_exists('is_account_page') && is_account_page();
$isWcCheckout = (function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout());

while (have_posts()) :
    the_post();
    $pageTitle = get_the_title();
    ?>

    <?php if ($isWcCheckout) : ?>
        <?php echo do_shortcode('[yktmvm_request_checkout]'); ?>
    <?php elseif ($isWcAccount) : ?>
        <section class="yktmvm-page-hero yktmvm-page-hero--compact">
            <div class="yktmvm-container">
                <?php
                ComponentRenderer::renderBreadcrumbs([
                    ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
                    ['label' => $pageTitle ?: __('حساب کاربری', 'yktmvm'), 'url' => ''],
                ]);
                ?>
                <h1 class="yktmvm-page-hero__title"><?php echo esc_html($pageTitle ?: __('حساب کاربری مشتریان', 'yktmvm')); ?></h1>
            </div>
        </section>

        <section class="yktmvm-section yktmvm-section--surface">
            <div class="yktmvm-container">
                <?php the_content(); ?>
            </div>
        </section>
    <?php else : ?>
        <section class="yktmvm-page-hero yktmvm-page-hero--compact">
            <div class="yktmvm-container">
                <?php
                ComponentRenderer::renderBreadcrumbs([
                    ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
                    ['label' => $pageTitle, 'url' => ''],
                ]);
                ?>
                <h1 class="yktmvm-page-hero__title"><?php the_title(); ?></h1>
            </div>
        </section>

        <section class="yktmvm-section yktmvm-section--surface">
            <div class="yktmvm-container yktmvm-container--narrow">
                <div class="yktmvm-prose">
                    <?php the_content(); ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

<?php
endwhile;

get_footer();
