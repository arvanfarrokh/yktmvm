<?php
/**
 * Template Name: صفحه یکپارچه درخواست و سفارش (فونیکس ۵۰۱)
 * Template Post Type: page
 *
 * Dedicated single-column page wrapper executing the `[yktmvm_request_checkout]` shortcode
 * owned by the `yktmvm-core` companion plugin, independent of Gutenberg Blocks.
 * Degrades gracefully with a clean notice if `yktmvm-core` is temporarily inactive.
 *
 * @package Yktmvm
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();

if (shortcode_exists('yktmvm_request_checkout')) {
    echo do_shortcode('[yktmvm_request_checkout]');
} else {
    ?>
    <section class="yktmvm-section yktmvm-section--surface">
        <div class="yktmvm-container yktmvm-container--narrow">
            <div class="yktmvm-empty-box">
                <h1 class="yktmvm-empty-box__title">
                    <?php esc_html_e('افزونه هسته نمایندگی فونیکس ۵۰۱ فعال نیست', 'yktmvm'); ?>
                </h1>
                <p class="yktmvm-empty-box__desc">
                    <?php esc_html_e('برای نمایش فرم یکپارچه ثبت درخواست خودرو و خدمات، لطفاً افزونه همراه «هسته اختصاصی نمایندگی فونیکس ۵۰۱ (yktmvm-core)» را از بخش افزونه‌های وردپرس فعال کنید.', 'yktmvm'); ?>
                </p>
            </div>
        </div>
    </section>
    <?php
}

get_footer();
