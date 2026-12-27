<?php
/**
 * FOWNIX 501 — Global Site Header, RTL Mobile Drawer & Live Search Overlay Trigger.
 *
 * @package Yktmvm
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$settings      = yktmvm_kernel()->settings();
$core          = yktmvm_core_adapter();
$cartCount     = $core->getCartItemCount();
$requestUrl    = $core->getRequestPageUrl();
$accountUrl    = $core->getAccountUrl();
$searchEnabled = (bool) $settings->get('search.enable_overlay', true);
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
    <meta charset="<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="yktmvm-skip-link" href="#yktmvm-main">
    <?php esc_html_e('رفتن به محتوای اصلی', 'yktmvm'); ?>
</a>

<header class="yktmvm-header" data-yktmvm-header>
    <div class="yktmvm-container yktmvm-header__inner">
        <div class="yktmvm-header__brand">
            <?php ComponentRenderer::renderBrandMark(false); ?>
        </div>

        <nav class="yktmvm-nav" aria-label="<?php esc_attr_e('منوی اصلی', 'yktmvm'); ?>">
            <?php if (has_nav_menu('yktmvm_primary')) : ?>
                <?php
                wp_nav_menu([
                    'theme_location' => 'yktmvm_primary',
                    'container'      => false,
                    'menu_class'     => 'yktmvm-nav__list',
                    'depth'          => 1,
                    'fallback_cb'    => false,
                ]);
                ?>
            <?php else : ?>
                <ul class="yktmvm-nav__list">
                    <?php foreach (ComponentRenderer::getDefaultPrimaryNav() as $item) : ?>
                        <li class="yktmvm-nav__item<?php echo $item['current'] ? ' is-current' : ''; ?>">
                            <a
                                class="yktmvm-nav__link"
                                href="<?php echo esc_url($item['url']); ?>"
                                <?php echo $item['current'] ? 'aria-current="page"' : ''; ?>
                            >
                                <?php echo esc_html($item['label']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </nav>

        <div class="yktmvm-header__actions">
            <?php if ($searchEnabled) : ?>
                <button
                    type="button"
                    class="yktmvm-icon-btn"
                    aria-label="<?php esc_attr_e('جستجوی خودروها و خدمات', 'yktmvm'); ?>"
                    aria-controls="yktmvm-search-overlay"
                    aria-expanded="false"
                    data-yktmvm-search-open
                >
                    <?php echo ComponentRenderer::icon('search', 19); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </button>
            <?php endif; ?>

            <a
                class="yktmvm-icon-btn yktmvm-header__account-btn"
                href="<?php echo esc_url($accountUrl); ?>"
                aria-label="<?php echo esc_attr(is_user_logged_in() ? __('حساب کاربری من', 'yktmvm') : __('ورود به حساب کاربری', 'yktmvm')); ?>"
            >
                <?php echo ComponentRenderer::icon('user', 19); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </a>

            <a class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--sm yktmvm-header__cta" href="<?php echo esc_url($requestUrl); ?>">
                <span><?php esc_html_e('ثبت درخواست', 'yktmvm'); ?></span>
                <?php if ($cartCount > 0) : ?>
                    <span class="yktmvm-header__count" data-yktmvm-cart-count><?php echo esc_html((string) $cartCount); ?></span>
                <?php endif; ?>
            </a>

            <button
                type="button"
                class="yktmvm-icon-btn yktmvm-menu-toggle"
                aria-label="<?php esc_attr_e('باز کردن منو', 'yktmvm'); ?>"
                aria-controls="yktmvm-mobile-drawer"
                aria-expanded="false"
                data-yktmvm-drawer-open
            >
                <?php echo ComponentRenderer::icon('menu', 21); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </button>
        </div>
    </div>
</header>

<div class="yktmvm-backdrop" hidden data-yktmvm-drawer-backdrop></div>
<aside
    id="yktmvm-mobile-drawer"
    class="yktmvm-drawer"
    aria-label="<?php esc_attr_e('منوی موبایل', 'yktmvm'); ?>"
    aria-hidden="true"
    hidden
    data-yktmvm-drawer
>
    <div class="yktmvm-drawer__head">
        <?php ComponentRenderer::renderBrandMark(false); ?>
        <button
            type="button"
            class="yktmvm-icon-btn"
            aria-label="<?php esc_attr_e('بستن منو', 'yktmvm'); ?>"
            data-yktmvm-drawer-close
        >
            <?php echo ComponentRenderer::icon('close', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </button>
    </div>

    <nav class="yktmvm-drawer__nav" aria-label="<?php esc_attr_e('ناوبری موبایل', 'yktmvm'); ?>">
        <?php if (has_nav_menu('yktmvm_primary')) : ?>
            <?php
            wp_nav_menu([
                'theme_location' => 'yktmvm_primary',
                'container'      => false,
                'menu_class'     => 'yktmvm-drawer__list',
                'depth'          => 1,
                'fallback_cb'    => false,
            ]);
            ?>
        <?php else : ?>
            <ul class="yktmvm-drawer__list">
                <?php foreach (ComponentRenderer::getDefaultPrimaryNav() as $item) : ?>
                    <li class="yktmvm-drawer__item<?php echo $item['current'] ? ' is-current' : ''; ?>">
                        <a class="yktmvm-drawer__link" href="<?php echo esc_url($item['url']); ?>">
                            <?php echo esc_html($item['label']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </nav>

    <div class="yktmvm-drawer__foot">
        <a class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--full" href="<?php echo esc_url($requestUrl); ?>">
            <?php esc_html_e('صفحه ثبت درخواست', 'yktmvm'); ?>
        </a>
        <a class="yktmvm-btn yktmvm-btn--ghost yktmvm-btn--full" href="<?php echo esc_url($accountUrl); ?>">
            <?php echo esc_html(is_user_logged_in() ? __('پنل کاربری من', 'yktmvm') : __('ورود / حساب کاربری', 'yktmvm')); ?>
        </a>
    </div>
</aside>

<?php
if ($searchEnabled) {
    yktmvm_component('search-overlay');
}
?>

<main id="yktmvm-main" class="yktmvm-main" tabindex="-1">
