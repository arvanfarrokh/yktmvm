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

if (! defined('ABSPATH')) {
    exit;
}

final class CarProductMeta
{
    public const META_OTHER_NAME        = '_yktmvm_car_other_name';
    public const META_SALES_DESC        = '_yktmvm_car_sales_desc';
    public const META_INSTALLMENT       = '_yktmvm_car_installment';
    public const META_CATALOG_LINK      = '_yktmvm_car_catalog_link';
    public const META_PURCHASE_PLANS    = '_yktmvm_car_purchase_plans';
    public const META_REGISTRATION_OPEN = '_yktmvm_car_registration_open';
    public const META_SALES_TYPE        = '_yktmvm_car_sales_type';

    public const SALES_TYPE_CASH        = 'cash';
    public const SALES_TYPE_INSTALLMENT = 'installment';
    public const SALES_TYPE_TWO_STAGE   = 'two_stage';
    public const SALES_TYPE_CORPORATE   = 'corporate';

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

    public static function isValidSalesType(string $slug): bool
    {
        $clean = sanitize_key($slug);
        if ($clean === '') {
            return false;
        }

        return array_key_exists($clean, self::getAllowedSalesTypes());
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
     * @return array{
     *   other_name: string,
     *   sales_desc: string,
     *   installment: bool,
     *   catalog_link: string,
     *   purchase_plans: array<int, string>,
     *   registration_open: bool,
     *   sales_types: array<int, string>
     * }
     */
    public function getAll(int $productId): array
    {
        return [
            'other_name'        => $this->getOtherName($productId),
            'sales_desc'        => $this->getSalesDescription($productId),
            'installment'       => $this->hasInstallment($productId),
            'catalog_link'      => $this->getCatalogLink($productId),
            'purchase_plans'    => $this->getPurchasePlans($productId),
            'registration_open' => $this->isRegistrationOpen($productId),
            'sales_types'       => $this->getSalesTypes($productId),
        ];
    }

    /**
     * Persists sanitized canonical vehicle metadata on a WooCommerce product.
     *
     * @param array{
     *   other_name?: string,
     *   sales_desc?: string,
     *   installment?: bool,
     *   catalog_link?: string,
     *   purchase_plans?: array<int, string>|string,
     *   registration_open?: bool,
     *   sales_types?: array<int, mixed>|string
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
