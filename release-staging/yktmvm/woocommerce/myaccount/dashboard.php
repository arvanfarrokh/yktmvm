<?php
/**
 * FOWNIX 501 — Branded Customer Account Overview (`woocommerce/myaccount/dashboard.php`).
 *
 * Consumes ONLY authentic data from Layer A `AccountEngine::getDashboardData()`.
 * Zero fabricated statistics or sample orders.
 *
 * @package Yktmvm\WooCommerce
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$core       = yktmvm_core_adapter();
$data       = $core->getAccountDashboardData(get_current_user_id());
$subtitle   = (string) $core->coreSetting('account.welcome_subtitle', '');
$ordersUrl  = function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('orders') : '#';
$editUrl    = function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('edit-account') : '#';
$shopUrl    = $core->getShopUrl();
$recentList = is_array($data['recent_orders'] ?? null) ? $data['recent_orders'] : [];
?>
<div class="yktmvm-account-panel">
    <header class="yktmvm-account-panel__head">
        <p class="yktmvm-eyebrow"><?php esc_html_e('پیشخوان مشتری', 'yktmvm'); ?></p>
        <h2 class="yktmvm-account-panel__title">
            <?php
            printf(
                /* translators: %s: authenticated customer name */
                esc_html__('خوش آمدید، %s', 'yktmvm'),
                esc_html((string) ($data['full_name'] ?? ''))
            );
            ?>
        </h2>
        <?php if ($subtitle !== '') : ?>
            <p class="yktmvm-account-panel__desc"><?php echo esc_html($subtitle); ?></p>
        <?php endif; ?>
    </header>

    <div class="yktmvm-account-metrics">
        <div class="yktmvm-metric-tile">
            <span class="yktmvm-metric-tile__label"><?php esc_html_e('کل درخواست‌ها و سفارش‌ها', 'yktmvm'); ?></span>
            <strong class="yktmvm-metric-tile__value"><?php echo esc_html((string) ($data['total_orders'] ?? 0)); ?></strong>
        </div>
        <div class="yktmvm-metric-tile">
            <span class="yktmvm-metric-tile__label"><?php esc_html_e('درخواست‌های در جریان اخیر', 'yktmvm'); ?></span>
            <strong class="yktmvm-metric-tile__value"><?php echo esc_html((string) ($data['active_recent'] ?? 0)); ?></strong>
        </div>
        <div class="yktmvm-metric-tile">
            <span class="yktmvm-metric-tile__label"><?php esc_html_e('شماره تماس ثبت‌شده', 'yktmvm'); ?></span>
            <strong class="yktmvm-metric-tile__value yktmvm-ltr-inline" dir="ltr">
                <?php echo esc_html((string) (($data['phone'] ?? '') !== '' ? $data['phone'] : '—')); ?>
            </strong>
        </div>
    </div>

    <div class="yktmvm-account-section">
        <div class="yktmvm-account-section__head">
            <h3><?php esc_html_e('آخرین درخواست‌ها و سفارش‌های شما', 'yktmvm'); ?></h3>
            <?php if (! empty($recentList)) : ?>
                <a class="yktmvm-link-inline" href="<?php echo esc_url($ordersUrl); ?>">
                    <span><?php esc_html_e('مشاهده همه', 'yktmvm'); ?></span>
                    <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if (! empty($recentList)) : ?>
            <div class="yktmvm-order-list">
                <?php foreach ($recentList as $ord) : ?>
                    <article class="yktmvm-order-row">
                        <div class="yktmvm-order-row__main">
                            <span class="yktmvm-order-row__num">#<?php echo esc_html((string) $ord['number']); ?></span>
                            <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                            <span class="yktmvm-order-row__type"><?php echo esc_html((string) $ord['request_type']); ?></span>
                            <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                            <span class="yktmvm-meta-muted"><?php echo esc_html((string) $ord['date']); ?></span>
                        </div>
                        <div class="yktmvm-order-row__aside">
                            <span class="yktmvm-order-row__status"><?php echo esc_html((string) $ord['status_label']); ?></span>
                            <a class="yktmvm-btn yktmvm-btn--ghost yktmvm-btn--sm" href="<?php echo esc_url((string) $ord['view_url']); ?>">
                                <?php esc_html_e('جزئیات', 'yktmvm'); ?>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="yktmvm-empty-box">
                <h4 class="yktmvm-empty-box__title"><?php esc_html_e('هنوز درخواستی ثبت نکرده‌اید', 'yktmvm'); ?></h4>
                <p class="yktmvm-empty-box__desc">
                    <?php esc_html_e('پس از انتخاب خودرو یا خدمت و ثبت درخواست، وضعیت رسیدگی آن در این بخش قابل مشاهده خواهد بود.', 'yktmvm'); ?>
                </p>
                <a class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--sm" href="<?php echo esc_url($shopUrl); ?>">
                    <?php esc_html_e('مشاهده خودروهای فونیکس', 'yktmvm'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <div class="yktmvm-account-quick-actions">
        <a class="yktmvm-btn yktmvm-btn--ghost yktmvm-btn--sm" href="<?php echo esc_url($editUrl); ?>">
            <?php esc_html_e('ویرایش مشخصات کاربری', 'yktmvm'); ?>
        </a>
        <a class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--sm" href="<?php echo esc_url($shopUrl); ?>">
            <?php esc_html_e('ثبت درخواست جدید', 'yktmvm'); ?>
        </a>
    </div>
</div>
