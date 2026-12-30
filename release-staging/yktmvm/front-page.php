<?php
/**
 * FOWNIX 501 — Flagship Automotive Homepage (`front-page.php`).
 *
 * Direction: Modern Automotive — Light Premium
 * Distinct architectural section rhythms controlled via Layer D SettingsRepository.
 * Zero fabricated vehicle specs, prices, stats, contact numbers, or testimonials.
 *
 * @package Yktmvm
 */

declare(strict_types=1);

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$settings    = yktmvm_kernel()->settings();
$core        = yktmvm_core_adapter();
$shopUrl     = $core->getShopUrl();
$requestUrl  = $core->getRequestPageUrl();
$aboutUrl    = $core->resolveThemePageUrl('pages.about_id', 'page-templates/template-about.php', '/about/');
$servicesUrl = $core->resolveThemePageUrl('pages.services_id', 'page-templates/template-services.php', '/services/');
$contactUrl  = $core->resolveThemePageUrl('pages.contact_id', 'page-templates/template-contact.php', '/contact/');
$blogPageId  = (int) get_option('page_for_posts');
$blogUrl     = $blogPageId > 0 ? (string) get_permalink($blogPageId) : home_url('/blog/');

$heroEyebrow   = (string) $settings->get('branding.hero_eyebrow', 'نمایندگی فونیکس ۵۰۱ اصفهان');
$heroHeadline  = (string) $settings->get('branding.hero_headline', 'تجربه مدرن انتخاب، ثبت‌نام و خدمات خودروهای فونیکس');
$heroSubtitle  = (string) $settings->get('branding.hero_subtitle', '');
$heroPrimary   = (string) $settings->get('branding.hero_primary_cta', 'مشاهده مدل‌های فونیکس');
$heroSecondary = (string) $settings->get('branding.hero_secondary_cta', 'ثبت درخواست آنلاین');
$heroImg       = trim((string) $settings->get('branding.hero_image_url', ''));
if ($heroImg === '') {
    $heroImg = YKTMVM_URI . '/assets/images/hero-flagship.jpg';
}
$showroomImg = trim((string) $settings->get('branding.showroom_image_url', ''));
if ($showroomImg === '') {
    $showroomImg = YKTMVM_URI . '/assets/images/showroom-gallery.jpg';
}
$hasHomepageSlider = yktmvm_kernel()->sliders()->hasSlides(\Yktmvm\Presentation\Slider\SliderRepository::HOMEPAGE_ID);
?>

<!-- 0. Reusable Full-Width Homepage Image Slider (Rendered only when slides are configured) -->
<?php
if ($hasHomepageSlider) {
    yktmvm_render_slider(
        \Yktmvm\Presentation\Slider\SliderRepository::HOMEPAGE_ID,
        [
            'aria_label' => __('اسلایدر صفحه اصلی', 'yktmvm'),
            'is_lcp'     => true,
        ]
    );
}
?>

<!-- 1. Modern Automotive Light Premium Hero -->
<section class="yktmvm-hero" aria-labelledby="yktmvm-hero-title">
    <div class="yktmvm-container yktmvm-hero__grid">
        <div class="yktmvm-hero__copy">
            <p class="yktmvm-eyebrow"><?php echo esc_html($heroEyebrow); ?></p>
            <h1 id="yktmvm-hero-title" class="yktmvm-hero__title">
                <?php echo esc_html($heroHeadline); ?>
            </h1>
            <?php if ($heroSubtitle !== '') : ?>
                <p class="yktmvm-hero__subtitle"><?php echo esc_html($heroSubtitle); ?></p>
            <?php endif; ?>
            <div class="yktmvm-hero__actions">
                <a class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--lg" href="<?php echo esc_url($shopUrl); ?>">
                    <span><?php echo esc_html($heroPrimary); ?></span>
                    <?php echo ComponentRenderer::icon('arrow-left', 17); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </a>
                <a class="yktmvm-btn yktmvm-btn--ghost yktmvm-btn--lg" href="<?php echo esc_url($requestUrl); ?>">
                    <?php echo esc_html($heroSecondary); ?>
                </a>
            </div>
        </div>

        <figure class="yktmvm-hero__media">
            <img
                src="<?php echo esc_url($heroImg); ?>"
                alt="<?php echo esc_attr($heroHeadline); ?>"
                class="yktmvm-hero__img"
                <?php if (! $hasHomepageSlider) : ?>fetchpriority="high"<?php endif; ?>
                decoding="async"
                referrerpolicy="no-referrer"
            />
        </figure>
    </div>
