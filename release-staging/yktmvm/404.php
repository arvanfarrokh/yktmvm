<?php
/**
 * FOWNIX 501 — 404 Not Found Template (`404.php`).
 *
 * @package Yktmvm
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();
?>

<section class="yktmvm-section yktmvm-section--surface yktmvm-not-found">
    <div class="yktmvm-container yktmvm-container--narrow">
        <div class="yktmvm-empty-box yktmvm-empty-box--lg">
            <p class="yktmvm-not-found__code" dir="ltr">404</p>
            <h1 class="yktmvm-empty-box__title"><?php esc_html_e('صفحه مورد نظر یافت نشد', 'yktmvm'); ?></h1>
            <p class="yktmvm-empty-box__desc">
                <?php esc_html_e('ممکن است نشانی صفحه تغییر کرده باشد یا مدل مورد نظر از فهرست خارج شده باشد. می‌توانید از مسیرهای زیر ادامه دهید.', 'yktmvm'); ?>
            </p>
            <div class="yktmvm-page-cta-row yktmvm-page-cta-row--center">
                <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php esc_html_e('بازگشت به صفحه اصلی', 'yktmvm'); ?>
                </a>
                <a class="yktmvm-btn yktmvm-btn--ghost" href="<?php echo esc_url(yktmvm_core_adapter()->getShopUrl()); ?>">
                    <?php esc_html_e('مشاهده خودروهای فونیکس', 'yktmvm'); ?>
                </a>
            </div>
        </div>
    </div>
</section>

<?php
get_footer();
