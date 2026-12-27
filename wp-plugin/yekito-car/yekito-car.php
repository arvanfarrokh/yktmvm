<?php
/**
 * Plugin Name:       فروش خودرو حرفه‌ای
 * Plugin URI:        https://yekito.com/yktcar
 * Description:       افزونه اختصاصی یکیتو برای سایت های فروش خودرو
 * Version:           1.2
 * Author:            محمد فرخوند
 * Text Domain:       yktcar
 */

if (!defined('ABSPATH')) exit;

// Constants
define('YKTCAR_PATH', plugin_dir_path(__FILE__));
define('YKTCAR_URL', plugin_dir_url(__FILE__));

// Includes
if (file_exists(YKTCAR_PATH . 'includes/product-meta.php')) {
    require_once YKTCAR_PATH . 'includes/product-meta.php';
}

if (file_exists(YKTCAR_PATH . 'includes/calculator.php')) {
    require_once YKTCAR_PATH . 'includes/calculator.php';
}