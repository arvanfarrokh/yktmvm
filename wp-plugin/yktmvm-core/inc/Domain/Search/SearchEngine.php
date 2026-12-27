<?php
/**
 * FOWNIX 501 Core — Independent Automotive Persian Product Search Engine.
 *
 * Theme-independent WooCommerce product search across title, excerpt/content, SKU,
 * categories, and `pa_*` attributes with Persian/Arabic normalization and prepared SQL.
 *
 * @package YktmvmCore\Domain\Search
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Search;

use YktmvmCore\Domain\Validation\PersianNormalizer;
use YktmvmCore\Settings\CoreSettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class SearchEngine
{
    public function __construct(private readonly CoreSettingsRepository $settings)
    {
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
    public function search(array $params): array
    {
        $rawQuery  = isset($params['query']) ? sanitize_text_field((string) $params['query']) : '';
        $normQuery = PersianNormalizer::normalizeQuery($rawQuery);
        $category  = isset($params['category']) ? sanitize_title((string) $params['category']) : '';
        $sort      = isset($params['sort']) ? sanitize_key((string) $params['sort']) : 'relevance';
        $page      = max(1, (int) ($params['page'] ?? 1));
        $perPage   = max(1, min(24, (int) ($params['per_page'] ?? $this->settings->get('search.results_per_page', 12))));

        $allowedSorts = ['relevance', 'date', 'title', 'price_asc', 'price_desc'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'relevance';
        }

        if (! post_type_exists('product')) {
            return [
                'query'            => $rawQuery,
                'normalized_query' => $normQuery,
                'category'         => $category,
                'sort'             => $sort,
                'page'             => $page,
                'per_page'         => $perPage,
                'total'            => 0,
                'total_pages'      => 0,
                'items'            => [],
                'categories'       => [],
            ];
        }

        $cacheKey = 'yktmvm_srch_' . md5(wp_json_encode([$normQuery, $category, $sort, $page, $perPage]) ?: '');
        $cached   = get_transient($cacheKey);
        if (is_array($cached)) {
            $cached['query'] = $rawQuery;
            return $cached;
        }

        $matchedIds = null;
        if ($normQuery !== '') {
            $matchedIds = $this->findMatchingProductIds($normQuery);
            if (empty($matchedIds)) {
                $emptyResult = [
                    'query'            => $rawQuery,
                    'normalized_query' => $normQuery,
                    'category'         => $category,
                    'sort'             => $sort,
                    'page'             => $page,
                    'per_page'         => $perPage,
                    'total'            => 0,
                    'total_pages'      => 0,
                    'items'            => [],
                    'categories'       => $this->getAvailableCategories(),
                ];
                set_transient($cacheKey, $emptyResult, 120);
                return $emptyResult;
            }
        }

        $queryArgs = [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => $perPage,
            'paged'          => $page,
            'tax_query'      => $this->buildTaxQuery($category),
        ];

        if (is_array($matchedIds)) {
            $queryArgs['post__in'] = $matchedIds;
        }

        switch ($sort) {
            case 'date':
                $queryArgs['orderby'] = 'date';
                $queryArgs['order']   = 'DESC';
                break;
            case 'title':
                $queryArgs['orderby'] = 'title';
                $queryArgs['order']   = 'ASC';
                break;
            case 'price_asc':
                $queryArgs['meta_key'] = '_price';
                $queryArgs['orderby']  = 'meta_value_num';
                $queryArgs['order']    = 'ASC';
                break;
            case 'price_desc':
                $queryArgs['meta_key'] = '_price';
                $queryArgs['orderby']  = 'meta_value_num';
                $queryArgs['order']    = 'DESC';
                break;
            default:
                $queryArgs['orderby'] = is_array($matchedIds) ? 'post__in' : 'menu_order date';
                $queryArgs['order']   = 'DESC';
                break;
        }

        $wpQuery = new \WP_Query($queryArgs);
        $items   = [];

        foreach ($wpQuery->posts as $postObj) {
            if (! ($postObj instanceof \WP_Post)) {
                continue;
            }
            $dto = $this->formatProductDto($postObj->ID);
            if ($dto !== null) {
                $items[] = $dto;
            }
        }

        $result = [
            'query'            => $rawQuery,
            'normalized_query' => $normQuery,
            'category'         => $category,
            'sort'             => $sort,
            'page'             => $page,
            'per_page'         => $perPage,
            'total'            => (int) $wpQuery->found_posts,
            'total_pages'      => (int) $wpQuery->max_num_pages,
            'items'            => $items,
            'categories'       => $this->getAvailableCategories(),
        ];

        set_transient($cacheKey, $result, 180);
        return $result;
    }

    /**
     * @return array<int, array{slug: string, name: string, count: int}>
     */
    public function getAvailableCategories(): array
    {
        if (! taxonomy_exists('product_cat')) {
            return [];
        }

        $terms = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
            'number'     => 16,
            'exclude'    => [(int) get_option('default_product_cat', 0)],
        ]);

        if (! is_array($terms) || is_wp_error($terms)) {
            return [];
        }

        $out = [];
        foreach ($terms as $term) {
            if ($term instanceof \WP_Term) {
                $out[] = [
                    'slug'  => $term->slug,
                    'name'  => $term->name,
                    'count' => (int) $term->count,
                ];
            }
        }
        return $out;
    }

    /**
     * @return array<int, int>
     */
    private function findMatchingProductIds(string $normalizedQuery): array
    {
        global $wpdb;

        $arabicVariant = PersianNormalizer::toArabicVariant($normalizedQuery);
        $likeFa        = '%' . $wpdb->esc_like($normalizedQuery) . '%';
        $likeAr        = '%' . $wpdb->esc_like($arabicVariant) . '%';
        $prefixFa      = $wpdb->esc_like($normalizedQuery) . '%';

        $postSql = $wpdb->prepare(
            "SELECT p.ID,
                    CASE
                        WHEN p.post_title LIKE %s THEN 100
                        WHEN p.post_title LIKE %s OR p.post_title LIKE %s THEN 70
                        WHEN p.post_excerpt LIKE %s OR p.post_excerpt LIKE %s THEN 40
                        ELSE 20
                    END AS relevance_score
             FROM {$wpdb->posts} p
             WHERE p.post_type = 'product'
               AND p.post_status = 'publish'
               AND (
                    p.post_title LIKE %s OR p.post_title LIKE %s
                    OR p.post_excerpt LIKE %s OR p.post_excerpt LIKE %s
                    OR p.post_content LIKE %s OR p.post_content LIKE %s
               )
             ORDER BY relevance_score DESC, p.post_date DESC
             LIMIT 120",
            $prefixFa,
            $likeFa,
            $likeAr,
            $likeFa,
            $likeAr,
            $likeFa,
            $likeAr,
            $likeFa,
            $likeAr,
            $likeFa,
            $likeAr
        );

        $scores = [];
        $rows   = $wpdb->get_results($postSql, ARRAY_A);
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $id          = (int) $row['ID'];
                $scores[$id] = max($scores[$id] ?? 0, (int) $row['relevance_score']);
            }
        }

        $skuSql = $wpdb->prepare(
            "SELECT pm.post_id
             FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
             WHERE pm.meta_key = '_sku'
               AND p.post_type = 'product'
               AND p.post_status = 'publish'
               AND (pm.meta_value LIKE %s OR pm.meta_value LIKE %s)
             LIMIT 60",
            $likeFa,
            $likeAr
        );
        $skuIds = $wpdb->get_col($skuSql);
        if (is_array($skuIds)) {
            foreach ($skuIds as $id) {
                $pid          = (int) $id;
                $scores[$pid] = max($scores[$pid] ?? 0, 95);
            }
        }

        $taxSql = $wpdb->prepare(
            "SELECT DISTINCT tr.object_id
             FROM {$wpdb->term_relationships} tr
             INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
             INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
             INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
             WHERE p.post_type = 'product'
               AND p.post_status = 'publish'
               AND (tt.taxonomy = 'product_cat' OR tt.taxonomy = 'product_tag' OR tt.taxonomy LIKE 'pa\\_%%')
               AND (t.name LIKE %s OR t.name LIKE %s)
             LIMIT 80",
            $likeFa,
            $likeAr
        );
        $taxIds = $wpdb->get_col($taxSql);
        if (is_array($taxIds)) {
            foreach ($taxIds as $id) {
                $pid          = (int) $id;
                $scores[$pid] = max($scores[$pid] ?? 0, 60);
            }
        }

        if (empty($scores)) {
            return [];
        }

        arsort($scores, SORT_NUMERIC);
        return array_map('intval', array_keys($scores));
    }

    /**
     * @return array<int|string, mixed>
     */
    private function buildTaxQuery(string $categorySlug): array
    {
        $taxQuery = ['relation' => 'AND'];

        if (taxonomy_exists('product_visibility')) {
            $taxQuery[] = [
                'taxonomy' => 'product_visibility',
                'field'    => 'name',
                'terms'    => ['exclude-from-search'],
                'operator' => 'NOT IN',
            ];
        }

        if ($categorySlug !== '' && taxonomy_exists('product_cat')) {
            $taxQuery[] = [
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => [$categorySlug],
            ];
        }

        return $taxQuery;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatProductDto(int $productId): ?array
    {
        if (! function_exists('wc_get_product')) {
            return null;
        }
        $product = wc_get_product($productId);
        if (! ($product instanceof \WC_Product) || ! $product->is_visible()) {
            return null;
        }

        $imageId  = (int) $product->get_image_id();
        $imageUrl = $imageId > 0 ? (string) wp_get_attachment_image_url($imageId, 'woocommerce_thumbnail') : '';
        if ($imageUrl === '' && function_exists('wc_placeholder_img_src')) {
            $imageUrl = (string) wc_placeholder_img_src('woocommerce_thumbnail');
        }

        $cats     = get_the_terms($productId, 'product_cat');
        $catName  = (is_array($cats) && ! is_wp_error($cats) && $cats[0] instanceof \WP_Term) ? $cats[0]->name : '';
        $rawPrice = $product->get_price();
        $hasPrice = ($rawPrice !== '' && (float) $rawPrice > 0);
        $addUrl   = $product->is_type('simple') && $product->is_purchasable()
            ? $product->add_to_cart_url()
            : (string) $product->get_permalink();

        return [
            'id'          => $productId,
            'title'       => $product->get_name(),
            'sku'         => $product->get_sku(),
            'category'    => $catName,
            'permalink'   => (string) $product->get_permalink(),
            'image_url'   => $imageUrl,
            'has_price'   => $hasPrice,
            'price_text'  => $hasPrice ? wp_strip_all_tags(wc_price((float) $rawPrice)) : '',
            'request_url' => $addUrl,
            'is_variable' => $product->is_type('variable'),
        ];
    }
}
