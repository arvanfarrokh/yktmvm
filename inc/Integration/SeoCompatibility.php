<?php
/**
 * FOWNIX 501 Theme — Non-Conflicting SEO & Structured Data Compatibility.
 *
 * Automatically yields to Yoast SEO, Rank Math, SEOPress, or All in One SEO when installed
 * to avoid duplicate meta descriptions, Open Graph tags, or JSON-LD schema blocks.
 * Reads operational dealership city/phone/address cleanly through CoreAdapter.
 *
 * @package Yktmvm\Integration
 */

declare(strict_types=1);

namespace Yktmvm\Integration;

use Yktmvm\Admin\SettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class SeoCompatibility
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly CoreAdapter $core
    ) {
    }

    public function register(): void
    {
        if (! (bool) $this->settings->get('seo.enable_native_meta', true)) {
            return;
        }
        add_action('wp_head', [$this, 'outputMetaAndSchema'], 5);
    }

    private function hasExternalSeoPlugin(): bool
    {
        return defined('WPSEO_VERSION')
            || defined('RANK_MATH_VERSION')
            || defined('SEOPRESS_VERSION')
            || defined('AIOSEO_VERSION');
    }

    public function outputMetaAndSchema(): void
    {
        if ($this->hasExternalSeoPlugin()) {
            return;
        }

        $siteName = (string) $this->settings->get('branding.brand_name', get_bloginfo('name') ?: 'فونیکس ۵۰۱');
        $desc     = '';

        if (is_front_page()) {
            $desc = (string) $this->settings->get(
                'seo.home_description',
                'نمایندگی فونیکس ۵۰۱ اصفهان — معرفی خودروهای فونیکس، ثبت درخواست خرید، سرویس دوره‌ای و طرح جایگزینی.'
            );
        } elseif (is_singular()) {
            $excerpt = wp_strip_all_tags((string) get_the_excerpt());
            $desc    = $excerpt !== '' ? wp_trim_words($excerpt, 28, '…') : (string) get_bloginfo('description');
        } else {
            $desc = (string) get_bloginfo('description');
        }

        if ($desc !== '') {
            echo '<meta name="description" content="' . esc_attr($desc) . '" />' . "\n";
            echo '<meta property="og:description" content="' . esc_attr($desc) . '" />' . "\n";
        }

        echo '<meta property="og:site_name" content="' . esc_attr($siteName) . '" />' . "\n";
        echo '<meta property="og:locale" content="fa_IR" />' . "\n";
        echo '<meta property="og:type" content="' . esc_attr(is_singular('product') ? 'product' : (is_singular('post') ? 'article' : 'website')) . '" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr(wp_get_document_title()) . '" />' . "\n";

        if (is_front_page()) {
            $schema = [
                '@context' => 'https://schema.org',
                '@type'    => 'AutoDealer',
                'name'     => $siteName,
                'url'      => home_url('/'),
                'address'  => [
                    '@type'           => 'PostalAddress',
                    'addressLocality' => (string) $this->core->coreSetting('dealership.city', 'اصفهان'),
                    'addressCountry'  => 'IR',
                ],
            ];

            $phone = trim((string) $this->core->coreSetting('contact.phone', ''));
            if ($phone !== '') {
                $schema['telephone'] = $phone;
            }
            $street = trim((string) $this->core->coreSetting('contact.address', ''));
            if ($street !== '') {
                $schema['address']['streetAddress'] = $street;
            }

            echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
        }
    }
}
