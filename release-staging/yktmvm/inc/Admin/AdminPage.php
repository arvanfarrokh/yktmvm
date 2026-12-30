<?php
/**
 * FOWNIX 501 Theme — Visual & Presentation Administration Interface.
 *
 * Attaches cleanly as a submenu (`فونیکس ۵۰۱ → تنظیمات ظاهری قالب`) under `yktmvm-core`
 * when the companion plugin is active, or falls back to a standalone top-level menu if inactive.
 * Manages ONLY visual, layout, branding, design tokens, mobile UI, and presentation settings.
 *
 * @package Yktmvm\Admin
 */

declare(strict_types=1);

namespace Yktmvm\Admin;

use Yktmvm\Integration\CoreAdapter;

if (! defined('ABSPATH')) {
    exit;
}

final class AdminPage
{
    private const PAGE_SLUG        = 'yktmvm-settings';
    private const CORE_PARENT_SLUG = 'yktmvm-core-settings';
    private const NONCE_ACTION     = 'yktmvm_save_settings';
    private const NONCE_FIELD      = 'yktmvm_settings_nonce';

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly CoreAdapter $core
    ) {
    }

    public function register(): void
    {
        // Priority 20 ensures yktmvm-core's parent menu (priority 9) is registered first
        add_action('admin_menu', [$this, 'registerMenu'], 20);
        add_action('admin_post_yktmvm_save_theme_settings', [$this, 'handleSave']);
        add_action('admin_post_yktmvm_reset_theme_settings', [$this, 'handleReset']);
    }

    public function registerMenu(): void
    {
        if ($this->core->isCoreActive()) {
            add_submenu_page(
                self::CORE_PARENT_SLUG,
                __('تنظیمات ظاهری قالب فونیکس ۵۰۱', 'yktmvm'),
                __('تنظیمات ظاهری قالب', 'yktmvm'),
                'manage_options',
                self::PAGE_SLUG,
                [$this, 'renderPage']
            );
            return;
        }

        add_menu_page(
            __('تنظیمات ظاهری قالب فونیکس ۵۰۱', 'yktmvm'),
            __('فونیکس ۵۰۱', 'yktmvm'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage'],
            'dashicons-car',
            58
        );
    }

    public function handleSave(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('شما مجوز تغییر تنظیمات قالب را ندارید.', 'yktmvm'), 403);
        }

        check_admin_referer(self::NONCE_ACTION, self::NONCE_FIELD);

        $activeTab = isset($_POST['yktmvm_tab']) ? sanitize_key(wp_unslash((string) $_POST['yktmvm_tab'])) : 'branding';
        $payload   = isset($_POST['yktmvm_settings']) && is_array($_POST['yktmvm_settings'])
            ? wp_unslash($_POST['yktmvm_settings'])
            : [];

        $tabCheckboxes = [
            'homepage'      => ['homepage' => ['show_quick_nav', 'show_featured', 'show_intro', 'show_opportunities', 'show_testimonials', 'show_articles', 'show_showroom', 'show_contact_band']],
            'mobile_bar'    => [
                'mobile_bar' => ['enabled', 'show_cart_badge'],
                'search'     => ['enable_overlay'],
            ],
            'brand_archive' => [
                'brand_archive' => ['specs_enabled'],
            ],
            'advanced'      => [
                'performance' => ['disable_block_styles', 'disable_emojis'],
                'seo'         => ['enable_native_meta'],
            ],
        ];

        if (isset($tabCheckboxes[$activeTab])) {
            foreach ($tabCheckboxes[$activeTab] as $group => $keys) {
                if (! isset($payload[$group]) || ! is_array($payload[$group])) {
                    $payload[$group] = [];
                }
                foreach ($keys as $k) {
                    $payload[$group][$k] = ! empty($payload[$group][$k]);
                }
            }
        }

        if ($activeTab === 'brand_archive') {
            if (! isset($payload['brand_archive']) || ! is_array($payload['brand_archive'])) {
                $payload['brand_archive'] = [];
            }

            $rawSpecRows = isset($payload['brand_archive']['spec_attributes']) && is_array($payload['brand_archive']['spec_attributes'])
                ? array_values($payload['brand_archive']['spec_attributes'])
                : [];
            $normalizedSpecs = [];
            foreach ($rawSpecRows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $normalizedSpecs[] = [
                    'key'          => isset($row['key']) && is_scalar($row['key']) ? (string) $row['key'] : '',
                    'enabled'      => ! empty($row['enabled']),
                    'order'        => isset($row['order']) && is_numeric($row['order']) ? (int) $row['order'] : 0,
                    'custom_label' => isset($row['custom_label']) && is_scalar($row['custom_label']) ? (string) $row['custom_label'] : '',
                ];
            }
            $payload['brand_archive']['spec_attributes'] = $normalizedSpecs;

            $rawFaqRows = isset($payload['brand_archive']['fownix_faq_items']) && is_array($payload['brand_archive']['fownix_faq_items'])
                ? array_values($payload['brand_archive']['fownix_faq_items'])
                : [];
            $payload['brand_archive']['fownix_faq_items'] = $rawFaqRows;
        }

        $this->settings->save($payload, true);

        wp_safe_redirect(add_query_arg([
            'page'    => self::PAGE_SLUG,
            'tab'     => $activeTab,
            'updated' => '1',
        ], admin_url('admin.php')));
        exit;
    }

    public function handleReset(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('شما مجوز بازنشانی تنظیمات را ندارید.', 'yktmvm'), 403);
        }
        check_admin_referer('yktmvm_reset_settings', 'yktmvm_reset_nonce');
        $this->settings->reset();

        wp_safe_redirect(add_query_arg([
            'page'  => self::PAGE_SLUG,
            'reset' => '1',
        ], admin_url('admin.php')));
        exit;
    }

    public function renderPage(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $tabs = [
            'branding'      => __('هویت بصری و هیرو', 'yktmvm'),
            'colors'        => __('رنگ‌ها و توکن‌های طراحی', 'yktmvm'),
            'homepage'      => __('بخش‌های صفحه اصلی', 'yktmvm'),
            'mobile_bar'    => __('نوار موبایل و جستجوی لایه‌ای', 'yktmvm'),
            'brand_archive' => __('آرشیو برند فونیکس', 'yktmvm'),
            'pages'         => __('برگه‌های اختصاصی قالب', 'yktmvm'),
            'advanced'      => __('گوتنبرگ انتخابی، عملکرد و سئو', 'yktmvm'),
        ];

        $activeTab = isset($_GET['tab']) ? sanitize_key(wp_unslash((string) $_GET['tab'])) : 'branding';
        if (! array_key_exists($activeTab, $tabs)) {
            $activeTab = 'branding';
        }

        $opts  = $this->settings->all();
        $pages = get_pages(['sort_column' => 'post_title', 'post_status' => 'publish']);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('تنظیمات ظاهری قالب فونیکس ۵۰۱ (yktmvm)', 'yktmvm'); ?></h1>
            <p class="description">
                <?php esc_html_e('این پنل صرفاً تنظیمات بصری، رنگ‌ها، چیدمان صفحه اصلی و رابط کاربری قالب را مدیریت می‌کند.', 'yktmvm'); ?>
                <?php if ($this->core->isCoreActive()) : ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=' . self::CORE_PARENT_SLUG)); ?>">
                        <?php esc_html_e('مدیریت تنظیمات عملیاتی (موتور درخواست، جستجو، حساب کاربری و اطلاعات تماس نمایندگی) ←', 'yktmvm'); ?>
                    </a>
                <?php endif; ?>
            </p>

            <?php if (isset($_GET['updated'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('تنظیمات ظاهری با موفقیت ذخیره شد.', 'yktmvm'); ?></p></div>
            <?php endif; ?>
            <?php if (isset($_GET['reset'])) : ?>
                <div class="notice notice-info is-dismissible"><p><?php esc_html_e('تنظیمات ظاهری به مقادیر پیش‌فرض بازنشانی شد.', 'yktmvm'); ?></p></div>
            <?php endif; ?>

            <nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e('بخش‌های تنظیمات ظاهری', 'yktmvm'); ?>">
                <?php foreach ($tabs as $slug => $label) : ?>
                    <a
                        href="<?php echo esc_url(add_query_arg(['page' => self::PAGE_SLUG, 'tab' => $slug], admin_url('admin.php'))); ?>"
                        class="nav-tab<?php echo $activeTab === $slug ? ' nav-tab-active' : ''; ?>"
                    >
                        <?php echo esc_html($label); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="yktmvm_save_theme_settings" />
                <input type="hidden" name="yktmvm_tab" value="<?php echo esc_attr($activeTab); ?>" />
                <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD); ?>

                <table class="form-table" role="presentation">
                    <?php $this->renderTabFields($activeTab, $opts, is_array($pages) ? $pages : []); ?>
                </table>

                <?php submit_button(__('ذخیره تنظیمات این بخش', 'yktmvm')); ?>
            </form>

            <hr />
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="yktmvm_reset_theme_settings" />
                <?php wp_nonce_field('yktmvm_reset_settings', 'yktmvm_reset_nonce'); ?>
                <p>
                    <button type="submit" class="button button-secondary">
                        <?php esc_html_e('بازنشانی تنظیمات ظاهری به پیش‌فرض کارخانه', 'yktmvm'); ?>
                    </button>
                </p>
            </form>
        </div>
        <?php
    }

    /**
     * @param array<string, mixed>  $opts
     * @param array<int, \WP_Post>  $pages
     */
    private function renderTabFields(string $tab, array $opts, array $pages): void
    {
        if ($tab === 'branding') {
            $b = $opts['branding'];
            $this->textRow('branding', 'brand_name', __('نام برند در هدر و فوتر', 'yktmvm'), (string) $b['brand_name']);
            $this->textRow('branding', 'hero_eyebrow', __('برچسب بالای هیرو', 'yktmvm'), (string) $b['hero_eyebrow']);
            $this->textRow('branding', 'hero_headline', __('تیتر اصلی هیرو', 'yktmvm'), (string) $b['hero_headline'], true);
            $this->textareaRow('branding', 'hero_subtitle', __('توضیح زیرتیتر هیرو', 'yktmvm'), (string) $b['hero_subtitle']);
            $this->textRow('branding', 'hero_primary_cta', __('متن دکمه اصلی هیرو', 'yktmvm'), (string) $b['hero_primary_cta']);
            $this->textRow('branding', 'hero_secondary_cta', __('متن دکمه دوم هیرو', 'yktmvm'), (string) $b['hero_secondary_cta']);
            $this->textRow('branding', 'hero_image_url', __('نشانی تصویر اختصاصی هیرو (اختیاری)', 'yktmvm'), (string) $b['hero_image_url'], true, __('در صورت خالی بودن، تصویر پیش‌فرض استودیویی نمایش داده می‌شود.', 'yktmvm'));
            $this->textRow('branding', 'showroom_image_url', __('نشانی تصویر شوروم نمایندگی (اختیاری)', 'yktmvm'), (string) $b['showroom_image_url'], true);
            $this->textareaRow('branding', 'footer_description', __('معرفی کوتاه فوتر', 'yktmvm'), (string) $b['footer_description']);
        } elseif ($tab === 'colors') {
            $c = $opts['colors'];
            $this->colorRow('colors', 'primary', __('آبی اصلی برند (Brand Blue)', 'yktmvm'), (string) $c['primary']);
            $this->colorRow('colors', 'navy', __('سرمه‌ای عمیق / تیترها (Deep Ink)', 'yktmvm'), (string) $c['navy']);
            $this->colorRow('colors', 'electric', __('آبی آسمانی مکمل (Accent Sky Blue)', 'yktmvm'), (string) $c['electric']);
            $this->colorRow('colors', 'surface', __('سطوح روشن ثانویه (Soft Surface)', 'yktmvm'), (string) $c['surface']);
            $this->colorRow('colors', 'charcoal', __('رنگ متن اصلی (Body Ink)', 'yktmvm'), (string) $c['charcoal']);
            $this->colorRow('colors', 'accent', __('رنگ تأکید بخش‌های تیره (Accent)', 'yktmvm'), (string) $c['accent']);
        } elseif ($tab === 'homepage') {
            $h = $opts['homepage'];
            $this->checkboxRow('homepage', 'show_quick_nav', __('نمایش نوار دسترسی سریع خدمات و درخواست', 'yktmvm'), (bool) $h['show_quick_nav']);
            $this->checkboxRow('homepage', 'show_featured', __('نمایش خودروهای شاخص فونیکس', 'yktmvm'), (bool) $h['show_featured']);
            $this->numberRow('homepage', 'featured_count', __('تعداد خودروهای شاخص صفحه اصلی', 'yktmvm'), (int) $h['featured_count'], 3, 12);
            $this->checkboxRow('homepage', 'show_intro', __('نمایش بخش معرفی نمایندگی ۵۰۱', 'yktmvm'), (bool) $h['show_intro']);
            $this->checkboxRow('homepage', 'show_opportunities', __('نمایش بخش ثبت‌نام، سرویس و طرح جایگزینی', 'yktmvm'), (bool) $h['show_opportunities']);
            $this->checkboxRow('homepage', 'show_testimonials', __('نمایش دیدگاه‌های تاییدشده مشتریان (در صورت ثبت)', 'yktmvm'), (bool) $h['show_testimonials']);
            $this->textareaRow(
                'homepage',
                'verified_testimonials',
                __('دیدگاه‌های واقعی مشتریان (هر خط: متن | نام | مدل خودرو)', 'yktmvm'),
                (string) $h['verified_testimonials'],
                __('در صورت خالی بودن، هیچ دیدگاه ساختگی نمایش داده نمی‌شود.', 'yktmvm')
            );
            $this->checkboxRow('homepage', 'show_articles', __('نمایش مقالات مجله خودرو', 'yktmvm'), (bool) $h['show_articles']);
            $this->checkboxRow('homepage', 'show_showroom', __('نمایش گالری معماری شوروم', 'yktmvm'), (bool) $h['show_showroom']);
            $this->checkboxRow('homepage', 'show_contact_band', __('نمایش نوار پشتیبانی فروش و تماس', 'yktmvm'), (bool) $h['show_contact_band']);
        } elseif ($tab === 'mobile_bar') {
            $m = $opts['mobile_bar'];
            $s = $opts['search'];
            $this->checkboxRow('mobile_bar', 'enabled', __('فعال‌سازی نوار ناوبری پایین موبایل', 'yktmvm'), (bool) $m['enabled']);
            $this->checkboxRow('mobile_bar', 'show_cart_badge', __('نمایش شمارنده زنده اقلام سبد درخواست در نوار موبایل', 'yktmvm'), (bool) $m['show_cart_badge']);
            $this->checkboxRow('search', 'enable_overlay', __('فعال‌سازی رابط لایه‌ای جستجوی زنده (Search Overlay) در هدر و موبایل', 'yktmvm'), (bool) $s['enable_overlay']);
        } elseif ($tab === 'brand_archive') {
            $ba = $opts['brand_archive'];
            $p  = $opts['pages'];

            $this->pageSelectRow(
                'pages',
                'sales_conditions_id',
                __('برگه شرایط فروش (بخش شرایط فروش آرشیو فونیکس)', 'yktmvm'),
                (int) $p['sales_conditions_id'],
                $pages,
                __('— انتخاب نشده (بخش شرایط فروش مخفی می‌ماند) —', 'yktmvm'),
                __('برگه منتشرشده شرایط فروش را انتخاب کنید. در صورت انتخاب نشدن یا حذف/پیش‌نویس شدن این برگه، بخش شرایط فروش نمایش داده نمی‌شود و هیچ لینک جایگزین فرضی استفاده نخواهد شد.', 'yktmvm')
            );

            $this->checkboxRow(
                'brand_archive',
                'specs_enabled',
                __('فعال‌سازی نمایش مشخصات فنی روی کارت خودروهای آرشیو فونیکس', 'yktmvm'),
                (bool) $ba['specs_enabled']
            );
            $this->numberRow(
                'brand_archive',
                'max_card_specs',
                __('حداکثر تعداد مشخصات فنی قابل نمایش روی هر کارت', 'yktmvm'),
                (int) $ba['max_card_specs'],
                1,
                6
            );

            $this->renderBrandArchiveSpecsRow(
                is_array($ba['spec_attributes']) ? $ba['spec_attributes'] : []
            );

            $this->textRow(
                'brand_archive',
                'fownix_hero_image_url',
                __('نشانی تصویر جایگزین بخش معرفی فونیکس (اختیاری)', 'yktmvm'),
                (string) $ba['fownix_hero_image_url'],
                true,
                __('صرفاً به‌عنوان مقدار جایگزین در نبود تصویر شاخص برند استفاده می‌شود. به‌صورت پیش‌فرض خالی است.', 'yktmvm')
            );
            $this->textareaRow(
                'brand_archive',
                'fownix_hero_intro',
                __('متن جایگزین معرفی برند فونیکس (اختیاری)', 'yktmvm'),
                (string) $ba['fownix_hero_intro'],
                __('در صورت خالی بودن، توضیح ثبت‌شده روی ترم برند استفاده می‌شود و متن فرضی تولید نخواهد شد.', 'yktmvm')
            );

            $this->renderBrandArchiveFaqRow(
                is_array($ba['fownix_faq_items']) ? $ba['fownix_faq_items'] : []
            );
        } elseif ($tab === 'pages') {
            $p = $opts['pages'];
            $this->pageSelectRow('pages', 'services_id', __('برگه خدمات نمایندگی', 'yktmvm'), (int) $p['services_id'], $pages);
            $this->pageSelectRow('pages', 'about_id', __('برگه درباره نمایندگی', 'yktmvm'), (int) $p['about_id'], $pages);
            $this->pageSelectRow('pages', 'contact_id', __('برگه تماس با ما', 'yktmvm'), (int) $p['contact_id'], $pages);
            $this->pageSelectRow(
                'pages',
                'sales_conditions_id',
                __('برگه شرایط فروش (آرشیو فونیکس)', 'yktmvm'),
                (int) $p['sales_conditions_id'],
                $pages,
                __('— انتخاب نشده (بخش شرایط فروش مخفی می‌ماند) —', 'yktmvm'),
                __('صرفاً برگه‌های منتشرشده معتبر هستند. در صورت خالی بودن یا عدم انتشار، بخش شرایط فروش در آرشیو فونیکس مخفی خواهد ماند.', 'yktmvm')
            );
        } elseif ($tab === 'advanced') {
            $pf  = $opts['performance'];
            $seo = $opts['seo'];
            $this->checkboxRow(
                'performance',
                'disable_block_styles',
                __('پشتیبانی انتخابی گوتنبرگ (حذف استایل بلوک در صفحات فروشگاهی/اختصاصی و حفظ کامل آن در مقالات و برگه‌های محتوایی)', 'yktmvm'),
                (bool) $pf['disable_block_styles']
            );
            $this->checkboxRow('performance', 'disable_emojis', __('غیرفعال‌سازی اسکریپت‌های Emoji پیش‌فرض وردپرس', 'yktmvm'), (bool) $pf['disable_emojis']);
            $this->checkboxRow('seo', 'enable_native_meta', __('تولید متاتگ‌ها و Schema AutoDealer (در نبود افزونه سئو)', 'yktmvm'), (bool) $seo['enable_native_meta']);
            $this->textareaRow('seo', 'home_description', __('توضیحات متا (Meta Description) صفحه اصلی', 'yktmvm'), (string) $seo['home_description']);
        }
    }

    /**
     * Renders dynamic WooCommerce attribute visibility and ordering rows (global `pa_*` + discovered custom).
     *
     * @param array<int, array{key: string, enabled: bool, order: int, custom_label: string}> $savedSpecs
     */
    private function renderBrandArchiveSpecsRow(array $savedSpecs): void
    {
        $available = $this->core->getAvailableSpecificationAttributes(true);

        $rows     = [];
        $seenKeys = [];
        $nextOrd  = 10;

        // Preserve saved attributes first (in saved display order) so previously configured keys are never dropped.
        $availByKey = [];
        foreach ($available as $attr) {
            $availByKey[$attr['key']] = $attr;
        }

        foreach ($savedSpecs as $item) {
            $key = (string) $item['key'];
            if ($key === '' || isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;
            $meta           = $availByKey[$key] ?? null;
            $rows[]         = [
                'key'          => $key,
                'label'        => is_array($meta) ? (string) $meta['label'] : $key,
                'source'       => is_array($meta) ? (string) $meta['source'] : (str_starts_with($key, 'custom:') ? 'custom' : 'global'),
                'enabled'      => ! empty($item['enabled']),
                'order'        => (int) $item['order'],
                'custom_label' => (string) $item['custom_label'],
            ];
            $nextOrd = max($nextOrd, (int) $item['order'] + 10);
        }

        // Append newly discovered WooCommerce global/custom attributes that are not yet saved.
        foreach ($available as $attr) {
            $key = $attr['key'];
            if (isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;
            $rows[]         = [
                'key'          => $key,
                'label'        => $attr['label'],
                'source'       => $attr['source'],
                'enabled'      => false,
                'order'        => $nextOrd,
                'custom_label' => '',
            ];
            $nextOrd += 10;
        }

        echo '<tr><th>' . esc_html__('انتخاب و ترتیب نمایش ویژگی‌های فنی ووکامرس', 'yktmvm') . '</th><td>';

        if (empty($rows)) {
            echo '<p class="description">';
            if (! $this->core->isCoreActive()) {
                esc_html_e('برای شناسایی خودکار ویژگی‌های فنی ووکامرس، افزونه هسته (yktmvm-core) باید فعال باشد.', 'yktmvm');
            } else {
                esc_html_e('هیچ ویژگی سراسری یا اختصاصی ثبت‌شده‌ای در محصولات ووکامرس یافت نشد. پس از تعریف ویژگی‌ها در ووکامرس، این فهرست به‌صورت خودکار به‌روزرسانی می‌شود.', 'yktmvm');
            }
            echo '</p></td></tr>';
            return;
        }

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th scope="col">' . esc_html__('نمایش', 'yktmvm') . '</th>';
        echo '<th scope="col">' . esc_html__('ویژگی ووکامرس', 'yktmvm') . '</th>';
        echo '<th scope="col">' . esc_html__('نوع ویژگی', 'yktmvm') . '</th>';
        echo '<th scope="col">' . esc_html__('ترتیب نمایش', 'yktmvm') . '</th>';
        echo '<th scope="col">' . esc_html__('برچسب کوتاه اختیاری', 'yktmvm') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($rows as $idx => $row) {
            $prefix      = 'yktmvm_settings[brand_archive][spec_attributes][' . (int) $idx . ']';
            $sourceLabel = $row['source'] === 'custom'
                ? __('اختصاصی محصول', 'yktmvm')
                : __('سراسری ووکامرس', 'yktmvm');

            echo '<tr>';
            echo '<td>';
            echo '<input type="hidden" name="' . esc_attr($prefix . '[key]') . '" value="' . esc_attr($row['key']) . '" />';
            echo '<input type="checkbox" name="' . esc_attr($prefix . '[enabled]') . '" value="1" ' . checked($row['enabled'], true, false) . ' />';
            echo '</td>';
            echo '<td><strong>' . esc_html($row['label']) . '</strong><br /><code>' . esc_html($row['key']) . '</code></td>';
            echo '<td>' . esc_html($sourceLabel) . '</td>';
            echo '<td><input type="number" name="' . esc_attr($prefix . '[order]') . '" value="' . esc_attr((string) $row['order']) . '" min="0" max="999" class="small-text" /></td>';
            echo '<td><input type="text" name="' . esc_attr($prefix . '[custom_label]') . '" value="' . esc_attr($row['custom_label']) . '" class="regular-text" placeholder="' . esc_attr($row['label']) . '" /></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '<p class="description">' . esc_html__('ویژگی‌های فعال‌شده بر اساس عدد «ترتیب نمایش» (از کم به زیاد) مرتب می‌شوند. ویژگی‌های بدون مقدار در هر خودرو به‌طور خودکار نادیده گرفته می‌شوند.', 'yktmvm') . '</p>';
        echo '</td></tr>';
    }

    /**
     * Renders owner-configurable FAQ entries (strictly empty by default — zero fabricated entries).
     *
     * @param array<int, array{question: string, answer: string}> $faqItems
     */
    private function renderBrandArchiveFaqRow(array $faqItems): void
    {
        $rows = $faqItems;
        // Provide two blank slots so administrators can add verified Q&A entries without custom JS.
        $rows[] = ['question' => '', 'answer' => ''];
        $rows[] = ['question' => '', 'answer' => ''];

        echo '<tr><th>' . esc_html__('پرسش‌های متداول تاییدشده آرشیو فونیکس', 'yktmvm') . '</th><td>';
        foreach ($rows as $idx => $item) {
            $prefix = 'yktmvm_settings[brand_archive][fownix_faq_items][' . (int) $idx . ']';
            echo '<fieldset class="card">';
            echo '<p><label><strong>' . esc_html(sprintf(__('پرسش %d', 'yktmvm'), $idx + 1)) . '</strong><br />';
            echo '<input type="text" name="' . esc_attr($prefix . '[question]') . '" value="' . esc_attr((string) $item['question']) . '" class="large-text" /></label></p>';
            echo '<p><label><strong>' . esc_html__('پاسخ تاییدشده', 'yktmvm') . '</strong><br />';
            echo '<textarea name="' . esc_attr($prefix . '[answer]') . '" rows="2" class="large-text">' . esc_textarea((string) $item['answer']) . '</textarea></label></p>';
            echo '</fieldset>';
        }
        echo '<p class="description">' . esc_html__('صرفاً پرسش‌ها و پاسخ‌های تاییدشده توسط مالک پروژه را وارد کنید. ردیف‌های خالی به‌طور خودکار نادیده گرفته می‌شوند و در صورت خالی بودن فهرست، بخش پرسش‌های متداول بدون محتوای ساختگی مخفی می‌ماند.', 'yktmvm') . '</p>';
        echo '</td></tr>';
    }

    private function textRow(string $group, string $key, string $label, string $value, bool $large = false, string $desc = ''): void
    {
        $id  = 'yktmvm_' . $group . '_' . $key;
        $cls = $large ? 'large-text' : 'regular-text';
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input type="text" id="' . esc_attr($id) . '" name="yktmvm_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']" value="' . esc_attr($value) . '" class="' . esc_attr($cls) . '" />';
        if ($desc !== '') {
            echo '<p class="description">' . esc_html($desc) . '</p>';
        }
        echo '</td></tr>';
    }

    private function textareaRow(string $group, string $key, string $label, string $value, string $desc = ''): void
    {
        $id = 'yktmvm_' . $group . '_' . $key;
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<textarea id="' . esc_attr($id) . '" name="yktmvm_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']" rows="3" class="large-text">' . esc_textarea($value) . '</textarea>';
        if ($desc !== '') {
            echo '<p class="description">' . esc_html($desc) . '</p>';
        }
        echo '</td></tr>';
    }

    private function colorRow(string $group, string $key, string $label, string $value): void
    {
        $id = 'yktmvm_' . $group . '_' . $key;
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input type="color" id="' . esc_attr($id) . '" name="yktmvm_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']" value="' . esc_attr($value) . '" /> ';
        echo '<code>' . esc_html($value) . '</code>';
        echo '</td></tr>';
    }

    private function checkboxRow(string $group, string $key, string $label, bool $checked): void
    {
        $id = 'yktmvm_' . $group . '_' . $key;
        echo '<tr><th>' . esc_html($label) . '</th><td><label for="' . esc_attr($id) . '">';
        echo '<input type="checkbox" id="' . esc_attr($id) . '" name="yktmvm_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']" value="1" ' . checked($checked, true, false) . ' /> ';
        echo esc_html__('فعال', 'yktmvm') . '</label></td></tr>';
    }

    private function numberRow(string $group, string $key, string $label, int $value, int $min, int $max): void
    {
        $id = 'yktmvm_' . $group . '_' . $key;
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input type="number" id="' . esc_attr($id) . '" name="yktmvm_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']" value="' . esc_attr((string) $value) . '" min="' . esc_attr((string) $min) . '" max="' . esc_attr((string) $max) . '" class="small-text" />';
        echo '</td></tr>';
    }

    /**
     * @param array<int, \WP_Post> $pages
     */
    private function pageSelectRow(
        string $group,
        string $key,
        string $label,
        int $selectedId,
        array $pages,
        string $emptyLabel = '',
        string $desc = ''
    ): void {
        $id           = 'yktmvm_' . $group . '_' . $key;
        $defaultLabel = $emptyLabel !== '' ? $emptyLabel : __('— انتخاب خودکار بر اساس قالب برگه —', 'yktmvm');

        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<select id="' . esc_attr($id) . '" name="yktmvm_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']">';
        echo '<option value="0">' . esc_html($defaultLabel) . '</option>';
        foreach ($pages as $page) {
            echo '<option value="' . esc_attr((string) $page->ID) . '" ' . selected($selectedId, $page->ID, false) . '>' . esc_html($page->post_title) . '</option>';
        }
        echo '</select>';
        if ($desc !== '') {
            echo '<p class="description">' . esc_html($desc) . '</p>';
        }
        echo '</td></tr>';
    }
}
