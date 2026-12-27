<?php
if (!defined('ABSPATH')) exit;

class ProductQuickBuy{

    private static $popup_rendered=false;
    private $product;
    private $data=[];
    private $show_custom_note=false;

    public function __construct($product_id=0){
        $this->product = $this->get_product($product_id);
        if($this->product instanceof WC_Product){
            $this->prepare_data();
        }
    }

    private function get_product($product_id){
        global $product;

        if($product_id>0){
            return wc_get_product($product_id);
        }

        if(isset($product) && $product instanceof WC_Product){
            return $product;
        }

        $queried_id = get_queried_object_id();

        if($queried_id && get_post_type($queried_id)==='product'){
            return wc_get_product($queried_id);
        }

        return false;
    }

    private function prepare_data(){

        if(!$this->product) return;

        if($this->product->is_type('variable')){

            $price = (float)$this->product->get_variation_price('min',true);
            $regular_price = (float)$this->product->get_variation_regular_price('min',true);

        }else{

            $regular_price = (float)$this->product->get_regular_price();
            $price = (float)$this->product->get_price();
        }

        $raw_percent = get_post_meta($this->product->get_id(),'_yktqb_down_payment_percent',true);
        $percent = $raw_percent!==''?floatval($raw_percent):0;

        $down_payment = $percent>0 ? round($price*$percent/100) : 0;

        $select_options = get_post_meta($this->product->get_id(),'_yktqb_select_options',true);

        if(!is_array($select_options) || empty($select_options)){
            $select_options=[];
        }

        $this->show_custom_note = get_post_meta($this->product->get_id(),'_yktqb_custom_note',true) ? true : false;

        $this->data=[

            'pid'=>$this->product->get_id(),
            'name'=>$this->product->get_name(),
            'regular'=>$regular_price,
            'select'=>$price,
            'price'=>$price,

            'discount'=>($regular_price>$price)
                ? round((($regular_price-$price)/$regular_price)*100)
                : 0,

            'down_payment'=>$down_payment,
            'select_options'=>$select_options
        ];
    }

    public function render_shortcode($atts){

        if(!$this->product){
            return '<div class="yktqb-error">❌ محصول معتبر نیست</div>';
        }

        $atts = shortcode_atts([

            'btn_text'=>get_option('yktqb_button_text','خرید سریع'),
            'submit_btn_text'=>get_option('yktqb_button_submit_text','رزرو ثبت‌نام'),
            'qty'=>1,
            'time_left'=>0,
            'type'=>'popup'

        ],$atts);

        $this->prepare_data();

        $output='';

        if($atts['type']==='popup'){

            $output.=$this->render_button($atts['btn_text'],$atts['qty'],$atts['time_left']);

            if(!self::$popup_rendered){

                $output.=$this->render_form(
                    false,
                    $atts['qty'],
                    $atts['time_left'],
                    $atts['submit_btn_text']
                );

                self::$popup_rendered=true;
            }

        }else{

            $output.=$this->render_form(
                true,
                $atts['qty'],
                $atts['time_left'],
                $atts['submit_btn_text']
            );
        }

        return $output;
    }

    private function render_button($btn_text,$qty,$time){

        $select_options = $this->data['select_options'];

        return sprintf(

            '<button class="yktqb-btn-main"
                data-inline="0"
                data-pid="%s"
                data-name="%s"
                data-regular="%s"
                data-select="%s"
                data-discount="%s"
                data-price="%s"
                data-down-payment="%s"
                data-qty="%s"
                data-time="%s"
                %s>%s</button>',

            esc_attr($this->data['pid']),
            esc_attr($this->data['name']),
            esc_attr($this->data['regular']),
            esc_attr($this->data['select']),
            esc_attr($this->data['discount']),
            esc_attr($this->data['price']),
            esc_attr($this->data['down_payment']),
            esc_attr($qty),
            esc_attr($time),

            !empty($select_options)
                ? 'data-select-options="'.esc_attr(implode(',',$select_options)).'"'
                : '',

            esc_html($btn_text)
        );
    }

