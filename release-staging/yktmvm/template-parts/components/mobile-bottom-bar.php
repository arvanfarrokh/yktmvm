<?php
/**
 * FOWNIX 501 — Layer C Component: Premium Mobile Bottom Navigation Bar.
 *
 * Four intentional high-value mobile destinations:
 *   1. خانه (Homepage)
 *   2. جستجو (Opens real Live Search Overlay or navigates to Search)
 *   3. درخواست (Unified Request Checkout with live WooCommerce cart count)
 *   4. حساب من (Authenticated Customer Account / Login)
 *
 * Hidden on desktop (> 1024px), respects safe-area insets, and automatically yields
 * when a mobile virtual keyboard focuses an input field.
 *
 * @package Yktmvm\Presentation
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$settings      = yktmvm_kernel()->settings();
$core          = yktmvm_core_adapter();
$cartCount     = $core->getCartItemCount();
$showBadge     = (bool) $settings->get('mobile_bar.show_cart_badge', true);
$searchEnabled = (bool) $settings->get('search.enable_overlay', true);
$requestUrl    = $core->getRequestPageUrl();
$accountUrl    = $core->getAccountUrl();
$isLoggedIn    = is_user_logged_in();

$isHomeActive    = is_front_page();
$isSearchActive  = is_search();
$isRequestActive = is_page_template('page-templates/template-request-checkout.php')
    || (function_exists('is_cart') && is_cart())
    || (function_exists('is_checkout') && is_checkout());
$isAccountActive = (function_exists('is_account_page') && is_account_page());
?>
<nav
    class="yktmvm-bottom-bar"
    aria-label="<?php esc_attr_e('ناوبری سریع موبایل', 'yktmvm'); ?>"
    data-yktmvm-bottom-bar
>
    <a
        class="yktmvm-bottom-bar__item<?php echo $isHomeActive ? ' is-active' : ''; ?>"
        href="<?php echo esc_url(home_url('/')); ?>"
        <?php echo $isHomeActive ? 'aria-current="page"' : ''; ?>
    >
        <span class="yktmvm-bottom-bar__icon">
            <?php echo ComponentRenderer::icon('home', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </span>
        <span class="yktmvm-bottom-bar__label"><?php esc_html_e('خانه', 'yktmvm'); ?></span>
    </a>

    <?php if ($searchEnabled) : ?>
        <button
            type="button"
            class="yktmvm-bottom-bar__item<?php echo $isSearchActive ? ' is-active' : ''; ?>"
            aria-controls="yktmvm-search-overlay"
            aria-expanded="false"
            data-yktmvm-search-open
        >
            <span class="yktmvm-bottom-bar__icon">
                <?php echo ComponentRenderer::icon('search', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </span>
            <span class="yktmvm-bottom-bar__label"><?php esc_html_e('جستجو', 'yktmvm'); ?></span>
        </button>
    <?php else : ?>
        <a
            class="yktmvm-bottom-bar__item<?php echo $isSearchActive ? ' is-active' : ''; ?>"
            href="<?php echo esc_url(home_url('/?s=')); ?>"
            <?php echo $isSearchActive ? 'aria-current="page"' : ''; ?>
        >
            <span class="yktmvm-bottom-bar__icon">
                <?php echo ComponentRenderer::icon('search', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </span>
            <span class="yktmvm-bottom-bar__label"><?php esc_html_e('جستجو', 'yktmvm'); ?></span>
        </a>
    <?php endif; ?>

    <a
        class="yktmvm-bottom-bar__item<?php echo $isRequestActive ? ' is-active' : ''; ?>"
        href="<?php echo esc_url($requestUrl); ?>"
        <?php echo $isRequestActive ? 'aria-current="page"' : ''; ?>
    >
        <span class="yktmvm-bottom-bar__icon yktmvm-bottom-bar__icon--count">
            <?php echo ComponentRenderer::icon('request', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php if ($showBadge) : ?>
                <span
                    class="yktmvm-bottom-bar__count<?php echo $cartCount === 0 ? ' is-zero' : ''; ?>"
                    data-yktmvm-cart-count
                ><?php echo esc_html((string) $cartCount); ?></span>
            <?php endif; ?>
        </span>
        <span class="yktmvm-bottom-bar__label"><?php esc_html_e('درخواست', 'yktmvm'); ?></span>
    </a>

    <a
        class="yktmvm-bottom-bar__item<?php echo $isAccountActive ? ' is-active' : ''; ?>"
        href="<?php echo esc_url($accountUrl); ?>"
        <?php echo $isAccountActive ? 'aria-current="page"' : ''; ?>
    >
        <span class="yktmvm-bottom-bar__icon">
            <?php echo ComponentRenderer::icon('user', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </span>
        <span class="yktmvm-bottom-bar__label">
            <?php echo esc_html($isLoggedIn ? __('حساب من', 'yktmvm') : __('ورود', 'yktmvm')); ?>
        </span>
    </a>
</nav>
