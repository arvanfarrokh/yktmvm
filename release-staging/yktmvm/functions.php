<?php
/**
 * FOWNIX 501 (yktmvm) — Independent Modular Theme Bootstrap (Presentation Layer).
 *
 * Minimal entry point: defines constants, registers the strict PSR-4 autoloader
 * for the `Yktmvm\` namespace, and boots the presentation ThemeKernel.
 * All theme-independent business logic resides in the `yktmvm-core` companion plugin.
 *
 * @package Yktmvm
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('YKTMVM_VERSION', '1.0.0');
define('YKTMVM_PREFIX', 'yktmvm');
define('YKTMVM_DIR', get_template_directory());
define('YKTMVM_URI', get_template_directory_uri());

spl_autoload_register(static function (string $class): void {
    $prefix = 'Yktmvm\\';
    if (! str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file     = YKTMVM_DIR . '/inc/' . str_replace('\\', '/', $relative) . '.php';

    if (is_readable($file)) {
        require_once $file;
    }
});

/**
 * Access the singleton presentation ThemeKernel cleanly from templates.
 */
function yktmvm_kernel(): \Yktmvm\Core\ThemeKernel
{
    return \Yktmvm\Core\ThemeKernel::instance();
}

/**
 * Convenience dot-notation visual theme setting accessor.
 */
function yktmvm_setting(string $path, mixed $default = null): mixed
{
    return yktmvm_kernel()->settings()->get($path, $default);
}

/**
 * Access the graceful-degradation CoreAdapter connecting theme templates to `yktmvm-core`.
 */
function yktmvm_core_adapter(): \Yktmvm\Integration\CoreAdapter
{
    return yktmvm_kernel()->core();
}

/**
 * Render a reusable presentation component via Layer C ComponentRenderer.
 *
 * @param array<string, mixed> $props
 */
function yktmvm_component(string $name, array $props = []): void
{
    \Yktmvm\Presentation\Components\ComponentRenderer::render($name, $props);
}

/**
 * Render a reusable responsive image slider instance via the theme Slider Engine.
 *
 * @param array<string, mixed> $options
 */
function yktmvm_render_slider(string $sliderId = \Yktmvm\Presentation\Slider\SliderRepository::HOMEPAGE_ID, array $options = []): void
{
    yktmvm_kernel()->sliderRenderer()->render($sliderId, $options);
}

yktmvm_kernel()->boot();
