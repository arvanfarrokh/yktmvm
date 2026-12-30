<?php
/**
 * FOWNIX 501 Theme — Homepage Slider Administration Screen (`اسلایدر صفحه اصلی`).
 *
 * Dedicated, presentation-only WordPress admin interface for managing homepage slider images.
 * Strictly exposes ONLY the three authorized fields per slide:
 *   1. Desktop Image (WordPress Media Library attachment ID + preview)
 *   2. Mobile Image (optional WordPress Media Library attachment ID + preview; falls back to desktop)
 *   3. Destination URL (optional validated http/https URL)
 *
 * Supports adding, editing, deleting, and reordering slides (drag-and-drop + accessible up/down buttons).
 * Enqueues `wp_enqueue_media()` and admin slider assets strictly on this screen only.
 *
 * @package Yktmvm\Admin
 */

declare(strict_types=1);

namespace Yktmvm\Admin;

use Yktmvm\Integration\CoreAdapter;
use Yktmvm\Presentation\Slider\SliderRepository;

if (! defined('ABSPATH')) {
    exit;
}

final class SliderAdminPage
{
    private const PAGE_SLUG          = 'yktmvm-homepage-slider';
    private const CORE_PARENT_SLUG   = 'yktmvm-core-settings';
    private const THEME_PARENT_SLUG  = 'yktmvm-settings';
    private const REQUIRED_CAP       = 'edit_theme_options';
    private const SAVE_ACTION        = 'yktmvm_save_homepage_slider';
    private const NONCE_ACTION       = 'yktmvm_save_homepage_slider';
    private const NONCE_FIELD        = 'yktmvm_homepage_slider_nonce';

    private string $hookSuffix = '';

    public function __construct(
        private readonly SliderRepository $repository,
        private readonly CoreAdapter $core
    ) {
    }

