<?php
/**
 * FOWNIX 501 — Single Editorial Article Template (`single.php`).
 *
 * @package Yktmvm
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

get_header();

while (have_posts()) :
    the_post();
    $postId      = get_the_ID();
    $cats        = get_the_category($postId);
    $primaryCat  = (! empty($cats) && $cats[0] instanceof \WP_Term) ? $cats[0] : null;
    $readingMins = ComponentRenderer::readingTimeMinutes($postId);
    $blogPageId  = (int) get_option('page_for_posts');
    $blogUrl     = $blogPageId > 0 ? (string) get_permalink($blogPageId) : home_url('/');
    ?>

    <article id="post-<?php echo esc_attr((string) $postId); ?>" <?php post_class('yktmvm-article'); ?>>
        <header class="yktmvm-article__hero">
            <div class="yktmvm-container yktmvm-container--narrow">
                <?php
                $crumbs = [
                    ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
                    ['label' => __('مجله خودرو', 'yktmvm'), 'url' => $blogUrl],
                ];
                if ($primaryCat instanceof \WP_Term) {
                    $crumbs[] = [
                        'label' => $primaryCat->name,
                        'url'   => (string) get_category_link($primaryCat->term_id),
                    ];
                }
                $crumbs[] = ['label' => get_the_title(), 'url' => ''];
                ComponentRenderer::renderBreadcrumbs($crumbs);
                ?>

                <div class="yktmvm-meta-row">
                    <?php if ($primaryCat instanceof \WP_Term) : ?>
                        <a class="yktmvm-meta-accent" href="<?php echo esc_url((string) get_category_link($primaryCat->term_id)); ?>">
                            <?php echo esc_html($primaryCat->name); ?>
                        </a>
                        <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                    <?php endif; ?>
                    <time class="yktmvm-meta-muted" datetime="<?php echo esc_attr((string) get_the_date('c')); ?>">
                        <?php echo esc_html((string) get_the_date()); ?>
                    </time>
                    <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                    <span class="yktmvm-meta-muted">
                        <?php
                        printf(
                            /* translators: %d: reading time in minutes */
                            esc_html__('%d دقیقه مطالعه', 'yktmvm'),
                            $readingMins
                        );
                        ?>
                    </span>
                </div>

                <h1 class="yktmvm-article__title"><?php the_title(); ?></h1>
            </div>
        </header>

        <section class="yktmvm-section yktmvm-section--surface">
            <div class="yktmvm-container yktmvm-container--narrow">
                <?php if (has_post_thumbnail()) : ?>
                    <figure class="yktmvm-article__cover">
                        <?php
                        the_post_thumbnail('large', [
                            'class'          => 'yktmvm-article__cover-img',
                            'fetchpriority'  => 'high',
                            'referrerpolicy' => 'no-referrer',
                        ]);
                        ?>
                    </figure>
                <?php endif; ?>

                <div class="yktmvm-article__body yktmvm-prose">
                    <?php the_content(); ?>
                    <?php
                    wp_link_pages([
                        'before' => '<nav class="yktmvm-link-pages">',
                        'after'  => '</nav>',
                    ]);
                    ?>
                </div>

                <aside class="yktmvm-article__cta">
                    <div>
                        <p class="yktmvm-eyebrow"><?php esc_html_e('نمایندگی فونیکس ۵۰۱ اصفهان', 'yktmvm'); ?></p>
                        <h2 class="yktmvm-article__cta-title"><?php esc_html_e('درخواست مشاوره یا ثبت‌نام خودروهای فونیکس', 'yktmvm'); ?></h2>
                    </div>
                    <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url(yktmvm_core_adapter()->getShopUrl()); ?>">
                        <?php esc_html_e('مشاهده خودروها', 'yktmvm'); ?>
                    </a>
                </aside>

                <?php
                if (comments_open() || get_comments_number()) {
                    comments_template();
                }
                ?>
            </div>
        </section>
    </article>

<?php
endwhile;

get_footer();
