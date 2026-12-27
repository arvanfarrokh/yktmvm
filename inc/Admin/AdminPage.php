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
            'homepage'   => ['homepage' => ['show_quick_nav', 'show_featured', 'show_intro', 'show_opportunities', 'show_testimonials', 'show_articles', 'show_showroom', 'show_contact_band']],
            'mobile_bar' => [
                'mobile_bar' => ['enabled', 'show_cart_badge'],
                'search'     => ['enable_overlay'],
            ],
            'advanced'   => [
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
            'branding'   => __('هویت بصری و هیرو', 'yktmvm'),
            'colors'     => __('رنگ‌ها و توکن‌های طراحی', 'yktmvm'),
            'homepage'   => __('بخش‌های صفحه اصلی', 'yktmvm'),
            'mobile_bar' => __('نوار موبایل و جستجوی لایه‌ای', 'yktmvm'),
            'pages'      => __('برگه‌های اختصاصی قالب', 'yktmvm'),
            'advanced'   => __('گوتنبرگ انتخابی، عملکرد و سئو', 'yktmvm'),
        ];

        $activeTab = isset($_GET['tab']) ? sanitize_key(wp_unslash((string) $_GET['tab'])) : 'branding';
        if (! array_key_exists($activeTab, $tabs)) {
            $activeTab = 'branding';
        }

        $opts  = $this->settings->all();
        $pages = get_pages(['sort_column' => 'post_title']);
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
        } elseif ($tab === 'pages') {
            $p = $opts['pages'];
            $this->pageSelectRow('pages', 'services_id', __('برگه خدمات نمایندگی', 'yktmvm'), (int) $p['services_id'], $pages);
            $this->pageSelectRow('pages', 'about_id', __('برگه درباره نمایندگی', 'yktmvm'), (int) $p['about_id'], $pages);
            $this->pageSelectRow('pages', 'contact_id', __('برگه تماس با ما', 'yktmvm'), (int) $p['contact_id'], $pages);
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
    private function pageSelectRow(string $group, string $key, string $label, int $selectedId, array $pages): void
    {
        $id = 'yktmvm_' . $group . '_' . $key;
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<select id="' . esc_attr($id) . '" name="yktmvm_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']">';
        echo '<option value="0">' . esc_html__('— انتخاب خودکار بر اساس قالب برگه —', 'yktmvm') . '</option>';
        foreach ($pages as $page) {
            echo '<option value="' . esc_attr((string) $page->ID) . '" ' . selected($selectedId, $page->ID, false) . '>' . esc_html($page->post_title) . '</option>';
        }
        echo '</select></td></tr>';
    }
}
