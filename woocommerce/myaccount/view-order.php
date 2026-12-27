<?php
/**
 * FOWNIX 501 — Ownership-Verified Single Order Detail View (`woocommerce/myaccount/view-order.php`).
 *
 * Enforces strict server-side customer ownership verification via Layer A `AccountEngine`.
 * Never exposes National ID in customer-facing views.
 *
 * @package Yktmvm\WooCommerce
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$targetOrderId = isset($order_id) ? (int) $order_id : (int) get_query_var('view-order');
$detail        = yktmvm_core_adapter()->getCustomerOrderDetail(get_current_user_id(), $targetOrderId);
$ordersUrl     = function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('orders') : home_url('/');

if ($detail === null) :
    ?>
    <div class="yktmvm-account-panel">
        <div class="yktmvm-notice yktmvm-notice--error" role="alert">
            <?php esc_html_e('شما مجوز مشاهده این درخواست را ندارید یا شماره سفارش معتبر نیست.', 'yktmvm'); ?>
        </div>
        <p><a class="yktmvm-btn yktmvm-btn--ghost yktmvm-btn--sm" href="<?php echo esc_url($ordersUrl); ?>"><?php esc_html_e('بازگشت به سوابق درخواست‌ها', 'yktmvm'); ?></a></p>
    </div>
    <?php
    return;
endif;
?>
<div class="yktmvm-account-panel">
    <header class="yktmvm-account-panel__head">
        <p class="yktmvm-eyebrow"><?php esc_html_e('جزئیات درخواست ثبت‌شده', 'yktmvm'); ?></p>
        <h2 class="yktmvm-account-panel__title">
            <?php
            printf(
                /* translators: %s: order number */
                esc_html__('درخواست شماره #%s', 'yktmvm'),
                esc_html((string) $detail['number'])
            );
            ?>
        </h2>
        <div class="yktmvm-meta-row">
            <span class="yktmvm-meta-accent"><?php echo esc_html((string) $detail['request_type']); ?></span>
            <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
            <span class="yktmvm-meta-muted"><?php echo esc_html((string) $detail['date']); ?></span>
            <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
            <span class="yktmvm-meta-muted"><?php echo esc_html((string) $detail['status_label']); ?></span>
        </div>
    </header>

    <div class="yktmvm-account-section">
        <h3><?php esc_html_e('خودروها و خدمات این درخواست', 'yktmvm'); ?></h3>
        <div class="yktmvm-order-list">
            <?php foreach ((array) ($detail['items'] ?? []) as $item) : ?>
                <div class="yktmvm-order-row">
                    <div class="yktmvm-order-row__main">
                        <?php if (! empty($item['permalink'])) : ?>
                            <a href="<?php echo esc_url((string) $item['permalink']); ?>"><?php echo esc_html((string) $item['name']); ?></a>
                        <?php else : ?>
                            <span><?php echo esc_html((string) $item['name']); ?></span>
                        <?php endif; ?>
                        <span class="yktmvm-meta-sep" aria-hidden="true">×</span>
                        <span class="yktmvm-meta-muted"><?php echo esc_html((string) $item['quantity']); ?></span>
                    </div>
                    <?php if (! empty($item['total'])) : ?>
                        <div class="yktmvm-order-row__aside">
                            <strong><?php echo esc_html((string) $item['total']); ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="yktmvm-account-quick-actions">
        <a class="yktmvm-btn yktmvm-btn--ghost yktmvm-btn--sm" href="<?php echo esc_url($ordersUrl); ?>">
            <?php esc_html_e('بازگشت به فهرست درخواست‌ها', 'yktmvm'); ?>
        </a>
    </div>
</div>
