<?php
/**
 * FOWNIX 501 Core — Operational Business Settings Admin Page (`yktmvm-core-settings`).
 *
 * Manages theme-independent business configuration (Request workflow, WooCommerce order status,
 * Search query settings, Account operational toggles, Dealership official contact details).
 *
 * @package YktmvmCore\Admin
 */

declare(strict_types=1);

namespace YktmvmCore\Admin;

use YktmvmCore\Settings\CoreSettingsRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class CoreAdminPage
{
    public const PAGE_SLUG     = 'yktmvm-core-settings';
    private const NONCE_ACTION = 'yktmvm_core_save_settings';
    private const NONCE_FIELD  = 'yktmvm_core_settings_nonce';

    public function __construct(private readonly CoreSettingsRepository $settings)
    {
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'registerMenu'], 9);
        add_action('admin_post_yktmvm_core_save_settings', [$this, 'handleSave']);
        add_action('admin_post_yktmvm_core_reset_settings', [$this, 'handleReset']);
    }

    public function registerMenu(): void
    {
        add_menu_page(
            __('تنظیمات عملیاتی فونیکس ۵۰۱', 'yktmvm-core'),
            __('فونیکس ۵۰۱', 'yktmvm-core'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage'],
            'dashicons-car',
            58
        );

        add_submenu_page(
            self::PAGE_SLUG,
            __('تنظیمات عملیاتی و موتور درخواست', 'yktmvm-core'),
            __('تنظیمات عملیاتی', 'yktmvm-core'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    public function handleSave(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('شما مجوز تغییر تنظیمات عملیاتی را ندارید.', 'yktmvm-core'), 403);
        }

        check_admin_referer(self::NONCE_ACTION, self::NONCE_FIELD);

        $activeTab = isset($_POST['yktmvm_core_tab']) ? sanitize_key(wp_unslash((string) $_POST['yktmvm_core_tab'])) : 'request';
        $payload   = isset($_POST['yktmvm_core_settings']) && is_array($_POST['yktmvm_core_settings'])
            ? wp_unslash($_POST['yktmvm_core_settings'])
            : [];

        $tabCheckboxes = [
            'request' => ['request' => ['auto_redirect']],
            'account' => ['account' => ['show_addresses']],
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
            wp_die(esc_html__('شما مجوز بازنشانی تنظیمات را ندارید.', 'yktmvm-core'), 403);
        }
        check_admin_referer('yktmvm_core_reset_settings', 'yktmvm_core_reset_nonce');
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
            'request'    => __('موتور درخواست و سفارش', 'yktmvm-core'),
            'calculator' => __('ماشین‌حساب اقساط', 'yktmvm-core'),
            'search'     => __('موتور جستجوی فارسی', 'yktmvm-core'),
            'account'    => __('حساب کاربری مشتریان', 'yktmvm-core'),
            'contact'    => __('اطلاعات رسمی نمایندگی', 'yktmvm-core'),
        ];

        $activeTab = isset($_GET['tab']) ? sanitize_key(wp_unslash((string) $_GET['tab'])) : 'request';
        if (! array_key_exists($activeTab, $tabs)) {
            $activeTab = 'request';
        }

        $opts  = $this->settings->all();
        $pages = get_pages(['sort_column' => 'post_title']);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('هسته عملیاتی فونیکس ۵۰۱ (yktmvm-core)', 'yktmvm-core'); ?></h1>
            <p class="description">
                <?php esc_html_e('تنظیمات مستقل از قالب برای موتور ثبت درخواست ووکامرس، موتور جستجوی فارسی، پنل مشتریان و اطلاعات تماس رسمی نمایندگی اصفهان.', 'yktmvm-core'); ?>
            </p>

            <?php if (isset($_GET['updated'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('تنظیمات عملیاتی با موفقیت ذخیره شد.', 'yktmvm-core'); ?></p></div>
            <?php endif; ?>
            <?php if (isset($_GET['reset'])) : ?>
                <div class="notice notice-info is-dismissible"><p><?php esc_html_e('تنظیمات عملیاتی به مقادیر پیش‌فرض بازنشانی شد.', 'yktmvm-core'); ?></p></div>
            <?php endif; ?>

            <nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e('بخش‌های تنظیمات عملیاتی', 'yktmvm-core'); ?>">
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
                <input type="hidden" name="action" value="yktmvm_core_save_settings" />
                <input type="hidden" name="yktmvm_core_tab" value="<?php echo esc_attr($activeTab); ?>" />
                <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD); ?>

                <table class="form-table" role="presentation">
                    <?php $this->renderTabFields($activeTab, $opts, is_array($pages) ? $pages : []); ?>
                </table>

                <?php submit_button(__('ذخیره تنظیمات عملیاتی', 'yktmvm-core')); ?>
            </form>

            <hr />
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="yktmvm_core_reset_settings" />
                <?php wp_nonce_field('yktmvm_core_reset_settings', 'yktmvm_core_reset_nonce'); ?>
                <p>
                    <button type="submit" class="button button-secondary">
                        <?php esc_html_e('بازنشانی تنظیمات عملیاتی به پیش‌فرض', 'yktmvm-core'); ?>
                    </button>
                </p>
            </form>
        </div>
        <?php
    }

    /**
     * @param array<string, mixed> $opts
     * @param array<int, \WP_Post> $pages
     */
    private function renderTabFields(string $tab, array $opts, array $pages): void
    {
        if ($tab === 'request') {
            $r = $opts['request'];
            $this->textRow('request', 'action_label', __('متن دکمه اقدام محصول (به‌جای افزودن به سبد خرید)', 'yktmvm-core'), (string) $r['action_label']);
            $this->checkboxRow('request', 'auto_redirect', __('انتقال خودکار به صفحه یکپارچه درخواست پس از کلیک روی «درخواست»', 'yktmvm-core'), (bool) $r['auto_redirect']);
            $this->pageSelectRow('request', 'page_id', __('برگه یکپارچه درخواست (حاوی [yktmvm_request_checkout])', 'yktmvm-core'), (int) $r['page_id'], $pages);
            $this->selectRow('request', 'order_status', __('وضعیت سفارش ثبت‌شده در ووکامرس', 'yktmvm-core'), (string) $r['order_status'], [
                'on-hold' => __('در انتظار بررسی (on-hold — پیشنهادی برای درخواست بدون پرداخت آنلاین)', 'yktmvm-core'),
                'pending' => __('در انتظار پیگیری (pending)', 'yktmvm-core'),
            ]);
            $this->textRow('request', 'page_title', __('عنوان صفحه درخواست', 'yktmvm-core'), (string) $r['page_title'], true);
            $this->textareaRow('request', 'page_intro', __('توضیح کوتاه بالای صفحه درخواست', 'yktmvm-core'), (string) $r['page_intro']);
            $this->textRow('request', 'submit_label', __('متن دکمه ثبت نهایی درخواست', 'yktmvm-core'), (string) $r['submit_label']);
            $this->textareaRow('request', 'privacy_notice', __('متن حریم خصوصی و محرمانگی کد ملی', 'yktmvm-core'), (string) $r['privacy_notice']);
            $this->textareaRow('request', 'success_message', __('پیام موفقیت پس از ثبت سفارش', 'yktmvm-core'), (string) $r['success_message']);
        } elseif ($tab === 'calculator') {
            $calc = $opts['calculator'];
            $this->numberRow('calculator', 'min_down_payment', __('حداقل درصد پیش‌پرداخت (%)', 'yktmvm-core'), (int) $calc['min_down_payment'], 5, 95);
            $this->numberRow('calculator', 'max_down_payment', __('حداکثر درصد پیش‌پرداخت (%)', 'yktmvm-core'), (int) $calc['max_down_payment'], 5, 95);
            $this->numberRow('calculator', 'down_payment_step', __('گام افزایش درصد پیش‌پرداخت (%)', 'yktmvm-core'), (int) $calc['down_payment_step'], 1, 25);
            $this->floatRow('calculator', 'annual_interest_rate', __('نرخ سود سالانه اقساط (%)', 'yktmvm-core'), (float) $calc['annual_interest_rate'], 0, 100);
        } elseif ($tab === 'search') {
            $s = $opts['search'];
            $this->numberRow('search', 'min_chars', __('حداقل تعداد کاراکتر برای جستجوی زنده', 'yktmvm-core'), (int) $s['min_chars'], 1, 5);
            $this->numberRow('search', 'debounce_ms', __('تاخیر بهینه‌سازی درخواست جستجو (میلی‌ثانیه)', 'yktmvm-core'), (int) $s['debounce_ms'], 150, 800);
            $this->numberRow('search', 'results_per_page', __('تعداد نتایج در صفحه جستجو', 'yktmvm-core'), (int) $s['results_per_page'], 4, 24);
        } elseif ($tab === 'account') {
            $a = $opts['account'];
            $this->checkboxRow('account', 'show_addresses', __('نمایش بخش نشانی‌ها در پنل کاربری', 'yktmvm-core'), (bool) $a['show_addresses']);
            $this->textareaRow('account', 'welcome_subtitle', __('توضیح خوش‌آمدگویی پیشخوان کاربری', 'yktmvm-core'), (string) $a['welcome_subtitle']);
        } elseif ($tab === 'contact') {
            $ct = $opts['contact'];
            $this->textRow('dealership', 'city', __('شهر نمایندگی', 'yktmvm-core'), (string) $opts['dealership']['city']);
            $this->textRow('contact', 'phone', __('تلفن رسمی فروش نمایندگی (اختیاری)', 'yktmvm-core'), (string) $ct['phone']);
            $this->textRow('contact', 'support_phone', __('تلفن خدمات پس از فروش (اختیاری)', 'yktmvm-core'), (string) $ct['support_phone']);
            $this->textRow('contact', 'email', __('ایمیل رسمی نمایندگی (اختیاری)', 'yktmvm-core'), (string) $ct['email']);
            $this->textareaRow('contact', 'address', __('نشانی دقیق شوروم اصفهان (اختیاری)', 'yktmvm-core'), (string) $ct['address']);
            $this->textRow('contact', 'working_hours', __('ساعات کاری نمایندگی (اختیاری)', 'yktmvm-core'), (string) $ct['working_hours'], true);
            $this->textRow('contact', 'instagram_url', __('لینک رسمی اینستاگرام', 'yktmvm-core'), (string) $ct['instagram_url'], true);
            $this->textRow('contact', 'telegram_url', __('لینک رسمی تلگرام', 'yktmvm-core'), (string) $ct['telegram_url'], true);
            $this->textRow('contact', 'whatsapp_url', __('لینک رسمی واتساپ', 'yktmvm-core'), (string) $ct['whatsapp_url'], true);
        }
    }

    private function textRow(string $group, string $key, string $label, string $value, bool $large = false): void
    {
        $id  = 'yktmvm_core_' . $group . '_' . $key;
        $cls = $large ? 'large-text' : 'regular-text';
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input type="text" id="' . esc_attr($id) . '" name="yktmvm_core_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']" value="' . esc_attr($value) . '" class="' . esc_attr($cls) . '" />';
        echo '</td></tr>';
    }

    private function textareaRow(string $group, string $key, string $label, string $value): void
    {
        $id = 'yktmvm_core_' . $group . '_' . $key;
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<textarea id="' . esc_attr($id) . '" name="yktmvm_core_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']" rows="3" class="large-text">' . esc_textarea($value) . '</textarea>';
        echo '</td></tr>';
    }

    private function checkboxRow(string $group, string $key, string $label, bool $checked): void
    {
        $id = 'yktmvm_core_' . $group . '_' . $key;
        echo '<tr><th>' . esc_html($label) . '</th><td><label for="' . esc_attr($id) . '">';
        echo '<input type="checkbox" id="' . esc_attr($id) . '" name="yktmvm_core_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']" value="1" ' . checked($checked, true, false) . ' /> ';
        echo esc_html__('فعال', 'yktmvm-core') . '</label></td></tr>';
    }

    private function numberRow(string $group, string $key, string $label, int $value, int $min, int $max): void
    {
        $id = 'yktmvm_core_' . $group . '_' . $key;
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input type="number" id="' . esc_attr($id) . '" name="yktmvm_core_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']" value="' . esc_attr((string) $value) . '" min="' . esc_attr((string) $min) . '" max="' . esc_attr((string) $max) . '" class="small-text" />';
        echo '</td></tr>';
    }

    private function floatRow(string $group, string $key, string $label, float $value, float $min, float $max): void
    {
        $id = 'yktmvm_core_' . $group . '_' . $key;
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<input type="number" step="0.1" id="' . esc_attr($id) . '" name="yktmvm_core_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']" value="' . esc_attr((string) $value) . '" min="' . esc_attr((string) $min) . '" max="' . esc_attr((string) $max) . '" class="small-text" />';
        echo '</td></tr>';
    }

    /**
     * @param array<string, string> $choices
     */
    private function selectRow(string $group, string $key, string $label, string $selected, array $choices): void
    {
        $id = 'yktmvm_core_' . $group . '_' . $key;
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<select id="' . esc_attr($id) . '" name="yktmvm_core_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']">';
        foreach ($choices as $val => $text) {
            echo '<option value="' . esc_attr($val) . '" ' . selected($selected, $val, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select></td></tr>';
    }

    /**
     * @param array<int, \WP_Post> $pages
     */
    private function pageSelectRow(string $group, string $key, string $label, int $selectedId, array $pages): void
    {
        $id = 'yktmvm_core_' . $group . '_' . $key;
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        echo '<select id="' . esc_attr($id) . '" name="yktmvm_core_settings[' . esc_attr($group) . '][' . esc_attr($key) . ']">';
        echo '<option value="0">' . esc_html__('— انتخاب خودکار بر اساس قالب برگه / ووکامرس —', 'yktmvm-core') . '</option>';
        foreach ($pages as $page) {
            echo '<option value="' . esc_attr((string) $page->ID) . '" ' . selected($selectedId, $page->ID, false) . '>' . esc_html($page->post_title) . '</option>';
        }
        echo '</select></td></tr>';
    }
}
