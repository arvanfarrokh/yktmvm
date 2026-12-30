<?php
/**
 * FOWNIX 501 — Automotive Editorial Blog Index (`home.php`).
 *
 * @package Yktmvm
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$blogPageId = (int) get_option('page_for_posts');
$blogTitle  = $blogPageId > 0 ? get_the_title($blogPageId) : __('مجله و اخبار فونیکس ۵۰۱', 'yktmvm');
$cats       = get_categories(['hide_empty' => true, 'number' => 8]);
?>

<section class="yktmvm-page-hero">
    <div class="yktmvm-container">
        <?php
        ComponentRenderer::renderBreadcrumbs([
            ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
            ['label' => $blogTitle, 'url' => ''],
        ]);
        ?>
        <p class="yktmvm-eyebrow"><?php esc_html_e('مجله تخصصی خودرو و اطلاع‌رسانی', 'yktmvm'); ?></p>
        <h1 class="yktmvm-page-hero__title"><?php echo esc_html($blogTitle); ?></h1>
        <p class="yktmvm-page-hero__desc">
            <?php esc_html_e('جدیدترین اخبار بخشنامه‌ها، بررسی فنی مدل‌های فونیکس و راهنمای نگهداری و سرویس خودرو.', 'yktmvm'); ?>
        </p>

        <?php if (! empty($cats)) : ?>
            <nav class="yktmvm-filter-bar" aria-label="<?php esc_attr_e('دسته‌بندی مقالات', 'yktmvm'); ?>">
                <a class="yktmvm-seg-btn is-active" href="<?php echo esc_url($blogPageId > 0 ? (string) get_permalink($blogPageId) : home_url('/')); ?>">
                    <?php esc_html_e('همه مطالب', 'yktmvm'); ?>
                </a>
                <?php foreach ($cats as $cat) :
                    if (! ($cat instanceof \WP_Term)) {
                        continue;
                    }
                    ?>
                    <a class="yktmvm-seg-btn" href="<?php echo esc_url((string) get_category_link($cat->term_id)); ?>">
                        <?php echo esc_html($cat->name); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>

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
                <h2 class="yktmvm-empty-box__title"><?php esc_html_e('هنوز مقاله‌ای منتشر نشده است', 'yktmvm'); ?></h2>
                <p class="yktmvm-empty-box__desc"><?php esc_html_e('به‌زودی جدیدترین مطالب تخصصی خودرو در این بخش منتشر خواهد شد.', 'yktmvm'); ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
get_footer();
