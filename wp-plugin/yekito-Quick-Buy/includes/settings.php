<?php
if (!defined('ABSPATH')) exit;

/* ==========================
   تنظیمات مدیریت
========================== */
add_action('admin_menu', function () {
    add_submenu_page(
        'woocommerce',
        'خرید سریع یکیتو',
        'خرید سریع یکیتو',
        'manage_options',
        'yktqb-select-settings',
        function () {
            ?>
            <div class="wrap">
                <h1>تنظیمات خرید سریع یکیتو</h1>
                <form method="post" action="options.php">
                    <?php
                    settings_fields('yktqb_select_settings_group'); 
                    do_settings_sections('yktqb-select-settings-page'); 
                    submit_button();
                    ?>
                </form>
            </div>
            <?php
        }
    );
});

add_action('admin_init', function () {
    // گزینه‌های انتخابی
    add_settings_section(
        'yktqb_select_options_section',
        'گزینه‌های انتخابی',
        function () { echo '<p>در هر خط یک گزینه وارد کنید. این گزینه‌ها در متاباکس محصول نمایش داده می‌شوند.</p>'; },
        'yktqb-select-settings-page'
    );
    add_settings_field(
        'yktqb_select_options',
        'گزینه‌های خرید سریع',
        function () {
            $value = get_option('yktqb_select_options','');
            echo '<textarea name="yktqb_select_options" rows="10" cols="50" class="large-text code">'.esc_textarea($value).'</textarea>';
        },
        'yktqb-select-settings-page',
        'yktqb_select_options_section'
    );

    // درصد پیش‌پرداخت
    add_settings_section(
        'yktqb_percent_settings_section',
        'تنظیمات درصد پیش‌پرداخت',
        function() { echo '<p>محدوده پیش‌پرداخت (۰ تا ۱۰۰ درصد) برای محصولات.</p>'; },
        'yktqb-select-settings-page'
    );
    add_settings_field('yktqb_min_down_payment','مینیمم درصد',function(){ $v=get_option('yktqb_min_down_payment',0); echo '<input type="number" name="yktqb_min_down_payment" value="'.esc_attr($v).'" min="0" max="100"> %'; },'yktqb-select-settings-page','yktqb_percent_settings_section');
    add_settings_field('yktqb_max_down_payment','ماکسیمم درصد',function(){ $v=get_option('yktqb_max_down_payment',100); echo '<input type="number" name="yktqb_max_down_payment" value="'.esc_attr($v).'" min="0" max="100"> %'; },'yktqb-select-settings-page','yktqb_percent_settings_section');

    // متاباکس توضیحات محصول
    add_settings_section(
        'yktqb_custom_note_section',
        'متاباکس توضیحات محصول',
        function(){ echo '<p>اگر فعال باشد، متاباکس توضیحات سفارشی مشتری نمایش داده می‌شود.</p>'; },
        'yktqb-select-settings-page'
    );
    add_settings_field(
        'yktqb_enable_custom_note_metabox',
        'فعال کردن متاباکس توضیحات محصول',
        function(){
            $v = get_option('yktqb_enable_custom_note_metabox',0);
            $c = $v?'checked':'';
            echo '<input type="checkbox" name="yktqb_enable_custom_note_metabox" value="1" '.$c.'>';
        },
        'yktqb-select-settings-page',
        'yktqb_custom_note_section'
    );

    register_setting('yktqb_select_settings_group','yktqb_select_options',['type'=>'string','sanitize_callback'=>'sanitize_textarea_field','default'=>'']);
    register_setting('yktqb_select_settings_group','yktqb_min_down_payment',['type'=>'integer','sanitize_callback'=>'absint','default'=>0]);
    register_setting('yktqb_select_settings_group','yktqb_max_down_payment',['type'=>'integer','sanitize_callback'=>'absint','default'=>100]);
    register_setting('yktqb_select_settings_group','yktqb_enable_custom_note_metabox',['type'=>'boolean','sanitize_callback'=>'absint','default'=>0]);
});

/* ==========================
   متاباکس محصول
========================== */
add_action('add_meta_boxes', function () {
    $enable_metabox = get_option('yktqb_enable_custom_note_metabox', 0);
    if (!$enable_metabox) return; 

    add_meta_box(
        'yktqb_select_options_metabox',
        'تنظیمات خرید سریع',
        function ($post) {
            $all_options = explode("\n", get_option('yktqb_select_options',''));
            $all_options = array_map('trim',$all_options);
            $all_options = array_filter($all_options);

            $selected_options = get_post_meta($post->ID,'_yktqb_select_options',true);
            if(!is_array($selected_options)) $selected_options=[];

            if(!empty($all_options)){
                echo '<p>گزینه‌های پرداخت سریع این محصول:</p>';
                foreach($all_options as $opt){
                    $checked = in_array($opt,$selected_options)?'checked':'';
                    echo '<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="yktqb_select_options[]" value="'.esc_attr($opt).'" '.$checked.'> '.esc_html($opt).'</label>';
                }
            }

            // درصد پیش‌پرداخت
            $min = get_option('yktqb_min_down_payment',0);
            $max = get_option('yktqb_max_down_payment',100);
            $product_percent = get_post_meta($post->ID,'_yktqb_down_payment_percent',true);
            $product_percent = $product_percent!==''?$product_percent:'';
            echo '<p>درصد پیش‌پرداخت محصول ('.$min.'% - '.$max.'%):</p>';
            echo '<input type="number" name="yktqb_down_payment_percent" value="'.esc_attr($product_percent).'" min="'.esc_attr($min).'" max="'.esc_attr($max).'"> %';

            // فیلد توضیحات سفارشی
            $custom_note = get_post_meta($post->ID,'_yktqb_custom_note',true);
            $checked = $custom_note?'checked':'';
            echo '<p><label><input type="checkbox" name="yktqb_custom_note" value="1" '.$checked.'> این محصول نیاز به فیلد توضیحات مشتری دارد</label></p>';
        },
        'product','side','default'
    );
});

add_action('save_post', function ($post_id){
    if(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if(!current_user_can('edit_post',$post_id)) return;

    $values = isset($_POST['yktqb_select_options'])?array_map('sanitize_text_field',$_POST['yktqb_select_options']):[];
    update_post_meta($post_id,'_yktqb_select_options',$values);

    $min = get_option('yktqb_min_down_payment',0);
    $max = get_option('yktqb_max_down_payment',100);
    if(isset($_POST['yktqb_down_payment_percent'])){
        $percent = intval($_POST['yktqb_down_payment_percent']);
        $percent = max($min,min($percent,$max));
        update_post_meta($post_id,'_yktqb_down_payment_percent',$percent);
    }

    $custom_note = isset($_POST['yktqb_custom_note'])?1:0;
    update_post_meta($post_id,'_yktqb_custom_note',$custom_note);
});
