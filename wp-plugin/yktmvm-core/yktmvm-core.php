<?php
/**
 * Plugin Name: هسته اختصاصی نمایندگی فونیکس ۵۰۱ (FOWNIX 501 Core)
 * Plugin URI: https://farrokhvand.ir
 * Description: افزونه همراه مستقل منطق تجاری فونیکس ۵۰۱ اصفهان: موتور ثبت درخواست یکپارچه ووکامرس ([yktmvm_request_checkout])، اعتبارسنجی کد ملی و نوع درخواست، موتور جستجوی تخصصی فارسی، و لایه دامنه حساب مشتریان. کاملاً مستقل از قالب فعال.
 * Version: 1.0.0
 * Author: محمد فرخوند
 * Author URI: https://farrokhvand.ir
 * Text Domain: yktmvm-core
 * Domain Path: /languages
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * WC requires at least: 8.0
 * WC tested up to: 9.6
 * License: GPL-2.0-or-later
 *
 * @package YktmvmCore
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('YKTMVM_CORE_VERSION', '1.0.0');
define('YKTMVM_CORE_PREFIX', 'yktmvm');
define('YKTMVM_CORE_FILE', __FILE__);
define('YKTMVM_CORE_DIR', plugin_dir_path(__FILE__));
define('YKTMVM_CORE_URI', plugin_dir_url(__FILE__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'YktmvmCore\\';
    if (! str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file     = YKTMVM_CORE_DIR . 'inc/' . str_replace('\\', '/', $relative) . '.php';

    if (is_readable($file)) {
        require_once $file;
    }
});

/**
 * Public facade accessor for the FOWNIX 501 companion business plugin.
 * Themes and extensions must interact with business engines exclusively via this contract.
 */
function yktmvm_core(): \YktmvmCore\Core\Plugin
{
    return \YktmvmCore\Core\Plugin::instance();
}

/**
 * Convenience dot-notation operational setting accessor.
 */
function yktmvm_core_setting(string $path, mixed $default = null): mixed
{
    return yktmvm_core()->settings()->get($path, $default);
}

register_activation_hook(__FILE__, static function (): void {
    \YktmvmCore\Settings\CoreSettingsRepository::maybeMigrateFromLegacyThemeOption();
});

add_action('plugins_loaded', static function (): void {
    yktmvm_core()->boot();
}, 15);
