<?php
/**
 * FOWNIX 501 Theme — Graceful-Degradation Adapter to `yktmvm-core` Companion Plugin.
 *
 * Enforces clean separation between the Theme Presentation Layer (`Yktmvm\`) and the
 * Business Logic Plugin (`YktmvmCore\`). Templates and presentation components interact
 * with operational services strictly through this adapter so deactivating `yktmvm-core`
 * never causes fatal errors.
 *
 * @package Yktmvm\Integration
 */

declare(strict_types=1);

namespace Yktmvm\Integration;

use Yktmvm\Admin\SettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class CoreAdapter
{
    public function __construct(private readonly SettingsRepository $themeSettings)
    {
    }

    public function isCoreActive(): bool
    {
        return function_exists('yktmvm_core') && class_exists('\YktmvmCore\Core\Plugin');
    }

    /**
     * Read an operational setting owned by `yktmvm-core`, falling back gracefully if inactive.
     */
    public function coreSetting(string $path, mixed $default = null): mixed
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->settings()->get($path, $default);
        }

        // Graceful fallback: inspect legacy option if a site upgraded without activating yktmvm-core yet
        $raw = get_option(SettingsRepository::OPTION_KEY, []);
        if (is_array($raw)) {
            $cursor = $raw;
            $found  = true;
            foreach (explode('.', $path) as $seg) {
                if (is_array($cursor) && array_key_exists($seg, $cursor)) {
                    $cursor = $cursor[$seg];
                } else {
                    $found = false;
                    break;
                }
            }
            if ($found) {
                return $cursor;
            }
        }

        return $default;
    }

    public function getCartItemCount(): int
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->cart()->getItemCount();
        }
        if (function_exists('WC') && WC()->cart) {
            return (int) WC()->cart->get_cart_contents_count();
        }
        return 0;
    }

    /**
     * @param array<string, mixed> $params
     * @return array{
     *   query: string,
     *   normalized_query: string,
     *   category: string,
     *   sort: string,
     *   page: int,
     *   per_page: int,
     *   total: int,
     *   total_pages: int,
     *   items: array<int, array<string, mixed>>,
     *   categories: array<int, array{slug: string, name: string, count: int}>
     * }
     */
    public function searchProducts(array $params): array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->search()->search($params);
        }

        return [
            'query'            => isset($params['query']) ? sanitize_text_field((string) $params['query']) : '',
            'normalized_query' => '',
            'category'         => isset($params['category']) ? sanitize_title((string) $params['category']) : '',
            'sort'             => 'relevance',
            'page'             => 1,
            'per_page'         => 12,
            'total'            => 0,
            'total_pages'      => 0,
            'items'            => [],
            'categories'       => [],
        ];
    }

    /**
     * @return array<int, array{slug: string, name: string, count: int}>
     */
    public function getAvailableCategories(): array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->search()->getAvailableCategories();
        }
        return [];
    }

    /**
     * @return array<int, array{endpoint: string, label: string, url: string, is_active: bool}>
     */
    public function getAccountNavItems(): array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->account()->getNavigationItems();
        }
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAccountDashboardData(int $userId): array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->account()->getDashboardData($userId);
        }
        return ['authenticated' => false];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCustomerOrders(int $userId, int $limit = 20): array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->account()->getCustomerOrders($userId, $limit);
        }
        return [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCustomerOrderDetail(int $userId, int $orderId): ?array
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->account()->getCustomerOrderDetail($userId, $orderId);
        }
        return null;
    }

    public function getRequestPageUrl(): string
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->wooCommerce()->getRequestPageUrl();
        }

        $matched = get_pages([
            'meta_key'   => '_wp_page_template',
            'meta_value' => 'page-templates/template-request-checkout.php',
            'number'     => 1,
        ]);
        if (is_array($matched) && ! empty($matched) && $matched[0] instanceof \WP_Post) {
            $link = get_permalink($matched[0]->ID);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }

        if (function_exists('wc_get_checkout_url')) {
            return (string) wc_get_checkout_url();
        }
        return home_url('/request/');
    }

    public function getShopUrl(): string
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->wooCommerce()->getShopUrl();
        }
        if (function_exists('wc_get_page_permalink')) {
            $url = (string) wc_get_page_permalink('shop');
            if ($url !== '') {
                return $url;
            }
        }
        return home_url('/shop/');
    }

    public function getAccountUrl(): string
    {
        if ($this->isCoreActive()) {
            return yktmvm_core()->wooCommerce()->getAccountUrl();
        }
        if (function_exists('wc_get_page_permalink')) {
            $url = (string) wc_get_page_permalink('myaccount');
            if ($url !== '') {
                return $url;
            }
        }
        return home_url('/my-account/');
    }

    /**
     * Resolve a theme-owned marketing/corporate page URL by saved page ID or assigned page template.
     */
    public function resolveThemePageUrl(string $settingPath, string $templateFile, string $fallbackPath): string
    {
        $pageId = (int) $this->themeSettings->get($settingPath, 0);
        if ($pageId > 0 && get_post_status($pageId) === 'publish') {
            $link = get_permalink($pageId);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }

        $matched = get_pages([
            'meta_key'   => '_wp_page_template',
            'meta_value' => $templateFile,
            'number'     => 1,
        ]);
        if (is_array($matched) && ! empty($matched) && $matched[0] instanceof \WP_Post) {
            $link = get_permalink($matched[0]->ID);
            if (is_string($link) && $link !== '') {
                return $link;
            }
        }

        return home_url($fallbackPath);
    }

    public function getRequestNonceAction(): string
    {
        if (class_exists('\YktmvmCore\Domain\Request\RequestCheckoutEngine')) {
            return \YktmvmCore\Domain\Request\RequestCheckoutEngine::NONCE_ACTION;
        }
        return 'yktmvm_submit_request';
    }

    public function getActionLabel(): string
    {
        $label = trim((string) $this->coreSetting('request.action_label', 'درخواست'));
        return $label !== '' ? $label : 'درخواست';
    }

    public static function sanitizeSafeUrl(string $rawUrl): string
    {
        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            return '';
        }
        $clean  = esc_url_raw($trimmed, ['http', 'https']);
        $scheme = wp_parse_url($clean, PHP_URL_SCHEME);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return '';
        }
        return $clean;
    }
}
