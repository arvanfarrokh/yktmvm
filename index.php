<?php
/**
 * FOWNIX 501 — Fallback Index Template (`index.php`).
 *
 * @package Yktmvm
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();
?>

<section class="yktmvm-section yktmvm-section--surface">
    <div class="yktmvm-container">
        <?php if (have_posts()) : ?>
            <div class="yktmvm-grid yktmvm-grid--3">
                <?php
                while (have_posts()) :
                    the_post();
                    yktmvm_component('article-card', ['post_id' => get_the_ID()]);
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
                <h1 class="yktmvm-empty-box__title"><?php esc_html_e('محتوایی برای نمایش یافت نشد', 'yktmvm'); ?></h1>
                <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php esc_html_e('بازگشت به صفحه اصلی', 'yktmvm'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
get_footer();
