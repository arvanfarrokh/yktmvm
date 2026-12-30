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
    public const VERSION = '1.2.0';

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
                'services_id'         => 0,
                'about_id'            => 0,
                'contact_id'          => 0,
                'sales_conditions_id' => 0,
            ],
            'brand_archive'   => [
                'specs_enabled'         => true,
                'max_card_specs'        => 4,
                'spec_attributes'       => [],
                'fownix_hero_image_url' => '',
                'fownix_hero_intro'     => '',
                'fownix_faq_items'      => [],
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
        $out['pages']['services_id']         = max(0, (int) ($p['services_id'] ?? 0));
        $out['pages']['about_id']            = max(0, (int) ($p['about_id'] ?? 0));
        $out['pages']['contact_id']          = max(0, (int) ($p['contact_id'] ?? 0));
        $out['pages']['sales_conditions_id'] = self::sanitizePublishedPageId($p['sales_conditions_id'] ?? 0);

        // FOWNIX Brand Archive Presentation Configuration
        $ba = is_array($raw['brand_archive'] ?? null) ? $raw['brand_archive'] : [];
        $out['brand_archive']['specs_enabled']         = ! empty($ba['specs_enabled']);
        $out['brand_archive']['max_card_specs']        = self::clampInt($ba['max_card_specs'] ?? 4, 1, 6, 4);
        $out['brand_archive']['spec_attributes']       = self::sanitizeSpecAttributes($ba['spec_attributes'] ?? []);
        $out['brand_archive']['fownix_hero_image_url'] = isset($ba['fownix_hero_image_url'])
            ? CoreAdapter::sanitizeSafeUrl((string) $ba['fownix_hero_image_url'])
            : '';
        $out['brand_archive']['fownix_hero_intro']     = isset($ba['fownix_hero_intro'])
            ? sanitize_textarea_field((string) $ba['fownix_hero_intro'])
            : '';
        $out['brand_archive']['fownix_faq_items']      = self::sanitizeFaqItems($ba['fownix_faq_items'] ?? []);

        // Selective Gutenberg & Presentation Performance / SEO
        $pf = is_array($raw['performance'] ?? null) ? $raw['performance'] : [];
        $out['performance']['disable_block_styles'] = ! empty($pf['disable_block_styles']);
        $out['performance']['disable_emojis']       = ! empty($pf['disable_emojis']);

        $seo = is_array($raw['seo'] ?? null) ? $raw['seo'] : [];
        $out['seo']['enable_native_meta'] = ! empty($seo['enable_native_meta']);
        $out['seo']['home_description']   = sanitize_textarea_field((string) ($seo['home_description'] ?? $def['seo']['home_description']));

        return $out;
    }

    /**
     * Validates a WooCommerce specification attribute key (`pa_*` global or `custom:*` per-product).
     * Supports ASCII and percent-encoded Persian UTF-8 slugs produced by WordPress `sanitize_title()`.
     */
    public static function sanitizeAttributeKey(mixed $raw): string
    {
        if (! is_scalar($raw)) {
            return '';
        }

        $clean = strtolower(trim((string) $raw));
        if ($clean === '' || strlen($clean) > 190) {
            return '';
        }

        if (preg_match('/^(?:pa_|custom:)[a-z0-9_%-]+$/', $clean) !== 1) {
            return '';
        }

        return $clean;
    }

    /**
     * Validates that a selected page ID references an existing published WordPress `page`.
     * Returns `0` for invalid, deleted, trashed, or unpublished page IDs.
     */
    private static function sanitizePublishedPageId(mixed $raw): int
    {
        if (! is_scalar($raw) || ! is_numeric($raw)) {
            return 0;
        }

        $pageId = (int) $raw;
        if ($pageId <= 0) {
            return 0;
        }

        if (function_exists('get_post_type') && function_exists('get_post_status')) {
            if (get_post_type($pageId) !== 'page' || get_post_status($pageId) !== 'publish') {
                return 0;
            }
        }

        return $pageId;
    }

    /**
     * Sanitizes, deduplicates, and sorts dynamic specification visibility/order configuration rows.
     *
     * @param mixed $raw
     * @return array<int, array{key: string, enabled: bool, order: int, custom_label: string}>
     */
    private static function sanitizeSpecAttributes(mixed $raw): array
    {
        if (! is_array($raw) || empty($raw)) {
            return [];
        }

        $indexed = [];
        $seen    = [];
        $seq     = 0;

        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }

            $key = self::sanitizeAttributeKey($row['key'] ?? '');
            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $indexed[]  = [
                'key'          => $key,
                'enabled'      => ! empty($row['enabled']),
                'order'        => self::clampInt($row['order'] ?? $seq, 0, 999, $seq),
                'custom_label' => isset($row['custom_label']) && is_scalar($row['custom_label'])
                    ? trim(sanitize_text_field((string) $row['custom_label']))
                    : '',
                '_seq'         => $seq,
            ];
            $seq++;

            if (count($indexed) >= 50) {
                break;
            }
        }

        usort($indexed, static function (array $a, array $b): int {
            if ($a['order'] !== $b['order']) {
                return $a['order'] <=> $b['order'];
            }
            return $a['_seq'] <=> $b['_seq'];
        });

        return array_map(static fn (array $item): array => [
            'key'          => $item['key'],
            'enabled'      => $item['enabled'],
            'order'        => $item['order'],
            'custom_label' => $item['custom_label'],
        ], $indexed);
    }

    /**
     * Sanitizes owner-configured FAQ entries (strictly omitting empty/incomplete entries).
     *
     * @param mixed $raw
     * @return array<int, array{question: string, answer: string}>
     */
    private static function sanitizeFaqItems(mixed $raw): array
    {
        if (! is_array($raw) || empty($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }

            $question = isset($row['question']) && is_scalar($row['question'])
                ? trim(sanitize_text_field((string) $row['question']))
                : '';
            $answer   = isset($row['answer']) && is_scalar($row['answer'])
                ? trim(sanitize_textarea_field((string) $row['answer']))
                : '';

            if ($question === '' || $answer === '') {
                continue;
            }

            $items[] = [
                'question' => $question,
                'answer'   => $answer,
            ];

            if (count($items) >= 20) {
                break;
            }
        }

        return $items;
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
