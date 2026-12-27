<?php
/**
 * Template Name: درباره نمایندگی فونیکس ۵۰۱
 * Template Post Type: page
 *
 * @package Yktmvm
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$settings    = yktmvm_kernel()->settings();
$pageTitle   = get_the_title() ?: __('درباره نمایندگی فونیکس ۵۰۱', 'yktmvm');
$showroomImg = trim((string) $settings->get('branding.showroom_image_url', ''));
if ($showroomImg === '') {
    $showroomImg = YKTMVM_URI . '/assets/images/showroom-gallery.jpg';
}
?>

<section class="yktmvm-page-hero">
    <div class="yktmvm-container">
        <?php
        ComponentRenderer::renderBreadcrumbs([
            ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
            ['label' => $pageTitle, 'url' => ''],
        ]);
        ?>
        <p class="yktmvm-eyebrow"><?php esc_html_e('نمایندگی فونیکس ۵۰۱ اصفهان', 'yktmvm'); ?></p>
        <h1 class="yktmvm-page-hero__title"><?php echo esc_html($pageTitle); ?></h1>
        <p class="yktmvm-page-hero__desc">
            <?php esc_html_e('معرفی ساختار خدمات، استانداردهای پاسخ‌گویی و مسیر شفاف ثبت و پیگیری درخواست‌ها در نمایندگی فونیکس ۵۰۱.', 'yktmvm'); ?>
        </p>
    </div>
</section>

<section class="yktmvm-section yktmvm-section--surface">
    <div class="yktmvm-container yktmvm-split-showcase">
        <div class="yktmvm-prose">
            <p>
                <?php esc_html_e('نمایندگی فونیکس ۵۰۱ در اصفهان با هدف ارائه تجربه‌ای منظم، دقیق و قابل پیگیری برای متقاضیان خودروهای فونیکس و مراجعان خدمات پس از فروش طراحی شده است.', 'yktmvm'); ?>
            </p>
            <p>
                <?php esc_html_e('در سامانه دیجیتال فونیکس ۵۰۱، مشتریان می‌توانند بدون مراحل پیچیده، خودروهای موجود در کاتالوگ را جستجو کنند، مشخصات آن‌ها را مقایسه نمایند و درخواست خود را در یکی از چهار قالب ثبت‌نام، سرویس، خرید و فروش یا طرح جایگزینی ثبت و در حساب کاربری پیگیری کنند.', 'yktmvm'); ?>
            </p>
            <?php
            while (have_posts()) :
                the_post();
                if (trim((string) get_the_content()) !== '') {
                    the_content();
                }
            endwhile;
            ?>
            <div class="yktmvm-page-cta-row">
                <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url(yktmvm_core_adapter()->getShopUrl()); ?>">
                    <?php esc_html_e('مشاهده خودروها', 'yktmvm'); ?>
                </a>
            </div>
        </div>

        <figure class="yktmvm-split-showcase__media">
            <img
                src="<?php echo esc_url($showroomImg); ?>"
                alt="<?php esc_attr_e('شوروم نمایندگی فونیکس ۵۰۱ اصفهان', 'yktmvm'); ?>"
                loading="lazy"
                referrerpolicy="no-referrer"
            />
        </figure>
    </div>
</section>

<?php
get_footer();
