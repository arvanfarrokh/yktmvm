<?php
/**
 * FOWNIX 501 — Branded Customer Account Shell (`woocommerce/myaccount/my-account.php`).
 *
 * Completely replaces the default WooCommerce My Account appearance while delegating
 * navigation & endpoint resolution cleanly to Layer A `AccountEngine`.
 *
 * @package Yktmvm\WooCommerce
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$navItems    = yktmvm_core_adapter()->getAccountNavItems();
$user          = wp_get_current_user();
$displayName   = ($user instanceof \WP_User && $user->display_name !== '') ? $user->display_name : __('کاربر گرامی', 'yktmvm');
?>
<div class="yktmvm-account-shell">
    <aside class="yktmvm-account-sidebar" aria-label="<?php esc_attr_e('منوی حساب کاربری', 'yktmvm'); ?>">
        <div class="yktmvm-account-profile-card">
            <div class="yktmvm-account-profile-card__avatar" aria-hidden="true">
                <?php echo ComponentRenderer::icon('user', 22); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <div>
                <p class="yktmvm-account-profile-card__label"><?php esc_html_e('حساب مشتری فونیکس ۵۰۱', 'yktmvm'); ?></p>
                <p class="yktmvm-account-profile-card__name"><?php echo esc_html($displayName); ?></p>
            </div>
        </div>

        <nav class="yktmvm-account-nav">
            <ul class="yktmvm-account-nav__list">
                <?php foreach ($navItems as $item) : ?>
                    <li class="yktmvm-account-nav__item<?php echo $item['is_active'] ? ' is-active' : ''; ?><?php echo $item['endpoint'] === 'customer-logout' ? ' is-logout' : ''; ?>">
                        <a
                            href="<?php echo esc_url($item['url']); ?>"
                            <?php echo $item['is_active'] ? 'aria-current="page"' : ''; ?>
                        >
                            <?php echo esc_html($item['label']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </aside>

    <div class="yktmvm-account-content">
        <?php
        if (function_exists('wc_print_notices')) {
            wc_print_notices();
        }
        do_action('woocommerce_account_content');
        ?>
    </div>
</div>
