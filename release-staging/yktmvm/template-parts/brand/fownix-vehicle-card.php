<?php
/**
 * FOWNIX 501 — Dedicated FOWNIX Brand Archive Vehicle Card.
 *
 * Consumes Phase 02 normalized product DTO via `CoreAdapter::getProductCatalogData()` and
 * admin-configured specification visibility/ordering via `SettingsRepository::getConfiguredBrandArchiveSpecs()`.
 *
 * Domain & presentation contracts enforced:
 *   1. Independent vehicle availability status (`available` | `discontinued` | `unknown`),
 *      never derived from WooCommerce `_stock_status` or `_yktmvm_car_registration_open`.
 *   2. Independent official dealer price status (`valid` | `not_announced` | `not_updated`)
 *      with strict integrity safeguard (never displays invalid/zero price, never substitutes
 *      Market Price, never silently converts an integrity error into `not_announced`).
 *   3. Market Price (`_yktmvm_car_market_price`) is NEVER displayed on brand archive cards.
 *   4. Dynamic WooCommerce technical specifications rendered in configured order and cap;
 *      empty values omitted cleanly; specification block hidden when empty.
 *   5. Discontinued presentation rule: `درخواست` CTA is completely hidden when
 *      `availability_status === 'discontinued'` with no empty slot or layout gap;
 *      `مشاهده خودرو` remains visible and links cleanly to the product detail page.
 *
 * Expected `$args`:
 *   - `product`          (\WC_Product|null)
 *   - `product_id`       (int)
 *   - `catalog_data`     (array|null) Pre-resolved DTO from `CoreAdapter::getProductCatalogData()`
 *   - `configured_specs` (array|null) Pre-resolved spec rules from `SettingsRepository::getConfiguredBrandArchiveSpecs()`
 *   - `eager`            (bool) Set true ONLY for the single above-the-fold LCP image
 *   - `heading_tag`      (string) One of `h2`, `h3`, `h4` (default `h3`)
 *
 * @package Yktmvm\Presentation\Brand
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$productObj = $args['product'] ?? null;
if (! ($productObj instanceof \WC_Product)) {
    $pid = (int) ($args['product_id'] ?? get_the_ID());
    if ($pid > 0 && function_exists('wc_get_product')) {
        $productObj = wc_get_product($pid);
    }
}

if (! ($productObj instanceof \WC_Product) || ! $productObj->is_visible()) {
    return;
}

$core       = yktmvm_core_adapter();
$productId  = $productObj->get_id();
$permalink  = (string) $productObj->get_permalink();
$title      = trim($productObj->get_name());
$imageId    = (int) $productObj->get_image_id();
$isEager    = ! empty($args['eager']);
$headingTag = isset($args['heading_tag']) && in_array($args['heading_tag'], ['h2', 'h3', 'h4'], true)
    ? (string) $args['heading_tag']
    : 'h3';

$catalogData = (isset($args['catalog_data']) && is_array($args['catalog_data']))
    ? $args['catalog_data']
    : $core->getProductCatalogData($productId, $productObj);

// Secondary name (`_yktmvm_car_other_name`): display ONLY when reliable, non-empty, and distinct from title
$toLower   = static fn (string $v): string => function_exists('mb_strtolower') ? mb_strtolower($v, 'UTF-8') : strtolower($v);
$otherName = (isset($catalogData['other_name']) && is_string($catalogData['other_name']))
    ? trim($catalogData['other_name'])
    : '';
$showOtherName = ($otherName !== '' && $toLower($otherName) !== $toLower($title));
$isLatinOnly   = $showOtherName
    && (bool) preg_match('/[A-Za-z]/', $otherName)
    && ! (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $otherName);

// Independent availability status (`available` | `discontinued` | `unknown`)
$availabilityStatus = isset($catalogData['availability_status']) && is_string($catalogData['availability_status'])
    ? sanitize_key($catalogData['availability_status'])
    : 'unknown';
if (! in_array($availabilityStatus, ['available', 'discontinued', 'unknown'], true)) {
    $availabilityStatus = 'unknown';
}

$availabilityLabel = isset($catalogData['availability_label']) && is_string($catalogData['availability_label'])
    ? trim($catalogData['availability_label'])
    : '';
if ($availabilityLabel === '') {
    $availabilityLabel = match ($availabilityStatus) {
        'available'    => __('عرضه فعال', 'yktmvm'),
        'discontinued' => __('توقف تولید', 'yktmvm'),
        default        => __('وضعیت عرضه نامشخص', 'yktmvm'),
    };
}

$availabilityIcon = match ($availabilityStatus) {
    'available'    => 'check',
    'discontinued' => 'minus',
    default        => 'alert-circle',
};

$isDiscontinued = ($availabilityStatus === 'discontinued');

// Dynamic technical specifications ordered and capped by Theme Settings
$configuredSpecs = (isset($args['configured_specs']) && is_array($args['configured_specs']))
    ? $args['configured_specs']
    : yktmvm_kernel()->settings()->getConfiguredBrandArchiveSpecs();

$productSpecs = (isset($catalogData['specifications']) && is_array($catalogData['specifications']))
    ? $catalogData['specifications']
    : [];

$specByKey = [];
foreach ($productSpecs as $specItem) {
    if (! is_array($specItem) || ! isset($specItem['key']) || ! is_scalar($specItem['key'])) {
        continue;
    }
    $sKey = strtolower(trim((string) $specItem['key']));
    $sVal = (isset($specItem['display_value']) && is_scalar($specItem['display_value']))
        ? trim((string) $specItem['display_value'])
        : '';
    $sLabel = (isset($specItem['label']) && is_scalar($specItem['label']))
        ? trim((string) $specItem['label'])
        : $sKey;
    if ($sKey !== '' && $sVal !== '') {
        $specByKey[$sKey] = [
            'label' => $sLabel !== '' ? $sLabel : $sKey,
            'value' => $sVal,
        ];
    }
}

$displaySpecs = [];
foreach ($configuredSpecs as $rule) {
    if (! is_array($rule) || ! isset($rule['key']) || ! is_scalar($rule['key'])) {
        continue;
    }
    $ruleKey = strtolower(trim((string) $rule['key']));
    if ($ruleKey === '' || ! isset($specByKey[$ruleKey])) {
        continue;
    }
    $customLabel = (isset($rule['custom_label']) && is_scalar($rule['custom_label']))
        ? trim((string) $rule['custom_label'])
        : '';
    $specLabel   = $customLabel !== '' ? $customLabel : $specByKey[$ruleKey]['label'];
    $specValue   = $specByKey[$ruleKey]['value'];

    if ($specLabel !== '' && $specValue !== '') {
        $displaySpecs[] = [
            'label' => $specLabel,
            'value' => $specValue,
        ];
    }
}

// Independent official dealer price state (Market Price is strictly NEVER rendered on archive cards)
$priceStatus = isset($catalogData['price_status']) && is_string($catalogData['price_status'])
    ? sanitize_key($catalogData['price_status'])
    : 'not_updated';
if (! in_array($priceStatus, ['valid', 'not_announced', 'not_updated'], true)) {
    $priceStatus = 'not_updated';
}

$priceIsDisplayable  = ! empty($catalogData['price_is_displayable']);
$priceIntegrityError = ! empty($catalogData['price_integrity_error']);
$priceStatusLabel    = isset($catalogData['price_status_label']) && is_string($catalogData['price_status_label'])
    ? trim($catalogData['price_status_label'])
    : '';

$priceDisplayMode = 'status';
$priceDisplayHtml = '';
$priceToneClass   = 'not-updated';

if ($priceStatus === 'valid' && $priceIsDisplayable && ! $priceIntegrityError) {
    $wcPriceHtml = trim((string) $productObj->get_price_html());
    if ($wcPriceHtml !== '') {
        $priceDisplayMode = 'amount';
        $priceDisplayHtml = $wcPriceHtml;
        $priceToneClass   = 'valid';
    } else {
        // Defensive safeguard if native HTML is empty despite valid status
        $priceDisplayMode = 'status';
        $priceDisplayHtml = esc_html__('قیمت در حال بررسی و به‌روزرسانی', 'yktmvm');
        $priceToneClass   = 'integrity';
    }
} elseif ($priceStatus === 'valid') {
    // Explicit integrity fallback: never render invalid/zero price, never substitute Market Price,
    // and never silently convert into `not_announced`.
    $priceDisplayMode = 'status';
    $priceDisplayHtml = esc_html__('قیمت در حال بررسی و به‌روزرسانی', 'yktmvm');
    $priceToneClass   = 'integrity';
} elseif ($priceStatus === 'not_announced') {
    $priceDisplayMode = 'status';
    $priceDisplayHtml = esc_html($priceStatusLabel !== '' ? $priceStatusLabel : __('قیمت اعلام نشده', 'yktmvm'));
    $priceToneClass   = 'not-announced';
} else {
    $priceDisplayMode = 'status';
    $priceDisplayHtml = esc_html($priceStatusLabel !== '' ? $priceStatusLabel : __('قیمت به‌روزرسانی نشده', 'yktmvm'));
    $priceToneClass   = 'not-updated';
}

// Responsive vehicle card image with single-LCP discipline
$imageHtml = '';
if ($imageId > 0) {
    $altText = trim((string) get_post_meta($imageId, '_wp_attachment_image_alt', true));
    if ($altText === '') {
        $altText = $title;
    }

    $imgAttrs = [
        'class'    => 'yktmvm-fownix-card__img',
        'alt'      => $altText,
        'sizes'    => '(max-width: 768px) calc(100vw - 32px), (max-width: 1024px) calc(50vw - 36px), 400px',
        'loading'  => $isEager ? 'eager' : 'lazy',
        'decoding' => $isEager ? 'sync' : 'async',
    ];
    if ($isEager) {
        $imgAttrs['fetchpriority'] = 'high';
    }

    $imageHtml = (string) wp_get_attachment_image($imageId, 'yktmvm-vehicle-card', false, $imgAttrs);
}

// Request CTA target preserving WooCommerce native unified request workflow (only used when NOT discontinued)
$requestLabel = $core->getActionLabel();
$isDirectAdd  = $productObj->is_type('simple') && $productObj->is_purchasable() && $productObj->is_in_stock();
$requestUrl   = $isDirectAdd ? (string) $productObj->add_to_cart_url() : $permalink;

$requestAriaLabel = sprintf(
    /* translators: 1: action label, 2: vehicle title */
    __('%1$s — %2$s', 'yktmvm'),
    $requestLabel,
    $title
);
$viewAriaLabel = sprintf(
    /* translators: %s: vehicle title */
    __('مشاهده خودرو %s', 'yktmvm'),
    $title
);
?>
<article class="yktmvm-fownix-card yktmvm-fownix-card--<?php echo esc_attr(sanitize_html_class($availabilityStatus)); ?>">
    <a
        class="yktmvm-fownix-card__media"
        href="<?php echo esc_url($permalink); ?>"
        <?php if ($imageHtml === '') : ?>
            aria-label="<?php echo esc_attr($viewAriaLabel); ?>"
        <?php endif; ?>
    >
        <?php if ($imageHtml !== '') : ?>
            <?php echo $imageHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php else : ?>
            <div class="yktmvm-fownix-card__fallback" aria-hidden="true">
                <?php echo ComponentRenderer::icon('car', 32); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <span><?php echo esc_html($title); ?></span>
            </div>
        <?php endif; ?>
    </a>

    <div class="yktmvm-fownix-card__body">
        <div class="yktmvm-fownix-card__status-row">
            <span class="yktmvm-fownix-status yktmvm-fownix-status--<?php echo esc_attr(sanitize_html_class($availabilityStatus)); ?>">
                <span class="yktmvm-fownix-status__icon" aria-hidden="true">
                    <?php echo ComponentRenderer::icon($availabilityIcon, 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </span>
                <span><?php echo esc_html($availabilityLabel); ?></span>
            </span>
        </div>

        <header class="yktmvm-fownix-card__header">
            <<?php echo $headingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="yktmvm-fownix-card__title">
                <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
            </<?php echo $headingTag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

            <?php if ($showOtherName) : ?>
                <p
                    class="yktmvm-fownix-card__subtitle<?php echo $isLatinOnly ? ' yktmvm-ltr-inline' : ''; ?>"
                    dir="<?php echo $isLatinOnly ? 'ltr' : 'auto'; ?>"
                >
                    <?php echo esc_html($otherName); ?>
                </p>
            <?php endif; ?>
        </header>

        <?php if (! empty($displaySpecs)) : ?>
            <dl class="yktmvm-fownix-card__specs" aria-label="<?php esc_attr_e('مشخصات فنی کلیدی', 'yktmvm'); ?>">
                <?php foreach ($displaySpecs as $specRow) : ?>
                    <div class="yktmvm-fownix-card__spec-row">
                        <dt class="yktmvm-fownix-card__spec-term"><?php echo esc_html($specRow['label']); ?></dt>
                        <dd class="yktmvm-fownix-card__spec-val"><?php echo esc_html($specRow['value']); ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>

        <div class="yktmvm-fownix-card__price-box yktmvm-fownix-card__price-box--<?php echo esc_attr($priceToneClass); ?>">
            <span class="yktmvm-fownix-card__price-label">
                <?php esc_html_e('قیمت رسمی نمایندگی', 'yktmvm'); ?>
            </span>
            <p class="yktmvm-fownix-card__price-value">
                <?php
                if ($priceDisplayMode === 'amount') {
                    echo wp_kses_post($priceDisplayHtml);
                } else {
                    echo $priceDisplayHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped via esc_html() above.
                }
                ?>
            </p>
        </div>

        <div class="yktmvm-fownix-card__actions<?php echo $isDiscontinued ? ' yktmvm-fownix-card__actions--single' : ''; ?>">
            <?php if (! $isDiscontinued) : ?>
                <a
                    class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--sm yktmvm-fownix-card__cta-request"
                    href="<?php echo esc_url($requestUrl); ?>"
                    aria-label="<?php echo esc_attr($requestAriaLabel); ?>"
                >
                    <?php echo esc_html($requestLabel); ?>
                </a>
            <?php endif; ?>

            <a
                class="yktmvm-btn yktmvm-btn--ghost yktmvm-btn--sm yktmvm-fownix-card__cta-view"
                href="<?php echo esc_url($permalink); ?>"
                aria-label="<?php echo esc_attr($viewAriaLabel); ?>"
            >
                <span><?php esc_html_e('مشاهده خودرو', 'yktmvm'); ?></span>
                <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </a>
        </div>
    </div>
</article>
