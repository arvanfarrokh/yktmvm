<?php
/**
 * FOWNIX 501 — Layer C Component: Automotive Live Search Overlay.
 *
 * Connected strictly to Layer A `SearchEngine` via `yktmvm_live_search` AJAX + standard search fallback.
 * Displays ONLY real published WooCommerce product categories (zero fabricated suggestions).
 *
 * @package Yktmvm\Presentation
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

$realCategories = yktmvm_core_adapter()->getAvailableCategories();
?>
<div
    id="yktmvm-search-overlay"
    class="yktmvm-search-overlay"
    role="dialog"
    aria-modal="true"
    aria-labelledby="yktmvm-search-overlay-title"
    hidden
    data-yktmvm-search-overlay
>
    <div class="yktmvm-search-overlay__panel">
        <div class="yktmvm-search-overlay__head">
            <h2 id="yktmvm-search-overlay-title" class="yktmvm-search-overlay__title">
                <?php esc_html_e('جستجوی خودروها و خدمات فونیکس ۵۰۱', 'yktmvm'); ?>
            </h2>
            <button
                type="button"
                class="yktmvm-icon-btn"
                aria-label="<?php esc_attr_e('بستن پنجره جستجو', 'yktmvm'); ?>"
                data-yktmvm-search-close
            >
                <?php echo ComponentRenderer::icon('close', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </button>
        </div>

        <form role="search" method="get" class="yktmvm-search-overlay__form" action="<?php echo esc_url(home_url('/')); ?>" data-yktmvm-search-form>
            <label class="yktmvm-sr-only" for="yktmvm-overlay-input">
                <?php esc_html_e('نام خودرو، مدل، شناسه یا دسته‌بندی را وارد کنید', 'yktmvm'); ?>
            </label>
            <div class="yktmvm-search-input-wrap">
                <span class="yktmvm-search-input-wrap__icon" aria-hidden="true">
                    <?php echo ComponentRenderer::icon('search', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </span>
                <input
                    id="yktmvm-overlay-input"
                    type="search"
                    name="s"
                    class="yktmvm-input yktmvm-search-input-wrap__field"
                    autocomplete="off"
                    placeholder="<?php esc_attr_e('جستجوی نام خودرو، تیپ، کد محصول یا خدمت…', 'yktmvm'); ?>"
                    data-yktmvm-search-input
                />
                <input type="hidden" name="post_type" value="product" />
                <button type="submit" class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--sm">
                    <?php esc_html_e('جستجو', 'yktmvm'); ?>
                </button>
            </div>
        </form>

        <?php if (! empty($realCategories)) : ?>
            <div class="yktmvm-search-overlay__cats" aria-label="<?php esc_attr_e('فیلتر بر اساس دسته‌بندی', 'yktmvm'); ?>">
                <button type="button" class="yktmvm-seg-btn is-active" data-yktmvm-search-cat="">
                    <?php esc_html_e('همه مدل‌ها', 'yktmvm'); ?>
                </button>
                <?php foreach (array_slice($realCategories, 0, 6) as $cat) : ?>
                    <button type="button" class="yktmvm-seg-btn" data-yktmvm-search-cat="<?php echo esc_attr($cat['slug']); ?>">
                        <?php echo esc_html($cat['name']); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="yktmvm-search-overlay__status" aria-live="polite" hidden data-yktmvm-search-status></div>
        <div class="yktmvm-search-overlay__results" data-yktmvm-search-results></div>
    </div>
</div>
