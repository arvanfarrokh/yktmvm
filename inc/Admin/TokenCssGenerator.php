<?php
/**
 * FOWNIX 501 — Layer D: Dynamic CSS Design Token Injector.
 *
 * Safely prints sanitized `:root` custom property overrides from Theme Settings so administrators
 * can adjust palette tokens without editing theme files.
 *
 * @package Yktmvm\Admin
 */

declare(strict_types=1);

namespace Yktmvm\Admin;

if (! defined('ABSPATH')) {
    exit;
}

final class TokenCssGenerator
{
    public function __construct(private readonly SettingsRepository $settings)
    {
    }

    public function register(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'attachInlineTokens'], 30);
    }

    public function attachInlineTokens(): void
    {
        $colors   = (array) $this->settings->get('colors', []);
        $primary  = esc_attr((string) ($colors['primary'] ?? '#0F6CBD'));
        $navy     = esc_attr((string) ($colors['navy'] ?? '#172536'));
        $electric = esc_attr((string) ($colors['electric'] ?? '#18A6C9'));
        $surface  = esc_attr((string) ($colors['surface'] ?? '#F1F5F9'));
        $charcoal = esc_attr((string) ($colors['charcoal'] ?? '#273444'));
        $accent   = esc_attr((string) ($colors['accent'] ?? '#18A6C9'));

        $css = sprintf(
            ':root{--yktmvm-primary:%1$s;--yktmvm-navy:%2$s;--yktmvm-electric:%3$s;--yktmvm-surface-soft:%4$s;--yktmvm-charcoal:%5$s;--yktmvm-accent:%6$s;}'
            . '@supports (color:color-mix(in srgb,#000 10%%,#fff)){:root{'
            . '--yktmvm-primary-hover:color-mix(in srgb,var(--yktmvm-primary) 82%%,#071828);'
            . '--yktmvm-primary-soft:color-mix(in srgb,var(--yktmvm-primary) 9%%,#FFFFFF);'
            . '--yktmvm-primary-ring:color-mix(in srgb,var(--yktmvm-primary) 18%%,transparent);'
            . '--yktmvm-navy-elevated:color-mix(in srgb,var(--yktmvm-navy) 86%%,#FFFFFF);'
            . '}}',
            $primary,
            $navy,
            $electric,
            $surface,
            $charcoal,
            $accent
        );

        wp_add_inline_style('yktmvm-tokens', $css);
    }
}
