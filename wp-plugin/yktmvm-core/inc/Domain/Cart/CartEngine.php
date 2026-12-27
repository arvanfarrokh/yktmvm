<?php
/**
 * FOWNIX 501 Core — WooCommerce Cart Domain Engine.
 *
 * Pure business wrapper over native WooCommerce cart & session APIs (zero HTML/CSS).
 *
 * @package YktmvmCore\Domain\Cart
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Cart;

if (! defined('ABSPATH')) {
    exit;
}

final class CartEngine
{
    public function isWooCommerceReady(): bool
    {
        return class_exists('WooCommerce') && function_exists('WC');
    }

    public function ensureCartInitialized(): ?\WC_Cart
    {
        if (! $this->isWooCommerceReady()) {
            return null;
        }

        $wc = WC();
        if ($wc === null) {
            return null;
        }

        if ($wc->session === null && function_exists('wc_load_cart')) {
            wc_load_cart();
        }

        if ($wc->cart === null && function_exists('wc_load_cart')) {
            wc_load_cart();
        }

        return $wc->cart instanceof \WC_Cart ? $wc->cart : null;
    }

    public function getItemCount(): int
    {
        $cart = $this->ensureCartInitialized();
        return $cart !== null ? (int) $cart->get_cart_contents_count() : 0;
    }

    public function isEmpty(): bool
    {
        $cart = $this->ensureCartInitialized();
        return $cart === null || $cart->is_empty();
    }

    /**
     * @return array{
     *   available: bool,
     *   is_empty: bool,
     *   item_count: int,
     *   has_priced_items: bool,
     *   subtotal_formatted: string,
     *   total_formatted: string,
     *   items: array<int, array<string, mixed>>
     * }
     */
    public function getSnapshot(): array
    {
        $cart = $this->ensureCartInitialized();
        if ($cart === null) {
            return [
                'available'          => false,
                'is_empty'           => true,
                'item_count'         => 0,
                'has_priced_items'   => false,
                'subtotal_formatted' => '',
                'total_formatted'    => '',
                'items'              => [],
            ];
        }

        $cart->calculate_totals();
        $items          = [];
        $hasPricedItems = false;

        foreach ($cart->get_cart() as $cartItemKey => $cartItem) {
            $product = $cartItem['data'] ?? null;
            if (! ($product instanceof \WC_Product) || ! $product->exists()) {
                continue;
            }

            $productId   = (int) ($cartItem['product_id'] ?? $product->get_id());
            $variationId = (int) ($cartItem['variation_id'] ?? 0);
            $qty         = max(1, (int) ($cartItem['quantity'] ?? 1));
            $rawPrice    = $product->get_price();
            $hasPrice    = ($rawPrice !== '' && (float) $rawPrice > 0);
            if ($hasPrice) {
                $hasPricedItems = true;
            }

            $imageId  = (int) $product->get_image_id();
            $imageUrl = $imageId > 0 ? (string) wp_get_attachment_image_url($imageId, 'woocommerce_thumbnail') : '';
            if ($imageUrl === '' && function_exists('wc_placeholder_img_src')) {
                $imageUrl = (string) wc_placeholder_img_src('woocommerce_thumbnail');
            }

            $variationSummary = [];
            if (! empty($cartItem['variation']) && is_array($cartItem['variation'])) {
                foreach ($cartItem['variation'] as $attrKey => $attrVal) {
                    if ($attrVal === '') {
                        continue;
                    }
                    $taxName = str_replace('attribute_', '', (string) $attrKey);
                    $label   = function_exists('wc_attribute_label') ? wc_attribute_label($taxName, $product) : $taxName;
                    $valName = (string) $attrVal;
                    if (taxonomy_exists($taxName)) {
                        $term = get_term_by('slug', $valName, $taxName);
                        if ($term instanceof \WP_Term) {
                            $valName = $term->name;
                        }
                    }
                    $variationSummary[] = [
                        'label' => $label,
                        'value' => $valName,
                    ];
                }
            }

            $maxQty = $product->get_max_purchase_quantity();

            $items[] = [
                'cart_item_key' => (string) $cartItemKey,
                'product_id'    => $productId,
                'variation_id'  => $variationId,
                'title'         => $product->get_name(),
                'sku'           => $product->get_sku(),
                'permalink'     => $product->is_visible() ? (string) $product->get_permalink($cartItem) : '',
                'image_url'     => $imageUrl,
                'quantity'      => $qty,
                'sold_indiv'    => $product->is_sold_individually(),
                'max_qty'       => $maxQty > 0 ? $maxQty : 20,
                'has_price'     => $hasPrice,
                'unit_price'    => $hasPrice ? wp_strip_all_tags(wc_price((float) $rawPrice)) : '',
                'line_total'    => $hasPrice ? wp_strip_all_tags(wc_price((float) ($cartItem['line_total'] ?? ((float) $rawPrice * $qty)))) : '',
                'variations'    => $variationSummary,
            ];
        }

        return [
            'available'          => true,
            'is_empty'           => empty($items),
            'item_count'         => (int) $cart->get_cart_contents_count(),
            'has_priced_items'   => $hasPricedItems,
            'subtotal_formatted' => $hasPricedItems ? wp_strip_all_tags(wc_price((float) $cart->get_subtotal())) : '',
            'total_formatted'    => $hasPricedItems ? wp_strip_all_tags(wc_price((float) $cart->get_total('edit'))) : '',
            'items'              => $items,
        ];
    }

    /**
     * @return array{success: bool, message: string, snapshot: array<string, mixed>}
     */
    public function updateQuantity(string $cartItemKey, int $quantity): array
    {
        $cart = $this->ensureCartInitialized();
        if ($cart === null) {
            return [
                'success'  => false,
                'message'  => __('سبد درخواست ووکامرس در دسترس نیست.', 'yktmvm-core'),
                'snapshot' => $this->getSnapshot(),
            ];
        }

        $cleanKey = sanitize_text_field($cartItemKey);
        $item     = $cart->get_cart_item($cleanKey);
        if (empty($item)) {
            return [
                'success'  => false,
                'message'  => __('آیتم مورد نظر در فهرست درخواست یافت نشد.', 'yktmvm-core'),
                'snapshot' => $this->getSnapshot(),
            ];
        }

        if ($quantity <= 0) {
            $cart->remove_cart_item($cleanKey);
        } else {
            $product = $item['data'] ?? null;
            $clamped = max(1, min(99, $quantity));
            if ($product instanceof \WC_Product) {
                if ($product->is_sold_individually()) {
                    $clamped = 1;
                } elseif ($product->get_max_purchase_quantity() > 0) {
                    $clamped = min($clamped, (int) $product->get_max_purchase_quantity());
                }
            }
            $cart->set_quantity($cleanKey, $clamped, true);
        }

        $cart->calculate_totals();

        return [
            'success'  => true,
            'message'  => __('فهرست درخواست به‌روزرسانی شد.', 'yktmvm-core'),
            'snapshot' => $this->getSnapshot(),
        ];
    }

    /**
     * @return array{success: bool, message: string, snapshot: array<string, mixed>}
     */
    public function removeItem(string $cartItemKey): array
    {
        $cart = $this->ensureCartInitialized();
        if ($cart === null) {
            return [
                'success'  => false,
                'message'  => __('سبد درخواست ووکامرس در دسترس نیست.', 'yktmvm-core'),
                'snapshot' => $this->getSnapshot(),
            ];
        }

        $cleanKey = sanitize_text_field($cartItemKey);
        if (! $cart->remove_cart_item($cleanKey)) {
            return [
                'success'  => false,
                'message'  => __('حذف آیتم انجام نشد. لطفاً صفحه را تازه‌سازی کنید.', 'yktmvm-core'),
                'snapshot' => $this->getSnapshot(),
            ];
        }

        $cart->calculate_totals();

        return [
            'success'  => true,
            'message'  => __('آیتم از فهرست درخواست حذف شد.', 'yktmvm-core'),
            'snapshot' => $this->getSnapshot(),
        ];
    }

    public function clearAfterOrder(): void
    {
        $cart = $this->ensureCartInitialized();
        if ($cart !== null) {
            $cart->empty_cart(true);
        }
    }
}
