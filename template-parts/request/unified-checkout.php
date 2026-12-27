<?php
/**
 * FOWNIX 501 — Layer C Replaceable Presentation Template:
 * Single-Column Unified Cart & Request Checkout (`[yktmvm_request_checkout]`).
 *
 * Strictly decoupled from Layer A `RequestCheckoutEngine` and `CartEngine`:
 * - Consumes immutable DTO snapshots via `$args`.
 * - Single-column layout across all breakpoints (zero 2-column split).
 * - Exact two project-specific custom fields:
 *     FIELD A: «نوع درخواست» (ثبت نام [default], سرویس, خرید و فروش, طرح جایگزینی)
 *     FIELD B: «کد ملی» (10 digits, numeric only, dir="ltr", text-align: left locked at every viewport)
 * - Plus strictly essential dealership contact fields (`نام و نام خانوادگی`, `شماره تلفن همراه`) for WooCommerce order follow-up.
 * - Independent of Gutenberg Blocks. Supports both AJAX and no-JS POST submission.
 *
 * @package Yktmvm\Presentation
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$cart           = is_array($args['cart'] ?? null) ? $args['cart'] : ['available' => false, 'is_empty' => true, 'items' => []];
$form           = is_array($args['form'] ?? null) ? $args['form'] : [];
$requestOptions = is_array($args['request_options'] ?? null) ? $args['request_options'] : [];
$defaultType    = (string) ($args['default_type'] ?? 'registration');
$nonceAction    = (string) ($args['nonce_action'] ?? 'yktmvm_submit_request');
$nonceField     = (string) ($args['nonce_field'] ?? 'yktmvm_request_nonce');
$pageTitle      = (string) ($args['page_title'] ?? __('ثبت درخواست خودرو و خدمات', 'yktmvm'));
$pageIntro      = (string) ($args['page_intro'] ?? '');
$submitLabel    = (string) ($args['submit_label'] ?? __('ثبت نهایی درخواست', 'yktmvm'));
$privacyNotice  = (string) ($args['privacy_notice'] ?? '');
$fallbackStatus = (string) ($args['fallback_status'] ?? '');
$fallbackOrder  = (string) ($args['fallback_order'] ?? '');
$fallbackMsg    = (string) ($args['fallback_msg'] ?? '');
$fieldErrors    = is_array($args['field_errors'] ?? null) ? $args['field_errors'] : [];

$core       = yktmvm_core_adapter();
$shopUrl    = $core->getShopUrl();
$accountUrl = $core->getAccountUrl();
$privacyUrl = function_exists('get_privacy_policy_url') ? (string) get_privacy_policy_url() : '';
?>
<section class="yktmvm-request-shell" data-yktmvm-request-shell>
    <div class="yktmvm-request-column">
        <header class="yktmvm-request-head">
            <p class="yktmvm-eyebrow"><?php esc_html_e('سامانه یکپارچه ثبت درخواست — فونیکس ۵۰۱ اصفهان', 'yktmvm'); ?></p>
            <h1 class="yktmvm-request-head__title"><?php echo esc_html($pageTitle); ?></h1>
            <?php if ($pageIntro !== '') : ?>
                <p class="yktmvm-request-head__intro"><?php echo esc_html($pageIntro); ?></p>
            <?php endif; ?>
        </header>

        <?php if ($fallbackStatus === 'success') : ?>
            <div class="yktmvm-request-confirmation" role="status" aria-live="polite">
                <div class="yktmvm-request-confirmation__icon" aria-hidden="true">
                    <?php echo ComponentRenderer::icon('check', 24); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <h2 class="yktmvm-request-confirmation__title">
                    <?php esc_html_e('درخواست شما با موفقیت در نمایندگی فونیکس ۵۰۱ ثبت شد', 'yktmvm'); ?>
                </h2>
                <?php if ($fallbackOrder !== '') : ?>
                    <p class="yktmvm-request-confirmation__order">
                        <?php
                        printf(
                            /* translators: %s: WooCommerce order number */
                            esc_html__('شماره پیگیری سفارش ووکامرس: #%s', 'yktmvm'),
                            esc_html($fallbackOrder)
                        );
                        ?>
                    </p>
                <?php endif; ?>
                <div class="yktmvm-request-confirmation__actions">
                    <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($shopUrl); ?>">
                        <?php esc_html_e('بازگشت به فهرست خودروها', 'yktmvm'); ?>
                    </a>
                    <?php if (is_user_logged_in()) : ?>
                        <a class="yktmvm-btn yktmvm-btn--ghost" href="<?php echo esc_url($accountUrl); ?>">
                            <?php esc_html_e('مشاهده در حساب کاربری', 'yktmvm'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Dynamic AJAX Confirmation Panel (revealed strictly after server confirms persisted WC_Order) -->
        <div class="yktmvm-request-confirmation" role="status" aria-live="polite" hidden data-yktmvm-success-box>
            <div class="yktmvm-request-confirmation__icon" aria-hidden="true">
                <?php echo ComponentRenderer::icon('check', 24); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <h2 class="yktmvm-request-confirmation__title" data-yktmvm-success-title>
                <?php esc_html_e('درخواست شما با موفقیت ثبت شد', 'yktmvm'); ?>
            </h2>
            <p class="yktmvm-request-confirmation__order" data-yktmvm-success-order></p>
            <p class="yktmvm-request-confirmation__desc" data-yktmvm-success-message></p>
            <div class="yktmvm-request-confirmation__actions">
                <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($shopUrl); ?>">
                    <?php esc_html_e('بازگشت به خودروها', 'yktmvm'); ?>
                </a>
                <?php if (is_user_logged_in()) : ?>
                    <a class="yktmvm-btn yktmvm-btn--ghost" href="<?php echo esc_url($accountUrl); ?>">
                        <?php esc_html_e('پیگیری در حساب کاربری', 'yktmvm'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($cart['available'])) : ?>
            <div class="yktmvm-notice yktmvm-notice--error" role="alert">
                <?php esc_html_e('افزونه WooCommerce برای ثبت درخواست فعال نیست. لطفاً با مدیر سایت تماس بگیرید.', 'yktmvm'); ?>
            </div>
        <?php elseif (! empty($cart['is_empty'])) : ?>
            <div class="yktmvm-empty-box" data-yktmvm-empty-cart>
                <h2 class="yktmvm-empty-box__title">
                    <?php esc_html_e('هنوز خودرو یا خدمتی برای ثبت درخواست انتخاب نکرده‌اید', 'yktmvm'); ?>
                </h2>
                <p class="yktmvm-empty-box__desc">
                    <?php esc_html_e('برای ثبت درخواست ثبت‌نام، سرویس، خرید و فروش یا طرح جایگزینی، ابتدا مدل یا خدمت مورد نظر خود را از کاتالوگ خودروها انتخاب و روی دکمه «درخواست» کلیک کنید.', 'yktmvm'); ?>
                </p>
                <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($shopUrl); ?>">
                    <?php esc_html_e('مشاهده کاتالوگ خودروها', 'yktmvm'); ?>
                </a>
            </div>
        <?php else : ?>
            <div class="yktmvm-request-flow" data-yktmvm-request-flow>
                <!-- STEP 1 OF SINGLE COLUMN: Selected Vehicles / Products from Real WooCommerce Cart -->
                <section class="yktmvm-request-card" aria-labelledby="yktmvm-cart-heading">
                    <div class="yktmvm-request-card__head">
                        <h2 id="yktmvm-cart-heading" class="yktmvm-request-card__title">
                            <span class="yktmvm-step-badge" aria-hidden="true">۱</span>
                            <span><?php esc_html_e('خودروها و خدمات انتخاب‌شده', 'yktmvm'); ?></span>
                        </h2>
                        <span class="yktmvm-request-card__count">
                            <span data-yktmvm-summary-count><?php echo esc_html((string) ($cart['item_count'] ?? 0)); ?></span>
                            <?php esc_html_e('مورد', 'yktmvm'); ?>
                        </span>
                    </div>

                    <div class="yktmvm-cart-items" data-yktmvm-cart-items>
                        <?php foreach ((array) ($cart['items'] ?? []) as $item) : ?>
                            <article class="yktmvm-cart-item" data-yktmvm-cart-item="<?php echo esc_attr((string) $item['cart_item_key']); ?>">
                                <div class="yktmvm-cart-item__media">
                                    <?php if (! empty($item['image_url'])) : ?>
                                        <img
                                            src="<?php echo esc_url((string) $item['image_url']); ?>"
                                            alt="<?php echo esc_attr((string) $item['title']); ?>"
                                            loading="lazy"
                                            referrerpolicy="no-referrer"
                                        />
                                    <?php endif; ?>
                                </div>

                                <div class="yktmvm-cart-item__info">
                                    <h3 class="yktmvm-cart-item__title">
                                        <?php if (! empty($item['permalink'])) : ?>
                                            <a href="<?php echo esc_url((string) $item['permalink']); ?>">
                                                <?php echo esc_html((string) $item['title']); ?>
                                            </a>
                                        <?php else : ?>
                                            <?php echo esc_html((string) $item['title']); ?>
                                        <?php endif; ?>
                                    </h3>

                                    <?php if (! empty($item['variations'])) : ?>
                                        <div class="yktmvm-meta-row">
                                            <?php foreach ((array) $item['variations'] as $vIdx => $var) : ?>
                                                <?php if ($vIdx > 0) : ?>
                                                    <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                                                <?php endif; ?>
                                                <span class="yktmvm-meta-muted">
                                                    <?php echo esc_html($var['label'] . ': ' . $var['value']); ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (! empty($item['has_price']) && ! empty($item['line_total'])) : ?>
                                        <p class="yktmvm-cart-item__price" data-yktmvm-item-total>
                                            <?php echo esc_html((string) $item['line_total']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <div class="yktmvm-cart-item__controls">
                                    <?php if (empty($item['sold_indiv'])) : ?>
                                        <div class="yktmvm-qty" role="group" aria-label="<?php esc_attr_e('تغییر تعداد', 'yktmvm'); ?>">
                                            <button
                                                type="button"
                                                class="yktmvm-qty__btn"
                                                aria-label="<?php esc_attr_e('کاهش تعداد', 'yktmvm'); ?>"
                                                data-yktmvm-qty-dec="<?php echo esc_attr((string) $item['cart_item_key']); ?>"
                                            >
                                                <?php echo ComponentRenderer::icon('minus', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                            </button>
                                            <input
                                                type="number"
                                                class="yktmvm-qty__input"
                                                min="1"
                                                max="<?php echo esc_attr((string) ($item['max_qty'] ?? 20)); ?>"
                                                value="<?php echo esc_attr((string) $item['quantity']); ?>"
                                                aria-label="<?php esc_attr_e('تعداد', 'yktmvm'); ?>"
                                                data-yktmvm-qty-input="<?php echo esc_attr((string) $item['cart_item_key']); ?>"
                                            />
                                            <button
                                                type="button"
                                                class="yktmvm-qty__btn"
                                                aria-label="<?php esc_attr_e('افزایش تعداد', 'yktmvm'); ?>"
                                                data-yktmvm-qty-inc="<?php echo esc_attr((string) $item['cart_item_key']); ?>"
                                            >
                                                <?php echo ComponentRenderer::icon('plus', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <button
                                        type="button"
                                        class="yktmvm-remove-btn"
                                        aria-label="<?php esc_attr_e('حذف از فهرست درخواست', 'yktmvm'); ?>"
                                        data-yktmvm-remove-item="<?php echo esc_attr((string) $item['cart_item_key']); ?>"
                                    >
                                        <?php echo ComponentRenderer::icon('trash', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                        <span><?php esc_html_e('حذف', 'yktmvm'); ?></span>
                                    </button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if (! empty($cart['has_priced_items']) && ! empty($cart['total_formatted'])) : ?>
                        <div class="yktmvm-cart-summary" data-yktmvm-cart-summary>
                            <span><?php esc_html_e('جمع کل اقلام قیمت‌دار:', 'yktmvm'); ?></span>
                            <strong data-yktmvm-cart-total><?php echo esc_html((string) $cart['total_formatted']); ?></strong>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- STEP 2 OF SINGLE COLUMN: Customer Details + Exact 2 Custom Fields -->
                <?php
                $requestTypeMeta = [
                    'registration' => [
                        'icon' => 'file-check',
                        'sub'  => __('فروش و بخشنامه‌های رسمی', 'yktmvm'),
                    ],
                    'service'      => [
                        'icon' => 'wrench',
                        'sub'  => __('سرویس دوره‌ای و گارانتی', 'yktmvm'),
                    ],
                    'buy_sell'     => [
                        'icon' => 'car',
                        'sub'  => __('مشاوره خرید و فروش خودرو', 'yktmvm'),
                    ],
                    'trade_in'     => [
                        'icon' => 'swap',
                        'sub'  => __('ارزیابی و تعویض خودرو', 'yktmvm'),
                    ],
                ];
                $errFullName   = (string) ($fieldErrors['yktmvm_full_name'] ?? '');
                $errPhone      = (string) ($fieldErrors['yktmvm_phone'] ?? '');
                $errReqType    = (string) ($fieldErrors['yktmvm_request_type'] ?? '');
                $errNationalId = (string) ($fieldErrors['yktmvm_national_id'] ?? '');
                ?>
                <section class="yktmvm-request-card" aria-labelledby="yktmvm-form-heading">
                    <div class="yktmvm-request-card__head">
                        <h2 id="yktmvm-form-heading" class="yktmvm-request-card__title">
                            <span class="yktmvm-step-badge" aria-hidden="true">۲</span>
                            <span><?php esc_html_e('اطلاعات متقاضی و نوع درخواست', 'yktmvm'); ?></span>
                        </h2>
                        <span class="yktmvm-request-card__required-note">
                            <span class="yktmvm-field__req" aria-hidden="true">*</span>
                            <?php esc_html_e('تکمیل همه موارد الزامی است', 'yktmvm'); ?>
                        </span>
                    </div>

                    <form
                        class="yktmvm-request-form"
                        method="post"
                        action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                        novalidate
                        data-yktmvm-request-form
                    >
                        <input type="hidden" name="action" value="yktmvm_submit_request_post" />
                        <?php wp_nonce_field($nonceAction, $nonceField); ?>
                        <input
                            type="hidden"
                            name="yktmvm_submission_token"
                            value="<?php echo esc_attr((string) ($form['submission_token'] ?? '')); ?>"
                            data-yktmvm-submission-token
                        />

                        <!-- Anti-spam honeypot strictly hidden from human users -->
                        <div class="yktmvm-hp-wrap" aria-hidden="true">
                            <label for="yktmvm_hp_ref">Reference</label>
                            <input type="text" id="yktmvm_hp_ref" name="yktmvm_hp_ref" value="" tabindex="-1" autocomplete="off" />
                        </div>

                        <?php if ($fallbackStatus === 'error' && $fallbackMsg !== '') : ?>
                            <div class="yktmvm-notice yktmvm-notice--error" role="alert">
                                <?php echo esc_html($fallbackMsg); ?>
                            </div>
                        <?php endif; ?>

                        <!-- Essential WooCommerce Customer Field 1: Full Name -->
                        <div class="yktmvm-field">
                            <label class="yktmvm-field__label" for="yktmvm-full-name">
                                <?php esc_html_e('نام و نام خانوادگی', 'yktmvm'); ?>
                                <span class="yktmvm-field__req" aria-hidden="true">*</span>
                            </label>
                            <div class="yktmvm-input-wrap">
                                <input
                                    id="yktmvm-full-name"
                                    name="yktmvm_full_name"
                                    type="text"
                                    class="yktmvm-input<?php echo $errFullName !== '' ? ' is-invalid' : ''; ?>"
                                    required
                                    minlength="2"
                                    maxlength="120"
                                    autocomplete="name"
                                    value="<?php echo esc_attr((string) ($form['full_name'] ?? '')); ?>"
                                    placeholder="<?php esc_attr_e('مثال: محمد رضایی', 'yktmvm'); ?>"
                                    <?php echo $errFullName !== '' ? 'aria-invalid="true" ' : ''; ?>aria-describedby="yktmvm-err-full-name"
                                    data-yktmvm-field="yktmvm_full_name"
                                />
                                <span class="yktmvm-input-wrap__icon" aria-hidden="true">
                                    <?php echo ComponentRenderer::icon('user', 18); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </span>
                                <span class="yktmvm-input-wrap__valid" aria-hidden="true">
                                    <?php echo ComponentRenderer::icon('check', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </span>
                            </div>
                            <span id="yktmvm-err-full-name" class="yktmvm-field__error" role="alert"<?php echo $errFullName === '' ? ' hidden' : ''; ?> data-yktmvm-error="yktmvm_full_name">
                                <span class="yktmvm-field__error-icon" aria-hidden="true"><?php echo ComponentRenderer::icon('alert-circle', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span class="yktmvm-field__error-text" data-yktmvm-error-text><?php echo esc_html($errFullName); ?></span>
                            </span>
                        </div>

                        <!-- Essential WooCommerce Customer Field 2: Mobile Phone -->
                        <div class="yktmvm-field">
                            <label class="yktmvm-field__label" for="yktmvm-phone">
                                <?php esc_html_e('شماره تلفن همراه', 'yktmvm'); ?>
                                <span class="yktmvm-field__req" aria-hidden="true">*</span>
                            </label>
                            <div class="yktmvm-input-wrap yktmvm-input-wrap--ltr">
                                <input
                                    id="yktmvm-phone"
                                    name="yktmvm_phone"
                                    type="tel"
                                    dir="ltr"
                                    inputmode="numeric"
                                    class="yktmvm-input yktmvm-input--ltr-left<?php echo $errPhone !== '' ? ' is-invalid' : ''; ?>"
                                    required
                                    maxlength="11"
                                    autocomplete="tel"
                                    value="<?php echo esc_attr((string) ($form['phone'] ?? '')); ?>"
                                    placeholder="09123456789"
                                    <?php echo $errPhone !== '' ? 'aria-invalid="true" ' : ''; ?>aria-describedby="yktmvm-err-phone"
                                    data-yktmvm-field="yktmvm_phone"
                                />
                                <span class="yktmvm-input-wrap__icon" aria-hidden="true">
                                    <?php echo ComponentRenderer::icon('phone', 18); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </span>
                                <span class="yktmvm-input-wrap__valid" aria-hidden="true">
                                    <?php echo ComponentRenderer::icon('check', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </span>
                            </div>
                            <span id="yktmvm-err-phone" class="yktmvm-field__error" role="alert"<?php echo $errPhone === '' ? ' hidden' : ''; ?> data-yktmvm-error="yktmvm_phone">
                                <span class="yktmvm-field__error-icon" aria-hidden="true"><?php echo ComponentRenderer::icon('alert-circle', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span class="yktmvm-field__error-text" data-yktmvm-error-text><?php echo esc_html($errPhone); ?></span>
                            </span>
                        </div>

                        <!-- CUSTOM FIELD A: Request Type (نوع درخواست — Exact 4 options, default ثبت نام) -->
                        <fieldset class="yktmvm-field yktmvm-fieldset yktmvm-request-type-group">
                            <legend class="yktmvm-field__label">
                                <?php esc_html_e('نوع درخواست', 'yktmvm'); ?>
                                <span class="yktmvm-field__req" aria-hidden="true">*</span>
                            </legend>
                            <div class="yktmvm-radio-grid" role="radiogroup" aria-describedby="yktmvm-err-request-type">
                                <?php foreach ($requestOptions as $optKey => $optLabel) :
                                    $isChecked = ($optKey === $defaultType);
                                    $optId     = 'yktmvm-req-type-' . $optKey;
                                    $meta      = $requestTypeMeta[$optKey] ?? ['icon' => 'request', 'sub' => ''];
                                    ?>
                                    <label class="yktmvm-radio-tile" for="<?php echo esc_attr($optId); ?>">
                                        <input
                                            id="<?php echo esc_attr($optId); ?>"
                                            type="radio"
                                            name="yktmvm_request_type"
                                            value="<?php echo esc_attr($optKey); ?>"
                                            <?php checked($isChecked, true); ?>
                                            <?php echo $errReqType !== '' ? 'class="is-invalid" aria-invalid="true" ' : ''; ?>required
                                            data-yktmvm-field="yktmvm_request_type"
                                        />
                                        <span class="yktmvm-radio-tile__box">
                                            <span class="yktmvm-radio-tile__icon" aria-hidden="true">
                                                <?php echo ComponentRenderer::icon((string) $meta['icon'], 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                            </span>
                                            <span class="yktmvm-radio-tile__content">
                                                <span class="yktmvm-radio-tile__text"><?php echo esc_html($optLabel); ?></span>
                                                <?php if ($meta['sub'] !== '') : ?>
                                                    <span class="yktmvm-radio-tile__sub"><?php echo esc_html((string) $meta['sub']); ?></span>
                                                <?php endif; ?>
                                            </span>
                                            <span class="yktmvm-radio-tile__check" aria-hidden="true">
                                                <?php echo ComponentRenderer::icon('check', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                            </span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <span id="yktmvm-err-request-type" class="yktmvm-field__error" role="alert"<?php echo $errReqType === '' ? ' hidden' : ''; ?> data-yktmvm-error="yktmvm_request_type">
                                <span class="yktmvm-field__error-icon" aria-hidden="true"><?php echo ComponentRenderer::icon('alert-circle', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span class="yktmvm-field__error-text" data-yktmvm-error-text><?php echo esc_html($errReqType); ?></span>
                            </span>
                        </fieldset>

                        <!-- CUSTOM FIELD B: National ID (کد ملی — Required, 10 digits, ALWAYS dir="ltr" & left-aligned) -->
                        <div class="yktmvm-field">
                            <label class="yktmvm-field__label" for="yktmvm-national-id">
                                <?php esc_html_e('کد ملی', 'yktmvm'); ?>
                                <span class="yktmvm-field__req" aria-hidden="true">*</span>
                            </label>
                            <div class="yktmvm-input-wrap yktmvm-input-wrap--ltr">
                                <input
                                    id="yktmvm-national-id"
                                    name="yktmvm_national_id"
                                    type="text"
                                    dir="ltr"
                                    inputmode="numeric"
                                    class="yktmvm-input yktmvm-input--ltr-left yktmvm-input--national-id<?php echo $errNationalId !== '' ? ' is-invalid' : ''; ?>"
                                    required
                                    minlength="10"
                                    maxlength="10"
                                    autocomplete="off"
                                    spellcheck="false"
                                    placeholder="1270000000"
                                    aria-required="true"
                                    <?php echo $errNationalId !== '' ? 'aria-invalid="true" ' : ''; ?>aria-describedby="yktmvm-nid-hint yktmvm-err-national-id"
                                    data-yktmvm-field="yktmvm_national_id"
                                    data-yktmvm-national-id
                                />
                                <span class="yktmvm-input-wrap__icon" aria-hidden="true">
                                    <?php echo ComponentRenderer::icon('id-card', 18); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </span>
                                <span class="yktmvm-input-wrap__valid" aria-hidden="true">
                                    <?php echo ComponentRenderer::icon('check', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </span>
                            </div>
                            <span id="yktmvm-nid-hint" class="yktmvm-field__hint">
                                <?php esc_html_e('کد ملی ۱۰ رقمی را بدون خط تیره وارد کنید (اعداد فارسی و انگلیسی هر دو پشتیبانی می‌شوند).', 'yktmvm'); ?>
                            </span>
                            <span id="yktmvm-err-national-id" class="yktmvm-field__error" role="alert"<?php echo $errNationalId === '' ? ' hidden' : ''; ?> data-yktmvm-error="yktmvm_national_id">
                                <span class="yktmvm-field__error-icon" aria-hidden="true"><?php echo ComponentRenderer::icon('alert-circle', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span class="yktmvm-field__error-text" data-yktmvm-error-text><?php echo esc_html($errNationalId); ?></span>
                            </span>
                        </div>

                        <div class="yktmvm-notice" role="status" aria-live="polite" hidden data-yktmvm-form-status></div>

                        <div class="yktmvm-request-privacy">
                            <span class="yktmvm-request-privacy__icon" aria-hidden="true">
                                <?php echo ComponentRenderer::icon('shield-check', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                            <div class="yktmvm-request-privacy__body">
                                <p class="yktmvm-request-privacy__title">
                                    <?php esc_html_e('حفظ محرمانگی اطلاعات متقاضی', 'yktmvm'); ?>
                                </p>
                                <p class="yktmvm-request-privacy__text">
                                    <?php echo esc_html($privacyNotice); ?>
                                    <?php if ($privacyUrl !== '') : ?>
                                        <a href="<?php echo esc_url($privacyUrl); ?>"><?php esc_html_e('سیاست حریم خصوصی', 'yktmvm'); ?></a>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>

                        <button type="submit" class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--lg yktmvm-btn--full yktmvm-request-submit" data-yktmvm-submit-btn>
                            <span class="yktmvm-btn__spinner" aria-hidden="true"></span>
                            <span class="yktmvm-btn__label" data-yktmvm-submit-label><?php echo esc_html($submitLabel); ?></span>
                            <span class="yktmvm-btn__icon" aria-hidden="true">
                                <?php echo ComponentRenderer::icon('arrow-left', 18); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                        </button>
                    </form>
                </section>
            </div>
        <?php endif; ?>
    </div>
</section>
