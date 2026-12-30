<?php
/**
 * FOWNIX 501 Core — Vehicle Product Metadata Domain Service.
 *
 * Owns canonical product metadata keys, sanitization, and typed read/write access
 * for vehicle-specific WooCommerce product attributes (alternative name, sales description,
 * installment eligibility flag, brochure/catalog URL, and purchase plan labels).
 *
 * Strictly uses canonical `_yktmvm_car_*` product metadata keys.
 *
 * @package YktmvmCore\Domain\Car
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Car;

use YktmvmCore\Domain\Security\SecurityGuard;
use YktmvmCore\Domain\Validation\PersianNormalizer;

if (! defined('ABSPATH')) {
    exit;
}

final class CarProductMeta
{
    public const META_OTHER_NAME          = '_yktmvm_car_other_name';
    public const META_SALES_DESC          = '_yktmvm_car_sales_desc';
    public const META_INSTALLMENT         = '_yktmvm_car_installment';
    public const META_CATALOG_LINK        = '_yktmvm_car_catalog_link';
    public const META_PURCHASE_PLANS      = '_yktmvm_car_purchase_plans';
    public const META_REGISTRATION_OPEN   = '_yktmvm_car_registration_open';
    public const META_SALES_TYPE          = '_yktmvm_car_sales_type';
    public const META_AVAILABILITY_STATUS = '_yktmvm_car_availability_status';
    public const META_PRICE_STATUS        = '_yktmvm_car_price_status';
    public const META_MARKET_PRICE        = '_yktmvm_car_market_price';

    public const SALES_TYPE_CASH        = 'cash';
    public const SALES_TYPE_INSTALLMENT = 'installment';
    public const SALES_TYPE_TWO_STAGE   = 'two_stage';
    public const SALES_TYPE_CORPORATE   = 'corporate';

    public const AVAILABILITY_AVAILABLE    = 'available';
    public const AVAILABILITY_DISCONTINUED = 'discontinued';
    public const AVAILABILITY_UNKNOWN      = 'unknown';

    public const PRICE_STATUS_VALID         = 'valid';
    public const PRICE_STATUS_NOT_ANNOUNCED = 'not_announced';
    public const PRICE_STATUS_NOT_UPDATED   = 'not_updated';

    public const INTEGRITY_OK                  = '';
    public const INTEGRITY_VALID_MISSING_PRICE = 'valid_status_missing_price';
    public const INTEGRITY_VALID_INVALID_PRICE = 'valid_status_invalid_price';

    /** @var array<int, string> */
    private const ALLOWED_AVAILABILITY_VALUES = [
        self::AVAILABILITY_AVAILABLE,
        self::AVAILABILITY_DISCONTINUED,
        self::AVAILABILITY_UNKNOWN,
    ];

    /** @var array<int, string> */
    private const ALLOWED_PRICE_STATUS_VALUES = [
        self::PRICE_STATUS_VALID,
        self::PRICE_STATUS_NOT_ANNOUNCED,
        self::PRICE_STATUS_NOT_UPDATED,
    ];

    /**
     * Canonical sales-type definitions shared by admin controls, query filters, and UI layers.
     *
     * @return array<string, array{slug: string, label: string, tone: string}>
     */
    public static function getAllowedSalesTypes(): array
    {
        return [
            self::SALES_TYPE_CASH => [
                'slug'  => self::SALES_TYPE_CASH,
                'label' => __('نقدی', 'yktmvm-core'),
                'tone'  => 'green',
            ],
            self::SALES_TYPE_INSTALLMENT => [
                'slug'  => self::SALES_TYPE_INSTALLMENT,
                'label' => __('اقساطی', 'yktmvm-core'),
                'tone'  => 'blue',
            ],
            self::SALES_TYPE_TWO_STAGE => [
                'slug'  => self::SALES_TYPE_TWO_STAGE,
                'label' => __('دو مرحله‌ای', 'yktmvm-core'),
                'tone'  => 'purple',
            ],
            self::SALES_TYPE_CORPORATE => [
                'slug'  => self::SALES_TYPE_CORPORATE,
                'label' => __('شرکتی', 'yktmvm-core'),
                'tone'  => 'orange',
            ],
        ];
    }

    /**
     * Canonical vehicle offering availability statuses.
     * Represents dealership offering lifecycle only — strictly independent from WooCommerce stock status.
     *
     * @return array<string, array{slug: string, label: string}>
     */
    public static function getAllowedAvailabilityStatuses(): array
    {
        return [
            self::AVAILABILITY_AVAILABLE => [
                'slug'  => self::AVAILABILITY_AVAILABLE,
                'label' => __('عرضه فعال', 'yktmvm-core'),
            ],
            self::AVAILABILITY_DISCONTINUED => [
                'slug'  => self::AVAILABILITY_DISCONTINUED,
                'label' => __('توقف تولید', 'yktmvm-core'),
            ],
            self::AVAILABILITY_UNKNOWN => [
                'slug'  => self::AVAILABILITY_UNKNOWN,
                'label' => __('وضعیت عرضه نامشخص', 'yktmvm-core'),
            ],
        ];
    }

    /**
     * Canonical dealer price verification statuses.
     * Strictly independent from vehicle availability status and never inferred from `_price > 0`.
     *
     * @return array<string, array{slug: string, label: string}>
     */
    public static function getAllowedPriceStatuses(): array
    {
        return [
            self::PRICE_STATUS_VALID => [
                'slug'  => self::PRICE_STATUS_VALID,
                'label' => __('قیمت معتبر', 'yktmvm-core'),
            ],
            self::PRICE_STATUS_NOT_ANNOUNCED => [
                'slug'  => self::PRICE_STATUS_NOT_ANNOUNCED,
                'label' => __('قیمت اعلام نشده', 'yktmvm-core'),
            ],
            self::PRICE_STATUS_NOT_UPDATED => [
                'slug'  => self::PRICE_STATUS_NOT_UPDATED,
                'label' => __('قیمت به‌روزرسانی نشده', 'yktmvm-core'),
            ],
        ];
    }

    public static function isValidSalesType(string $slug): bool
    {
        $clean = sanitize_key($slug);
        if ($clean === '') {
            return false;
        }

        return array_key_exists($clean, self::getAllowedSalesTypes());
    }

    public static function isValidAvailabilityStatus(mixed $status): bool
    {
        if (! is_scalar($status)) {
            return false;
        }

        $clean = sanitize_key(trim((string) $status));
        return in_array($clean, self::ALLOWED_AVAILABILITY_VALUES, true);
    }

    public static function sanitizeAvailabilityStatus(mixed $raw): string
    {
        if (! is_scalar($raw)) {
            return self::AVAILABILITY_UNKNOWN;
        }

        $clean = sanitize_key(trim((string) $raw));
        return in_array($clean, self::ALLOWED_AVAILABILITY_VALUES, true)
            ? $clean
            : self::AVAILABILITY_UNKNOWN;
    }

    public static function isValidPriceStatus(mixed $status): bool
    {
        if (! is_scalar($status)) {
            return false;
        }

        $clean = sanitize_key(trim((string) $status));
        return in_array($clean, self::ALLOWED_PRICE_STATUS_VALUES, true);
    }

    public static function sanitizePriceStatus(mixed $raw): string
    {
        if (! is_scalar($raw)) {
            return self::PRICE_STATUS_NOT_UPDATED;
        }

        $clean = sanitize_key(trim((string) $raw));
        return in_array($clean, self::ALLOWED_PRICE_STATUS_VALUES, true)
            ? $clean
            : self::PRICE_STATUS_NOT_UPDATED;
    }

    /**
     * Parses and validates a non-negative Market Price input while preserving decimal precision.
     * Supports empty input (`valid = true, value = ''`) to explicitly clear the stored meta value.
     * Rejects negative values, letters, or malformed numeric strings (`valid = false`).
     *
     * @param mixed $raw
     * @return array{valid: bool, value: string}
     */
    public static function parseMarketPriceInput(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return ['valid' => true, 'value' => ''];
        }

        if (! is_scalar($raw)) {
            return ['valid' => false, 'value' => ''];
        }

        $normalized = PersianNormalizer::toAsciiDigits(trim((string) $raw));
        if ($normalized === '') {
            return ['valid' => true, 'value' => ''];
        }

        // Remove ASCII/Unicode whitespace and thousands separators; normalize Persian decimal mark.
        $normalized = str_replace([',', "\u{066C}", ' ', "\t", "\u{00A0}", "\u{200C}"], '', $normalized);
        $normalized = str_replace("\u{066B}", '.', $normalized);

        if (! preg_match('/^\d+(?:\.\d+)?$/', $normalized)) {
            return ['valid' => false, 'value' => ''];
        }

        if (str_contains($normalized, '.')) {
            [$intPart, $fracPart] = explode('.', $normalized, 2);
            $intPart              = ltrim($intPart, '0');
            if ($intPart === '') {
                $intPart = '0';
            }
            $value = $intPart . '.' . $fracPart;
        } else {
            $intPart = ltrim($normalized, '0');
            $value   = $intPart === '' ? '0' : $intPart;
        }

        return ['valid' => true, 'value' => $value];
    }

    /**
     * Filters and deduplicates raw sales-type input strictly against the canonical whitelist,
     * preserving canonical ordering. Unknown or non-scalar entries are rejected.
     *
     * @param mixed $raw
     * @return array<int, string>
     */
    public static function sanitizeSalesTypes(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = [$raw];
        }

        if (! is_array($raw)) {
            return [];
        }

        $allowed  = self::getAllowedSalesTypes();
        $selected = [];

        foreach ($raw as $entry) {
            if (! is_scalar($entry)) {
                continue;
            }
            $slug = sanitize_key((string) $entry);
            if ($slug !== '' && array_key_exists($slug, $allowed)) {
                $selected[$slug] = true;
            }
        }

        $ordered = [];
        foreach (array_keys($allowed) as $canonicalSlug) {
            if (isset($selected[$canonicalSlug])) {
                $ordered[] = $canonicalSlug;
            }
        }

        return $ordered;
    }

    public function getOtherName(int $productId): string
    {
        if ($productId <= 0) {
            return '';
        }

        $value = get_post_meta($productId, self::META_OTHER_NAME, true);
        return is_string($value) ? trim($value) : '';
    }

    public function getSalesDescription(int $productId): string
    {
        if ($productId <= 0) {
            return '';
        }

        $value = get_post_meta($productId, self::META_SALES_DESC, true);
        return is_string($value) ? $value : '';
    }

    public function hasInstallment(int $productId): bool
    {
        if ($productId <= 0) {
            return false;
        }

        return (string) get_post_meta($productId, self::META_INSTALLMENT, true) === '1';
    }

    public function getCatalogLink(int $productId): string
    {
        if ($productId <= 0) {
            return '';
        }

        $value = get_post_meta($productId, self::META_CATALOG_LINK, true);
        return is_string($value) ? SecurityGuard::sanitizeSafeUrl($value) : '';
    }

    /**
     * @return array<int, string>
     */
    public function getPurchasePlans(int $productId): array
    {
        if ($productId <= 0) {
            return [];
        }

        $raw = get_post_meta($productId, self::META_PURCHASE_PLANS, true);
        if (! is_array($raw)) {
            return [];
        }

        $plans = [];
        foreach ($raw as $item) {
            if (! is_scalar($item)) {
                continue;
            }
            $clean = trim(sanitize_text_field((string) $item));
            if ($clean !== '') {
                $plans[] = $clean;
            }
        }

        return array_values(array_unique($plans));
    }

    /**
     * Whether this vehicle is explicitly marked eligible for the Featured Registration section.
     * Defaults strictly to disabled (`false`) when unset or `'0'`.
     */
    public function isRegistrationOpen(int $productId): bool
    {
        if ($productId <= 0) {
            return false;
        }

        return (string) get_post_meta($productId, self::META_REGISTRATION_OPEN, true) === '1';
    }

    /**
     * Returns explicitly assigned canonical sales-type slugs for a product.
     * Never infers or migrates values from `_yktmvm_car_installment` or `_yktmvm_car_purchase_plans`.
     *
     * @return array<int, string>
     */
    public function getSalesTypes(int $productId): array
    {
        if ($productId <= 0) {
            return [];
        }

        $raw = get_post_meta($productId, self::META_SALES_TYPE, false);
        if (! is_array($raw) || empty($raw)) {
            return [];
        }

        return self::sanitizeSalesTypes($raw);
    }

    /**
     * Returns structured metadata (`slug`, `label`, `tone`) for each explicitly assigned sales type.
     *
     * @return array<int, array{slug: string, label: string, tone: string}>
     */
    public function getSalesTypeDetails(int $productId): array
    {
        $slugs = $this->getSalesTypes($productId);
        if (empty($slugs)) {
            return [];
        }

        $allowed = self::getAllowedSalesTypes();
        $details = [];

        foreach ($slugs as $slug) {
            if (isset($allowed[$slug])) {
                $details[] = $allowed[$slug];
            }
        }

        return $details;
    }

    /**
     * Returns vehicle offering availability status (`available` | `discontinued` | `unknown`).
     * Missing, unset, malformed, or unsupported values resolve safely to `unknown`.
     * Never inferred from WooCommerce stock status, registration status, price, or purchasability.
     */
    public function getAvailabilityStatus(int $productId): string
    {
        if ($productId <= 0) {
            return self::AVAILABILITY_UNKNOWN;
        }

        $raw = get_post_meta($productId, self::META_AVAILABILITY_STATUS, true);
        return self::sanitizeAvailabilityStatus($raw);
    }

    /**
     * @return array{slug: string, label: string}
     */
    public function getAvailabilityStatusDetail(int $productId): array
    {
        $slug    = $this->getAvailabilityStatus($productId);
        $allowed = self::getAllowedAvailabilityStatuses();
        return $allowed[$slug] ?? $allowed[self::AVAILABILITY_UNKNOWN];
    }

    /**
     * Returns independent dealer price verification status (`valid` | `not_announced` | `not_updated`).
     * Missing, unset, malformed, or unsupported values resolve safely to `not_updated`.
     * Never inferred as `valid` from a positive WooCommerce `_price`.
     */
    public function getPriceStatus(int $productId): string
    {
        if ($productId <= 0) {
            return self::PRICE_STATUS_NOT_UPDATED;
        }

        $raw = get_post_meta($productId, self::META_PRICE_STATUS, true);
        return self::sanitizePriceStatus($raw);
    }

    /**
     * @return array{slug: string, label: string}
     */
    public function getPriceStatusDetail(int $productId): array
    {
        $slug    = $this->getPriceStatus($productId);
        $allowed = self::getAllowedPriceStatuses();
        return $allowed[$slug] ?? $allowed[self::PRICE_STATUS_NOT_UPDATED];
    }

    /**
     * Returns normalized non-negative Market Price numeric string, or `''` if unset/empty/malformed.
     * Strictly independent from native WooCommerce `_price`, `_regular_price`, and `_sale_price`.
     */
    public function getMarketPrice(int $productId): string
    {
        if ($productId <= 0) {
            return '';
        }

        $raw    = get_post_meta($productId, self::META_MARKET_PRICE, true);
        $parsed = self::parseMarketPriceInput($raw);

        return $parsed['valid'] ? $parsed['value'] : '';
    }

    /**
     * Evaluates the consistency between explicit `_yktmvm_car_price_status` and native WooCommerce
     * price without mutating or silently converting the editor's stored status.
     *
     * Rules:
     * - Never infers `valid` from a positive native `_price`.
     * - `is_displayable` is `true` strictly when status is `valid` AND native WC price is numeric > 0.
     * - `has_integrity_error` is `true` when status is `valid` but native WC price is missing, zero, or invalid.
     *
     * @return array{
     *   status: string,
     *   status_label: string,
     *   native_price: ?string,
     *   has_valid_native_price: bool,
     *   is_displayable: bool,
     *   has_integrity_error: bool,
     *   integrity_error_code: string,
     *   integrity_error_message: string
     * }
     */
    public function evaluateNativePriceIntegrity(int $productId, ?\WC_Product $product = null): array
    {
        $detail = $this->getPriceStatusDetail($productId);
        $status = $detail['slug'];

        if ($product === null && $productId > 0 && function_exists('wc_get_product')) {
            $resolved = wc_get_product($productId);
            if ($resolved instanceof \WC_Product) {
                $product = $resolved;
            }
        }

        $rawNativePrice = ($product instanceof \WC_Product) ? $product->get_price() : '';
        $trimmedNative  = is_scalar($rawNativePrice) ? trim((string) $rawNativePrice) : '';

        $hasValidNativePrice = (
            $trimmedNative !== ''
            && is_numeric($trimmedNative)
            && is_finite((float) $trimmedNative)
            && (float) $trimmedNative > 0.0
        );

        $nativePriceValue = $hasValidNativePrice ? $trimmedNative : null;

        $hasIntegrityError     = false;
        $integrityErrorCode    = self::INTEGRITY_OK;
        $integrityErrorMessage = '';

        if ($status === self::PRICE_STATUS_VALID && ! $hasValidNativePrice) {
            $hasIntegrityError = true;
            if ($trimmedNative === '') {
                $integrityErrorCode    = self::INTEGRITY_VALID_MISSING_PRICE;
                $integrityErrorMessage = __(
                    'خطای یکپارچگی داده: وضعیت «قیمت معتبر» انتخاب شده اما قیمت عادی/اصلی ووکامرس وارد نشده است. تا زمان ثبت قیمت معتبر، مبلغی به‌عنوان قیمت معتبر نمایش داده نخواهد شد.',
                    'yktmvm-core'
                );
            } else {
                $integrityErrorCode    = self::INTEGRITY_VALID_INVALID_PRICE;
                $integrityErrorMessage = __(
                    'خطای یکپارچگی داده: وضعیت «قیمت معتبر» انتخاب شده اما قیمت ثبت‌شده در ووکامرس صفر یا نامعتبر است. تا زمان اصلاح قیمت، مبلغی به‌عنوان قیمت معتبر نمایش داده نخواهد شد.',
                    'yktmvm-core'
                );
            }
        }

        return [
            'status'                  => $status,
            'status_label'            => $detail['label'],
            'native_price'            => $nativePriceValue,
            'has_valid_native_price'  => $hasValidNativePrice,
            'is_displayable'          => ($status === self::PRICE_STATUS_VALID && $hasValidNativePrice),
            'has_integrity_error'     => $hasIntegrityError,
            'integrity_error_code'    => $integrityErrorCode,
            'integrity_error_message' => $integrityErrorMessage,
        ];
    }

    /**
     * @return array{
     *   other_name: string,
     *   sales_desc: string,
     *   installment: bool,
     *   catalog_link: string,
     *   purchase_plans: array<int, string>,
     *   registration_open: bool,
     *   sales_types: array<int, string>,
     *   availability_status: string,
     *   price_status: string,
     *   market_price: string
     * }
     */
    public function getAll(int $productId): array
    {
        return [
            'other_name'          => $this->getOtherName($productId),
            'sales_desc'          => $this->getSalesDescription($productId),
            'installment'         => $this->hasInstallment($productId),
            'catalog_link'        => $this->getCatalogLink($productId),
            'purchase_plans'      => $this->getPurchasePlans($productId),
            'registration_open'   => $this->isRegistrationOpen($productId),
            'sales_types'         => $this->getSalesTypes($productId),
            'availability_status' => $this->getAvailabilityStatus($productId),
            'price_status'        => $this->getPriceStatus($productId),
            'market_price'        => $this->getMarketPrice($productId),
        ];
    }

    /**
     * Persists sanitized canonical vehicle metadata on a WooCommerce product.
     *
     * Invalid enum values for `availability_status` / `price_status` and malformed numeric values
     * for `market_price` are strictly rejected rather than written to the database.
     *
     * @param array{
     *   other_name?: string,
     *   sales_desc?: string,
     *   installment?: bool,
     *   catalog_link?: string,
     *   purchase_plans?: array<int, string>|string,
     *   registration_open?: bool,
     *   sales_types?: array<int, mixed>|string,
     *   availability_status?: string,
     *   price_status?: string,
     *   market_price?: string|int|float
     * } $data
     */
    public function save(int $productId, array $data): void
    {
        if ($productId <= 0) {
            return;
        }

        if (array_key_exists('other_name', $data)) {
            $otherName = trim(sanitize_text_field((string) $data['other_name']));
            if ($otherName !== '') {
                update_post_meta($productId, self::META_OTHER_NAME, $otherName);
            } else {
                delete_post_meta($productId, self::META_OTHER_NAME);
            }
        }

        if (array_key_exists('sales_desc', $data)) {
            $salesDesc = wp_kses_post((string) $data['sales_desc']);
            if (trim($salesDesc) !== '') {
                update_post_meta($productId, self::META_SALES_DESC, $salesDesc);
            } else {
                delete_post_meta($productId, self::META_SALES_DESC);
            }
        }

        if (array_key_exists('installment', $data)) {
            update_post_meta($productId, self::META_INSTALLMENT, ! empty($data['installment']) ? '1' : '0');
        }

        if (array_key_exists('catalog_link', $data)) {
            $catalogUrl = SecurityGuard::sanitizeSafeUrl((string) $data['catalog_link']);
            if ($catalogUrl !== '') {
                update_post_meta($productId, self::META_CATALOG_LINK, $catalogUrl);
            } else {
                delete_post_meta($productId, self::META_CATALOG_LINK);
            }
        }

        if (array_key_exists('purchase_plans', $data)) {
            $plans = self::parsePurchasePlansInput($data['purchase_plans']);
            if (! empty($plans)) {
                update_post_meta($productId, self::META_PURCHASE_PLANS, $plans);
            } else {
                delete_post_meta($productId, self::META_PURCHASE_PLANS);
            }
        }

        if (array_key_exists('registration_open', $data)) {
            update_post_meta(
                $productId,
                self::META_REGISTRATION_OPEN,
                ! empty($data['registration_open']) ? '1' : '0'
            );
        }

        if (array_key_exists('sales_types', $data)) {
            $salesTypes = self::sanitizeSalesTypes($data['sales_types']);
            delete_post_meta($productId, self::META_SALES_TYPE);
            foreach ($salesTypes as $slug) {
                add_post_meta($productId, self::META_SALES_TYPE, $slug, false);
            }
        }

        if (array_key_exists('availability_status', $data) && self::isValidAvailabilityStatus($data['availability_status'])) {
            update_post_meta(
                $productId,
                self::META_AVAILABILITY_STATUS,
                self::sanitizeAvailabilityStatus($data['availability_status'])
            );
        }

        if (array_key_exists('price_status', $data) && self::isValidPriceStatus($data['price_status'])) {
            update_post_meta(
                $productId,
                self::META_PRICE_STATUS,
                self::sanitizePriceStatus($data['price_status'])
            );
        }

        if (array_key_exists('market_price', $data)) {
            $parsedMarket = self::parseMarketPriceInput($data['market_price']);
            if ($parsedMarket['valid']) {
                if ($parsedMarket['value'] !== '') {
                    update_post_meta($productId, self::META_MARKET_PRICE, $parsedMarket['value']);
                } else {
                    delete_post_meta($productId, self::META_MARKET_PRICE);
                }
            }
        }

        do_action('yktmvm_car_product_meta_saved', $productId, $this->getAll($productId));
    }

    /**
     * Parses a newline-delimited string or string array of purchase plan labels.
     *
     * @param array<int, mixed>|string $raw
     * @return array<int, string>
     */
    public static function parsePurchasePlansInput(array|string $raw): array
    {
        $items = is_array($raw)
            ? $raw
            : (preg_split('/\r\n|\r|\n/', $raw) ?: []);

        $plans = [];
        foreach ($items as $entry) {
            if (! is_scalar($entry)) {
                continue;
            }
            $clean = trim(sanitize_text_field((string) $entry));
            if ($clean !== '') {
                $plans[] = $clean;
            }
        }

        return array_values(array_unique($plans));
    }
}
