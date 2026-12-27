<?php
/**
 * FOWNIX 501 — Clean Persian Comments Template (`comments.php`).
 *
 * @package Yktmvm
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

if (post_password_required()) {
    return;
}
?>
<section id="comments" class="yktmvm-comments">
    <?php if (have_comments()) : ?>
        <h2 class="yktmvm-comments__title">
            <?php
            printf(
                /* translators: %d: number of comments */
                esc_html__('دیدگاه‌ها (%d)', 'yktmvm'),
                (int) get_comments_number()
            );
            ?>
        </h2>

        <ol class="yktmvm-comment-list">
            <?php
            wp_list_comments([
                'style'       => 'ol',
                'short_ping'  => true,
                'avatar_size' => 42,
            ]);
            ?>
        </ol>

        <?php the_comments_navigation(); ?>
    <?php endif; ?>

    <?php
    if (comments_open()) {
        comment_form([
            'title_reply'          => __('ارسال دیدگاه', 'yktmvm'),
            'label_submit'         => __('ثبت دیدگاه', 'yktmvm'),
            'class_submit'         => 'yktmvm-btn yktmvm-btn--primary',
            'comment_notes_before' => '',
        ]);
    }
    ?>
</section>
