<?php
/**
 * FOWNIX 501 Core — WooCommerce Product Car Metadata Admin Meta Box.
 *
 * Registers and saves canonical vehicle-specific product fields on the WooCommerce
 * Product editor (`post_type = product`), delegating persistence to `CarProductMeta`.
 *
 * @package YktmvmCore\Admin
 */

declare(strict_types=1);

namespace YktmvmCore\Admin;

use YktmvmCore\Domain\Car\CarProductMeta;
use YktmvmCore\Domain\Catalog\CatalogService;

if (! defined('ABSPATH')) {
    exit;
}

final class CarProductMetaBox
{
    public const META_BOX_ID    = 'yktmvm_car_product_meta';
    private const NONCE_ACTION  = 'yktmvm_save_car_product_meta';
    private const NONCE_FIELD   = 'yktmvm_car_product_meta_nonce';
    private const NOTICE_PREFIX = 'yktmvm_car_meta_notice_';

    public function __construct(private readonly CarProductMeta $carMeta)
    {
    }

    public function register(): void
    {
        add_action('add_meta_boxes', [$this, 'registerMetaBox']);
        add_action('save_post_product', [$this, 'saveMetaBox'], 20, 2);
        add_action('admin_notices', [$this, 'renderAdminNotices']);
    }

    public function registerMetaBox(): void
    {
        if (! current_user_can('edit_products')) {
            return;
        }

        add_meta_box(
            self::META_BOX_ID,
            __('اطلاعات تکمیلی خودرو', 'yktmvm-core'),
            [$this, 'renderMetaBox'],
            'product',
            'normal',
            'high'
        );
    }

