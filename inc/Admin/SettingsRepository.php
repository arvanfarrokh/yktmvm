<?php
/**
 * FOWNIX 501 — Layer D: Cached Settings Repository (`yktmvm_theme_settings`).
 *
 * @package Yktmvm\Admin
 */

declare(strict_types=1);

namespace Yktmvm\Admin;

if (! defined('ABSPATH')) {
    exit;
}

final class SettingsRepository
{
    public const OPTION_KEY = 'yktmvm_theme_settings';

    /** @var array<string, mixed>|null */
    private ?array $cache = null;

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $stored = get_option(self::OPTION_KEY, null);
        if (! is_array($stored)) {
            $this->cache = SettingsSchema::defaults();
            return $this->cache;
        }

        $merged      = self::deepMerge(SettingsSchema::defaults(), $stored);
        $this->cache = SettingsSchema::sanitize($merged);
        return $this->cache;
    }

    public function get(string $path, mixed $default = null): mixed
    {
        $segments = explode('.', $path);
        $current  = $this->all();

        foreach ($segments as $seg) {
            if (! is_array($current) || ! array_key_exists($seg, $current)) {
                return $default;
            }
            $current = $current[$seg];
        }

        return $current;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function save(array $input, bool $mergeExisting = true): array
    {
        $payload   = $mergeExisting ? self::deepMerge($this->all(), $input) : $input;
        $sanitized = SettingsSchema::sanitize($payload);
        update_option(self::OPTION_KEY, $sanitized, true);
        $this->cache = $sanitized;

        do_action('yktmvm_settings_saved', $sanitized);
        return $sanitized;
    }

    /**
     * @return array<string, mixed>
     */
    public function reset(): array
    {
        $defaults = SettingsSchema::defaults();
        update_option(self::OPTION_KEY, $defaults, true);
        $this->cache = $defaults;
        return $defaults;
    }

    /**
     * Parse strictly verified owner-entered testimonials (`Quote | Author | Vehicle/Role` per line).
     *
     * @return array<int, array{quote: string, author: string, meta: string}>
     */
    public function getVerifiedTestimonials(): array
    {
        $raw = trim((string) $this->get('homepage.verified_testimonials', ''));
        if ($raw === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $out   = [];
        foreach ($lines as $line) {
            $parts = array_map('trim', explode('|', trim($line), 3));
            if (count($parts) >= 2 && $parts[0] !== '' && $parts[1] !== '') {
                $out[] = [
                    'quote'  => $parts[0],
                    'author' => $parts[1],
                    'meta'   => $parts[2] ?? '',
                ];
            }
        }
        return $out;
    }

    /**
     * Resolves the permalink of the configured Sales Conditions page strictly when it references
     * an existing, published WordPress `page`. Returns `''` when unset, deleted, or unpublished.
     *
     * Never falls back to `/cars/`, a guessed URL, or the unified request checkout page.
     */
    public function getSalesConditionsPageUrl(): string
    {
        $pageId = (int) $this->get('pages.sales_conditions_id', 0);
        if ($pageId <= 0) {
            return '';
        }

        if (get_post_type($pageId) !== 'page' || get_post_status($pageId) !== 'publish') {
            return '';
        }

        $link = get_permalink($pageId);
        return (is_string($link) && $link !== '') ? $link : '';
    }

    /**
     * Returns enabled technical specification display rules for the FOWNIX brand archive
     * in admin-configured display order, bounded by `brand_archive.max_card_specs`.
     *
     * @return array<int, array{key: string, enabled: bool, order: int, custom_label: string}>
     */
    public function getConfiguredBrandArchiveSpecs(): array
    {
        if (! (bool) $this->get('brand_archive.specs_enabled', true)) {
            return [];
        }

        $raw = $this->get('brand_archive.spec_attributes', []);
        if (! is_array($raw) || empty($raw)) {
            return [];
        }

        $enabled = array_values(array_filter(
            $raw,
            static fn (mixed $item): bool => is_array($item) && ! empty($item['enabled']) && ! empty($item['key'])
        ));

        $max = max(1, min(6, (int) $this->get('brand_archive.max_card_specs', 4)));
        return array_slice($enabled, 0, $max);
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    private static function deepMerge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key]) && ! array_is_list($value)) {
                $base[$key] = self::deepMerge($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }
        return $base;
    }
}
