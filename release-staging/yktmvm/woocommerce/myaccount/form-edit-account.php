<?php
/**
 * FOWNIX 501 — Branded Customer Profile Edit View (`woocommerce/myaccount/form-edit-account.php`).
 *
 * Wired to Layer A `AccountEngine::updateProfile()` via `yktmvm_account_update_profile` AJAX
 * AND preserves native WooCommerce password / email save fallback cleanly.
 *
 * @package Yktmvm\WooCommerce
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$userId    = get_current_user_id();
$userObj   = wp_get_current_user();
$firstName = trim((string) get_user_meta($userId, 'billing_first_name', true));
if ($firstName === '' && $userObj instanceof \WP_User) {
    $firstName = (string) $userObj->first_name;
}
$lastName = trim((string) get_user_meta($userId, 'billing_last_name', true));
if ($lastName === '' && $userObj instanceof \WP_User) {
    $lastName = (string) $userObj->last_name;
}
$phone = trim((string) get_user_meta($userId, 'billing_phone', true));
$email = ($userObj instanceof \WP_User) ? (string) $userObj->user_email : '';
?>
<div class="yktmvm-account-panel">
    <header class="yktmvm-account-panel__head">
        <p class="yktmvm-eyebrow"><?php esc_html_e('پروفایل مشتری', 'yktmvm'); ?></p>
        <h2 class="yktmvm-account-panel__title"><?php esc_html_e('اطلاعات حساب کاربری', 'yktmvm'); ?></h2>
        <p class="yktmvm-account-panel__desc">
            <?php esc_html_e('نام و شماره تماس شما به‌صورت خودکار برای تسریع ثبت درخواست‌های آینده استفاده می‌شود.', 'yktmvm'); ?>
        </p>
    </header>

    <!-- Primary Quick Profile Form (Layer A AccountEngine via AJAX) -->
    <form class="yktmvm-account-form" method="post" novalidate data-yktmvm-account-profile-form>
        <div class="yktmvm-form-row yktmvm-form-row--2">
            <div class="yktmvm-field">
                <label class="yktmvm-field__label" for="yktmvm-acc-first-name">
                    <?php esc_html_e('نام', 'yktmvm'); ?>
                    <span class="yktmvm-field__req" aria-hidden="true">*</span>
                </label>
                <input
                    id="yktmvm-acc-first-name"
                    name="first_name"
                    type="text"
                    class="yktmvm-input"
                    required
                    minlength="2"
                    maxlength="80"
                    autocomplete="given-name"
                    value="<?php echo esc_attr($firstName); ?>"
                    data-yktmvm-account-field="first_name"
                />
                <span class="yktmvm-field__error" role="alert" hidden data-yktmvm-account-error="first_name"></span>
            </div>

            <div class="yktmvm-field">
                <label class="yktmvm-field__label" for="yktmvm-acc-last-name">
                    <?php esc_html_e('نام خانوادگی', 'yktmvm'); ?>
                </label>
                <input
                    id="yktmvm-acc-last-name"
                    name="last_name"
                    type="text"
                    class="yktmvm-input"
                    maxlength="80"
                    autocomplete="family-name"
                    value="<?php echo esc_attr($lastName); ?>"
                    data-yktmvm-account-field="last_name"
                />
                <span class="yktmvm-field__error" role="alert" hidden data-yktmvm-account-error="last_name"></span>
            </div>
        </div>

        <div class="yktmvm-form-row yktmvm-form-row--2">
            <div class="yktmvm-field">
                <label class="yktmvm-field__label" for="yktmvm-acc-phone">
                    <?php esc_html_e('شماره تلفن همراه', 'yktmvm'); ?>
                </label>
                <input
                    id="yktmvm-acc-phone"
                    name="phone"
                    type="tel"
                    dir="ltr"
                    inputmode="numeric"
                    maxlength="11"
                    class="yktmvm-input yktmvm-input--ltr-left"
                    autocomplete="tel"
                    placeholder="09123456789"
                    value="<?php echo esc_attr($phone); ?>"
                    data-yktmvm-account-field="phone"
                />
                <span class="yktmvm-field__error" role="alert" hidden data-yktmvm-account-error="phone"></span>
            </div>

            <div class="yktmvm-field">
                <label class="yktmvm-field__label" for="yktmvm-acc-email-view">
                    <?php esc_html_e('نشانی ایمیل ثبت‌شده', 'yktmvm'); ?>
                </label>
                <input
                    id="yktmvm-acc-email-view"
                    type="email"
                    dir="ltr"
                    class="yktmvm-input yktmvm-input--ltr-left"
                    value="<?php echo esc_attr($email); ?>"
                    disabled
                    readonly
                />
            </div>
        </div>

        <div class="yktmvm-notice" role="status" aria-live="polite" hidden data-yktmvm-account-status></div>

        <div class="yktmvm-account-quick-actions">
            <button type="submit" class="yktmvm-btn yktmvm-btn--primary" data-yktmvm-account-submit>
                <?php esc_html_e('ذخیره مشخصات تماس', 'yktmvm'); ?>
            </button>
        </div>
    </form>

    <!-- Native WooCommerce Email & Password Security Form -->
    <div class="yktmvm-account-section">
        <h3><?php esc_html_e('تغییر ایمیل و رمز عبور حساب', 'yktmvm'); ?></h3>
        <form class="woocommerce-EditAccountForm edit-account yktmvm-account-form" action="" method="post" <?php do_action('woocommerce_edit_account_form_tag'); ?>>
            <?php do_action('woocommerce_edit_account_form_start'); ?>

            <input type="hidden" name="account_first_name" value="<?php echo esc_attr($firstName !== '' ? $firstName : ($userObj->display_name ?? '')); ?>" />
            <input type="hidden" name="account_last_name" value="<?php echo esc_attr($lastName); ?>" />
            <input type="hidden" name="account_display_name" value="<?php echo esc_attr($userObj->display_name ?? ''); ?>" />

            <div class="yktmvm-field">
                <label class="yktmvm-field__label" for="account_email">
                    <?php esc_html_e('نشانی ایمیل حساب کاربری', 'yktmvm'); ?>
                    <span class="yktmvm-field__req" aria-hidden="true">*</span>
                </label>
                <input
                    type="email"
                    dir="ltr"
                    class="yktmvm-input yktmvm-input--ltr-left"
                    name="account_email"
                    id="account_email"
                    autocomplete="email"
                    required
                    value="<?php echo esc_attr($email); ?>"
                />
            </div>

            <div class="yktmvm-form-row yktmvm-form-row--3">
                <div class="yktmvm-field">
                    <label class="yktmvm-field__label" for="password_current">
                        <?php esc_html_e('رمز عبور فعلی', 'yktmvm'); ?>
                    </label>
                    <input type="password" class="yktmvm-input" name="password_current" id="password_current" autocomplete="current-password" />
                </div>

                <div class="yktmvm-field">
                    <label class="yktmvm-field__label" for="password_1">
                        <?php esc_html_e('رمز عبور جدید', 'yktmvm'); ?>
                    </label>
                    <input type="password" class="yktmvm-input" name="password_1" id="password_1" autocomplete="new-password" />
                </div>

                <div class="yktmvm-field">
                    <label class="yktmvm-field__label" for="password_2">
                        <?php esc_html_e('تکرار رمز عبور جدید', 'yktmvm'); ?>
                    </label>
                    <input type="password" class="yktmvm-input" name="password_2" id="password_2" autocomplete="new-password" />
                </div>
            </div>

            <?php do_action('woocommerce_edit_account_form'); ?>

            <?php wp_nonce_field('save_account_details', 'save-account-details-nonce'); ?>
            <input type="hidden" name="action" value="save_account_details" />

            <div class="yktmvm-account-quick-actions">
                <button type="submit" class="yktmvm-btn yktmvm-btn--ghost" name="save_account_details" value="<?php esc_attr_e('ذخیره تغییرات', 'yktmvm'); ?>">
                    <?php esc_html_e('به‌روزرسانی ایمیل یا رمز عبور', 'yktmvm'); ?>
                </button>
            </div>

            <?php do_action('woocommerce_edit_account_form_end'); ?>
        </form>
    </div>
</div>