</section>

<?php if ((bool) $settings->get('homepage.show_quick_nav', true)) : ?>
    <!-- 2. Quick Service & Request Action Cards -->
    <section class="yktmvm-quick-strip" aria-label="<?php esc_attr_e('مسیرهای سریع خدمات و درخواست', 'yktmvm'); ?>">
        <div class="yktmvm-container">
            <div class="yktmvm-quick-strip__grid">
                <a class="yktmvm-quick-item" href="<?php echo esc_url($shopUrl); ?>">
                    <span class="yktmvm-quick-item__head">
                        <span class="yktmvm-quick-item__icon" aria-hidden="true">
                            <?php echo ComponentRenderer::icon('car', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <span class="yktmvm-quick-item__num">۰۱</span>
                    </span>
                    <span class="yktmvm-quick-item__title"><?php esc_html_e('ثبت نام خودرو', 'yktmvm'); ?></span>
                    <span class="yktmvm-quick-item__desc"><?php esc_html_e('انتخاب مدل فونیکس و ثبت درخواست فروش', 'yktmvm'); ?></span>
                    <span class="yktmvm-quick-item__arrow" aria-hidden="true">
                        <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                </a>
                <a class="yktmvm-quick-item" href="<?php echo esc_url($servicesUrl); ?>">
                    <span class="yktmvm-quick-item__head">
                        <span class="yktmvm-quick-item__icon" aria-hidden="true">
                            <?php echo ComponentRenderer::icon('wrench', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <span class="yktmvm-quick-item__num">۰۲</span>
                    </span>
                    <span class="yktmvm-quick-item__title"><?php esc_html_e('سرویس و خدمات', 'yktmvm'); ?></span>
                    <span class="yktmvm-quick-item__desc"><?php esc_html_e('سرویس‌های دوره‌ای و پشتیبانی پس از فروش', 'yktmvm'); ?></span>
                    <span class="yktmvm-quick-item__arrow" aria-hidden="true">
                        <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                </a>
                <a class="yktmvm-quick-item" href="<?php echo esc_url($shopUrl); ?>">
                    <span class="yktmvm-quick-item__head">
                        <span class="yktmvm-quick-item__icon" aria-hidden="true">
                            <?php echo ComponentRenderer::icon('request', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <span class="yktmvm-quick-item__num">۰۳</span>
                    </span>
                    <span class="yktmvm-quick-item__title"><?php esc_html_e('خرید و فروش', 'yktmvm'); ?></span>
                    <span class="yktmvm-quick-item__desc"><?php esc_html_e('مشاوره شفاف خرید و فروش مدل‌های فونیکس', 'yktmvm'); ?></span>
                    <span class="yktmvm-quick-item__arrow" aria-hidden="true">
                        <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                </a>
                <a class="yktmvm-quick-item" href="<?php echo esc_url($requestUrl); ?>">
                    <span class="yktmvm-quick-item__head">
                        <span class="yktmvm-quick-item__icon" aria-hidden="true">
                            <?php echo ComponentRenderer::icon('swap', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <span class="yktmvm-quick-item__num">۰۴</span>
                    </span>
                    <span class="yktmvm-quick-item__title"><?php esc_html_e('طرح جایگزینی', 'yktmvm'); ?></span>
                    <span class="yktmvm-quick-item__desc"><?php esc_html_e('ثبت درخواست بررسی و جایگزینی خودرو', 'yktmvm'); ?></span>
                    <span class="yktmvm-quick-item__arrow" aria-hidden="true">
                        <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                </a>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ((bool) $settings->get('homepage.show_featured', true)) : ?>
    <!-- 3. Featured FOWNIX Vehicles (Real WooCommerce Products Only) -->
    <?php
    $featuredCount = max(3, min(12, (int) $settings->get('homepage.featured_count', 6)));
    $vehiclesQuery = null;
    if (post_type_exists('product')) {
        $vehiclesQuery = new \WP_Query([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => $featuredCount,
            'orderby'        => 'menu_order date',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        ]);
    }
    ?>
    <section class="yktmvm-section" aria-labelledby="yktmvm-featured-title">
        <div class="yktmvm-container">
            <header class="yktmvm-section-head yktmvm-section-head--split">
                <div>
                    <p class="yktmvm-eyebrow"><?php esc_html_e('کاتالوگ خودروها', 'yktmvm'); ?></p>
                    <h2 id="yktmvm-featured-title" class="yktmvm-section-head__title">
                        <?php esc_html_e('مدل‌ها و خدمات شاخص فونیکس ۵۰۱', 'yktmvm'); ?>
                    </h2>
                </div>
                <a class="yktmvm-link-inline" href="<?php echo esc_url($shopUrl); ?>">
                    <span><?php esc_html_e('مشاهده همه مدل‌ها', 'yktmvm'); ?></span>
                    <?php echo ComponentRenderer::icon('arrow-left', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </a>
            </header>

            <?php if ($vehiclesQuery instanceof \WP_Query && $vehiclesQuery->have_posts()) : ?>
                <div class="yktmvm-grid yktmvm-grid--3">
                    <?php
                    while ($vehiclesQuery->have_posts()) :
                        $vehiclesQuery->the_post();
                        yktmvm_component('product-card', ['product_id' => get_the_ID()]);
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
            <?php else : ?>
                <div class="yktmvm-empty-box">
                    <h3 class="yktmvm-empty-box__title"><?php esc_html_e('کاتالوگ خودروهای ووکامرس آماده تکمیل است', 'yktmvm'); ?></h3>
                    <p class="yktmvm-empty-box__desc">
                        <?php esc_html_e('به‌محض ثبت مدل‌های فونیکس در بخش محصولات ووکامرس، کارت خودروها همراه با دکمه اختصاصی «درخواست» به‌صورت خودکار در این بخش نمایش داده می‌شوند.', 'yktmvm'); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php
$showIntro    = (bool) $settings->get('homepage.show_intro', true);
$showShowroom = (bool) $settings->get('homepage.show_showroom', true);
if ($showIntro || $showShowroom) :
    $splitClass = ($showIntro && $showShowroom)
        ? 'yktmvm-container yktmvm-split-showcase'
        : 'yktmvm-container yktmvm-split-showcase yktmvm-split-showcase--single';
    ?>
    <!-- 4. Dealership Introduction & Architectural Showroom Composition -->
    <section class="yktmvm-section yktmvm-section--surface" aria-labelledby="yktmvm-dealership-title">
        <div class="<?php echo esc_attr($splitClass); ?>">
            <?php if ($showIntro) : ?>
                <div class="yktmvm-split-showcase__copy">
                    <p class="yktmvm-eyebrow"><?php esc_html_e('نمایندگی فونیکس ۵۰۱ اصفهان', 'yktmvm'); ?></p>
                    <h2 id="yktmvm-dealership-title" class="yktmvm-section-head__title">
                        <?php esc_html_e('فرایند شفاف انتخاب خودرو تا پیگیری خدمات پس از فروش', 'yktmvm'); ?>
                    </h2>
                    <p class="yktmvm-split-showcase__desc">
                        <?php esc_html_e('در نمایندگی فونیکس ۵۰۱ اصفهان، تجربه خریدار از لحظه جستجو و بررسی مشخصات خودرو تا ثبت آنلاین درخواست و پیگیری وضعیت در حساب کاربری، به‌صورت یکپارچه و قابل رهگیری طراحی شده است.', 'yktmvm'); ?>
                    </p>
                    <ul class="yktmvm-feature-list">
                        <li>
                            <span class="yktmvm-feature-list__icon" aria-hidden="true">
                                <?php echo ComponentRenderer::icon('check', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                            <span><?php esc_html_e('جستجوی تخصصی فارسی در میان مدل‌ها، تیپ‌ها و خدمات نمایندگی', 'yktmvm'); ?></span>
                        </li>
                        <li>
                            <span class="yktmvm-feature-list__icon" aria-hidden="true">
                                <?php echo ComponentRenderer::icon('check', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                            <span><?php esc_html_e('ثبت یکپارچه درخواست ثبت‌نام، سرویس، خرید و فروش و طرح جایگزینی', 'yktmvm'); ?></span>
                        </li>
                        <li>
                            <span class="yktmvm-feature-list__icon" aria-hidden="true">
                                <?php echo ComponentRenderer::icon('check', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                            <span><?php esc_html_e('پیگیری لحظه‌ای وضعیت درخواست‌ها از طریق پنل اختصاصی مشتریان', 'yktmvm'); ?></span>
                        </li>
                    </ul>
                    <div class="yktmvm-split-showcase__actions">
                        <a class="yktmvm-btn yktmvm-btn--primary" href="<?php echo esc_url($aboutUrl); ?>">
                            <span><?php esc_html_e('آشنایی بیشتر با نمایندگی ۵۰۱', 'yktmvm'); ?></span>
                            <?php echo ComponentRenderer::icon('arrow-left', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($showShowroom) : ?>
                <figure class="yktmvm-split-showcase__media">
                    <img
                        src="<?php echo esc_url($showroomImg); ?>"
                        alt="<?php esc_attr_e('فضای شوروم و پذیرایی مشتریان نمایندگی فونیکس ۵۰۱ اصفهان', 'yktmvm'); ?>"
                        loading="lazy"
                        referrerpolicy="no-referrer"
                    />
                </figure>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ((bool) $settings->get('homepage.show_opportunities', true)) : ?>
    <!-- 5. Four Request Opportunities (Light Premium Structured Pillars) -->
    <section class="yktmvm-section yktmvm-section--white" aria-labelledby="yktmvm-opps-title">
        <div class="yktmvm-container">
            <header class="yktmvm-section-head yktmvm-section-head--split">
                <div>
                    <p class="yktmvm-eyebrow"><?php esc_html_e('فرصت‌ها و خدمات نمایندگی', 'yktmvm'); ?></p>
                    <h2 id="yktmvm-opps-title" class="yktmvm-section-head__title">
                        <?php esc_html_e('چهار مسیر تخصصی ثبت درخواست در فونیکس ۵۰۱', 'yktmvm'); ?>
                    </h2>
                </div>
                <a class="yktmvm-link-inline" href="<?php echo esc_url($requestUrl); ?>">
                    <span><?php esc_html_e('ورود به صفحه ثبت درخواست', 'yktmvm'); ?></span>
                    <?php echo ComponentRenderer::icon('arrow-left', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </a>
            </header>

            <div class="yktmvm-opps-grid">
                <article class="yktmvm-opp-card">
                    <span class="yktmvm-opp-card__num">۰۱</span>
                    <h3 class="yktmvm-opp-card__title"><?php esc_html_e('ثبت نام', 'yktmvm'); ?></h3>
                    <p class="yktmvm-opp-card__desc"><?php esc_html_e('ثبت درخواست رسمی برای بخشنامه‌ها و شرایط ثبت‌نام مدل‌های فونیکس با پیگیری اختصاصی کارشناسان فروش.', 'yktmvm'); ?></p>
                    <div class="yktmvm-opp-card__foot">
                        <a class="yktmvm-link-inline" href="<?php echo esc_url($shopUrl); ?>">
                            <span><?php esc_html_e('مشاهده مدل‌ها', 'yktmvm'); ?></span>
                            <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </a>
                    </div>
                </article>
                <article class="yktmvm-opp-card">
                    <span class="yktmvm-opp-card__num">۰۲</span>
                    <h3 class="yktmvm-opp-card__title"><?php esc_html_e('سرویس', 'yktmvm'); ?></h3>
                    <p class="yktmvm-opp-card__desc"><?php esc_html_e('درخواست پذیرش سرویس دوره‌ای، عیب‌یابی تخصصی و خدمات پس از فروش استاندارد نمایندگی.', 'yktmvm'); ?></p>
                    <div class="yktmvm-opp-card__foot">
                        <a class="yktmvm-link-inline" href="<?php echo esc_url($servicesUrl); ?>">
                            <span><?php esc_html_e('خدمات پس از فروش', 'yktmvm'); ?></span>
                            <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </a>
                    </div>
                </article>
                <article class="yktmvm-opp-card">
                    <span class="yktmvm-opp-card__num">۰۳</span>
                    <h3 class="yktmvm-opp-card__title"><?php esc_html_e('خرید و فروش', 'yktmvm'); ?></h3>
                    <p class="yktmvm-opp-card__desc"><?php esc_html_e('مشاوره تخصصی انتخاب تیپ مناسب و ثبت درخواست خرید یا فروش خودروهای فونیکس.', 'yktmvm'); ?></p>
                    <div class="yktmvm-opp-card__foot">
                        <a class="yktmvm-link-inline" href="<?php echo esc_url($shopUrl); ?>">
                            <span><?php esc_html_e('بررسی خودروها', 'yktmvm'); ?></span>
                            <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </a>
                    </div>
                </article>
                <article class="yktmvm-opp-card">
                    <span class="yktmvm-opp-card__num">۰۴</span>
                    <h3 class="yktmvm-opp-card__title"><?php esc_html_e('طرح جایگزینی', 'yktmvm'); ?></h3>
                    <p class="yktmvm-opp-card__desc"><?php esc_html_e('ثبت درخواست ارزیابی خودروی فعلی و استفاده از طرح‌های جایگزینی با مدل‌های جدید فونیکس.', 'yktmvm'); ?></p>
                    <div class="yktmvm-opp-card__foot">
                        <a class="yktmvm-link-inline" href="<?php echo esc_url($requestUrl); ?>">
                            <span><?php esc_html_e('ثبت درخواست جایگزینی', 'yktmvm'); ?></span>
                            <?php echo ComponentRenderer::icon('arrow-left', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php
$testimonials = $settings->getVerifiedTestimonials();
if ((bool) $settings->get('homepage.show_testimonials', true) && ! empty($testimonials)) :
    ?>
    <!-- 6. Verified Customer Testimonials (Shown ONLY when real testimonials are entered by owner) -->
    <section class="yktmvm-section yktmvm-section--surface" aria-labelledby="yktmvm-testi-title">
        <div class="yktmvm-container">
            <header class="yktmvm-section-head">
                <p class="yktmvm-eyebrow"><?php esc_html_e('تجربه مشتریان', 'yktmvm'); ?></p>
                <h2 id="yktmvm-testi-title" class="yktmvm-section-head__title">
                    <?php esc_html_e('دیدگاه همراهان نمایندگی فونیکس ۵۰۱', 'yktmvm'); ?>
                </h2>
            </header>

            <div class="yktmvm-grid yktmvm-grid--3">
                <?php foreach ($testimonials as $item) : ?>
                    <blockquote class="yktmvm-quote-card">
                        <p class="yktmvm-quote-card__text">«<?php echo esc_html($item['quote']); ?>»</p>
                        <footer class="yktmvm-quote-card__foot">
                            <strong><?php echo esc_html($item['author']); ?></strong>
                            <?php if ($item['meta'] !== '') : ?>
                                <span class="yktmvm-meta-sep" aria-hidden="true">·</span>
                                <span class="yktmvm-meta-muted"><?php echo esc_html($item['meta']); ?></span>
                            <?php endif; ?>
                        </footer>
                    </blockquote>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ((bool) $settings->get('homepage.show_articles', true)) : ?>
    <!-- 7. Automotive Editorial Content -->
    <?php
    $articlesQuery = new \WP_Query([
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => 3,
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);
    ?>
    <section class="yktmvm-section" aria-labelledby="yktmvm-articles-title">
        <div class="yktmvm-container">
            <header class="yktmvm-section-head yktmvm-section-head--split">
                <div>
                    <p class="yktmvm-eyebrow"><?php esc_html_e('مجله و راهنمای خودرو', 'yktmvm'); ?></p>
                    <h2 id="yktmvm-articles-title" class="yktmvm-section-head__title">
                        <?php esc_html_e('تازه‌ترین تحلیل‌ها و راهنمای انتخاب مدل‌های فونیکس', 'yktmvm'); ?>
                    </h2>
                </div>
                <?php if ($articlesQuery->have_posts()) : ?>
                    <a class="yktmvm-link-inline" href="<?php echo esc_url($blogUrl); ?>">
                        <span><?php esc_html_e('مشاهده همه مقالات', 'yktmvm'); ?></span>
                        <?php echo ComponentRenderer::icon('arrow-left', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </a>
                <?php endif; ?>
            </header>

            <?php if ($articlesQuery->have_posts()) : ?>
                <div class="yktmvm-grid yktmvm-grid--3">
                    <?php
                    while ($articlesQuery->have_posts()) :
                        $articlesQuery->the_post();
                        yktmvm_component('article-card', ['post_id' => get_the_ID()]);
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
            <?php else : ?>
                <div class="yktmvm-empty-box">
                    <h3 class="yktmvm-empty-box__title"><?php esc_html_e('مقالات تخصصی خودرو به‌زودی منتشر می‌شوند', 'yktmvm'); ?></h3>
                    <p class="yktmvm-empty-box__desc">
                        <?php esc_html_e('مطالب بررسی فنی، راهنمای نگهداری و اخبار بخشنامه‌های فونیکس پس از انتشار در بخش نوشته‌های وردپرس اینجا نمایش داده می‌شوند.', 'yktmvm'); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ((bool) $settings->get('homepage.show_contact_band', true)) : ?>
    <!-- 8. Strategic Deep Ink Contact & Sales Support Band -->
    <section class="yktmvm-section yktmvm-section--cta" aria-labelledby="yktmvm-contact-band-title">
        <div class="yktmvm-container">
            <div class="yktmvm-cta-band">
                <div class="yktmvm-cta-band__copy">
                    <p class="yktmvm-eyebrow yktmvm-eyebrow--sky"><?php esc_html_e('پشتیبانی فروش و مشاوره', 'yktmvm'); ?></p>
                    <h2 id="yktmvm-contact-band-title" class="yktmvm-cta-band__title">
                        <?php esc_html_e('آماده انتخاب خودرو یا ثبت درخواست در نمایندگی فونیکس ۵۰۱ هستید؟', 'yktmvm'); ?>
                    </h2>
                    <p class="yktmvm-cta-band__desc">
                        <?php esc_html_e('مدل مورد نظر خود را انتخاب کنید یا برای گفت‌وگو با کارشناسان نمایندگی اصفهان با ما در ارتباط باشید.', 'yktmvm'); ?>
                    </p>
                </div>
                <div class="yktmvm-cta-band__actions">
                    <a class="yktmvm-btn yktmvm-btn--primary yktmvm-btn--lg" href="<?php echo esc_url($shopUrl); ?>">
                        <span><?php esc_html_e('انتخاب خودرو و ثبت درخواست', 'yktmvm'); ?></span>
                        <?php echo ComponentRenderer::icon('arrow-left', 17); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </a>
                    <a class="yktmvm-btn yktmvm-btn--outline-light yktmvm-btn--lg" href="<?php echo esc_url($contactUrl); ?>">
                        <?php esc_html_e('ارتباط با نمایندگی', 'yktmvm'); ?>
                    </a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php
get_footer();
