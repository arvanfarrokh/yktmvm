<?php
/**
 * FOWNIX 501 — Layer C: Reusable Component Renderer, Brand Mark, Breadcrumbs & Minimal SVG Icons.
 *
 * @package Yktmvm\Presentation\Components
 */

declare(strict_types=1);

namespace Yktmvm\Presentation\Components;

if (! defined('ABSPATH')) {
    exit;
}

final class ComponentRenderer
{
    /**
     * Render any reusable component under `template-parts/components/`.
     *
     * @param array<string, mixed> $props
     */
    public static function render(string $componentName, array $props = []): void
    {
        $slug = sanitize_file_name($componentName);
        if ($slug === '') {
            return;
        }
        get_template_part('template-parts/components/' . $slug, null, $props);
    }

    /**
     * Single-line Brand Wordmark compliant with the 3-zone Top Bar Contract.
     *
     * Supports white transparent `fownix-logo.webp` (if present in `assets/images/` or uploaded as custom logo)
     * inside a high-contrast Deep Ink container on light surfaces and directly on dark surfaces.
     */
    public static function renderBrandMark(bool $light = false): void
    {
        $brandName = trim((string) yktmvm_setting('branding.brand_name', 'فونیکس ۵۰۱'));
        if ($brandName === '') {
            $brandName = 'فونیکس ۵۰۱';
        }

        $cls           = $light ? 'yktmvm-brand yktmvm-brand--light' : 'yktmvm-brand';
        $localLogoPath = YKTMVM_DIR . '/assets/images/fownix-logo.webp';
        $hasLocalLogo  = is_readable($localLogoPath);

        if ($hasLocalLogo) {
            $logoUrl = YKTMVM_URI . '/assets/images/fownix-logo.webp';
            ?>
            <a class="<?php echo esc_attr($cls . ' yktmvm-brand--logo'); ?>" href="<?php echo esc_url(home_url('/')); ?>" rel="home" aria-label="<?php echo esc_attr($brandName); ?>">
                <span class="yktmvm-brand__logo-frame">
                    <img
                        src="<?php echo esc_url($logoUrl); ?>"
                        alt="<?php echo esc_attr($brandName); ?>"
                        class="yktmvm-brand__logo-img"
                        decoding="async"
                    />
                </span>
            </a>
            <?php
            return;
        }

        if (! $light && has_custom_logo()) {
            echo '<div class="yktmvm-brand yktmvm-brand--custom-logo">';
            the_custom_logo();
            echo '</div>';
            return;
        }
        ?>
        <a class="<?php echo esc_attr($cls); ?>" href="<?php echo esc_url(home_url('/')); ?>" rel="home" aria-label="<?php echo esc_attr($brandName); ?>">
            <svg class="yktmvm-brand__emblem" width="34" height="34" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                <rect width="36" height="36" rx="10" fill="<?php echo $light ? 'var(--yktmvm-navy-elevated, #203248)' : 'var(--yktmvm-navy, #172536)'; ?>" />
                <path d="M9.5 25V11H26.5V14.6H13.6V17.1H24V20.5H13.6V25H9.5Z" fill="#FFFFFF" />
                <rect x="21.5" y="22.4" width="5" height="2.6" rx="1.3" fill="var(--yktmvm-accent, #18A6C9)" />
            </svg>
            <span class="yktmvm-brand__title"><?php echo esc_html($brandName); ?></span>
        </a>
        <?php
    }

    /**
     * Default primary navigation items when no custom WordPress menu is assigned.
     *
     * @return array<int, array{label: string, url: string, current: bool}>
     */
    public static function getDefaultPrimaryNav(): array
    {
        $core     = yktmvm_core_adapter();
        $shopUrl  = $core->getShopUrl();
        $svcUrl   = $core->resolveThemePageUrl('pages.services_id', 'page-templates/template-services.php', '/services/');
        $aboutUrl = $core->resolveThemePageUrl('pages.about_id', 'page-templates/template-about.php', '/about/');
        $cntUrl   = $core->resolveThemePageUrl('pages.contact_id', 'page-templates/template-contact.php', '/contact/');

        $postsPageId = (int) get_option('page_for_posts');
        $blogUrl     = $postsPageId > 0 ? (string) get_permalink($postsPageId) : home_url('/blog/');

        return [
            [
                'label'   => __('خانه', 'yktmvm'),
                'url'     => home_url('/'),
                'current' => is_front_page(),
            ],
            [
                'label'   => __('خودروها', 'yktmvm'),
                'url'     => $shopUrl,
                'current' => (function_exists('is_shop') && is_shop()) || (function_exists('is_product_taxonomy') && is_product_taxonomy()) || (function_exists('is_product') && is_product()),
            ],
            [
                'label'   => __('خدمات', 'yktmvm'),
                'url'     => $svcUrl,
                'current' => is_page_template('page-templates/template-services.php'),
            ],
            [
                'label'   => __('مجله خودرو', 'yktmvm'),
                'url'     => $blogUrl,
                'current' => is_home() || is_singular('post') || is_category(),
            ],
            [
                'label'   => __('درباره نمایندگی', 'yktmvm'),
                'url'     => $aboutUrl,
                'current' => is_page_template('page-templates/template-about.php'),
            ],
            [
                'label'   => __('تماس', 'yktmvm'),
                'url'     => $cntUrl,
                'current' => is_page_template('page-templates/template-contact.php'),
            ],
        ];
    }