    private function render_form($inline=false,$qty=1,$time=0,$submit_btn_text='رزرو ثبت‌نام'){

        $classes = $inline
            ? 'yktqb-inline yktqb-inline-popup'
            : 'yktqb-overlay';

        $id_attr = $inline
            ? ''
            : 'id="yktqb_overlay" style="display:none;" role="dialog" aria-modal="true"';

        ob_start();
        ?>

        <div class="<?php echo esc_attr($classes); ?>" <?php echo $id_attr; ?>

            data-pid="<?php echo esc_attr($this->data['pid']); ?>"
            data-name="<?php echo esc_attr($this->data['name']); ?>"
            data-regular="<?php echo esc_attr($this->data['regular']); ?>"
            data-select="<?php echo esc_attr($this->data['select']); ?>"
            data-discount="<?php echo esc_attr($this->data['discount']); ?>"
            data-price="<?php echo esc_attr($this->data['price']); ?>"
            data-down-payment="<?php echo esc_attr($this->data['down_payment']); ?>"

            <?php if(!empty($this->data['select_options'])): ?>

                data-select-options="<?php echo esc_attr(implode(',',$this->data['select_options'])); ?>"

            <?php endif; ?>>

            <div class="yktqb-popup">

                <?php if(!$inline): ?>

                    <button class="yktqb-close" data-yktqb-close aria-label="بستن">×</button>

                <?php endif; ?>

                <h3 class="yktqb-product-title">

                    <?php echo esc_html($this->data['name']); ?>

                </h3>

                <div class="yktqb-msg" aria-live="polite">

                    <div class="yktqb-default-msg">

                        اطلاعات خود را وارد کنید

                    </div>

                </div>

                <div class="yktqb-loader" style="display:none;">

                    <?php echo esc_html(get_option('yktqb_loading_text','در حال پردازش...')); ?>

                </div>

                <div class="yktqb-prices"></div>

                <?php echo $this->render_input('first_name','نام',$inline); ?>

                <?php echo $this->render_input('last_name','نام خانوادگی',$inline); ?>

                <?php echo $this->render_input(
                    'phone',
                    'تلفن',
                    $inline,
                    'tel',
                    '09121234567',
                    '[0-9()+\-]*'
                ); ?>

                <?php echo $this->render_input(
                    'national_code',
                    'کد ملی',
                    $inline,
                    'text',
                    '0012345678',
                    '[0-9]{10}',
                    ['maxlength'=>10,'inputmode'=>'numeric']
                ); ?>

                <?php echo $this->render_payment_select(
                    $this->data['select_options'],
                    $inline
                ); ?>

                <?php if($this->show_custom_note): ?>

                    <?php echo $this->render_input(
                        'custom_note',
                        'توضیحات',
                        $inline
                    ); ?>

                <?php endif; ?>

                <input type="hidden" name="repayment_period" value="">

                <input type="hidden" name="down_payment_percentage" value="">

                <div class="yktqb-actions">

                    <button class="yktqb-submit <?php echo $inline ? 'yktqb-inline-submit' : ''; ?>"

                        data-inline="<?php echo $inline ? 1 : 0; ?>"

                        data-qty="<?php echo esc_attr($qty); ?>"

                        data-time="<?php echo esc_attr($time); ?>">

                        <?php echo esc_html($submit_btn_text); ?>

                    </button>

                </div>

                <input type="hidden" name="yktqb_pid"
                       value="<?php echo esc_attr($this->data['pid']); ?>">

                <input type="hidden" name="yktqb_qty"
                       value="<?php echo esc_attr($qty); ?>">

                <input type="hidden" name="yktqb_time_left"
                       value="<?php echo esc_attr($time); ?>">

            </div>

        </div>

        <?php
        return ob_get_clean();
    }

    private function render_input(
        $name,
        $label,
        $inline,
        $type='text',
        $placeholder='',
        $pattern='',
        $extra=[]
    ){

        $id = "yktqb_".($inline?'inline_':'').$name;

        $atts='';

        foreach($extra as $k=>$v){
            $atts.=sprintf(
                ' %s="%s"',
                esc_attr($k),
                esc_attr($v)
            );
        }

        return sprintf(

            '<label for="%1$s">%2$s</label>
             <input type="%3$s" id="%1$s" name="%4$s"
             placeholder="%5$s" %6$s %7$s>',

            esc_attr($id),
            esc_html($label),
            esc_attr($type),
            esc_attr($name),
            esc_attr($placeholder),

            $pattern
                ? 'pattern="'.esc_attr($pattern).'"'
                : '',

            $atts
        );
    }

    private function render_payment_select($options,$inline){

        if(empty($options)){
            return '';
        }

        $id='yktqb_'.($inline?'inline_':'').'payment_option';

        $html='<label for="'.esc_attr($id).'">شرایط فروش</label>';

        $html.='<select id="'.esc_attr($id).'" name="payment_option">';

        foreach($options as $opt){

            if(trim($opt)!==''){

                $html.='<option value="'.esc_attr($opt).'">'.esc_html($opt).'</option>';
            }
        }

        $html.='</select>';

        return $html;
    }
}

add_shortcode('quick_buy_button',function($atts){

    $pid=!empty($atts['product_id'])
        ? (int)$atts['product_id']
        : 0;

    $qb = new ProductQuickBuy($pid);

    return $qb->render_shortcode($atts);
});

add_action(
    'woocommerce_admin_order_data_after_billing_address',
    'yktqb_show_custom_fields_in_admin'
);

function yktqb_show_custom_fields_in_admin($order){

    $national_code  = $order->get_meta('national_code');
    $payment_option = $order->get_meta('payment_option');

    if ($national_code || $payment_option) {

        echo '<div class="yktqb-admin-fields" style="margin-top:10px;">';

        if ($national_code) {

            echo '<p><strong>کد ملی:</strong> ' .
                 esc_html($national_code) .
                 '</p>';
        }

        if ($payment_option) {

            echo '<p><strong>شرایط خرید:</strong> ' .
                 esc_html($payment_option) .
                 '</p>';
        }

        echo '</div>';
    }
}