    public function renderAdminNotices(): void
    {
        if (! is_admin() || ! current_user_can('edit_products')) {
            return;
        }

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (! ($screen instanceof \WP_Screen) || $screen->post_type !== 'product') {
            return;
        }

        $postId = isset($_GET['post']) ? absint($_GET['post']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post ID for current edit screen notice lookup.
        $userId = get_current_user_id();
        if ($postId <= 0 || $userId <= 0) {
            return;
        }

        $transientKey = self::NOTICE_PREFIX . $userId . '_' . $postId;
        $notices      = get_transient($transientKey);
        if (! is_array($notices) || empty($notices)) {
            return;
        }

        delete_transient($transientKey);

        foreach ($notices as $notice) {
            if (! is_array($notice) || empty($notice['message'])) {
                continue;
            }
            $type = (isset($notice['type']) && $notice['type'] === 'error') ? 'notice-error' : 'notice-warning';
            echo '<div class="notice ' . esc_attr($type) . ' is-dismissible"><p>' . esc_html((string) $notice['message']) . '</p></div>';
        }
    }

    public function renderMetaBox(mixed $post): void
    {
        if (! ($post instanceof \WP_Post) || ! current_user_can('edit_post', $post->ID)) {
            return;
        }

        wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD);

        $data                = $this->carMeta->getAll($post->ID);
        $plansLines          = implode("\n", $data['purchase_plans']);
        $salesOptions        = CarProductMeta::getAllowedSalesTypes();
        $availabilityOptions = CarProductMeta::getAllowedAvailabilityStatuses();
        $priceStatusOptions  = CarProductMeta::getAllowedPriceStatuses();
        $priceIntegrity      = $this->carMeta->evaluateNativePriceIntegrity($post->ID);
        $currencySymbol      = function_exists('get_woocommerce_currency_symbol')
            ? trim(wp_strip_all_tags((string) get_woocommerce_currency_symbol()))
            : '';
        ?>
        <div class="yktmvm-car-meta-box">
            <p>
                <label for="yktmvm_car_other_name">
                    <strong><?php esc_html_e('نام دیگر محصول', 'yktmvm-core'); ?></strong>
                </label>
            </p>
            <input
                type="text"
                id="yktmvm_car_other_name"
                name="yktmvm_car_other_name"
                class="widefat"
                value="<?php echo esc_attr($data['other_name']); ?>"
            />

            <hr />

            <p>
                <label for="yktmvm_car_availability_status">
                    <strong><?php esc_html_e('وضعیت عرضه خودرو', 'yktmvm-core'); ?></strong>
                </label>
            </p>
            <select
                id="yktmvm_car_availability_status"
                name="yktmvm_car_availability_status"
                class="regular-text"
            >
                <?php foreach ($availabilityOptions as $slug => $option) : ?>
                    <option value="<?php echo esc_attr($slug); ?>" <?php selected($data['availability_status'], $slug); ?>>
                        <?php echo esc_html($option['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="description">
                <?php esc_html_e('وضعیت عرضه خودرو توسط نمایندگی را مشخص می‌کند و مستقل از موجودی فیزیکی انبار است.', 'yktmvm-core'); ?>
            </p>

            <hr />

            <p>
                <label for="yktmvm_car_price_status">
                    <strong><?php esc_html_e('وضعیت قیمت نمایندگی', 'yktmvm-core'); ?></strong>
                </label>
            </p>
            <select
                id="yktmvm_car_price_status"
                name="yktmvm_car_price_status"
                class="regular-text"
            >
                <?php foreach ($priceStatusOptions as $slug => $option) : ?>
                    <option value="<?php echo esc_attr($slug); ?>" <?php selected($data['price_status'], $slug); ?>>
                        <?php echo esc_html($option['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="description">
                <?php esc_html_e('وضعیت اعتبار و به‌روزرسانی قیمت نمایندگی را مشخص می‌کند. انتخاب قیمت معتبر باید پس از بررسی و تأیید قیمت انجام شود.', 'yktmvm-core'); ?>
            </p>
            <?php if ($priceIntegrity['has_integrity_error']) : ?>
                <div class="notice notice-warning inline" role="alert">
                    <p><?php echo esc_html($priceIntegrity['integrity_error_message']); ?></p>
                </div>
            <?php endif; ?>

            <hr />

            <p>
                <label for="yktmvm_car_market_price">
                    <strong>
                        <?php
                        echo esc_html__('قیمت بازار', 'yktmvm-core');
                        if ($currencySymbol !== '') {
                            echo ' (' . esc_html($currencySymbol) . ')';
                        }
                        ?>
                    </strong>
                </label>
            </p>
            <input
                type="text"
                inputmode="decimal"
                id="yktmvm_car_market_price"
                name="yktmvm_car_market_price"
                class="regular-text"
                dir="ltr"
                value="<?php echo esc_attr($data['market_price']); ?>"
                placeholder="<?php esc_attr_e('مثال: 2450000000', 'yktmvm-core'); ?>"
            />
            <p class="description">
                <?php esc_html_e('قیمت بازار خودرو را مستقل از قیمت نمایندگی ثبت می‌کند. این مقدار در محاسبات خرید و اقساط استفاده نمی‌شود. برای پاک کردن فیلد آن را خالی بگذارید.', 'yktmvm-core'); ?>
            </p>

            <hr />

            <p>
                <label for="yktmvm_car_registration_open">
                    <input
                        type="checkbox"
                        id="yktmvm_car_registration_open"
                        name="yktmvm_car_registration_open"
                        value="1"
                        <?php checked($data['registration_open'], true); ?>
                    />
                    <strong><?php esc_html_e('ثبت‌نام فعال (نمایش در بخش ویژه خودروهای قابل ثبت‌نام)', 'yktmvm-core'); ?></strong>
                </label>
            </p>
            <p class="description">
                <?php esc_html_e('به‌صورت پیش‌فرض غیرفعال است. تنها خودروهایی که این گزینه برای آن‌ها فعال شود در بخش ویژه خودروهای قابل ثبت‌نام نمایش داده می‌شوند.', 'yktmvm-core'); ?>
            </p>

            <hr />

            <fieldset>
                <legend>
                    <strong><?php esc_html_e('انواع شرایط فروش', 'yktmvm-core'); ?></strong>
                </legend>
                <ul class="yktmvm-car-sales-types">
                    <?php foreach ($salesOptions as $slug => $option) :
                        $fieldId   = 'yktmvm_car_sales_type_' . $slug;
                        $isChecked = in_array($slug, $data['sales_types'], true);
                        ?>
                        <li>
                            <label for="<?php echo esc_attr($fieldId); ?>">
                                <input
                                    type="checkbox"
                                    id="<?php echo esc_attr($fieldId); ?>"
                                    name="yktmvm_car_sales_type[]"
                                    value="<?php echo esc_attr($slug); ?>"
                                    <?php checked($isChecked, true); ?>
                                />
                                <span><?php echo esc_html($option['label']); ?></span>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="description">
                    <?php esc_html_e('می‌توانید یک یا چند نوع فروش را هم‌زمان انتخاب کنید. اگر موردی انتخاب نشود، هیچ نشان شرایط فروشی برای این خودرو نمایش داده نمی‌شود. این فیلد مستقل از تنظیمات ماشین‌حساب اقساط است.', 'yktmvm-core'); ?>
                </p>
            </fieldset>

            <hr />

            <p>
                <label for="yktmvm_car_sales_desc">
                    <strong><?php esc_html_e('توضیحات فروش', 'yktmvm-core'); ?></strong>
                </label>
            </p>
            <?php
            wp_editor(
                $data['sales_desc'],
                'yktmvm_car_sales_desc',
                [
                    'textarea_name' => 'yktmvm_car_sales_desc',
                    'textarea_rows' => 6,
                    'media_buttons' => true,
                ]
            );
            ?>

            <hr />

            <p>
                <label for="yktmvm_car_installment">
                    <input
                        type="checkbox"
                        id="yktmvm_car_installment"
                        name="yktmvm_car_installment"
                        value="1"
                        <?php checked($data['installment'], true); ?>
                    />
                    <?php esc_html_e('محاسبه اقساط دارد', 'yktmvm-core'); ?>
                </label>
            </p>

            <hr />

            <p>
                <label for="yktmvm_car_purchase_plans">
                    <strong><?php esc_html_e('طرح‌های خرید (هر طرح در یک خط)', 'yktmvm-core'); ?></strong>
                </label>
            </p>
            <textarea
                id="yktmvm_car_purchase_plans"
                name="yktmvm_car_purchase_plans"
                class="widefat"
                rows="3"
                placeholder="<?php esc_attr_e('مثال: فروش اقساطی ۱۲ تا ۶۰ ماهه', 'yktmvm-core'); ?>"
            ><?php echo esc_textarea($plansLines); ?></textarea>
            <p class="description">
                <?php esc_html_e('این موارد در بخش «طرح خرید» ماشین‌حساب اقساط نمایش داده می‌شوند.', 'yktmvm-core'); ?>
            </p>

            <hr />

            <p>
                <label for="yktmvm_car_catalog_link">
                    <strong><?php esc_html_e('لینک کاتالوگ', 'yktmvm-core'); ?></strong>
                </label>
            </p>
            <input
                type="url"
                id="yktmvm_car_catalog_link"
                name="yktmvm_car_catalog_link"
                class="widefat"
                dir="ltr"
                value="<?php echo esc_url($data['catalog_link']); ?>"
                placeholder="https://example.com/catalog.pdf"
            />
        </div>
        <?php
    }

    public function saveMetaBox(int $postId, mixed $post = null): void
    {
        if (
            ! isset($_POST[self::NONCE_FIELD]) ||
            ! is_string($_POST[self::NONCE_FIELD]) ||
            ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_FIELD])), self::NONCE_ACTION)
        ) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (wp_is_post_revision($postId) || wp_is_post_autosave($postId)) {
            return;
        }

        if (get_post_type($postId) !== 'product') {
            return;
        }

        if (! current_user_can('edit_post', $postId)) {
            return;
        }

        $notices       = [];
        $rawSalesTypes = [];
        if (isset($_POST['yktmvm_car_sales_type']) && is_array($_POST['yktmvm_car_sales_type'])) {
            $rawSalesTypes = wp_unslash($_POST['yktmvm_car_sales_type']);
        }

        $payload = [
            'installment'       => isset($_POST['yktmvm_car_installment']),
            'registration_open' => isset($_POST['yktmvm_car_registration_open']),
            'sales_types'       => $rawSalesTypes,
        ];

        if (isset($_POST['yktmvm_car_other_name']) && is_string($_POST['yktmvm_car_other_name'])) {
            $payload['other_name'] = wp_unslash($_POST['yktmvm_car_other_name']);
        }

        if (isset($_POST['yktmvm_car_sales_desc']) && is_string($_POST['yktmvm_car_sales_desc'])) {
            $payload['sales_desc'] = wp_unslash($_POST['yktmvm_car_sales_desc']);
        }

        if (isset($_POST['yktmvm_car_purchase_plans']) && is_string($_POST['yktmvm_car_purchase_plans'])) {
            $payload['purchase_plans'] = wp_unslash($_POST['yktmvm_car_purchase_plans']);
        }

        if (isset($_POST['yktmvm_car_catalog_link']) && is_string($_POST['yktmvm_car_catalog_link'])) {
            $payload['catalog_link'] = wp_unslash($_POST['yktmvm_car_catalog_link']);
        }

        if (isset($_POST['yktmvm_car_availability_status']) && is_string($_POST['yktmvm_car_availability_status'])) {
            $rawAvailability = wp_unslash($_POST['yktmvm_car_availability_status']);
            if (CarProductMeta::isValidAvailabilityStatus($rawAvailability)) {
                $payload['availability_status'] = $rawAvailability;
            } else {
                $notices[] = [
                    'type'    => 'error',
                    'message' => __('مقدار نامعتبر برای «وضعیت عرضه خودرو» رد شد و ذخیره نگردید.', 'yktmvm-core'),
                ];
            }
        }

        if (isset($_POST['yktmvm_car_price_status']) && is_string($_POST['yktmvm_car_price_status'])) {
            $rawPriceStatus = wp_unslash($_POST['yktmvm_car_price_status']);
            if (CarProductMeta::isValidPriceStatus($rawPriceStatus)) {
                $payload['price_status'] = $rawPriceStatus;
            } else {
                $notices[] = [
                    'type'    => 'error',
                    'message' => __('مقدار نامعتبر برای «وضعیت قیمت نمایندگی» رد شد و ذخیره نگردید.', 'yktmvm-core'),
                ];
            }
        }

        if (isset($_POST['yktmvm_car_market_price']) && is_string($_POST['yktmvm_car_market_price'])) {
            $rawMarketPrice = wp_unslash($_POST['yktmvm_car_market_price']);
            $parsedMarket   = CarProductMeta::parseMarketPriceInput($rawMarketPrice);
            if ($parsedMarket['valid']) {
                $payload['market_price'] = $parsedMarket['value'];
            } else {
                $notices[] = [
                    'type'    => 'error',
                    'message' => __('مقدار واردشده برای «قیمت بازار» معتبر نیست (فقط عدد غیرمنفی مجاز است) و ذخیره نشد.', 'yktmvm-core'),
                ];
            }
        }

        $this->carMeta->save($postId, $payload);

        // Invalidate discovered custom-attribute cache when product edits save.
        delete_transient(CatalogService::CUSTOM_ATTR_CACHE_KEY);

        // Report native price integrity error without silently mutating the editor's selected status.
        $priceIntegrity = $this->carMeta->evaluateNativePriceIntegrity($postId);
        if ($priceIntegrity['has_integrity_error']) {
            $notices[] = [
                'type'    => 'warning',
                'message' => $priceIntegrity['integrity_error_message'],
            ];
        }

        if (! empty($notices)) {
            $userId = get_current_user_id();
            if ($userId > 0) {
                set_transient(self::NOTICE_PREFIX . $userId . '_' . $postId, $notices, 60);
            }
        }
    }
}
