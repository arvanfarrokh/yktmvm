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
        $colors = (array) $this->settings->get('colors', []);
        $css    = sprintf(
            ":root{--yktmvm-primary:%s;--yktmvm-navy:%s;--yktmvm-electric:%s;--yktmvm-surface-soft:%s;--yktmvm-charcoal:%s;--yktmvm-accent:%s;}",
            esc_attr((string) ($colors['primary'] ?? '#0868B5')),
            esc_attr((string) ($colors['navy'] ?? '#071B32')),
            esc_attr((string) ($colors['electric'] ?? '#20A9F5')),
            esc_attr((string) ($colors['surface'] ?? '#F3F5F7')),
            esc_attr((string) ($colors['charcoal'] ?? '#202832')),
            esc_attr((string) ($colors['accent'] ?? '#D6A85F'))
        );

        wp_add_inline_style('yktmvm-tokens', $css);
    }
}
