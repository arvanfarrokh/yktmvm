<?php
/**
 * Template Name: خدمات نمایندگی فونیکس ۵۰۱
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

$core       = yktmvm_core_adapter();
$shopUrl    = $core->getShopUrl();
$requestUrl = $core->getRequestPageUrl();
$pageTitle  = get_the_title() ?: __('خدمات نمایندگی فونیکس ۵۰۱', 'yktmvm');

$services = [
    [
        'num'   => '۰۱',
        'title' => 'ثبت نام و فروش خودروهای فونیکس',
        'desc'  => 'راهنمایی شفاف برای انتخاب تیپ مناسب، بررسی بخشنامه‌های فعال و ثبت درخواست رسمی ثبت‌نام در نمایندگی اصفهان.',
    ],
    [
        'num'   => '۰۲',
        'title' => 'سرویس دوره‌ای و خدمات پس از فروش',
        'desc'  => 'پذیرش برنامه‌ریزی‌شده سرویس‌های دوره‌ای، عیب‌یابی تخصصی و نگهداری استاندارد خودروهای فونیکس.',
    ],
    [
        'num'   => '۰۳',
        'title' => 'خرید و فروش تخصصی',
        'desc'  => 'مشاوره کارشناسی برای خرید و فروش مدل‌های فونیکس با رویکرد شفاف و پیگیری منظم درخواست‌ها.',
    ],
    [
        'num'   => '۰۴',
        'title' => 'طرح جایگزینی خودرو',
        'desc'  => 'ثبت درخواست بررسی و ارزیابی جهت جایگزینی خودروی فعلی با مدل‌های جدید فونیکس مطابق ضوابط جاری.',
    ],
];
?>

<section class="yktmvm-page-hero">
    <div class="yktmvm-container">
        <?php
        ComponentRenderer::renderBreadcrumbs([
            ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
            ['label' => $pageTitle, 'url' => ''],
        ]);
        ?>
        <p class="yktmvm-eyebrow"><?php esc_html_e('خدمات فروش و پس از فروش', 'yktmvm'); ?></p>
        <h1 class="yktmvm-page-hero__title"><?php echo esc_html($pageTitle); ?></h1>
        <p class="yktmvm-page-hero__desc">
            <?php esc_html_e('تمامی درخواست‌های ثبت‌نام، سرویس، خرید و فروش و طرح جایگزینی در نمایندگی فونیکس ۵۰۱ اصفهان به‌صورت ساختاریافته و قابل پیگیری ثبت می‌شوند.', 'yktmvm'); ?>
        </p>
    </div>
</section>

<section class="yktmvm-section yktmvm-section--surface">
    <div class="yktmvm-container">
        <div class="yktmvm-grid yktmvm-grid--2">
            <?php foreach ($services as $svc) : ?>
                <article class="yktmvm-service-panel">
                    <span class="yktmvm-service-panel__num"><?php echo esc_html($svc['num']); ?></span>
                    <h2 class="yktmvm-service-panel__title"><?php echo esc_html($svc['title']); ?></h2>
                    <p class="yktmvm-service-panel__desc"><?php echo esc_html($svc['desc']); ?></p>
                </article>
            <?php endforeach; ?>
        </div>

        <?php
        while (have_posts()) :
            the_post();
            if (trim((string) get_the_content()) !== '') :
                ?>
                <div class="yktmvm-prose yktmvm-section-prose">
                    <?php the_content(); ?>
                </div>
                <?php
            endif;
        endwhile;
        ?>

        <div class="yktmvm-page-cta-row">
            <a class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--lg" href="<?php echo esc_url($shopUrl); ?>">
                <?php esc_html_e('انتخاب خودرو و ثبت درخواست', 'yktmvm'); ?>
            </a>
            <a class="yktmvm-btn yktmvm-btn--ghost yktmvm-btn--lg" href="<?php echo esc_url($requestUrl); ?>">
                <?php esc_html_e('رفتن به صفحه درخواست', 'yktmvm'); ?>
            </a>
        </div>
    </div>
</section>

<?php
get_footer();
