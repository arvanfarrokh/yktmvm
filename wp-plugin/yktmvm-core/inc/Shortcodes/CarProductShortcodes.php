<?php
/**
 * FOWNIX 501 Core — Vehicle Product Metadata Shortcodes.
 *
 * Provides canonical shortcodes for rendering vehicle product metadata:
 * - `[yktmvm_car_sales_desc]`
 * - `[yktmvm_car_other_name]`
 * - `[yktmvm_car_installment]`
 * - `[yktmvm_car_catalog_link]`
 *
 * @package YktmvmCore\Shortcodes
 */

declare(strict_types=1);

namespace YktmvmCore\Shortcodes;

use YktmvmCore\Domain\Car\CarProductMeta;

if (! defined('ABSPATH')) {
    exit;
}

final class CarProductShortcodes
{
    public const TAG_SALES_DESC   = 'yktmvm_car_sales_desc';
    public const TAG_OTHER_NAME   = 'yktmvm_car_other_name';
    public const TAG_INSTALLMENT  = 'yktmvm_car_installment';
    public const TAG_CATALOG_LINK = 'yktmvm_car_catalog_link';

    private static bool $renderingSalesDesc = false;

    public function __construct(private readonly CarProductMeta $carMeta)
    {
    }

    public function register(): void
    {
        add_shortcode(self::TAG_SALES_DESC, [$this, 'renderSalesDescription']);
        add_shortcode(self::TAG_OTHER_NAME, [$this, 'renderOtherName']);
        add_shortcode(self::TAG_INSTALLMENT, [$this, 'renderInstallmentStatus']);
        add_shortcode(self::TAG_CATALOG_LINK, [$this, 'renderCatalogLink']);
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function renderSalesDescription(array|string $atts = []): string
    {
        if (self::$renderingSalesDesc) {
            return '';
        }

        $productId = $this->resolveProductId($atts);
        if ($productId <= 0) {
            return '';
        }

        $content = $this->carMeta->getSalesDescription($productId);
        if (trim($content) === '') {
            return '';
        }

        self::$renderingSalesDesc = true;
        try {
            $rendered = wp_kses_post(wpautop(do_shortcode($content)));
        } finally {
            self::$renderingSalesDesc = false;
        }

        return '<div class="yktmvm-car-sales-desc">' . $rendered . '</div>';
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function renderOtherName(array|string $atts = []): string
    {
        $productId = $this->resolveProductId($atts);
        if ($productId <= 0) {
            return '';
        }

        $name = $this->carMeta->getOtherName($productId);
        return $name !== '' ? esc_html($name) : '';
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function renderInstallmentStatus(array|string $atts = []): string
    {
        $productId = $this->resolveProductId($atts);
        if ($productId <= 0) {
            return '';
        }

        if ($this->carMeta->hasInstallment($productId)) {
            return '<span class="yktmvm-car-installment yktmvm-car-installment--yes">'
                . esc_html__('دارای شرایط اقساطی', 'yktmvm-core')
                . '</span>';
        }

        return '<span class="yktmvm-car-installment yktmvm-car-installment--no">'
            . esc_html__('فاقد شرایط اقساطی', 'yktmvm-core')
            . '</span>';
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function renderCatalogLink(array|string $atts = []): string
    {
        $productId = $this->resolveProductId($atts);
        if ($productId <= 0) {
            return '';
        }

        $url = $this->carMeta->getCatalogLink($productId);
        if ($url === '') {
            return '';
        }

        return '<a href="' . esc_url($url) . '" class="yktmvm-car-catalog-btn" target="_blank" rel="noopener noreferrer">'
            . esc_html__('مشاهده کاتالوگ', 'yktmvm-core')
            . '</a>';
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    private function resolveProductId(array|string $atts): int
    {
        $parsed = shortcode_atts(['product_id' => 0], is_array($atts) ? $atts : []);
        $explicit = (int) $parsed['product_id'];
        if ($explicit > 0) {
            return $explicit;
        }

        $current = get_the_ID();
        return is_int($current) && $current > 0 ? $current : 0;
    }
}
