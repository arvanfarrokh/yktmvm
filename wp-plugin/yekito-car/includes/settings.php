<?php
if (!defined('ABSPATH')) exit;

/* ==========================
   تنظیمات مدیریت
========================== */
add_action('admin_menu', function () {
    add_submenu_page(
        'woocommerce',
        'فروش حرفه‌ای',
        'فروش حرفه‌ای',
        'manage_options',
        'yktcar-select-settings',
        function () {
            ?>
            <div class="wrap">
                <h1>تنظیمات فروش حرفه‌ای خودرو</h1>
                <form method="post" action="options.php">
                    <?php
                    settings_fields('yktcar_select_settings_group'); 
                    do_settings_sections('yktcar-select-settings-page'); 
                    submit_button();
                    ?>
                </form>
            </div>
            <?php
        }
    );
});