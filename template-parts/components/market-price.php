<?php
/**
 * FOWNIX 501 — Isolated Single-Product Market Price Component (`template-parts/components/market-price.php`).
 *
 * Renders the informational market price (`_yktmvm_car_market_price`) strictly on Single Vehicle
 * Product Pages (`woocommerce/single-product.php`) when a valid, non-empty positive numeric value
 * exists in the Phase 02 `CoreAdapter::getProductCatalogData()` DTO.
 *
 * Domain safeguards:
 *   - Strictly informational: visually distinct from the official dealer price.
 *   - Never replaces an unavailable official dealer price.
 *   - Never modifies WooCommerce native pricing, cart totals, checkout, or installment calculator.
 *   - Outputs zero markup when empty or unset.
 *
 * Expected `$args`:
 *   - `product`      (\WC_Product|null)
 *   - `product_id`   (int)
 *   - `catalog_data` (array|null) Pre-resolved DTO from `CoreAdapter::getProductCatalogData()`
 *
 * @package Yktmvm\Presentation\Components
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$catalogData = (isset($args['catalog_data']) && is_array($args['catalog_data']))
    ? $args['catalog_data']
    : null;

if ($catalogData === null) {
    $productObj = ($args['product'] ?? null) instanceof \WC_Product ? $args['product'] : null;
    $productId  = $productObj instanceof \WC_Product
        ? $productObj->get_id()
        : (int) ($args['product_id'] ?? get_the_ID());

    if ($productId <= 0) {
        return;
    }

    $catalogData = yktmvm_core_adapter()->getProductCatalogData($productId, $productObj);
}

$hasMarketPrice = ! empty($catalogData['has_market_price']);
$rawCandidate   = $catalogData['market_price'] ?? '';
$rawMarketPrice = (is_scalar($rawCandidate) && ! is_bool($rawCandidate))
    ? trim((string) $rawCandidate)
    : '';

if (! $hasMarketPrice || $rawMarketPrice === '' || ! is_numeric($rawMarketPrice)) {
    return;
}

$numericMarketPrice = (float) $rawMarketPrice;
if (! is_finite($numericMarketPrice) || $numericMarketPrice <= 0.0) {
    return;
}

$formattedPriceHtml = function_exists('wc_price')
    ? (string) wc_price($numericMarketPrice)
    : esc_html(number_format_i18n($numericMarketPrice));
?>
<div class="yktmvm-pdp-market-price" aria-label="<?php esc_attr_e('قیمت بازار خودرو', 'yktmvm'); ?>">
    <div class="yktmvm-pdp-market-price__row">
        <span class="yktmvm-pdp-market-price__label">
            <?php esc_html_e('قیمت بازار', 'yktmvm'); ?>
        </span>
        <span class="yktmvm-pdp-market-price__value">
            <?php echo wp_kses_post($formattedPriceHtml); ?>
        </span>
    </div>
    <p class="yktmvm-pdp-market-price__note">
        <?php esc_html_e('قیمت تخمینی بازار آزاد (اطلاع‌رسانی و مجزا از قیمت رسمی نمایندگی)', 'yktmvm'); ?>
    </p>
</div>
