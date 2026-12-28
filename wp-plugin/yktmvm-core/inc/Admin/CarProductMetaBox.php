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

if (! defined('ABSPATH')) {
    exit;
}

final class CarProductMetaBox
{
    public const META_BOX_ID   = 'yktmvm_car_product_meta';
    private const NONCE_ACTION = 'yktmvm_save_car_product_meta';
    private const NONCE_FIELD  = 'yktmvm_car_product_meta_nonce';

    public function __construct(private readonly CarProductMeta $carMeta)
    {
    }

    public function register(): void
    {
        add_action('add_meta_boxes', [$this, 'registerMetaBox']);
        add_action('save_post_product', [$this, 'saveMetaBox'], 10, 2);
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

    public function renderMetaBox(mixed $post): void
    {
        if (! ($post instanceof \WP_Post) || ! current_user_can('edit_post', $post->ID)) {
            return;
        }

        wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD);

        $data       = $this->carMeta->getAll($post->ID);
        $plansLines = implode("\n", $data['purchase_plans']);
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

        $payload = [
            'installment' => isset($_POST['yktmvm_car_installment']),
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

        $this->carMeta->save($postId, $payload);
    }
}
