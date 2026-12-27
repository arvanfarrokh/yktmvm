<?php
/**
 * FOWNIX 501 — Customer Request & Order History (`woocommerce/myaccount/orders.php`).
 *
 * Displays strictly authenticated customer's own orders via Layer A `AccountEngine`.
 * Never exposes National ID in customer-facing history lists.
 *
 * @package Yktmvm\WooCommerce
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$core    = yktmvm_core_adapter();
$orders  = $core->getCustomerOrders(get_current_user_id(), 50);
$shopUrl = $core->getShopUrl();
?>
<div class="yktmvm-account-panel">
    <header class="yktmvm-account-panel__head">
        <p class="yktmvm-eyebrow"><?php esc_html_e('سوابق پیگیری', 'yktmvm'); ?></p>
        <h2 class="yktmvm-account-panel__title"><?php esc_html_e('سوابق درخواست‌ها و سفارش‌ها', 'yktmvm'); ?></h2>
    </header>

    <?php if (! empty($orders)) : ?>
        <div class="yktmvm-order-list">
            <?php foreach ($orders as $ord) : ?>
                <article class="yktmvm-order-row">
                    <div class="yktmvm-order-row__main">
                        <span class="yktmvm-order-row__num">#<?php echo esc_html((string) $ord['number']); ?></span>
                        <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                        <span class="yktmvm-order-row__type"><?php echo esc_html((string) $ord['request_type']); ?></span>
                        <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                        <span class="yktmvm-meta-muted"><?php echo esc_html((string) $ord['date']); ?></span>
                        <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                        <span class="yktmvm-meta-muted">
                            <?php
                            printf(
                                /* translators: %d: item count */
                                esc_html__('%d مورد', 'yktmvm'),
                                (int) $ord['item_count']
                            );
                            ?>
                        </span>
                    </div>
                    <div class="yktmvm-order-row__aside">
                        <span class="yktmvm-order-row__status"><?php echo esc_html((string) $ord['status_label']); ?></span>
                        <?php if (! empty($ord['has_total'])) : ?>
                            <span class="yktmvm-order-row__total"><?php echo esc_html((string) $ord['total_text']); ?></span>
                        <?php endif; ?>
                        <a class="yktmvm-btn yktmvm-btn--ghost yktmvm-btn--sm" href="<?php echo esc_url((string) $ord['view_url']); ?>">
                            <?php esc_html_e('مشاهده جزئیات', 'yktmvm'); ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <div class="yktmvm-empty-box">
            <h3 class="yktmvm-empty-box__title"><?php esc_html_e('سابقه‌ای برای نمایش وجود ندارد', 'yktmvm'); ?></h3>
            <p class="yktmvm-empty-box__desc"><?php esc_html_e('برای ثبت اولین درخواست خود، وارد فهرست خودروهای فونیکس شوید.', 'yktmvm'); ?></p>
            <a class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--sm" href="<?php echo esc_url($shopUrl); ?>">
                <?php esc_html_e('مشاهده خودروها', 'yktmvm'); ?>
            </a>
        </div>
    <?php endif; ?>
</div>
