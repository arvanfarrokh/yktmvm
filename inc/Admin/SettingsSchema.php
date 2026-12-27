<?php
/**
 * FOWNIX 501 Theme — Visual & Presentation Settings Schema, Defaults & Sanitization.
 *
 * Strictly owns ONLY theme visual, layout, branding, homepage composition, mobile UI,
 * and presentation performance/SEO settings.
 *
 * All theme-independent operational settings (`request`, `search` engine tuning, `account`
 * operational flags, `dealership`, and `contact`) live in the `yktmvm-core` companion plugin.
 *
 * @package Yktmvm\Admin
 */

declare(strict_types=1);

namespace Yktmvm\Admin;

use Yktmvm\Integration\CoreAdapter;

if (! defined('ABSPATH')) {
    exit;
}

final class SettingsSchema
{
    public const VERSION = '1.1.0';

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            '_schema_version' => self::VERSION,
            'branding'        => [
                'brand_name'          => 'فونیکس ۵۰۱',
                'hero_eyebrow'        => 'نمایندگی فونیکس ۵۰۱ اصفهان',
                'hero_headline'       => 'تجربه مدرن انتخاب، ثبت‌نام و خدمات خودروهای فونیکس',
                'hero_subtitle'       => 'بررسی مدل‌های روز فونیکس، جستجوی سریع خودروها و ثبت آنلاین درخواست ثبت‌نام، سرویس دوره‌ای، خرید و فروش و طرح جایگزینی.',
                'hero_primary_cta'    => 'مشاهده مدل‌های فونیکس',
                'hero_secondary_cta'  => 'ثبت درخواست آنلاین',
                'hero_image_url'      => '',
                'showroom_image_url'  => '',
                'footer_description'  => 'نمایندگی فونیکس ۵۰۱ اصفهان؛ سامانه معرفی خودروهای فونیکس، ثبت درخواست فروش و خدمات پس از فروش.',
            ],
            'colors'          => [
                'primary'  => '#0F6CBD',
                'navy'     => '#172536',
                'electric' => '#18A6C9',
                'surface'  => '#F1F5F9',
                'charcoal' => '#273444',
                'accent'   => '#18A6C9',
            ],
            'homepage'        => [
                'show_quick_nav'        => true,
                'show_featured'         => true,
                'featured_count'        => 6,
                'show_intro'            => true,
                'show_opportunities'    => true,
                'show_testimonials'     => true,
                'show_articles'         => true,
                'show_showroom'         => true,
                'show_contact_band'     => true,
                'verified_testimonials' => '',
            ],
            'search'          => [
                'enable_overlay' => true,
            ],
            'mobile_bar'      => [
                'enabled'         => true,
                'show_cart_badge' => true,
            ],
            'pages'           => [
                'services_id' => 0,
                'about_id'    => 0,
                'contact_id'  => 0,
            ],
            'performance'     => [
                'disable_block_styles' => true,
                'disable_emojis'       => true,
            ],
            'seo'             => [
                'enable_native_meta' => true,
                'home_description'   => 'نمایندگی فونیکس ۵۰۱ اصفهان — معرفی خودروهای فونیکس، ثبت درخواست خرید، سرویس دوره‌ای و طرح جایگزینی.',
            ],
        ];
    }

    /**
     * Strictly validate and sanitize visual settings payload against schema defaults.
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitize(array $raw): array
    {
        $def = self::defaults();
        $out = $def;

        // Branding
        $b = is_array($raw['branding'] ?? null) ? $raw['branding'] : [];
        foreach (['brand_name', 'hero_eyebrow', 'hero_headline', 'hero_primary_cta', 'hero_secondary_cta'] as $k) {
            if (isset($b[$k])) {
                $out['branding'][$k] = sanitize_text_field((string) $b[$k]);
            }
        }
        foreach (['hero_subtitle', 'footer_description'] as $k) {
            if (isset($b[$k])) {
                $out['branding'][$k] = sanitize_textarea_field((string) $b[$k]);
            }
        }
        foreach (['hero_image_url', 'showroom_image_url'] as $k) {
            if (isset($b[$k])) {
                $out['branding'][$k] = CoreAdapter::sanitizeSafeUrl((string) $b[$k]);
            }
        }

        // Colors
        $c = is_array($raw['colors'] ?? null) ? $raw['colors'] : [];
        foreach ($def['colors'] as $k => $fallbackHex) {
            $out['colors'][$k] = self::sanitizeHex((string) ($c[$k] ?? $fallbackHex), $fallbackHex);
        }

        // Homepage composition
        $h = is_array($raw['homepage'] ?? null) ? $raw['homepage'] : [];
        foreach (['show_quick_nav', 'show_featured', 'show_intro', 'show_opportunities', 'show_testimonials', 'show_articles', 'show_showroom', 'show_contact_band'] as $k) {
            $out['homepage'][$k] = ! empty($h[$k]);
        }
        $out['homepage']['featured_count']        = self::clampInt($h['featured_count'] ?? 6, 3, 12, 6);
        $out['homepage']['verified_testimonials'] = sanitize_textarea_field((string) ($h['verified_testimonials'] ?? ''));

        // Search UI Presentation
        $s = is_array($raw['search'] ?? null) ? $raw['search'] : [];
        $out['search']['enable_overlay'] = ! empty($s['enable_overlay']);

        // Mobile Bottom Bar UI
        $m = is_array($raw['mobile_bar'] ?? null) ? $raw['mobile_bar'] : [];
        $out['mobile_bar']['enabled']         = ! empty($m['enabled']);
        $out['mobile_bar']['show_cart_badge'] = ! empty($m['show_cart_badge']);

        // Theme Marketing Pages
        $p = is_array($raw['pages'] ?? null) ? $raw['pages'] : [];
        $out['pages']['services_id'] = max(0, (int) ($p['services_id'] ?? 0));
        $out['pages']['about_id']    = max(0, (int) ($p['about_id'] ?? 0));
        $out['pages']['contact_id']  = max(0, (int) ($p['contact_id'] ?? 0));

        // Selective Gutenberg & Presentation Performance / SEO
        $pf = is_array($raw['performance'] ?? null) ? $raw['performance'] : [];
        $out['performance']['disable_block_styles'] = ! empty($pf['disable_block_styles']);
        $out['performance']['disable_emojis']       = ! empty($pf['disable_emojis']);

        $seo = is_array($raw['seo'] ?? null) ? $raw['seo'] : [];
        $out['seo']['enable_native_meta'] = ! empty($seo['enable_native_meta']);
        $out['seo']['home_description']   = sanitize_textarea_field((string) ($seo['home_description'] ?? $def['seo']['home_description']));

        return $out;
    }

    private static function sanitizeHex(string $hex, string $fallback): string
    {
        $clean = strtoupper(trim($hex));
        return preg_match('/^#([A-F0-9]{3}|[A-F0-9]{6})$/', $clean) ? $clean : $fallback;
    }

    private static function clampInt(mixed $val, int $min, int $max, int $fallback): int
    {
        if (! is_numeric($val)) {
            return $fallback;
        }
        return max($min, min($max, (int) $val));
    }
}