    public function register(): void
    {
        // Priority 25 ensures both yktmvm-core (9) and theme AdminPage (20) parent menus exist first
        add_action('admin_menu', [$this, 'registerMenu'], 25);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);
        add_action('admin_post_' . self::SAVE_ACTION, [$this, 'handleSave']);
    }

    public function registerMenu(): void
    {
        if (current_user_can('manage_options')) {
            $parentSlug = $this->core->isCoreActive()
                ? self::CORE_PARENT_SLUG
                : self::THEME_PARENT_SLUG;
        } else {
            $parentSlug = 'themes.php';
        }

        $suffix = add_submenu_page(
            $parentSlug,
            __('اسلایدر صفحه اصلی', 'yktmvm'),
            __('اسلایدر صفحه اصلی', 'yktmvm'),
            self::REQUIRED_CAP,
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );

        if (is_string($suffix)) {
            $this->hookSuffix = $suffix;
        }
    }

    public function enqueueAdminAssets(string $hookSuffix): void
    {
        if ($this->hookSuffix === '' || $hookSuffix !== $this->hookSuffix) {
            return;
        }

        wp_enqueue_media();

        wp_enqueue_style(
            'yktmvm-admin-slider',
            YKTMVM_URI . '/assets/css/admin-slider.css',
            [],
            YKTMVM_VERSION
        );

        wp_enqueue_script(
            'yktmvm-admin-slider',
            YKTMVM_URI . '/assets/js/admin-slider.js',
            [],
            YKTMVM_VERSION,
            true
        );

        wp_localize_script('yktmvm-admin-slider', 'YktmvmAdminSliderConfig', [
            'i18n' => [
                'desktopFrameTitle'  => __('انتخاب تصویر دسکتاپ اسلاید', 'yktmvm'),
                'mobileFrameTitle'   => __('انتخاب تصویر موبایل اسلاید', 'yktmvm'),
                'frameButton'        => __('انتخاب این تصویر', 'yktmvm'),
                'selectDesktop'      => __('انتخاب تصویر دسکتاپ', 'yktmvm'),
                'changeDesktop'      => __('تغییر تصویر دسکتاپ', 'yktmvm'),
                'selectMobile'       => __('انتخاب تصویر موبایل', 'yktmvm'),
                'changeMobile'       => __('تغییر تصویر موبایل', 'yktmvm'),
                'slidePrefix'        => __('اسلاید', 'yktmvm'),
                'missingDesktopErr'  => __('برای هر اسلاید انتخاب تصویر دسکتاپ الزامی است. لطفاً تصویر دسکتاپ اسلایدهای مشخص‌شده را انتخاب یا اسلاید خالی را حذف کنید.', 'yktmvm'),
                'confirmRemoveLabel' => __('تأیید حذف اسلاید', 'yktmvm'),
                'removeLabel'        => __('حذف اسلاید', 'yktmvm'),
                'emptyDesktopText'   => __('تصویر دسکتاپ انتخاب نشده است', 'yktmvm'),
                'emptyMobileText'    => __('استفاده خودکار از تصویر دسکتاپ', 'yktmvm'),
            ],
        ]);
    }

    public function handleSave(): void
    {
        if (! current_user_can(self::REQUIRED_CAP)) {
            wp_die(esc_html__('شما مجوز مدیریت اسلایدر صفحه اصلی را ندارید.', 'yktmvm'), 403);
        }

        check_admin_referer(self::NONCE_ACTION, self::NONCE_FIELD);

        $rawSlides = isset($_POST['yktmvm_slides']) && is_array($_POST['yktmvm_slides'])
            ? wp_unslash($_POST['yktmvm_slides'])
            : [];

        $result = $this->repository->saveSlides(SliderRepository::HOMEPAGE_ID, $rawSlides);

        $redirectArgs = [
            'page'    => self::PAGE_SLUG,
            'updated' => '1',
        ];

        if ($result['skipped_count'] > 0) {
            $redirectArgs['skipped'] = (string) $result['skipped_count'];
        }
        if ($result['invalid_url_count'] > 0) {
            $redirectArgs['invalid_urls'] = (string) $result['invalid_url_count'];
        }

        $baseUrl = current_user_can('manage_options') ? admin_url('admin.php') : admin_url('themes.php');
        wp_safe_redirect(add_query_arg($redirectArgs, $baseUrl));
        exit;
    }

    public function renderPage(): void
    {
        if (! current_user_can(self::REQUIRED_CAP)) {
            return;
        }

        $slides      = $this->repository->getRawSlides(SliderRepository::HOMEPAGE_ID);
        $updated     = isset($_GET['updated']) && (string) wp_unslash($_GET['updated']) === '1';
        $skipped     = isset($_GET['skipped']) ? absint(wp_unslash($_GET['skipped'])) : 0;
        $invalidUrls = isset($_GET['invalid_urls']) ? absint(wp_unslash($_GET['invalid_urls'])) : 0;
        ?>
        <div class="wrap yktmvm-admin-slider-wrap">
            <div class="yktmvm-admin-slider__header">
                <div>
                    <h1><?php esc_html_e('اسلایدر صفحه اصلی', 'yktmvm'); ?></h1>
                    <p class="description">
                        <?php esc_html_e('تصاویر اسلایدر تمام‌عرض ابتدای صفحه اصلی را مدیریت و مرتب‌سازی کنید. در صورت خالی گذاشتن تصویر موبایل، تصویر دسکتاپ به‌صورت خودکار در نمایش موبایل استفاده می‌شود.', 'yktmvm'); ?>
                    </p>
                </div>
                <button type="button" class="button button-primary button-hero" data-yktmvm-add-slide>
                    <?php esc_html_e('+ افزودن اسلاید جدید', 'yktmvm'); ?>
                </button>
            </div>

            <?php if ($updated) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('اسلایدر صفحه اصلی با موفقیت ذخیره شد.', 'yktmvm'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($skipped > 0) : ?>
                <div class="notice notice-warning is-dismissible">
                    <p>
                        <?php
                        echo esc_html(sprintf(
                            /* translators: %d: number of skipped slides without valid desktop images */
                            __('%d اسلاید فاقد تصویر دسکتاپ معتبر بود و ذخیره نشد.', 'yktmvm'),
                            $skipped
                        ));
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php if ($invalidUrls > 0) : ?>
                <div class="notice notice-warning is-dismissible">
                    <p>
                        <?php
                        echo esc_html(sprintf(
                            /* translators: %d: number of cleared invalid URLs */
                            __('نشانی مقصد در %d اسلاید نامعتبر بود (تنها نشانی‌های http/https مجاز هستند) و پاک شد.', 'yktmvm'),
                            $invalidUrls
                        ));
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <div class="notice notice-error yktmvm-admin-slider__client-error" hidden role="alert" data-yktmvm-slider-error>
                <p data-yktmvm-slider-error-text></p>
            </div>

            <form
                method="post"
                action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                class="yktmvm-admin-slider__form"
                data-yktmvm-slider-form
            >
                <input type="hidden" name="action" value="<?php echo esc_attr(self::SAVE_ACTION); ?>" />
                <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD); ?>

                <div
                    class="yktmvm-admin-slider__empty"
                    data-yktmvm-slider-empty
                    <?php echo ! empty($slides) ? 'hidden' : ''; ?>
                >
                    <p class="yktmvm-admin-slider__empty-title">
                        <?php esc_html_e('هنوز هیچ اسلایدی برای صفحه اصلی ثبت نشده است.', 'yktmvm'); ?>
                    </p>
                    <p class="description">
                        <?php esc_html_e('در حالت بدون اسلاید، بخش اسلایدر در صفحه اصلی نمایش داده نمی‌شود. برای شروع روی «افزودن اسلاید جدید» کلیک کنید.', 'yktmvm'); ?>
                    </p>
                </div>

                <ol class="yktmvm-admin-slider__list" data-yktmvm-slide-list>
                    <?php foreach ($slides as $index => $slide) : ?>
                        <?php $this->renderSlideItem($index, $slide); ?>
                    <?php endforeach; ?>
                </ol>

                <div class="yktmvm-admin-slider__footer">
                    <button type="button" class="button button-secondary" data-yktmvm-add-slide>
                        <?php esc_html_e('+ افزودن اسلاید جدید', 'yktmvm'); ?>
                    </button>
                    <?php submit_button(__('ذخیره اسلایدر صفحه اصلی', 'yktmvm'), 'primary large', 'submit', false); ?>
                </div>
            </form>

            <template id="yktmvm-slide-item-template">
                <?php
                $this->renderSlideItem(0, [
                    'desktop_image_id' => 0,
                    'mobile_image_id'  => 0,
                    'url'              => '',
                ], true);
                ?>
            </template>
        </div>
        <?php
    }

    /**
     * Render a single slide card (existing saved slide or reusable `<template>` skeleton).
     *
     * @param array{desktop_image_id: int, mobile_image_id: int, url: string} $slide
     */
    private function renderSlideItem(int $index, array $slide, bool $isTemplate = false): void
    {
        $desktopId  = $isTemplate ? 0 : absint($slide['desktop_image_id'] ?? 0);
        $mobileId   = $isTemplate ? 0 : absint($slide['mobile_image_id'] ?? 0);
        $url        = $isTemplate ? '' : (string) ($slide['url'] ?? '');
        $desktopUrl = ($desktopId > 0 && wp_attachment_is_image($desktopId))
            ? (string) wp_get_attachment_image_url($desktopId, 'medium')
            : '';
        $mobileUrl  = ($mobileId > 0 && wp_attachment_is_image($mobileId))
            ? (string) wp_get_attachment_image_url($mobileId, 'medium')
            : '';

        if ($desktopUrl === '') {
            $desktopId = 0;
        }
        if ($mobileUrl === '') {
            $mobileId = 0;
        }

        $indexAttr = $isTemplate ? '__INDEX__' : (string) $index;
        $slideNum  = $index + 1;
        ?>
        <li class="yktmvm-slide-card" draggable="true" data-yktmvm-slide-item>
            <div class="yktmvm-slide-card__bar">
                <div class="yktmvm-slide-card__title-group">
                    <span class="yktmvm-slide-card__handle" title="<?php esc_attr_e('برای تغییر ترتیب بکشید و رها کنید', 'yktmvm'); ?>" aria-hidden="true">⋮⋮</span>
                    <strong class="yktmvm-slide-card__badge" data-yktmvm-slide-badge>
                        <?php echo esc_html(sprintf(__('اسلاید %d', 'yktmvm'), $slideNum)); ?>
                    </strong>
                </div>

                <div class="yktmvm-slide-card__actions">
                    <button
                        type="button"
                        class="button button-small"
                        data-yktmvm-move-up
                        aria-label="<?php esc_attr_e('انتقال اسلاید به بالا', 'yktmvm'); ?>"
                    >
                        <?php esc_html_e('بالا ↑', 'yktmvm'); ?>
                    </button>
                    <button
                        type="button"
                        class="button button-small"
                        data-yktmvm-move-down
                        aria-label="<?php esc_attr_e('انتقال اسلاید به پایین', 'yktmvm'); ?>"
                    >
                        <?php esc_html_e('پایین ↓', 'yktmvm'); ?>
                    </button>
                    <button
                        type="button"
                        class="button button-small button-link-delete yktmvm-slide-card__remove"
                        data-yktmvm-remove-slide
                    >
                        <?php esc_html_e('حذف اسلاید', 'yktmvm'); ?>
                    </button>
                </div>
            </div>

            <div class="yktmvm-slide-card__body">
                <!-- Field 1: Desktop Image (Required) -->
                <div class="yktmvm-slide-field yktmvm-slide-field--media" data-yktmvm-media-field="desktop">
                    <span class="yktmvm-slide-field__label">
                        <?php esc_html_e('تصویر دسکتاپ', 'yktmvm'); ?>
                        <span class="yktmvm-slide-field__req"><?php esc_html_e('(الزامی)', 'yktmvm'); ?></span>
                    </span>

                    <input
                        type="hidden"
                        name="yktmvm_slides[<?php echo esc_attr($indexAttr); ?>][desktop_image_id]"
                        value="<?php echo esc_attr((string) $desktopId); ?>"
                        data-yktmvm-field-name="desktop_image_id"
                        data-yktmvm-media-input
                    />

                    <div class="yktmvm-slide-preview<?php echo $desktopUrl !== '' ? ' has-image' : ''; ?>" data-yktmvm-media-preview>
                        <?php if ($desktopUrl !== '') : ?>
                            <img src="<?php echo esc_url($desktopUrl); ?>" alt="" />
                        <?php else : ?>
                            <span class="yktmvm-slide-preview__placeholder" data-yktmvm-media-placeholder>
                                <?php esc_html_e('تصویر دسکتاپ انتخاب نشده است', 'yktmvm'); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="yktmvm-slide-field__controls">
                        <button type="button" class="button button-secondary" data-yktmvm-media-select>
                            <?php echo esc_html($desktopUrl !== '' ? __('تغییر تصویر دسکتاپ', 'yktmvm') : __('انتخاب تصویر دسکتاپ', 'yktmvm')); ?>
                        </button>
                        <button
                            type="button"
                            class="button button-link-delete"
                            data-yktmvm-media-clear
                            <?php echo $desktopUrl === '' ? 'hidden' : ''; ?>
                        >
                            <?php esc_html_e('حذف تصویر', 'yktmvm'); ?>
                        </button>
                    </div>
                </div>

                <!-- Field 2: Mobile Image (Optional; automatic desktop fallback) -->
                <div class="yktmvm-slide-field yktmvm-slide-field--media" data-yktmvm-media-field="mobile">
                    <span class="yktmvm-slide-field__label">
                        <?php esc_html_e('تصویر موبایل', 'yktmvm'); ?>
                        <span class="yktmvm-slide-field__opt"><?php esc_html_e('(اختیاری)', 'yktmvm'); ?></span>
                    </span>

                    <input
                        type="hidden"
                        name="yktmvm_slides[<?php echo esc_attr($indexAttr); ?>][mobile_image_id]"
                        value="<?php echo esc_attr((string) $mobileId); ?>"
                        data-yktmvm-field-name="mobile_image_id"
                        data-yktmvm-media-input
                    />

                    <div class="yktmvm-slide-preview yktmvm-slide-preview--mobile<?php echo $mobileUrl !== '' ? ' has-image' : ''; ?>" data-yktmvm-media-preview>
                        <?php if ($mobileUrl !== '') : ?>
                            <img src="<?php echo esc_url($mobileUrl); ?>" alt="" />
                        <?php else : ?>
                            <span class="yktmvm-slide-preview__placeholder" data-yktmvm-media-placeholder>
                                <?php esc_html_e('استفاده خودکار از تصویر دسکتاپ', 'yktmvm'); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="yktmvm-slide-field__controls">
                        <button type="button" class="button button-secondary" data-yktmvm-media-select>
                            <?php echo esc_html($mobileUrl !== '' ? __('تغییر تصویر موبایل', 'yktmvm') : __('انتخاب تصویر موبایل', 'yktmvm')); ?>
                        </button>
                        <button
                            type="button"
                            class="button button-link-delete"
                            data-yktmvm-media-clear
                            <?php echo $mobileUrl === '' ? 'hidden' : ''; ?>
                        >
                            <?php esc_html_e('حذف تصویر', 'yktmvm'); ?>
                        </button>
                    </div>
                    <p class="description">
                        <?php esc_html_e('در صورت عدم انتخاب، تصویر دسکتاپ در نمایش موبایل استفاده می‌شود.', 'yktmvm'); ?>
                    </p>
                </div>

                <!-- Field 3: Destination URL (Optional) -->
                <div class="yktmvm-slide-field yktmvm-slide-field--url">
                    <label class="yktmvm-slide-field__label">
                        <span>
                            <?php esc_html_e('نشانی مقصد', 'yktmvm'); ?>
                            <span class="yktmvm-slide-field__opt"><?php esc_html_e('(اختیاری)', 'yktmvm'); ?></span>
                        </span>
                        <input
                            type="url"
                            dir="ltr"
                            class="regular-text yktmvm-slide-field__url-input"
                            name="yktmvm_slides[<?php echo esc_attr($indexAttr); ?>][url]"
                            value="<?php echo esc_attr($url); ?>"
                            placeholder="https://example.com/..."
                            data-yktmvm-field-name="url"
                        />
                    </label>
                    <p class="description">
                        <?php esc_html_e('در صورت وارد کردن نشانی معتبر (http یا https)، کل تصویر اسلاید قابل کلیک خواهد بود.', 'yktmvm'); ?>
                    </p>
                </div>
            </div>
        </li>
        <?php
    }
}
