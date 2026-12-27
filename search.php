<?php
/**
 * FOWNIX 501 — Dedicated Automotive Search Results Page (`search.php`).
 *
 * Strictly delegates product querying, Persian/Arabic normalization, category filtering,
 * sorting, and pagination to Layer A `SearchEngine::search()`.
 *
 * @package Yktmvm
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$rawQuery = get_search_query(false);
$category = isset($_GET['yktmvm_cat']) ? sanitize_title(wp_unslash((string) $_GET['yktmvm_cat'])) : '';
$sort     = isset($_GET['yktmvm_sort']) ? sanitize_key(wp_unslash((string) $_GET['yktmvm_sort'])) : 'relevance';
$paged    = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));

$core         = yktmvm_core_adapter();
$searchResult = $core->searchProducts([
    'query'    => $rawQuery,
    'category' => $category,
    'sort'     => $sort,
    'page'     => $paged,
]);

$items      = (array) ($searchResult['items'] ?? []);
$categories = (array) ($searchResult['categories'] ?? []);
$total      = (int) ($searchResult['total'] ?? 0);
$totalPages = (int) ($searchResult['total_pages'] ?? 0);
$shopUrl    = $core->getShopUrl();

$sortOptions = [
    'relevance'  => __('مرتبط‌ترین نتایج', 'yktmvm'),
    'date'       => __('جدیدترین مدل‌ها', 'yktmvm'),
    'title'      => __('مرتب‌سازی الفبایی', 'yktmvm'),
    'price_asc'  => __('کمترین قیمت', 'yktmvm'),
    'price_desc' => __('بیشترین قیمت', 'yktmvm'),
];
?>

<section class="yktmvm-page-hero">
    <div class="yktmvm-container">
        <?php
        ComponentRenderer::renderBreadcrumbs([
            ['label' => __('خانه', 'yktmvm'), 'url' => home_url('/')],
            ['label' => __('جستجوی خودروها و خدمات', 'yktmvm'), 'url' => ''],
        ]);
        ?>

        <p class="yktmvm-eyebrow"><?php esc_html_e('موتور جستجوی تخصصی فارسی فونیکس ۵۰۱', 'yktmvm'); ?></p>
        <h1 class="yktmvm-page-hero__title">
            <?php
            if ($rawQuery !== '') {
                printf(
                    /* translators: %s: search query */
                    esc_html__('نتایج جستجو برای «%s»', 'yktmvm'),
                    esc_html($rawQuery)
                );
            } else {
                esc_html_e('جستجوی خودروها، تیپ‌ها و خدمات', 'yktmvm');
            }
            ?>
        </h1>

        <form role="search" method="get" class="yktmvm-search-page-form" action="<?php echo esc_url(home_url('/')); ?>">
            <label class="yktmvm-sr-only" for="yktmvm-search-page-input">
                <?php esc_html_e('عبارت جستجو', 'yktmvm'); ?>
            </label>
            <div class="yktmvm-search-input-wrap">
                <span class="yktmvm-search-input-wrap__icon" aria-hidden="true">
                    <?php echo ComponentRenderer::icon('search', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </span>
                <input
                    id="yktmvm-search-page-input"
                    type="search"
                    name="s"
                    class="yktmvm-input yktmvm-search-input-wrap__field"
                    value="<?php echo esc_attr($rawQuery); ?>"
                    placeholder="<?php esc_attr_e('نام خودرو، تیپ، کد محصول یا ویژگی مورد نظر…', 'yktmvm'); ?>"
                />
                <?php if ($category !== '') : ?>
                    <input type="hidden" name="yktmvm_cat" value="<?php echo esc_attr($category); ?>" />
                <?php endif; ?>
                <input type="hidden" name="post_type" value="product" />
                <button type="submit" class="yktmvm-btn yktmvm-btn--primary">
                    <?php esc_html_e('جستجو', 'yktmvm'); ?>
                </button>
            </div>

            <div class="yktmvm-search-toolbar">
                <p class="yktmvm-meta-muted">
                    <?php
                    printf(
                        /* translators: %d: total matched products */
                        esc_html__('%d مورد یافت شد', 'yktmvm'),
                        $total
                    );
                    ?>
                </p>

                <div class="yktmvm-search-sort">
                    <label for="yktmvm-search-sort-select" class="yktmvm-meta-muted">
                        <?php esc_html_e('مرتب‌سازی:', 'yktmvm'); ?>
                    </label>
                    <select id="yktmvm-search-sort-select" name="yktmvm_sort" class="yktmvm-select" data-yktmvm-auto-submit>
                        <?php foreach ($sortOptions as $sKey => $sLabel) : ?>
                            <option value="<?php echo esc_attr($sKey); ?>" <?php selected($sort, $sKey); ?>>
                                <?php echo esc_html($sLabel); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>

        <?php if (! empty($categories)) : ?>
            <nav class="yktmvm-filter-bar" aria-label="<?php esc_attr_e('فیلتر دسته‌بندی نتایج', 'yktmvm'); ?>">
                <?php
                $allUrl = add_query_arg([
                    's'           => $rawQuery,
                    'post_type'   => 'product',
                    'yktmvm_sort' => $sort,
                ], home_url('/'));
                ?>
                <a class="yktmvm-seg-btn<?php echo $category === '' ? ' is-active' : ''; ?>" href="<?php echo esc_url($allUrl); ?>">
                    <?php esc_html_e('همه دسته‌ها', 'yktmvm'); ?>
                </a>
                <?php foreach ($categories as $cat) :
                    $catUrl = add_query_arg([
                        's'           => $rawQuery,
                        'post_type'   => 'product',
                        'yktmvm_cat'  => $cat['slug'],
                        'yktmvm_sort' => $sort,
                    ], home_url('/'));
                    ?>
                    <a
                        class="yktmvm-seg-btn<?php echo $category === $cat['slug'] ? ' is-active' : ''; ?>"
                        href="<?php echo esc_url($catUrl); ?>"
                    >
                        <?php echo esc_html($cat['name']); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>

<section class="yktmvm-section yktmvm-section--surface">
    <div class="yktmvm-container">
        <?php if (! empty($items)) : ?>
            <div class="yktmvm-grid yktmvm-grid--3">
                <?php foreach ($items as $item) : ?>
                    <?php yktmvm_component('product-card', ['product_id' => (int) $item['id']]); ?>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1) : ?>
                <nav class="yktmvm-pagination" aria-label="<?php esc_attr_e('صفحه‌بندی نتایج جستجو', 'yktmvm'); ?>">
                    <div class="nav-links">
                        <?php
                        echo wp_kses_post((string) paginate_links([
                            'base'      => add_query_arg('paged', '%#%'),
                            'format'    => '',
                            'current'   => $paged,
                            'total'     => $totalPages,
                            'prev_text' => __('صفحه قبل', 'yktmvm'),
                            'next_text' => __('صفحه بعد', 'yktmvm'),
                        ]));
                        ?>
                    </div>
                </nav>
            <?php endif; ?>
        <?php else : ?>
            <div class="yktmvm-empty-box">
                <h2 class="yktmvm-empty-box__title">
                    <?php esc_html_e('خودرو یا خدمتی مطابق با عبارت جستجو یافت نشد', 'yktmvm'); ?>
                </h2>
                <p class="yktmvm-empty-box__desc">
                    <?php esc_html_e('می‌توانید املای عبارت را تغییر دهید، فیلتر دسته‌بندی را بردارید یا فهرست کامل خودروهای فونیکس ۵۰۱ را مشاهده کنید.', 'yktmvm'); ?>
                </p>
                <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($shopUrl); ?>">
                    <?php esc_html_e('مشاهده همه مدل‌ها', 'yktmvm'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
get_footer();
