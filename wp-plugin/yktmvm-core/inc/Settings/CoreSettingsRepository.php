<?php
/**
 * FOWNIX 501 Core — Operational Settings Repository (`yktmvm_core_settings`).
 *
 * Includes transparent backward-compatible migration from legacy `yktmvm_theme_settings`
 * so existing installations preserve every operational setting without manual reconfiguration.
 *
 * @package YktmvmCore\Settings
 */

declare(strict_types=1);

namespace YktmvmCore\Settings;

if (! defined('ABSPATH')) {
    exit;
}

final class CoreSettingsRepository
{
    public const OPTION_KEY        = 'yktmvm_core_settings';
    public const LEGACY_OPTION_KEY = 'yktmvm_theme_settings';

    /** @var array<string, mixed>|null */
    private ?array $cache = null;

    /**
     * One-time non-destructive migration of operational groups from legacy `yktmvm_theme_settings`.
     */
    public static function maybeMigrateFromLegacyThemeOption(): void
    {
        $existing = get_option(self::OPTION_KEY, null);
        if (is_array($existing)) {
            return;
        }

        $legacy = get_option(self::LEGACY_OPTION_KEY, null);
        if (! is_array($legacy)) {
            return;
        }

        $migrated = [];
        foreach (['request', 'search', 'account', 'dealership', 'contact'] as $group) {
            if (isset($legacy[$group]) && is_array($legacy[$group])) {
                $migrated[$group] = $legacy[$group];
            }
        }

        if (! empty($migrated)) {
            $sanitized = CoreSettingsSchema::sanitize(self::deepMerge(CoreSettingsSchema::defaults(), $migrated));
            update_option(self::OPTION_KEY, $sanitized, true);
        }
    }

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
            self::maybeMigrateFromLegacyThemeOption();
            $stored = get_option(self::OPTION_KEY, null);
        }

        if (! is_array($stored)) {
            $this->cache = CoreSettingsSchema::defaults();
            return $this->cache;
        }

        $merged      = self::deepMerge(CoreSettingsSchema::defaults(), $stored);
        $this->cache = CoreSettingsSchema::sanitize($merged);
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
        $sanitized = CoreSettingsSchema::sanitize($payload);
        update_option(self::OPTION_KEY, $sanitized, true);
        $this->cache = $sanitized;

        do_action('yktmvm_core_settings_saved', $sanitized);
        return $sanitized;
    }

    /**
     * @return array<string, mixed>
     */
    public function reset(): array
    {
        $defaults = CoreSettingsSchema::defaults();
        update_option(self::OPTION_KEY, $defaults, true);
        $this->cache = $defaults;
        return $defaults;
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