    /**
     * Accessible RTL breadcrumbs component.
     *
     * @param array<int, array{label: string, url: string}> $items
     */
    public static function renderBreadcrumbs(array $items): void
    {
        if (empty($items)) {
            return;
        }
        ?>
        <nav class="yktmvm-breadcrumbs" aria-label="<?php esc_attr_e('مسیر صفحه', 'yktmvm'); ?>">
            <ol class="yktmvm-breadcrumbs__list">
                <?php foreach ($items as $idx => $crumb) :
                    $isLast = $idx === count($items) - 1;
                    $label  = trim((string) ($crumb['label'] ?? ''));
                    $url    = trim((string) ($crumb['url'] ?? ''));
                    if ($label === '') {
                        continue;
                    }
                    ?>
                    <li class="yktmvm-breadcrumbs__item">
                        <?php if (! $isLast && $url !== '') : ?>
                            <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
                            <span class="yktmvm-breadcrumbs__sep" aria-hidden="true">/</span>
                        <?php else : ?>
                            <span aria-current="page"><?php echo esc_html($label); ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </nav>
        <?php
    }

    /**
     * Clean affordance-only inline SVG icons.
     */
    public static function icon(string $name, int $size = 20): string
    {
        $s     = max(14, min(32, $size));
        $attrs = sprintf(
            'width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"',
            $s,
            $s
        );

        return match ($name) {
            'home'         => '<svg ' . $attrs . '><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/></svg>',
            'search'       => '<svg ' . $attrs . '><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
            'request'      => '<svg ' . $attrs . '><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h4"/></svg>',
            'file-check'   => '<svg ' . $attrs . '><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m9 15 2 2 4-4"/></svg>',
            'user'         => '<svg ' . $attrs . '><circle cx="12" cy="8" r="4"/><path d="M4 20c1.6-3.8 5-5 8-5s6.4 1.2 8 5"/></svg>',
            'phone'        => '<svg ' . $attrs . '><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
            'id-card'      => '<svg ' . $attrs . '><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8.5" cy="12" r="2"/><path d="M14 10h4"/><path d="M14 14h3"/></svg>',
            'car'          => '<svg ' . $attrs . '><path d="M5 17h14M6 17l1.5-6h9L18 17"/><circle cx="7.5" cy="17.5" r="1.5"/><circle cx="16.5" cy="17.5" r="1.5"/></svg>',
            'wrench'       => '<svg ' . $attrs . '><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4l-5.6 5.6a1.4 1.4 0 1 0 2 2l5.6-5.6a4 4 0 0 0 5.4-5.4l-2.1 2.1-2-2 2.1-2.1z"/></svg>',
            'swap'         => '<svg ' . $attrs . '><path d="M7 7h12l-3-3"/><path d="M17 17H5l3 3"/><path d="M16 10l3-3"/><path d="M8 14l-3 3"/></svg>',
            'menu'         => '<svg ' . $attrs . '><line x1="4" x2="20" y1="7" y2="7"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="17" y2="17"/></svg>',
            'close'        => '<svg ' . $attrs . '><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
            'arrow-left'   => '<svg ' . $attrs . '><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>',
            'trash'        => '<svg ' . $attrs . '><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M6 6l1 14h10l1-14"/></svg>',
            'check'        => '<svg ' . $attrs . '><polyline points="20 6 9 17 4 12"/></svg>',
            'shield'       => '<svg ' . $attrs . '><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
            'shield-check' => '<svg ' . $attrs . '><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
            'alert-circle' => '<svg ' . $attrs . '><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
            'plus'          => '<svg ' . $attrs . '><path d="M12 5v14"/><path d="M5 12h14"/></svg>',
            'minus'         => '<svg ' . $attrs . '><path d="M5 12h14"/></svg>',
            'chevron-left'  => '<svg ' . $attrs . '><path d="m15 18-6-6 6-6"/></svg>',
            'chevron-right' => '<svg ' . $attrs . '><path d="m9 18 6-6-6-6"/></svg>',
            'pause'         => '<svg ' . $attrs . '><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>',
            'play'          => '<svg ' . $attrs . '><polygon points="6 4 20 12 6 20 6 4"/></svg>',
            default         => '<svg ' . $attrs . '><circle cx="12" cy="12" r="4"/></svg>',
        };
    }

    /**
     * Calculate accurate Persian reading time for blog articles.
     */
    public static function readingTimeMinutes(int $postId): int
    {
        $content = (string) get_post_field('post_content', $postId);
        $plain   = trim(wp_strip_all_tags(strip_shortcodes($content)));
        if ($plain === '') {
            return 1;
        }
        $words = count(preg_split('/\s+/u', $plain) ?: []);
        return max(1, (int) ceil($words / 200));
    }
}
