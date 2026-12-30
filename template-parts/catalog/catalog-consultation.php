<?php
/**
 * FOWNIX 501 — Catalog Template Part: Expert Consultation Section (Section 07).
 *
 * Displays exclusively real, owner-configured dealership contact settings from `yktmvm-core`
 * (`contact.phone`, `contact.support_phone`, `contact.working_hours`, `contact.address`,
 * `contact.whatsapp_url`) and verified page URLs. Never fabricates phone numbers, addresses,
 * hours, WhatsApp links, or broken destinations.
 *
 * @package Yktmvm\Presentation
 */

declare(strict_types=1);

use Yktmvm\Integration\CoreAdapter;
use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$core = yktmvm_core_adapter();

$phone        = trim((string) $core->coreSetting('contact.phone', ''));
$supportPhone = trim((string) $core->coreSetting('contact.support_phone', ''));
$workingHours = trim((string) $core->coreSetting('contact.working_hours', ''));
$address      = trim((string) $core->coreSetting('contact.address', ''));
$whatsappUrl  = CoreAdapter::sanitizeSafeUrl((string) $core->coreSetting('contact.whatsapp_url', ''));

$phoneDigits        = $phone !== '' ? (string) preg_replace('/[^0-9+]/', '', $phone) : '';
$supportPhoneDigits = $supportPhone !== '' ? (string) preg_replace('/[^0-9+]/', '', $supportPhone) : '';
$hasPhone           = ($phone !== '' && $phoneDigits !== '');
$hasSupportPhone    = ($supportPhone !== '' && $supportPhoneDigits !== '' && $supportPhoneDigits !== $phoneDigits);

$requestUrl = trim($core->getRequestPageUrl());

// Resolve contact page URL via CoreAdapter strictly when a published contact page exists (zero broken links)
$contactUrl        = '';
$contactPageId     = (int) yktmvm_setting('pages.contact_id', 0);
$hasContactPage    = ($contactPageId > 0 && get_post_status($contactPageId) === 'publish');
if (! $hasContactPage) {
    $matchedContactPages = get_pages([
        'meta_key'   => '_wp_page_template',
        'meta_value' => 'page-templates/template-contact.php',
        'number'     => 1,
    ]);
    $hasContactPage = (is_array($matchedContactPages) && ! empty($matchedContactPages) && $matchedContactPages[0] instanceof \WP_Post);
}
if ($hasContactPage) {
    $contactUrl = trim($core->resolveThemePageUrl('pages.contact_id', 'page-templates/template-contact.php', '/contact/'));
}

$contactDetails = [];
if ($hasPhone) {
    $contactDetails[] = [
        'label' => __('تلفن واحد فروش:', 'yktmvm'),
        'value' => $phone,
        'href'  => 'tel:' . $phoneDigits,
        'ltr'   => true,
    ];
}
if ($hasSupportPhone) {
    $contactDetails[] = [
        'label' => __('تلفن پشتیبانی:', 'yktmvm'),
        'value' => $supportPhone,
        'href'  => 'tel:' . $supportPhoneDigits,
        'ltr'   => true,
    ];
}
if ($workingHours !== '') {
    $contactDetails[] = [
        'label' => __('ساعات پاسخ‌گویی:', 'yktmvm'),
        'value' => $workingHours,
        'href'  => '',
        'ltr'   => false,
    ];
}
if ($address !== '') {
    $contactDetails[] = [
        'label' => __('نشانی نمایندگی:', 'yktmvm'),
        'value' => $address,
        'href'  => '',
        'ltr'   => false,
    ];
}

// Guard: omit entire section if neither contact details nor valid action links exist
if (empty($contactDetails) && $requestUrl === '' && $contactUrl === '' && $whatsappUrl === '') {
    return;
}
?>
<section class="yktmvm-section yktmvm-section--cta" aria-labelledby="yktmvm-catalog-consult-title">
    <div class="yktmvm-container">
        <div class="yktmvm-cta-band yktmvm-catalog-consult">
            <div class="yktmvm-cta-band__copy yktmvm-catalog-consult__copy">
                <p class="yktmvm-eyebrow yktmvm-eyebrow--sky">
                    <?php esc_html_e('مشاوره تخصصی فروش', 'yktmvm'); ?>
                </p>
                <h2 id="yktmvm-catalog-consult-title" class="yktmvm-cta-band__title">
                    <?php esc_html_e('برای انتخاب خودرو و بررسی شرایط فروش راهنمایی نیاز دارید؟', 'yktmvm'); ?>
                </h2>
                <p class="yktmvm-cta-band__desc">
                    <?php esc_html_e('کارشناسان فروش نمایندگی فونیکس ۵۰۱ اصفهان آماده پاسخ‌گویی به پرسش‌های شما درباره مدل‌ها، شرایط فروش و فرایند ثبت درخواست هستند.', 'yktmvm'); ?>
                </p>

                <?php if (! empty($contactDetails)) : ?>
                    <ul class="yktmvm-catalog-consult__meta">
                        <?php foreach ($contactDetails as $detail) : ?>
                            <li class="yktmvm-catalog-consult__meta-item">
                                <span class="yktmvm-catalog-consult__meta-label"><?php echo esc_html($detail['label']); ?></span>
                                <?php if ($detail['href'] !== '') : ?>
                                    <a
                                        class="yktmvm-catalog-consult__meta-link<?php echo $detail['ltr'] ? ' yktmvm-ltr-inline' : ''; ?>"
                                        href="<?php echo esc_url($detail['href']); ?>"
                                        <?php echo $detail['ltr'] ? 'dir="ltr"' : ''; ?>
                                    >
                                        <?php echo esc_html($detail['value']); ?>
                                    </a>
                                <?php else : ?>
                                    <span class="yktmvm-catalog-consult__meta-val"><?php echo esc_html($detail['value']); ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="yktmvm-cta-band__actions yktmvm-catalog-consult__actions">
                <?php if ($requestUrl !== '') : ?>
                    <a class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--lg" href="<?php echo esc_url($requestUrl); ?>">
                        <span><?php esc_html_e('ثبت درخواست مشاوره و خرید', 'yktmvm'); ?></span>
                        <?php echo ComponentRenderer::icon('arrow-left', 17); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </a>
                <?php endif; ?>

                <?php if ($hasPhone) : ?>
                    <a
                        class="yktmvm-btn yktmvm-btn--outline-light yktmvm-btn--lg"
                        href="<?php echo esc_url('tel:' . $phoneDigits); ?>"
                        aria-label="<?php echo esc_attr(sprintf(__('تماس تلفنی با واحد فروش: %s', 'yktmvm'), $phone)); ?>"
                    >
                        <?php echo ComponentRenderer::icon('phone', 17); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <span class="yktmvm-ltr-inline" dir="ltr"><?php echo esc_html($phone); ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($whatsappUrl !== '') : ?>
                    <a
                        class="yktmvm-btn yktmvm-btn--outline-light yktmvm-btn--lg"
                        href="<?php echo esc_url($whatsappUrl); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <span><?php esc_html_e('مشاوره در واتساپ', 'yktmvm'); ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($contactUrl !== '') : ?>
                    <a class="yktmvm-btn yktmvm-btn--outline-light yktmvm-btn--lg" href="<?php echo esc_url($contactUrl); ?>">
                        <?php esc_html_e('تماس با نمایندگی', 'yktmvm'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
