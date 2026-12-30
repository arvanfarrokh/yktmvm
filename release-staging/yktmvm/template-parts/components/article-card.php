<?php
/**
 * FOWNIX 501 — Layer C Component: Editorial Automotive Article Card.
 *
 * @package Yktmvm\Presentation
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$postId = (int) ($args['post_id'] ?? get_the_ID());
if ($postId <= 0) {
    return;
}

$cats        = get_the_category($postId);
$primaryCat  = (! empty($cats) && $cats[0] instanceof \WP_Term) ? $cats[0] : null;
$readingMins = ComponentRenderer::readingTimeMinutes($postId);
$permalink   = (string) get_permalink($postId);
$excerpt     = wp_strip_all_tags((string) get_the_excerpt($postId));
?>
<article class="yktmvm-article-card">
    <a class="yktmvm-article-card__media" href="<?php echo esc_url($permalink); ?>" tabindex="-1" aria-hidden="true">
        <?php if (has_post_thumbnail($postId)) : ?>
            <?php
            echo get_the_post_thumbnail($postId, 'yktmvm-article-card', [
                'class'          => 'yktmvm-article-card__img',
                'loading'        => 'lazy',
                'referrerpolicy' => 'no-referrer',
            ]);
            ?>
        <?php else : ?>
            <div class="yktmvm-article-card__fallback">
                <?php echo ComponentRenderer::icon('car', 32); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <span><?php echo esc_html($primaryCat instanceof \WP_Term ? $primaryCat->name : __('مجله فونیکس ۵۰۱', 'yktmvm')); ?></span>
            </div>
        <?php endif; ?>
    </a>

    <div class="yktmvm-article-card__body">
        <div class="yktmvm-meta-row">
            <?php if ($primaryCat instanceof \WP_Term) : ?>
                <a class="yktmvm-meta-accent" href="<?php echo esc_url((string) get_category_link($primaryCat->term_id)); ?>">
                    <?php echo esc_html($primaryCat->name); ?>
                </a>
                <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
            <?php endif; ?>
            <time class="yktmvm-meta-muted" datetime="<?php echo esc_attr((string) get_the_date('c', $postId)); ?>">
                <?php echo esc_html((string) get_the_date('', $postId)); ?>
            </time>
            <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
            <span class="yktmvm-meta-muted">
                <?php
                printf(
                    /* translators: %d: reading time minutes */
                    esc_html__('%d دقیقه مطالعه', 'yktmvm'),
                    $readingMins
                );
                ?>
            </span>
        </div>

        <h3 class="yktmvm-article-card__title">
            <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html(get_the_title($postId)); ?></a>
        </h3>

        <?php if ($excerpt !== '') : ?>
            <p class="yktmvm-article-card__excerpt">
                <?php echo esc_html(wp_trim_words($excerpt, 22, '…')); ?>
            </p>
        <?php endif; ?>

        <div class="yktmvm-article-card__foot">
            <a class="yktmvm-link-inline" href="<?php echo esc_url($permalink); ?>">
                <span><?php esc_html_e('مطالعه مطلب', 'yktmvm'); ?></span>
                <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </a>
        </div>
    </div>
</article>
