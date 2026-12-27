<?php
if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| Register Meta Box
|--------------------------------------------------------------------------
*/

add_action('add_meta_boxes', function () {
    add_meta_box(
        'yekito_product_extra_fields',
        'اطلاعات تکمیلی محصول',
        'yekito_product_extra_fields_callback',
        'product',
        'normal',
        'high'
    );
});

/*
|--------------------------------------------------------------------------
| Meta Box HTML
|--------------------------------------------------------------------------
*/

function yekito_product_extra_fields_callback($post)
{
    wp_nonce_field('yekito_product_meta_nonce', 'yekito_product_meta_nonce_field');

    $sales_desc   = get_post_meta($post->ID, '_yekito_sales_desc', true);
    $other_name   = get_post_meta($post->ID, '_yekito_other_name', true);
    $installment  = get_post_meta($post->ID, '_yekito_installment', true);
    $catalog_link = get_post_meta($post->ID, '_yekito_catalog_link', true);

    echo '<p><strong>نام دیگر محصول</strong></p>';
    echo '<input type="text" style="width:100%" name="yekito_other_name" value="'.esc_attr($other_name).'"/>';

    echo '<hr>';

    echo '<p><strong>توضیحات فروش</strong></p>';
    wp_editor(
        $sales_desc,
        'yekito_sales_desc',
        [
            'textarea_name' => 'yekito_sales_desc',
            'textarea_rows' => 6,
            'media_buttons' => true
        ]
    );

    echo '<hr>';

    echo '<p>';
    echo '<label>';
    echo '<input type="checkbox" name="yekito_installment" value="1" '.checked($installment, '1', false).' />';
    echo 'محاسبه اقساط دارد';
    echo '</label>';
    echo '</p>';

    echo '<hr>';

    echo '<p><strong>لینک کاتالوگ</strong></p>';
    echo '<input type="url" style="width:100%" name="yekito_catalog_link" value="'.esc_url($catalog_link).'" placeholder="https://example.com/catalog.pdf"/>';
}


/*
|--------------------------------------------------------------------------
| Save Meta
|--------------------------------------------------------------------------
*/

add_action('save_post', function ($post_id) {

    if (!isset($_POST['yekito_product_meta_nonce_field']) ||
        !wp_verify_nonce($_POST['yekito_product_meta_nonce_field'], 'yekito_product_meta_nonce')
    ) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (get_post_type($post_id) !== 'product') {
        return;
    }

    // Sales Description
    if (isset($_POST['yekito_sales_desc'])) {
        update_post_meta(
            $post_id,
            '_yekito_sales_desc',
            wp_kses_post($_POST['yekito_sales_desc'])
        );
    }

    // Other Name
    if (isset($_POST['yekito_other_name'])) {
        update_post_meta(
            $post_id,
            '_yekito_other_name',
            sanitize_text_field($_POST['yekito_other_name'])
        );
    }

    // Installment
    update_post_meta(
        $post_id,
        '_yekito_installment',
        isset($_POST['yekito_installment']) ? '1' : '0'
    );

    // Catalog Link
    if (isset($_POST['yekito_catalog_link'])) {
        update_post_meta(
            $post_id,
            '_yekito_catalog_link',
            esc_url_raw($_POST['yekito_catalog_link'])
        );
    }

});

/*
|--------------------------------------------------------------------------
| Shortcodes (اصلاح شده برای نمایش دقیق محتوا)
|--------------------------------------------------------------------------
*/
add_shortcode('yekito_sales_desc', function () {
    $content = get_post_meta(get_the_ID(), '_yekito_sales_desc', true);
    if (!$content) return '';
    return '<div class="yekito-custom-sales-desc">' . wpautop(do_shortcode($content)) . '</div>';
});

// نام دیگر محصول
add_shortcode('yekito_other_name', function () {
    $name = get_post_meta(get_the_ID(), '_yekito_other_name', true);
    return $name ? esc_html($name) : ''; // اگر خالی بود چیزی برنگرداند
});

// وضعیت اقساط
add_shortcode('yekito_installment', function () {
    $val = get_post_meta(get_the_ID(), '_yekito_installment', true);

    if ($val === '1') {
        return '<span class="yekito-installment yes">دارای شرایط اقساطی</span>';
    }
    // اگر نمی‌خواهید عبارت "فاقد شرایط" در همه جا چاپ شود، خط زیر را به return ''; تغییر دهید
    return '<span class="yekito-installment no">فاقد شرایط اقساطی</span>';
});

// لینک کاتالوگ
add_shortcode('yekito_catalog_link', function () {
    $url = get_post_meta(get_the_ID(), '_yekito_catalog_link', true);
    if (!$url) return '';

    // اگر می‌خواهید فقط خودِ لینک یا کلمه "دانلود کاتالوگ" باشد، متن داخل تگ a را عوض کنید
    return '<a href="'.esc_url($url).'" class="yekito-catalog-btn" target="_blank" rel="noopener">مشاهده کاتالوگ</a>';
});