<?php
/**
 * FOWNIX 501 Core — Vehicle Installment Calculator Shortcodes.
 *
 * Provides canonical shortcodes for installment payment calculators:
 * - `[yktmvm_car_calculator]` (catalog multi-vehicle calculator)
 * - `[yktmvm_car_single_calculator]` (single-vehicle calculator)
 *
 * Enqueues the vanilla JavaScript controller (`yktmvm-core-car-calculator`) strictly
 * when a calculator shortcode renders on the page.
 *
 * @package YktmvmCore\Shortcodes
 */

declare(strict_types=1);

namespace YktmvmCore\Shortcodes;

use YktmvmCore\Domain\Car\InstallmentCalculatorEngine;

if (! defined('ABSPATH')) {
    exit;
}

final class CarCalculatorShortcodes
{
    public const TAG_CATALOG_CALCULATOR = 'yktmvm_car_calculator';
    public const TAG_SINGLE_CALCULATOR  = 'yktmvm_car_single_calculator';
    public const SCRIPT_HANDLE          = 'yktmvm-core-car-calculator';

    private static int $instanceCounter = 0;

    public function __construct(private readonly InstallmentCalculatorEngine $calculatorEngine)
    {
    }

    public function register(): void
    {
        add_shortcode(self::TAG_CATALOG_CALCULATOR, [$this, 'renderCatalogCalculator']);
        add_shortcode(self::TAG_SINGLE_CALCULATOR, [$this, 'renderSingleCalculator']);
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function renderCatalogCalculator(array|string $atts = []): string
    {
        if (! class_exists('WooCommerce')) {
            return '<p>' . esc_html__('ووکامرس فعال نیست.', 'yktmvm-core') . '</p>';
        }

        $products = $this->calculatorEngine->getEligibleProducts();
        if (empty($products)) {
            return '';
        }

        $config   = $this->calculatorEngine->getConfig();
        $uid      = 'yktmvm-car-calc-' . (++self::$instanceCounter);
        $productsJson = (string) wp_json_encode($products);

        $this->enqueueCalculatorScript();

        ob_start();
        ?>
        <form
            id="<?php echo esc_attr($uid); ?>"
            class="yktmvm-car-calculator yktmvm-car-calculator--catalog"
            data-yktmvm-car-calculator="catalog"
            data-products="<?php echo esc_attr($productsJson); ?>"
            data-price="0"
            data-min-percent="<?php echo esc_attr((string) $config['min_down_payment']); ?>"
            data-max-percent="<?php echo esc_attr((string) $config['max_down_payment']); ?>"
            data-step-percent="<?php echo esc_attr((string) $config['down_payment_step']); ?>"
            data-annual-rate="<?php echo esc_attr((string) $config['annual_interest_rate']); ?>"
        >
            <div class="yktmvm-car-calculator__fields">
                <div class="yktmvm-car-calculator__group">
                    <label for="<?php echo esc_attr($uid . '-product'); ?>">
                        <?php esc_html_e('انتخاب خودرو:', 'yktmvm-core'); ?>
                    </label>
                    <select id="<?php echo esc_attr($uid . '-product'); ?>" data-yktmvm-calc-input="product"></select>
                </div>

                <div class="yktmvm-car-calculator__group">
                    <label for="<?php echo esc_attr($uid . '-down-payment'); ?>">
                        <?php esc_html_e('مقدار پیش پرداخت (%):', 'yktmvm-core'); ?>
                    </label>
                    <select id="<?php echo esc_attr($uid . '-down-payment'); ?>" data-yktmvm-calc-input="down-payment"></select>
                </div>

                <div class="yktmvm-car-calculator__group">
                    <label for="<?php echo esc_attr($uid . '-term'); ?>">
                        <?php esc_html_e('مدت پرداخت (ماه):', 'yktmvm-core'); ?>
                    </label>
                    <select id="<?php echo esc_attr($uid . '-term'); ?>" data-yktmvm-calc-input="payment-term">
                        <?php foreach ($config['terms'] as $months) : ?>
                            <option value="<?php echo esc_attr((string) $months); ?>"><?php echo esc_html((string) $months); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="yktmvm-car-calculator__group">
                    <label for="<?php echo esc_attr($uid . '-interval'); ?>">
                        <?php esc_html_e('فاصله اقساط (ماه):', 'yktmvm-core'); ?>
                    </label>
                    <select id="<?php echo esc_attr($uid . '-interval'); ?>" data-yktmvm-calc-input="installment-interval">
                        <?php foreach ($config['intervals'] as $intervalMonths) : ?>
                            <option value="<?php echo esc_attr((string) $intervalMonths); ?>">
                                <?php
                                printf(
                                    /* translators: %d: interval in months */
                                    esc_html__('%d ماه', 'yktmvm-core'),
                                    (int) $intervalMonths
                                );
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="yktmvm-car-calculator__results">
                <p><?php esc_html_e('قیمت:', 'yktmvm-core'); ?> <strong data-yktmvm-calc-out="car-price">0</strong></p>
                <p><?php esc_html_e('پیش پرداخت:', 'yktmvm-core'); ?> <strong data-yktmvm-calc-out="down-payment">0</strong></p>
                <p><?php esc_html_e('مقدار تسهیلات:', 'yktmvm-core'); ?> <strong data-yktmvm-calc-out="loan">0</strong></p>
                <p><?php esc_html_e('مبلغ هر قسط:', 'yktmvm-core'); ?> <strong data-yktmvm-calc-out="installment">0</strong></p>
                <div class="yktmvm-car-calculator__plans">
                    <span><?php esc_html_e('طرح خرید:', 'yktmvm-core'); ?></span>
                    <strong data-yktmvm-calc-out="purchase-plans">-</strong>
                </div>
            </div>
        </form>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function renderSingleCalculator(array|string $atts = []): string
    {
        if (! class_exists('WooCommerce') || ! function_exists('wc_get_product')) {
            return '';
        }

        $parsed          = shortcode_atts(['product_id' => 0], is_array($atts) ? $atts : []);
        $explicit        = (int) $parsed['product_id'];
        $resolvedProduct = null;

        if ($explicit > 0) {
            $candidate = wc_get_product($explicit);
            if ($candidate instanceof \WC_Product) {
                $resolvedProduct = $candidate;
            }
        } elseif (function_exists('is_product') && is_product()) {
            $globalProduct = $GLOBALS['product'] ?? null;
            if ($globalProduct instanceof \WC_Product) {
                $resolvedProduct = $globalProduct;
            } else {
                $currentId = get_the_ID();
                if (is_int($currentId) && $currentId > 0) {
                    $candidate = wc_get_product($currentId);
                    if ($candidate instanceof \WC_Product) {
                        $resolvedProduct = $candidate;
                    }
                }
            }
        }

        if (! ($resolvedProduct instanceof \WC_Product)) {
            return '';
        }

        $data = $this->calculatorEngine->getSingleProductData($resolvedProduct);
        if ($data === null) {
            return '';
        }

        $config = $this->calculatorEngine->getConfig();
        $uid    = 'yktmvm-car-calc-' . (++self::$instanceCounter);

        $this->enqueueCalculatorScript();

        ob_start();
        ?>
        <form
            id="<?php echo esc_attr($uid); ?>"
            class="yktmvm-car-calculator yktmvm-car-calculator--single"
            data-yktmvm-car-calculator="single"
            data-price="<?php echo esc_attr((string) $data['price']); ?>"
            data-min-percent="<?php echo esc_attr((string) $config['min_down_payment']); ?>"
            data-max-percent="<?php echo esc_attr((string) $config['max_down_payment']); ?>"
            data-step-percent="<?php echo esc_attr((string) $config['down_payment_step']); ?>"
            data-annual-rate="<?php echo esc_attr((string) $config['annual_interest_rate']); ?>"
        >
            <div class="yktmvm-car-calculator__fields">
                <div class="yktmvm-car-calculator__group yktmvm-car-calculator__group--title">
                    <p class="yktmvm-car-calculator__heading">
                        <?php esc_html_e('محاسبه اقساط', 'yktmvm-core'); ?>
                        <strong><?php echo esc_html($data['name']); ?></strong>
                    </p>
                </div>

                <div class="yktmvm-car-calculator__group">
                    <label for="<?php echo esc_attr($uid . '-down-payment'); ?>">
                        <?php esc_html_e('مقدار پیش پرداخت (%):', 'yktmvm-core'); ?>
                    </label>
                    <select id="<?php echo esc_attr($uid . '-down-payment'); ?>" data-yktmvm-calc-input="down-payment"></select>
                </div>

                <div class="yktmvm-car-calculator__group">
                    <label for="<?php echo esc_attr($uid . '-term'); ?>">
                        <?php esc_html_e('مدت پرداخت (ماه):', 'yktmvm-core'); ?>
                    </label>
                    <select id="<?php echo esc_attr($uid . '-term'); ?>" data-yktmvm-calc-input="payment-term">
                        <?php foreach ($config['terms'] as $months) : ?>
                            <option value="<?php echo esc_attr((string) $months); ?>"><?php echo esc_html((string) $months); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="yktmvm-car-calculator__group">
                    <label for="<?php echo esc_attr($uid . '-interval'); ?>">
                        <?php esc_html_e('فاصله اقساط (ماه):', 'yktmvm-core'); ?>
                    </label>
                    <select id="<?php echo esc_attr($uid . '-interval'); ?>" data-yktmvm-calc-input="installment-interval">
                        <?php foreach ($config['intervals'] as $intervalMonths) : ?>
                            <option value="<?php echo esc_attr((string) $intervalMonths); ?>">
                                <?php
                                printf(
                                    /* translators: %d: interval in months */
                                    esc_html__('%d ماه', 'yktmvm-core'),
                                    (int) $intervalMonths
                                );
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="yktmvm-car-calculator__results">
                <p>
                    <?php esc_html_e('قیمت:', 'yktmvm-core'); ?>
                    <strong data-yktmvm-calc-out="car-price"><?php echo esc_html(number_format($data['price'], 0)); ?></strong>
                    <?php esc_html_e('تومان', 'yktmvm-core'); ?>
                </p>
                <p>
                    <?php esc_html_e('پیش پرداخت:', 'yktmvm-core'); ?>
                    <strong data-yktmvm-calc-out="down-payment">0</strong>
                    <?php esc_html_e('تومان', 'yktmvm-core'); ?>
                </p>
                <p>
                    <?php esc_html_e('مقدار تسهیلات:', 'yktmvm-core'); ?>
                    <strong data-yktmvm-calc-out="loan">0</strong>
                    <?php esc_html_e('تومان', 'yktmvm-core'); ?>
                </p>
                <p>
                    <?php esc_html_e('مبلغ هر قسط:', 'yktmvm-core'); ?>
                    <strong data-yktmvm-calc-out="installment">0</strong>
                    <?php esc_html_e('تومان', 'yktmvm-core'); ?>
                </p>

                <?php if (! empty($data['purchase_plans'])) : ?>
                    <div class="yktmvm-car-calculator__plans">
                        <span><?php esc_html_e('طرح خرید:', 'yktmvm-core'); ?></span>
                        <strong><?php echo esc_html(implode('، ', $data['purchase_plans'])); ?></strong>
                    </div>
                <?php endif; ?>
            </div>
        </form>
        <?php
        return (string) ob_get_clean();
    }

    private function enqueueCalculatorScript(): void
    {
        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            YKTMVM_CORE_URI . 'assets/js/car-calculator.js',
            [],
            YKTMVM_CORE_VERSION,
            ['in_footer' => true, 'strategy' => 'defer']
        );
    }
}
