<?php
if (!defined('ABSPATH')) exit;

/* =====================================================
    گرفتن محدوده پیش پرداخت از تنظیمات کلی
===================================================== */
function yktcar_get_down_payment_range() {
    $min_percent = get_option('yktqb_min_down_payment', 50);
    $max_percent = get_option('yktqb_max_down_payment', 80);
    return [$min_percent, $max_percent];
}

/* =====================================================
    شورت‌کد محاسبه‌گر همه محصولات (فقط محصولات اقساطی)
===================================================== */
function yktcar_payment_calculator_shortcode() {
    if (!class_exists('WooCommerce')) return '<p>ووکامرس فعال نیست.</p>';

    list($min_percent, $max_percent) = yktcar_get_down_payment_range();

    $products = [];
    $brand_order = ['fownix', 'fownix-nev', 'mvm', 'xtrim'];

    $loop = new WP_Query([
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'meta_query'     => [
            [
                'key'     => '_yktqb_select_options',
                'compare' => 'EXISTS',
            ],
        ],
    ]);

    while ($loop->have_posts()) {
        $loop->the_post();
        $product = wc_get_product(get_the_ID());

        if ($product && $product->get_price() > 0) {
            $quick_options = get_post_meta($product->get_id(), '_yktqb_select_options', true);

            if (!empty($quick_options) && is_array($quick_options)) {
                $brands = wp_get_post_terms($product->get_id(), 'product_brand');
                $brand_slug = !empty($brands) && !is_wp_error($brands) ? $brands[0]->slug : '';

                $products[] = [
                    'id'            => $product->get_id(),
                    'name'          => $product->get_name(),
                    'price'         => (float) $product->get_price(),
                    'brand'         => $brand_slug,
                    'quick_options' => implode('، ', $quick_options),
                ];
            }
        }
    }
    wp_reset_postdata();

    if (empty($products)) return '';

    usort($products, function($a, $b) use ($brand_order) {
        $posA = array_search($a['brand'], $brand_order, true);
        $posB = array_search($b['brand'], $brand_order, true);

        $posA = ($posA === false) ? 999 : $posA;
        $posB = ($posB === false) ? 999 : $posB;

        if ($posA === $posB) {
            return strcasecmp($a['name'], $b['name']);
        }

        return $posA - $posB;
    });

    $products_json = wp_json_encode($products);

    ob_start();
    ?>
    <form id="yktcar-payment-calculator" class="yktcar-payment-form" data-products='<?php echo esc_attr($products_json); ?>' data-price="0">
        <div class="yktcar-form-fields">
            <div class="yktcar-form-group">
                <label>انتخاب خودرو:</label>
                <select id="productName"></select>
            </div>
            <div class="yktcar-form-group">
                <label>مقدار پیش پرداخت (%):</label>
                <select data-type="down-payment"></select>
            </div>
            <div class="yktcar-form-group">
                <label>مدت پرداخت (ماه):</label>
                <select data-type="payment-term">
                    <option value="60">60</option>
                    <option value="48">48</option>
                    <option value="36">36</option>
                    <option value="24">24</option>
                    <option value="12">12</option>
                </select>
            </div>
            <div class="yktcar-form-group">
                <label>فاصله اقساط (ماه):</label>
                <select data-type="installment-interval">
                    <option value="1">1 ماه</option>
                    <option value="3">3 ماه</option>
                </select>
            </div>
        </div>

        <div class="yktcar-results-box">
            <p>قیمت: <strong data-out="car-price">0</strong></p>
            <p>پیش پرداخت: <strong data-out="down-payment">0</strong></p>
            <p>مقدار تسهیلات: <strong data-out="loan">0</strong></p>
            <p>مبلغ هر قسط: <strong data-out="installment">0</strong></p>
            <div class="yktcar-quick-options-display" style="margin-top:10px; border-top:1px solid #eee; padding-top:10px;">
                <label>طرح خرید:</label>
                <strong data-out="quick-options-text">-</strong>
            </div>
        </div>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('#yktcar-payment-calculator');
        if (!form) return;

        const products = JSON.parse(form.dataset.products || '[]');
        const productSelect = form.querySelector('#productName');
        const dpEl = form.querySelector('[data-type="down-payment"]');
        const termEl = form.querySelector('[data-type="payment-term"]');
        const intervalEl = form.querySelector('[data-type="installment-interval"]');

        const outputPrice = form.querySelector('[data-out="car-price"]');
        const outputDP = form.querySelector('[data-out="down-payment"]');
        const outputLoan = form.querySelector('[data-out="loan"]');
        const outputInstallment = form.querySelector('[data-out="installment"]');
        const outputQuickOptions = form.querySelector('[data-out="quick-options-text"]');

        const minPercent = <?php echo intval($min_percent); ?>;
        const maxPercent = <?php echo intval($max_percent); ?>;

        function numberFormat(number) {
            return Number(number).toLocaleString('fa-IR', {
                maximumFractionDigits: 0,
                minimumFractionDigits: 0
            });
        }

        function populateDownPayment(min, max) {
            dpEl.innerHTML = '';
            for (let val = min; val <= max; val += 5) {
                const opt = document.createElement('option');
                opt.value = val;
                opt.textContent = val + '%';
                dpEl.appendChild(opt);
            }
        }

        function calculate() {
            const price = parseFloat(form.dataset.price || 0);
            const dpPercent = parseFloat(dpEl.value || 0);
            const months = parseInt(termEl.value || 1);
            const interval = Math.max(parseInt(intervalEl.value || 1), 1);

            if (!price || !dpPercent || !months || !interval) return;

            const dpAmount = price * dpPercent / 100;
            const loanAmount = price - dpAmount;

            const annualRate = 23;
            const r = annualRate / 12 / 100 * interval;
            const n = months / interval;

            let installment = 0;
            if (r > 0) {
                installment = loanAmount * r * Math.pow(1 + r, n) / (Math.pow(1 + r, n) - 1);
            } else {
                installment = loanAmount / n;
            }

            outputPrice.textContent = numberFormat(price);
            outputDP.textContent = numberFormat(dpAmount);
            outputLoan.textContent = numberFormat(loanAmount);
            outputInstallment.textContent = numberFormat(installment);
        }

        function selectProduct(index) {
            const prod = products[index];
            if (!prod) return;

            form.dataset.price = prod.price;

            if (outputQuickOptions) {
                outputQuickOptions.textContent = prod.quick_options || '-';
            }

            populateDownPayment(minPercent, maxPercent);
            calculate();
        }

        products.forEach((p, i) => {
            const opt = document.createElement('option');
            opt.value = i;
            opt.textContent = p.name;
            productSelect.appendChild(opt);
        });

        productSelect.addEventListener('change', function () {
            selectProduct(parseInt(this.value, 10));
        });

        [dpEl, termEl, intervalEl].forEach(el => {
            if (el) el.addEventListener('change', calculate);
        });

        if (products.length) {
            productSelect.value = '0';
            selectProduct(0);
        }
    });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('yktcar_payment_calculator', 'yktcar_payment_calculator_shortcode');

