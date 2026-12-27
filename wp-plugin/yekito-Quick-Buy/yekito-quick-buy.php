<?php
/**
 * Plugin Name:       پرداخت سریع یکیتو
 * Plugin URI:        https://yekito.com/
 * Description:       WooCommerce Quick Buy Button - Popup Form with AJAX
 * Version:           1.0.0
 * Author:            Yekito
 * Text Domain:       yktqb
 */

if (!defined('ABSPATH')) exit;

// Paths
define('YKTQB_QB_PATH', plugin_dir_path(__FILE__));
define('YKTQB_QB_URL', plugin_dir_url(__FILE__));

// Includes
require_once YKTQB_QB_PATH . 'includes/shortcode.php';
require_once YKTQB_QB_PATH . 'includes/ajax.php';
require_once YKTQB_QB_PATH . 'includes/settings.php';

add_action('wp_enqueue_scripts', function() {
    $ver = filemtime(YKTQB_QB_PATH . 'assets/css/fast-checkout.css'); // جلوگیری از کش
    wp_enqueue_style('yktqbw-style', YKTQB_QB_URL . 'assets/css/fast-checkout.css', [], $ver);
    wp_enqueue_style('yktqbw-admin-style', YKTQB_QB_URL . 'assets/css/admin.css', [], $ver);
    wp_enqueue_script('yktqbw-script', YKTQB_QB_URL . 'assets/js/fast-checkout.js', ['jquery'], $ver, true);

    wp_localize_script('yktqbw-script', 'YKTQBW', [
        'ajax_url' => admin_url('admin-ajax.php')
    ]);
}, 20);