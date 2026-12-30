<?php
/**
 * FOWNIX 501 — Native WordPress & WooCommerce Theme Setup.
 *
 * @package Yktmvm\Core
 */

declare(strict_types=1);

namespace Yktmvm\Core;

use Yktmvm\Admin\SettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class ThemeSetup
{
    public function __construct(private readonly SettingsRepository $settings)
    {
    }

    public function register(): void
    {
        add_action('after_setup_theme', [$this, 'setupTheme']);
        add_action('before_woocommerce_init', [$this, 'declareWooCommerceCompatibility']);
        add_filter('body_class', [$this, 'filterBodyClasses']);
    }

    public function setupTheme(): void
    {
        load_theme_textdomain('yktmvm', YKTMVM_DIR . '/languages');

        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_theme_support('automatic-feed-links');
        add_theme_support('responsive-embeds');
        add_theme_support('html5', [
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
            'navigation-widgets',
        ]);

        add_theme_support('custom-logo', [
            'height'      => 64,
            'width'       => 220,
            'flex-height' => true,
            'flex-width'  => true,
        ]);

        // Selective Gutenberg support for blog posts and standard editorial pages (zero FSE lock-in)
        add_theme_support('wp-block-styles');
        add_theme_support('align-wide');

        // Native WooCommerce support (Classic templates, zero Gutenberg block checkout lock-in)
        add_theme_support('woocommerce', [
            'thumbnail_image_width' => 640,
            'single_image_width'    => 960,
            'product_grid'          => [
                'default_rows'    => 3,
                'min_rows'        => 1,
                'max_rows'        => 8,
                'default_columns' => 3,
                'min_columns'     => 2,
                'max_columns'     => 4,
            ],
        ]);
        add_theme_support('wc-product-gallery-zoom');
        add_theme_support('wc-product-gallery-lightbox');
        add_theme_support('wc-product-gallery-slider');

        // Consistent automotive editorial image ratios
        add_image_size('yktmvm-vehicle-card', 720, 480, true);
        add_image_size('yktmvm-vehicle-hero', 1440, 810, true);
        add_image_size('yktmvm-article-card', 680, 440, true);

        register_nav_menus([
            'yktmvm_primary'         => __('منوی اصلی هدر (فونیکس ۵۰۱)', 'yktmvm'),
            'yktmvm_footer_vehicles' => __('منوی فوتر — مدل‌ها و خدمات', 'yktmvm'),
            'yktmvm_footer_links'    => __('منوی فوتر — دسترسی سریع', 'yktmvm'),
        ]);
    }

    /**
     * Declare full HPOS (High-Performance Order Storage) compatibility.
     */
    public function declareWooCommerceCompatibility(): void
    {
        if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'custom_order_tables',
                YKTMVM_DIR . '/functions.php',
                true
            );
        }
    }

    /**
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public function filterBodyClasses(array $classes): array
    {
        $classes[] = 'yktmvm-body';
        if ((bool) $this->settings->get('mobile_bar.enabled', true)) {
            $classes[] = 'yktmvm-has-bottom-bar';
        }
        return $classes;
    }
}
