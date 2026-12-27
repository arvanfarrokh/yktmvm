<?php
/**
 * FOWNIX 501 — Global Deep Navy Footer & Mobile Bottom Navigation Bar.
 *
 * Displays authentic contact details & social links ONLY when configured in Theme Settings.
 *
 * @package Yktmvm
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$settings     = yktmvm_kernel()->settings();
$core         = yktmvm_core_adapter();
$footerDesc   = trim((string) $settings->get('branding.footer_description', ''));
$phone        = trim((string) $core->coreSetting('contact.phone', ''));
$supportPhone = trim((string) $core->coreSetting('contact.support_phone', ''));
$email        = trim((string) $core->coreSetting('contact.email', ''));
$address      = trim((string) $core->coreSetting('contact.address', ''));
$hours        = trim((string) $core->coreSetting('contact.working_hours', ''));
$instagram    = trim((string) $core->coreSetting('contact.instagram_url', ''));
$telegram     = trim((string) $core->coreSetting('contact.telegram_url', ''));
$whatsapp     = trim((string) $core->coreSetting('contact.whatsapp_url', ''));
$hasSocial    = ($instagram !== '' || $telegram !== '' || $whatsapp !== '');
$privacyUrl   = function_exists('get_privacy_policy_url') ? (string) get_privacy_policy_url() : '';

$requestUrl = $core->getRequestPageUrl();
$shopUrl    = $core->getShopUrl();
$accountUrl = $core->getAccountUrl();
?>
</main>

<footer class="yktmvm-footer">
    <div class="yktmvm-container">
        <div class="yktmvm-footer__grid">
            <div class="yktmvm-footer__brand">
                <?php ComponentRenderer::renderBrandMark(true); ?>
                <?php if ($footerDesc !== '') : ?>
                    <p class="yktmvm-footer__desc"><?php echo esc_html($footerDesc); ?></p>
                <?php endif; ?>
                <div class="yktmvm-footer__cta">
                    <a class="yktmvm-link-inline yktmvm-link-inline--gold" href="<?php echo esc_url($requestUrl); ?>">
                        <span><?php esc_html_e('ثبت درخواست آنلاین خودرو و خدمات', 'yktmvm'); ?></span>
                        <?php echo ComponentRenderer::icon('arrow-left', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </a>
                </div>
            </div>

            <div class="yktmvm-footer__col">
                <h2 class="yktmvm-footer__heading"><?php esc_html_e('مدل‌ها و خدمات', 'yktmvm'); ?></h2>
                <?php if (has_nav_menu('yktmvm_footer_vehicles')) : ?>
                    <?php
                    wp_nav_menu([
                        'theme_location' => 'yktmvm_footer_vehicles',
                        'container'      => false,
                        'menu_class'     => 'yktmvm-footer__list',
                        'depth'          => 1,
                        'fallback_cb'    => false,
                    ]);
                    ?>
                <?php else : ?>
                    <ul class="yktmvm-footer__list">
                        <li><a href="<?php echo esc_url($shopUrl); ?>"><?php esc_html_e('همه خودروهای فونیکس', 'yktmvm'); ?></a></li>
                        <li><a href="<?php echo esc_url($requestUrl); ?>"><?php esc_html_e('درخواست ثبت‌نام خودرو', 'yktmvm'); ?></a></li>
                        <li><a href="<?php echo esc_url($requestUrl); ?>"><?php esc_html_e('درخواست سرویس دوره‌ای', 'yktmvm'); ?></a></li>
                        <li><a href="<?php echo esc_url($requestUrl); ?>"><?php esc_html_e('طرح جایگزینی و خرید و فروش', 'yktmvm'); ?></a></li>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="yktmvm-footer__col">
                <h2 class="yktmvm-footer__heading"><?php esc_html_e('دسترسی سریع', 'yktmvm'); ?></h2>
                <?php if (has_nav_menu('yktmvm_footer_links')) : ?>
                    <?php
                    wp_nav_menu([
                        'theme_location' => 'yktmvm_footer_links',
                        'container'      => false,
                        'menu_class'     => 'yktmvm-footer__list',
                        'depth'          => 1,
                        'fallback_cb'    => false,
                    ]);
                    ?>
                <?php else : ?>
                    <ul class="yktmvm-footer__list">
                        <?php foreach (ComponentRenderer::getDefaultPrimaryNav() as $item) : ?>
                            <li><a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['label']); ?></a></li>
                        <?php endforeach; ?>
                        <li><a href="<?php echo esc_url($accountUrl); ?>"><?php esc_html_e('حساب کاربری مشتریان', 'yktmvm'); ?></a></li>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="yktmvm-footer__col">
                <h2 class="yktmvm-footer__heading"><?php esc_html_e('نمایندگی فونیکس ۵۰۱ اصفهان', 'yktmvm'); ?></h2>
                <ul class="yktmvm-footer__list yktmvm-footer__list--contact">
                    <?php if ($phone !== '') : ?>
                        <li>
                            <span><?php esc_html_e('واحد فروش:', 'yktmvm'); ?></span>
                            <a class="yktmvm-ltr-inline" dir="ltr" href="<?php echo esc_url('tel:' . preg_replace('/[^0-9+]/', '', $phone)); ?>">
                                <?php echo esc_html($phone); ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($supportPhone !== '') : ?>
                        <li>
                            <span><?php esc_html_e('خدمات پس از فروش:', 'yktmvm'); ?></span>
                            <a class="yktmvm-ltr-inline" dir="ltr" href="<?php echo esc_url('tel:' . preg_replace('/[^0-9+]/', '', $supportPhone)); ?>">
                                <?php echo esc_html($supportPhone); ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($email !== '') : ?>
                        <li>
                            <a class="yktmvm-ltr-inline" dir="ltr" href="<?php echo esc_url('mailto:' . $email); ?>">
                                <?php echo esc_html($email); ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($address !== '') : ?>
                        <li class="yktmvm-footer__text"><?php echo esc_html($address); ?></li>
                    <?php endif; ?>
                    <?php if ($hours !== '') : ?>
                        <li class="yktmvm-footer__text"><?php echo esc_html($hours); ?></li>
                    <?php endif; ?>
                    <?php if ($phone === '' && $supportPhone === '' && $email === '' && $address === '') : ?>
                        <li class="yktmvm-footer__text">
                            <?php esc_html_e('اصفهان — نمایندگی فونیکس ۵۰۱ (اطلاعات تماس از بخش تنظیمات فونیکس ۵۰۱ قابل تکمیل است).', 'yktmvm'); ?>
                        </li>
                    <?php endif; ?>
                </ul>

                <?php if ($hasSocial) : ?>
                    <div class="yktmvm-footer__social" aria-label="<?php esc_attr_e('شبکه‌های اجتماعی رسمی', 'yktmvm'); ?>">
                        <?php if ($instagram !== '') : ?>
                            <a href="<?php echo esc_url($instagram); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('اینستاگرام', 'yktmvm'); ?></a>
                        <?php endif; ?>
                        <?php if ($telegram !== '') : ?>
                            <a href="<?php echo esc_url($telegram); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('تلگرام', 'yktmvm'); ?></a>
                        <?php endif; ?>
                        <?php if ($whatsapp !== '') : ?>
                            <a href="<?php echo esc_url($whatsapp); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('واتساپ', 'yktmvm'); ?></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="yktmvm-footer__bottom">
            <p class="yktmvm-footer__copy">
                <?php
                printf(
                    /* translators: 1: year, 2: brand name */
                    esc_html__('© %1$s %2$s — تمامی حقوق محفوظ است.', 'yktmvm'),
                    esc_html(wp_date('Y')),
                    esc_html((string) $settings->get('branding.brand_name', 'فونیکس ۵۰۱'))
                );
                ?>
            </p>
            <div class="yktmvm-footer__legal">
                <?php if ($privacyUrl !== '') : ?>
                    <a href="<?php echo esc_url($privacyUrl); ?>"><?php esc_html_e('حریم خصوصی', 'yktmvm'); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>

<?php
if ((bool) $settings->get('mobile_bar.enabled', true)) {
    yktmvm_component('mobile-bottom-bar');
}
?>

<?php wp_footer(); ?>
</body>
</html>
