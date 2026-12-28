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
    public const META_OTHER_NAME     = '_yktmvm_car_other_name';
    public const META_SALES_DESC     = '_yktmvm_car_sales_desc';
    public const META_INSTALLMENT    = '_yktmvm_car_installment';
    public const META_CATALOG_LINK   = '_yktmvm_car_catalog_link';
    public const META_PURCHASE_PLANS = '_yktmvm_car_purchase_plans';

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
     * @return array{
     *   other_name: string,
     *   sales_desc: string,
     *   installment: bool,
     *   catalog_link: string,
     *   purchase_plans: array<int, string>
     * }
     */
    public function getAll(int $productId): array
    {
        return [
            'other_name'     => $this->getOtherName($productId),
            'sales_desc'     => $this->getSalesDescription($productId),
            'installment'    => $this->hasInstallment($productId),
            'catalog_link'   => $this->getCatalogLink($productId),
            'purchase_plans' => $this->getPurchasePlans($productId),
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
     *   purchase_plans?: array<int, string>|string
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
