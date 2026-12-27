<?php
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_yktqb_create_order','yktqb_create_order_handler');
add_action('wp_ajax_nopriv_yktqb_create_order','yktqb_create_order_handler');

function yktqb_create_order_handler(){

    if($_SERVER['REQUEST_METHOD']!=='POST')
        wp_send_json_error(['message'=>'درخواست نامعتبر.']);

    /**
     * =========================
     * 🚫 قطع کامل ایمیل‌ها فقط در همین درخواست
     * =========================
     */
    add_filter('woocommerce_email_classes','__return_empty_array');
    add_filter('pre_wp_mail','__return_false',9999);

    /**
     * 🔒 ضد اسپم حرفه‌ای
     */
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    $fingerprint = md5(
        $ip .
        ($_POST['product_id'] ?? '') .
        ($_POST['phone'] ?? '') .
        ($_POST['qty'] ?? '')
    );

    $lock_key = 'yktqb_lock_'.$fingerprint;

    if(get_transient($lock_key)){
        wp_send_json_error(['message'=>'سفارش مشابه اخیراً ثبت شده است.']);
    }

    set_transient($lock_key,1,60);

    try{

        $pid=isset($_POST['product_id'])?absint($_POST['product_id']):0;
        $qty=isset($_POST['qty'])?max(1,intval($_POST['qty'])):1;
        $fname=isset($_POST['first_name'])?sanitize_text_field($_POST['first_name']):'';
        $lname=isset($_POST['last_name'])?sanitize_text_field($_POST['last_name']):'';
        $phone=isset($_POST['phone'])?preg_replace('/\s+/','',sanitize_text_field($_POST['phone'])):'';
        $national_code=isset($_POST['national_code'])?sanitize_text_field($_POST['national_code']):'';
        $payment_method=isset($_POST['payment_option'])?sanitize_text_field($_POST['payment_option']):'';
        $repayment_period=isset($_POST['repayment_period'])?intval($_POST['repayment_period']):0;
        $down_payment_percentage=isset($_POST['down_payment_percentage'])?intval($_POST['down_payment_percentage']):0;

        $field_errors=[];

        if(!$pid || get_post_type($pid)!=='product')
            wp_send_json_error(['message'=>'محصول معتبر نیست.']);

        if(mb_strlen($fname)<1)
            $field_errors['first_name']='لطفاً نام را وارد کنید.';

        if(mb_strlen($lname)<1)
            $field_errors['last_name']='لطفاً نام خانوادگی را وارد کنید.';

        if(!preg_match('/^0?9[0-9]{9}$/',$phone))
            $field_errors['phone']='شماره موبایل معتبر نیست.';

        if($national_code!=='' && !preg_match('/^[0-9]{10}$/',$national_code))
            $field_errors['national_code']='کد ملی باید ۱۰ رقم باشد.';

        if(empty($payment_method) && !empty(get_post_meta($pid,'_yktqb_select_options',true)))
            $field_errors['payment_option']='لطفاً روش خرید را انتخاب کنید.';

        if(!empty($field_errors))
            wp_send_json_error([
                'message'=>'لطفاً خطاهای فرم را اصلاح کنید.',
                'fields'=>$field_errors
            ]);

        $product=wc_get_product($pid);
        if(!$product)
            wp_send_json_error(['message'=>'محصول یافت نشد.']);

        /**
         * 🧱 ساخت سفارش
         */
        $order = wc_create_order(['status'=>'pending']);

        if(is_wp_error($order))
            wp_send_json_error(['message'=>'خطا در ایجاد سفارش.']);

       $item_id = $order->add_product($product, $qty);

		if ($item_id && !empty($payment_method)) {
			wc_add_order_item_meta($item_id, 'شرایط فروش', $payment_method);
		}

        $order->set_address([
            'first_name'=>$fname,
            'last_name'=>$lname,
            'phone'=>$phone
        ],'billing');

        $order->update_meta_data('national_code',$national_code);
        $order->update_meta_data('payment_option',$payment_method);

        if(in_array($payment_method,['installment','organizational'])){
            $order->update_meta_data('repayment_period',$repayment_period);
            $order->update_meta_data('down_payment_percentage',$down_payment_percentage);
        }

        /**
         * ⭐ تنظیم پیامک قبل از هر تریگر
         */
        if(function_exists('PWSMS')){
            $buyer_allowed_statuses = array_keys(PWSMS()->get_buyer_allowed_statuses());
            $order->update_meta_data('_buyer_sms_notify','yes'); 
            $order->update_meta_data('_buyer_sms_status',$buyer_allowed_statuses);
        }

        $order->calculate_totals();
        $order->save();

        /**
         * ⭐ هوک سفارش جدید (برای افزونه‌های پیامک)
         */
        do_action('woocommerce_new_order', $order->get_id(), $order);

        /**
         * ⭐ تغییر وضعیت → تریگر پیامک
         */
        $order->update_status('on-hold','سفارش توسط خرید سریع ایجاد شد', true);
        $order->save();

        /**
         * 💳 لینک پرداخت
         */
        $payment_url='';

        if($order->needs_payment()){
            $available_gateways=WC()->payment_gateways()->get_available_payment_gateways();
            $default_gateway=reset($available_gateways);

            if($default_gateway){
                $order->set_payment_method($default_gateway);
                $order->save();
                $payment_url=$order->get_checkout_payment_url(true);
            }
        }

        wp_send_json_success([
            'order_id'=>$order->get_id(),
            'order_number'=>$order->get_order_number(),
            'payment_url'=>$payment_url,
            'message'=>sprintf('سفارش با موفقیت ثبت شد. کد: #%s',$order->get_order_number())
        ]);

    }catch(Exception $e){
        wp_send_json_error(['message'=>'خطای سیستمی']);
    }
	
}