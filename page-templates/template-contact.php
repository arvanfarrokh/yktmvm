<?php
/**
 * Template Name: تماس با نمایندگی فونیکس ۵۰۱
 * Template Post Type: page
 *
 * Displays ONLY real owner-configured dealership contact details from Theme Settings.
 *
 * @package Yktmvm
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$core         = yktmvm_core_adapter();
$pageTitle    = get_the_title() ?: __('تماس با نمایندگی فونیکس ۵۰۱', 'yktmvm');
$phone        = trim((string) $core->coreSetting('contact.phone', ''));
$supportPhone = trim((string) $core->coreSetting('contact.support_phone', ''));
$email        = trim((string) $core->coreSetting('contact.email', ''));
$address      = trim((string) $core->coreSetting('contact.address', ''));
$hours        = trim((string) $core->coreSetting('contact.working_hours', ''));
$requestUrl   = $core->getRequestPageUrl();
?>

<section class="yktmvm-page-hero">
    <div class="yktmvm-container">
        <?php
        ComponentRenderer::renderBreadcrumbs([
            ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
            ['label' => $pageTitle, 'url' => ''],
        ]);
        ?>
        <p class="yktmvm-eyebrow"><?php esc_html_e('راه‌های ارتباطی رسمی', 'yktmvm'); ?></p>
        <h1 class="yktmvm-page-hero__title"><?php echo esc_html($pageTitle); ?></h1>
        <p class="yktmvm-page-hero__desc">
            <?php esc_html_e('برای دریافت مشاوره فروش، پیگیری درخواست‌ها یا هماهنگی خدمات، از راه‌های ارتباطی زیر با نمایندگی فونیکس ۵۰۱ اصفهان در تماس باشید.', 'yktmvm'); ?>
        </p>
    </div>
</section>

<section class="yktmvm-section yktmvm-section--surface">
    <div class="yktmvm-container">
        <div class="yktmvm-grid yktmvm-grid--2">
            <div class="yktmvm-service-panel">
                <h2 class="yktmvm-service-panel__title"><?php esc_html_e('اطلاعات تماس نمایندگی اصفهان', 'yktmvm'); ?></h2>
                <ul class="yktmvm-contact-list">
                    <?php if ($phone !== '') : ?>
                        <li>
                            <span><?php esc_html_e('تلفن واحد فروش:', 'yktmvm'); ?></span>
                            <a class="yktmvm-ltr-inline" dir="ltr" href="<?php echo esc_url('tel:' . preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a>
                        </li>
                    <?php endif; ?>
                    <?php if ($supportPhone !== '') : ?>
                        <li>
                            <span><?php esc_html_e('تلفن خدمات پس از فروش:', 'yktmvm'); ?></span>
                            <a class="yktmvm-ltr-inline" dir="ltr" href="<?php echo esc_url('tel:' . preg_replace('/[^0-9+]/', '', $supportPhone)); ?>"><?php echo esc_html($supportPhone); ?></a>
                        </li>
                    <?php endif; ?>
                    <?php if ($email !== '') : ?>
                        <li>
                            <span><?php esc_html_e('پست الکترونیک:', 'yktmvm'); ?></span>
                            <a class="yktmvm-ltr-inline" dir="ltr" href="<?php echo esc_url('mailto:' . $email); ?>"><?php echo esc_html($email); ?></a>
                        </li>
                    <?php endif; ?>
                    <?php if ($address !== '') : ?>
                        <li>
                            <span><?php esc_html_e('نشانی شوروم:', 'yktmvm'); ?></span>
                            <strong><?php echo esc_html($address); ?></strong>
                        </li>
                    <?php endif; ?>
                    <?php if ($hours !== '') : ?>
                        <li>
                            <span><?php esc_html_e('ساعات پاسخ‌گویی:', 'yktmvm'); ?></span>
                            <strong><?php echo esc_html($hours); ?></strong>
                        </li>
                    <?php endif; ?>
                    <?php if ($phone === '' && $supportPhone === '' && $email === '' && $address === '') : ?>
                        <li class="yktmvm-meta-muted">
                            <?php esc_html_e('اطلاعات تماس رسمی نمایندگی هنوز در بخش «فونیکس ۵۰۱ → تنظیمات عملیاتی → اطلاعات تماس و نمایندگی» ثبت نشده است.', 'yktmvm'); ?>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="yktmvm-service-panel">
                <h2 class="yktmvm-service-panel__title"><?php esc_html_e('ثبت آنلاین درخواست خودرو یا سرویس', 'yktmvm'); ?></h2>
                <p class="yktmvm-service-panel__desc">
                    <?php esc_html_e('برای تسریع در رسیدگی کارشناسان، می‌توانید مدل یا خدمت مورد نظر را انتخاب کرده و درخواست خود را به‌صورت آنلاین و قابل پیگیری ثبت نمایید.', 'yktmvm'); ?>
                </p>
                <div class="yktmvm-page-cta-row">
                    <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($core->getShopUrl()); ?>">
                        <?php esc_html_e('مشاهده خودروها', 'yktmvm'); ?>
                    </a>
                    <a class="yktmvm-btn yktmvm-btn--ghost" href="<?php echo esc_url($requestUrl); ?>">
                        <?php esc_html_e('صفحه ثبت درخواست', 'yktmvm'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
get_footer();
