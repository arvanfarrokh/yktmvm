<?php
/**
 * FOWNIX 501 — Editorial Archive Template (`archive.php`).
 *
 * @package Yktmvm
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$archiveTitle = wp_strip_all_tags(get_the_archive_title());
$archiveDesc  = trim(wp_strip_all_tags(get_the_archive_description()));
?>

<section class="yktmvm-page-hero">
    <div class="yktmvm-container">
        <?php
        ComponentRenderer::renderBreadcrumbs([
            ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
            ['label' => $archiveTitle, 'url' => ''],
        ]);
        ?>
        <p class="yktmvm-eyebrow"><?php esc_html_e('آرشیو مطالب', 'yktmvm'); ?></p>
        <h1 class="yktmvm-page-hero__title"><?php echo esc_html($archiveTitle); ?></h1>
        <?php if ($archiveDesc !== '') : ?>
            <p class="yktmvm-page-hero__desc"><?php echo esc_html($archiveDesc); ?></p>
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
                <h2 class="yktmvm-empty-box__title"><?php esc_html_e('مطلبی در این آرشیو یافت نشد', 'yktmvm'); ?></h2>
                <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php esc_html_e('بازگشت به صفحه اصلی', 'yktmvm'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
get_footer();
