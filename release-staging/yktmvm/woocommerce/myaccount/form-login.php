<?php
/**
 * FOWNIX 501 — Branded Native Login & Registration View (`woocommerce/myaccount/form-login.php`).
 *
 * Preserves 100% of native WordPress/WooCommerce nonces, authentication hooks, and lost-password links.
 * Never fabricates an OTP/SMS gateway.
 *
 * @package Yktmvm\WooCommerce
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

do_action('woocommerce_before_customer_login_form');

$registrationEnabled = get_option('woocommerce_enable_myaccount_registration') === 'yes';
?>

<div class="yktmvm-auth-shell<?php echo $registrationEnabled ? ' is-split' : ''; ?>" id="customer_login">
    <section class="yktmvm-auth-card" aria-labelledby="yktmvm-login-heading">
        <p class="yktmvm-eyebrow"><?php esc_html_e('حساب مشتریان فونیکس ۵۰۱', 'yktmvm'); ?></p>
        <h2 id="yktmvm-login-heading" class="yktmvm-auth-card__title">
            <?php esc_html_e('ورود به حساب کاربری', 'yktmvm'); ?>
        </h2>
        <p class="yktmvm-auth-card__desc">
            <?php esc_html_e('برای مشاهده سوابق درخواست‌ها و پیگیری وضعیت سفارش‌ها وارد حساب کاربری خود شوید.', 'yktmvm'); ?>
        </p>

        <form class="woocommerce-form woocommerce-form-login login yktmvm-auth-form" method="post">
            <?php do_action('woocommerce_login_form_start'); ?>

            <div class="yktmvm-field">
                <label class="yktmvm-field__label" for="username">
                    <?php esc_html_e('نام کاربری یا ایمیل', 'yktmvm'); ?>
                    <span class="yktmvm-field__req" aria-hidden="true">*</span>
                </label>
                <input
                    type="text"
                    class="yktmvm-input"
                    name="username"
                    id="username"
                    autocomplete="username"
                    required
                    value="<?php echo ! empty($_POST['username']) ? esc_attr(wp_unslash((string) $_POST['username'])) : ''; ?>"
                />
            </div>

            <div class="yktmvm-field">
                <label class="yktmvm-field__label" for="password">
                    <?php esc_html_e('رمز عبور', 'yktmvm'); ?>
                    <span class="yktmvm-field__req" aria-hidden="true">*</span>
                </label>
                <input
                    class="yktmvm-input"
                    type="password"
                    name="password"
                    id="password"
                    autocomplete="current-password"
                    required
                />
            </div>

            <?php do_action('woocommerce_login_form'); ?>

            <div class="yktmvm-auth-row">
                <label class="yktmvm-checkbox">
                    <input name="rememberme" type="checkbox" id="rememberme" value="forever" />
                    <span><?php esc_html_e('مرا به خاطر بسپار', 'yktmvm'); ?></span>
                </label>
                <a class="yktmvm-link-muted" href="<?php echo esc_url(wp_lostpassword_url()); ?>">
                    <?php esc_html_e('فراموشی رمز عبور؟', 'yktmvm'); ?>
                </a>
            </div>

            <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
            <button type="submit" class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--lg yktmvm-btn--full" name="login" value="<?php esc_attr_e('ورود', 'yktmvm'); ?>">
                <?php esc_html_e('ورود به پنل کاربری', 'yktmvm'); ?>
            </button>

            <?php do_action('woocommerce_login_form_end'); ?>
        </form>
    </section>

    <?php if ($registrationEnabled) : ?>
        <section class="yktmvm-auth-card yktmvm-auth-card--alt" aria-labelledby="yktmvm-register-heading">
            <p class="yktmvm-eyebrow"><?php esc_html_e('عضویت جدید', 'yktmvm'); ?></p>
            <h2 id="yktmvm-register-heading" class="yktmvm-auth-card__title">
                <?php esc_html_e('ایجاد حساب کاربری', 'yktmvm'); ?>
            </h2>
            <p class="yktmvm-auth-card__desc">
                <?php esc_html_e('با ایجاد حساب کاربری می‌توانید درخواست‌های ثبت‌نام و سرویس خود را به‌صورت متمرکز پیگیری کنید.', 'yktmvm'); ?>
            </p>

            <form method="post" class="woocommerce-form woocommerce-form-register register yktmvm-auth-form" <?php do_action('woocommerce_register_form_tag'); ?>>
                <?php do_action('woocommerce_register_form_start'); ?>

                <?php if ('no' === get_option('woocommerce_registration_generate_username')) : ?>
                    <div class="yktmvm-field">
                        <label class="yktmvm-field__label" for="reg_username">
                            <?php esc_html_e('نام کاربری', 'yktmvm'); ?>
                            <span class="yktmvm-field__req" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="text"
                            class="yktmvm-input"
                            name="username"
                            id="reg_username"
                            autocomplete="username"
                            required
                            value="<?php echo ! empty($_POST['username']) ? esc_attr(wp_unslash((string) $_POST['username'])) : ''; ?>"
                        />
                    </div>
                <?php endif; ?>

                <div class="yktmvm-field">
                    <label class="yktmvm-field__label" for="reg_email">
                        <?php esc_html_e('نشانی ایمیل', 'yktmvm'); ?>
                        <span class="yktmvm-field__req" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="email"
                        dir="ltr"
                        class="yktmvm-input yktmvm-input--ltr-left"
                        name="email"
                        id="reg_email"
                        autocomplete="email"
                        required
                        value="<?php echo ! empty($_POST['email']) ? esc_attr(wp_unslash((string) $_POST['email'])) : ''; ?>"
                    />
                </div>

                <?php if ('no' === get_option('woocommerce_registration_generate_password')) : ?>
                    <div class="yktmvm-field">
                        <label class="yktmvm-field__label" for="reg_password">
                            <?php esc_html_e('رمز عبور', 'yktmvm'); ?>
                            <span class="yktmvm-field__req" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="password"
                            class="yktmvm-input"
                            name="password"
                            id="reg_password"
                            autocomplete="new-password"
                            required
                        />
                    </div>
                <?php endif; ?>

                <?php do_action('woocommerce_register_form'); ?>

                <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
                <button type="submit" class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--lg yktmvm-btn--full" name="register" value="<?php esc_attr_e('عضویت', 'yktmvm'); ?>">
                    <?php esc_html_e('ثبت‌نام در سایت', 'yktmvm'); ?>
                </button>

                <?php do_action('woocommerce_register_form_end'); ?>
            </form>
        </section>
    <?php endif; ?>
</div>

<?php do_action('woocommerce_after_customer_login_form'); ?>