/* =====================================================
    شورت‌کد محاسبه‌گر محصول تکی
===================================================== */
function yktcar_single_product_calculator_shortcode() {
    if (!is_product() || !class_exists('WooCommerce')) return '';

    global $product;
    if (!$product || !$product->get_price()) return '';

    list($minPercent, $maxPercent) = yktcar_get_down_payment_range();

    $price = $product->get_price();
    $name = $product->get_name();
    $quick_options = get_post_meta($product->get_id(), '_yktqb_select_options', true);
    if (!is_array($quick_options)) $quick_options = [];

    ob_start();
    ?>
    <form id="yktcar-single-payment-calculator" class="yktcar-payment-form" data-price="<?php echo esc_attr($price); ?>">
        <div class="yktcar-form-fields">
            <div class="yktcar-form-group">
                <label>محاسبه اقساط <strong><?php echo esc_html($name); ?></strong></label>
            </div>
            <div class="yktcar-form-group">
                <label>مقدار پیش پرداخت (%):</label>
                <select data-type="down-payment"></select>
            </div>
            <div class="yktcar-form-group">
                <label>مدت پرداخت (ماه):</label>
                <select data-type="payment-term">
                    <option value="60">60</option>
                    <option value="48">48</option>
                    <option value="36">36</option>
                    <option value="24">24</option>
                    <option value="12">12</option>
                </select>
            </div>
            <div class="yktcar-form-group">
                <label>فاصله اقساط (ماه):</label>
                <select data-type="installment-interval">
                    <option value="1">1 ماه</option>
                    <option value="3">3 ماه</option>
                </select>
            </div>
        </div>

        <div class="yktcar-results-box">
            <p>قیمت: <strong data-out="car-price"><?php echo number_format($price); ?></strong> تومان</p>
            <p>پیش پرداخت: <strong data-out="down-payment">0</strong> تومان</p>
            <p>مقدار تسهیلات: <strong data-out="loan">0</strong> تومان</p>
            <p>مبلغ هر قسط: <strong data-out="installment">0</strong> تومان</p>

            <?php if (!empty($quick_options)): ?>
                <div class="yktcar-form-group yktcar-quick-options-display" style="margin-top:10px; border-top:1px solid #eee; padding-top:10px;">
                    <label>طرح خرید:</label>
                    <strong><?php echo esc_html(implode('، ', $quick_options)); ?></strong>
                </div>
            <?php endif; ?>
        </div>
    </form>
    <?php
    return ob_get_clean();
}
add_shortcode('yktcar_single_calculator', 'yktcar_single_product_calculator_shortcode');
