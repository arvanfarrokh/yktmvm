<?php
/**
 * FOWNIX 501 Core — Self-Contained Fallback Template for `[yktmvm_request_checkout]`.
 *
 * Rendered ONLY when the active WordPress theme does NOT provide
 * `template-parts/request/unified-checkout.php`. Guarantees that switching themes
 * never breaks request submission, Request Type allowlist, or LTR Mod-11 National ID handling.
 *
 * @package YktmvmCore\Templates
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$cart           = is_array($args['cart'] ?? null) ? $args['cart'] : ['available' => false, 'is_empty' => true, 'items' => []];
$form           = is_array($args['form'] ?? null) ? $args['form'] : [];
$requestOptions = is_array($args['request_options'] ?? null) ? $args['request_options'] : [];
$defaultType    = (string) ($args['default_type'] ?? 'registration');
$nonceAction    = (string) ($args['nonce_action'] ?? 'yktmvm_submit_request_order');
$nonceField     = (string) ($args['nonce_field'] ?? 'yktmvm_request_nonce');
$pageTitle      = (string) ($args['page_title'] ?? __('ثبت درخواست خودرو و خدمات', 'yktmvm-core'));
$pageIntro      = (string) ($args['page_intro'] ?? '');
$submitLabel    = (string) ($args['submit_label'] ?? __('ثبت نهایی درخواست', 'yktmvm-core'));
$privacyNotice  = (string) ($args['privacy_notice'] ?? '');
$fallbackStatus = (string) ($args['fallback_status'] ?? '');
$fallbackOrder  = (string) ($args['fallback_order'] ?? '');
$fallbackMsg    = (string) ($args['fallback_msg'] ?? '');
$fieldErrors    = is_array($args['field_errors'] ?? null) ? $args['field_errors'] : [];
?>
<section class="yktmvm-fb-shell" dir="rtl">
    <div class="yktmvm-fb-col">
        <header class="yktmvm-fb-head">
            <h2><?php echo esc_html($pageTitle); ?></h2>
            <?php if ($pageIntro !== '') : ?>
                <p><?php echo esc_html($pageIntro); ?></p>
            <?php endif; ?>
        </header>

        <?php if ($fallbackStatus === 'success') : ?>
            <div class="yktmvm-fb-notice yktmvm-fb-notice--ok" role="status">
                <strong><?php esc_html_e('درخواست شما با موفقیت ثبت شد.', 'yktmvm-core'); ?></strong>
                <?php if ($fallbackOrder !== '') : ?>
                    <p>
                        <?php
                        printf(
                            /* translators: %s: WooCommerce order number */
                            esc_html__('شماره پیگیری سفارش ووکامرس: #%s', 'yktmvm-core'),
                            esc_html($fallbackOrder)
                        );
                        ?>
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cart['available'])) : ?>
            <div class="yktmvm-fb-notice yktmvm-fb-notice--err" role="alert">
                <?php esc_html_e('افزونه WooCommerce فعال نیست.', 'yktmvm-core'); ?>
            </div>
        <?php elseif (! empty($cart['is_empty'])) : ?>
            <div class="yktmvm-fb-card">
                <p><?php esc_html_e('فهرست انتخابی شما خالی است. لطفاً ابتدا خودرو یا خدمت مورد نظر را انتخاب کنید.', 'yktmvm-core'); ?></p>
            </div>
        <?php else : ?>
            <div class="yktmvm-fb-card">
                <h3><?php esc_html_e('۱. اقلام انتخاب‌شده', 'yktmvm-core'); ?></h3>
                <ul class="yktmvm-fb-items">
                    <?php foreach ((array) ($cart['items'] ?? []) as $item) : ?>
                        <li>
                            <span><?php echo esc_html((string) $item['title']); ?> (×<?php echo esc_html((string) $item['quantity']); ?>)</span>
                            <?php if (! empty($item['has_price']) && ! empty($item['line_total'])) : ?>
                                <strong><?php echo esc_html((string) $item['line_total']); ?></strong>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="yktmvm-fb-card">
                <h3><?php esc_html_e('۲. اطلاعات متقاضی و نوع درخواست', 'yktmvm-core'); ?></h3>

                <?php if ($fallbackStatus === 'error' && $fallbackMsg !== '') : ?>
                    <div class="yktmvm-fb-notice yktmvm-fb-notice--err" role="alert">
                        <?php echo esc_html($fallbackMsg); ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-yktmvm-fb-form>
                    <input type="hidden" name="action" value="yktmvm_submit_request_post" />
                    <?php wp_nonce_field($nonceAction, $nonceField); ?>
                    <input type="hidden" name="yktmvm_submission_token" value="<?php echo esc_attr((string) ($form['submission_token'] ?? '')); ?>" />
                    <div class="yktmvm-fb-hp" aria-hidden="true">
                        <input type="text" name="yktmvm_hp_ref" value="" tabindex="-1" autocomplete="off" />
                    </div>

                    <p class="yktmvm-fb-field">
                        <label for="yktmvm-fb-name"><?php esc_html_e('نام و نام خانوادگی *', 'yktmvm-core'); ?></label>
                        <input id="yktmvm-fb-name" name="yktmvm_full_name" type="text" required value="<?php echo esc_attr((string) ($form['full_name'] ?? '')); ?>" />
                        <?php if (! empty($fieldErrors['yktmvm_full_name'])) : ?>
                            <span class="yktmvm-fb-err"><?php echo esc_html((string) $fieldErrors['yktmvm_full_name']); ?></span>
                        <?php endif; ?>
                    </p>

                    <p class="yktmvm-fb-field">
                        <label for="yktmvm-fb-phone"><?php esc_html_e('شماره تلفن همراه *', 'yktmvm-core'); ?></label>
                        <input id="yktmvm-fb-phone" name="yktmvm_phone" type="tel" dir="ltr" inputmode="numeric" maxlength="11" class="yktmvm-fb-ltr" required value="<?php echo esc_attr((string) ($form['phone'] ?? '')); ?>" placeholder="09123456789" />
                        <?php if (! empty($fieldErrors['yktmvm_phone'])) : ?>
                            <span class="yktmvm-fb-err"><?php echo esc_html((string) $fieldErrors['yktmvm_phone']); ?></span>
                        <?php endif; ?>
                    </p>

                    <fieldset class="yktmvm-fb-field">
                        <legend><?php esc_html_e('نوع درخواست *', 'yktmvm-core'); ?></legend>
                        <div class="yktmvm-fb-radios">
                            <?php foreach ($requestOptions as $optKey => $optLabel) : ?>
                                <label>
                                    <input type="radio" name="yktmvm_request_type" value="<?php echo esc_attr($optKey); ?>" <?php checked($optKey, $defaultType); ?> required />
                                    <span><?php echo esc_html($optLabel); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php if (! empty($fieldErrors['yktmvm_request_type'])) : ?>
                            <span class="yktmvm-fb-err"><?php echo esc_html((string) $fieldErrors['yktmvm_request_type']); ?></span>
                        <?php endif; ?>
                    </fieldset>

                    <p class="yktmvm-fb-field">
                        <label for="yktmvm-fb-nid"><?php esc_html_e('کد ملی *', 'yktmvm-core'); ?></label>
                        <input id="yktmvm-fb-nid" name="yktmvm_national_id" type="text" dir="ltr" inputmode="numeric" maxlength="10" minlength="10" autocomplete="off" class="yktmvm-fb-ltr" required placeholder="1270000000" data-yktmvm-fb-nid />
                        <?php if (! empty($fieldErrors['yktmvm_national_id'])) : ?>
                            <span class="yktmvm-fb-err"><?php echo esc_html((string) $fieldErrors['yktmvm_national_id']); ?></span>
                        <?php endif; ?>
                    </p>

                    <?php if ($privacyNotice !== '') : ?>
                        <p class="yktmvm-fb-privacy"><?php echo esc_html($privacyNotice); ?></p>
                    <?php endif; ?>

                    <button type="submit" class="yktmvm-fb-submit"><?php echo esc_html($submitLabel); ?></button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>
