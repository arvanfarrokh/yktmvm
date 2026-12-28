<?php
/**
 * FOWNIX 501 Core — Vehicle Installment Calculator Domain Engine.
 *
 * Supplies validated calculator parameters from `CoreSettingsRepository` and builds
 * brand-ordered eligible vehicle DTOs using WooCommerce Product CRUD (`wc_get_product()`).
 * Completely theme-independent and free of HTML markup.
 *
 * @package YktmvmCore\Domain\Car
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Car;

use YktmvmCore\Settings\CoreSettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class InstallmentCalculatorEngine
{
    /** @var array<int, string> */
    private const DEFAULT_BRAND_ORDER = ['fownix', 'fownix-nev', 'mvm', 'xtrim'];

    /** @var array<int, int> */
    private const DEFAULT_TERMS = [60, 48, 36, 24, 12];

    /** @var array<int, int> */
    private const DEFAULT_INTERVALS = [1, 3];

    public function __construct(
        private readonly CoreSettingsRepository $settings,
        private readonly CarProductMeta $carMeta
    ) {
    }

    /**
     * @return array{
     *   min_down_payment: int,
     *   max_down_payment: int,
     *   down_payment_step: int,
     *   annual_interest_rate: float,
     *   terms: array<int, int>,
     *   intervals: array<int, int>
     * }
     */
    public function getConfig(): array
    {
        $minPercent = (int) $this->settings->get('calculator.min_down_payment', 50);
        $maxPercent = (int) $this->settings->get('calculator.max_down_payment', 80);
        $step       = (int) $this->settings->get('calculator.down_payment_step', 5);
        $annualRate = (float) $this->settings->get('calculator.annual_interest_rate', 23);

        $minPercent = max(5, min(95, $minPercent));
        $maxPercent = max($minPercent, min(95, $maxPercent));
        $step       = max(1, min(25, $step));
        $annualRate = max(0.0, min(100.0, $annualRate));

        $config = [
            'min_down_payment'     => $minPercent,
            'max_down_payment'     => $maxPercent,
            'down_payment_step'    => $step,
            'annual_interest_rate' => $annualRate,
            'terms'                => self::DEFAULT_TERMS,
            'intervals'            => self::DEFAULT_INTERVALS,
        ];

        /** @var array{min_down_payment: int, max_down_payment: int, down_payment_step: int, annual_interest_rate: float, terms: array<int, int>, intervals: array<int, int>} $filtered */
        $filtered = apply_filters('yktmvm_car_calculator_config', $config);
        return $filtered;
    }

    /**
     * Builds the ordered list of published WooCommerce vehicles eligible for installment calculation.
     *
     * A vehicle is eligible when it has a positive numeric price and either:
     * - `_yktmvm_car_installment` is `'1'`, OR
     * - `_yktmvm_car_purchase_plans` contains at least one purchase plan label.
     *
     * @return array<int, array{id: int, name: string, price: float, brand: string, purchase_plans: string}>
     */
    public function getEligibleProducts(): array
    {
        if (! class_exists('WooCommerce') || ! function_exists('wc_get_product')) {
            return [];
        }

        $query = new \WP_Query([
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => -1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
            'meta_query'             => [
                'relation' => 'OR',
                [
                    'key'     => CarProductMeta::META_INSTALLMENT,
                    'value'   => '1',
                    'compare' => '=',
                ],
                [
                    'key'     => CarProductMeta::META_PURCHASE_PLANS,
                    'compare' => 'EXISTS',
                ],
            ],
        ]);

        $productIds = is_array($query->posts) ? $query->posts : [];
        if (empty($productIds)) {
            return [];
        }

        $hasBrandTaxonomy = taxonomy_exists('product_brand');
        $products         = [];

        foreach ($productIds as $rawId) {
            $productId = (int) $rawId;
            $product   = wc_get_product($productId);

            if (! ($product instanceof \WC_Product)) {
                continue;
            }

            $price = (float) $product->get_price();
            if ($price <= 0) {
                continue;
            }

            $hasInstallment = $this->carMeta->hasInstallment($productId);
            $plans          = $this->carMeta->getPurchasePlans($productId);
            if (! $hasInstallment && empty($plans)) {
                continue;
            }

            $brandSlug = '';
            if ($hasBrandTaxonomy) {
                $brands = wp_get_post_terms($productId, 'product_brand');
                if (is_array($brands) && ! is_wp_error($brands) && isset($brands[0]) && $brands[0] instanceof \WP_Term) {
                    $brandSlug = $brands[0]->slug;
                }
            }

            $products[] = [
                'id'             => $productId,
                'name'           => $product->get_name(),
                'price'          => $price,
                'brand'          => $brandSlug,
                'purchase_plans' => implode('، ', $plans),
            ];
        }

        if (empty($products)) {
            return [];
        }

        /** @var array<int, string> $brandOrder */
        $brandOrder = apply_filters('yktmvm_car_calculator_brand_order', self::DEFAULT_BRAND_ORDER);
        if (! is_array($brandOrder)) {
            $brandOrder = self::DEFAULT_BRAND_ORDER;
        }

        usort($products, static function (array $a, array $b) use ($brandOrder): int {
            $posA = array_search($a['brand'], $brandOrder, true);
            $posB = array_search($b['brand'], $brandOrder, true);

            $rankA = $posA === false ? 999 : (int) $posA;
            $rankB = $posB === false ? 999 : (int) $posB;

            if ($rankA === $rankB) {
                return strcasecmp($a['name'], $b['name']);
            }

            return $rankA <=> $rankB;
        });

        return $products;
    }

    /**
     * Builds the calculator DTO for a single WooCommerce product.
     *
     * @return array{id: int, name: string, price: float, purchase_plans: array<int, string>}|null
     */
    public function getSingleProductData(\WC_Product $product): ?array
    {
        $price = (float) $product->get_price();
        if ($price <= 0) {
            return null;
        }

        $productId = $product->get_id();

        return [
            'id'             => $productId,
            'name'           => $product->get_name(),
            'price'          => $price,
            'purchase_plans' => $this->carMeta->getPurchasePlans($productId),
        ];
    }
}
