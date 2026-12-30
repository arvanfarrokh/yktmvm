<?php
/**
 * FOWNIX 501 Theme — Reusable Slider Presentation Engine (`SliderRenderer`).
 *
 * Decoupled from homepage-specific assumptions so any template or future section
 * can render a full-width responsive image slider by slider ID or explicit slide array.
 *
 * Key engineering invariants:
 *   - Native `<picture>` + `<source media="(max-width: 767px)">` + `srcset`/`sizes`
 *   - Automatic mobile-to-desktop fallback when mobile attachment is omitted or missing
 *   - LCP optimization: first slide is `loading="eager"` + `fetchpriority="high"`, subsequent slides `loading="lazy"`
 *   - Zero CLS: explicit `width`/`height` attributes on `<source>` and `<img>`
 *   - Graceful single-slide & zero-slide handling (omits controls/autoplay/JS when <= 1 slide)
 *   - Conditional asset enqueueing: slider CSS/JS are never loaded on pages without sliders
 *
 * @package Yktmvm\Presentation\Slider
 */

declare(strict_types=1);

namespace Yktmvm\Presentation\Slider;

use Yktmvm\Presentation\Components\ComponentRenderer;

if (! defined('ABSPATH')) {
    exit;
}

final class SliderRenderer
{
    private const DEFAULT_MOBILE_BREAKPOINT = 767;
    private const DEFAULT_AUTOPLAY_MS       = 6000;

    private static int $instanceCounter = 0;

    public function __construct(
        private readonly SliderRepository $repository
    ) {
    }

    /**
     * Render a reusable slider by slider ID.
     *
     * @param array{
     *     aria_label?: string,
     *     mobile_breakpoint?: int,
     *     autoplay_ms?: int,
     *     extra_class?: string,
     *     is_lcp?: bool
     * } $options
     */
    public function render(string $sliderId, array $options = []): void
    {
        $slides = $this->repository->getPreparedSlides($sliderId);
        if (empty($slides)) {
            return;
        }

        $this->renderSlides($slides, $sliderId, $options);
    }

    /**
     * Render a reusable slider directly from prepared slide data.
     *
     * @param array<int, array<string, mixed>> $slides
     * @param array{
     *     aria_label?: string,
     *     mobile_breakpoint?: int,
     *     autoplay_ms?: int,
     *     extra_class?: string,
     *     is_lcp?: bool
     * } $options
     */
    public function renderSlides(array $slides, string $sliderKey = 'custom', array $options = []): void
    {
        $total = count($slides);
        if ($total === 0) {
            return;
        }

        $isMulti = $total > 1;
        self::enqueueAssets($isMulti);

        self::$instanceCounter++;
        $cleanKey   = SliderRepository::sanitizeSliderId($sliderKey);
        $instanceId = 'yktmvm-slider-' . ($cleanKey !== '' ? $cleanKey : 'instance') . '-' . self::$instanceCounter;

        $ariaLabel        = trim((string) ($options['aria_label'] ?? __('اسلایدر تصاویر', 'yktmvm')));
        $mobileBreakpoint = max(320, min(1280, (int) ($options['mobile_breakpoint'] ?? self::DEFAULT_MOBILE_BREAKPOINT)));
        $autoplayMs       = max(3000, min(20000, (int) ($options['autoplay_ms'] ?? self::DEFAULT_AUTOPLAY_MS)));
        $isLcp            = array_key_exists('is_lcp', $options) ? (bool) $options['is_lcp'] : true;
        $extraClass       = isset($options['extra_class']) ? sanitize_html_class((string) $options['extra_class']) : '';

        $classes = array_merge(
            ['yktmvm-slider'],
            self::resolveFrameClasses($slides)
        );
        if (! $isMulti) {
            $classes[] = 'yktmvm-slider--single';
        }
        if ($extraClass !== '') {
            $classes[] = $extraClass;
        }

        $sectionAttrs = [
            'id'         => $instanceId,
            'class'      => implode(' ', $classes),
            'aria-label' => $ariaLabel,
        ];

        if ($isMulti) {
            $sectionAttrs['role']                 = 'region';
            $sectionAttrs['aria-roledescription'] = __('اسلایدر', 'yktmvm');
        }
        ?>
        <section
            id="<?php echo esc_attr($sectionAttrs['id']); ?>"
            class="<?php echo esc_attr($sectionAttrs['class']); ?>"
            <?php if ($isMulti) : ?>
                role="<?php echo esc_attr($sectionAttrs['role']); ?>"
                aria-roledescription="<?php echo esc_attr($sectionAttrs['aria-roledescription']); ?>"
                data-yktmvm-slider
                data-autoplay-ms="<?php echo esc_attr((string) $autoplayMs); ?>"
                data-slide-count="<?php echo esc_attr((string) $total); ?>"
                data-i18n-slide-of="<?php echo esc_attr__('اسلاید %1$d از %2$d', 'yktmvm'); ?>"
                data-i18n-pause="<?php echo esc_attr__('توقف پخش خودکار اسلایدر', 'yktmvm'); ?>"
                data-i18n-play="<?php echo esc_attr__('شروع پخش خودکار اسلایدر', 'yktmvm'); ?>"
            <?php endif; ?>
            aria-label="<?php echo esc_attr($sectionAttrs['aria-label']); ?>"
        >
            <?php if ($isMulti) : ?>
                <div class="yktmvm-sr-only" aria-live="polite" aria-atomic="true" data-yktmvm-slider-status></div>
            <?php endif; ?>

            <div class="yktmvm-slider__viewport" data-yktmvm-slider-viewport>
                <div class="yktmvm-slider__track" data-yktmvm-slider-track>
                    <?php foreach ($slides as $index => $slide) :
                        $isFirst   = $index === 0;
                        $slideNum  = $index + 1;
                        $hasLink   = ! empty($slide['url']);
                        $altText   = trim((string) ($slide['alt'] ?? ''));
                        $linkLabel = '';
                        if ($hasLink && $altText === '') {
                            $metaFallback = trim((string) ($slide['link_label'] ?? ''));
                            $linkLabel    = $metaFallback !== ''
                                ? $metaFallback
                                : sprintf(
                                    /* translators: %d: 1-based slide index */
                                    __('اسلاید %d', 'yktmvm'),
                                    $slideNum
                                );
                        }

                        $slideClasses = 'yktmvm-slider__slide' . ($isFirst ? ' is-active' : '');
                        ?>
                        <div
                            class="<?php echo esc_attr($slideClasses); ?>"
                            <?php if ($isMulti) : ?>
                                role="group"
                                aria-roledescription="<?php esc_attr_e('اسلاید', 'yktmvm'); ?>"
                                aria-label="<?php echo esc_attr(sprintf(
                                    /* translators: 1: current slide number, 2: total slides */
                                    __('اسلاید %1$d از %2$d', 'yktmvm'),
                                    $slideNum,
                                    $total
                                )); ?>"
                                aria-hidden="<?php echo $isFirst ? 'false' : 'true'; ?>"
                            <?php endif; ?>
                            data-yktmvm-slide
                            data-slide-index="<?php echo esc_attr((string) $index); ?>"
                        >
                            <?php if ($hasLink) : ?>
                                <a
                                    class="yktmvm-slider__link"
                                    href="<?php echo esc_url((string) $slide['url']); ?>"
                                    <?php if ($linkLabel !== '') : ?>aria-label="<?php echo esc_attr($linkLabel); ?>"<?php endif; ?>
                                    <?php if ($isMulti && ! $isFirst) : ?>tabindex="-1"<?php endif; ?>
                                >
                            <?php endif; ?>

                            <picture class="yktmvm-slider__picture">
                                <?php if (! empty($slide['has_mobile_image']) && ! empty($slide['mobile_srcset'])) : ?>
                                    <source
                                        media="(max-width: <?php echo esc_attr((string) $mobileBreakpoint); ?>px)"
                                        srcset="<?php echo esc_attr((string) $slide['mobile_srcset']); ?>"
                                        sizes="100vw"
                                        <?php if (! empty($slide['mobile_width'])) : ?>
                                            width="<?php echo esc_attr((string) $slide['mobile_width']); ?>"
                                        <?php endif; ?>
                                        <?php if (! empty($slide['mobile_height'])) : ?>
                                            height="<?php echo esc_attr((string) $slide['mobile_height']); ?>"
                                        <?php endif; ?>
                                    />
                                <?php endif; ?>
                                <img
                                    class="yktmvm-slider__img"
                                    src="<?php echo esc_url((string) $slide['desktop_src']); ?>"
                                    <?php if (! empty($slide['desktop_srcset'])) : ?>
                                        srcset="<?php echo esc_attr((string) $slide['desktop_srcset']); ?>"
                                        sizes="100vw"
                                    <?php endif; ?>
                                    alt="<?php echo esc_attr($altText); ?>"
                                    <?php if (! empty($slide['desktop_width'])) : ?>
                                        width="<?php echo esc_attr((string) $slide['desktop_width']); ?>"
                                    <?php endif; ?>
                                    <?php if (! empty($slide['desktop_height'])) : ?>
                                        height="<?php echo esc_attr((string) $slide['desktop_height']); ?>"
                                    <?php endif; ?>
                                    loading="<?php echo ($isFirst && $isLcp) ? 'eager' : 'lazy'; ?>"
                                    <?php if ($isFirst && $isLcp) : ?>fetchpriority="high"<?php endif; ?>
                                    decoding="async"
                                    draggable="false"
                                />
                            </picture>

                            <?php if ($hasLink) : ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($isMulti) : ?>
                    <button
                        type="button"
                        class="yktmvm-slider__nav yktmvm-slider__nav--prev"
                        aria-label="<?php esc_attr_e('اسلاید قبلی', 'yktmvm'); ?>"
                        aria-controls="<?php echo esc_attr($instanceId); ?>"
                        data-yktmvm-slider-prev
                    >
                        <?php echo ComponentRenderer::icon('chevron-right', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </button>

                    <button
                        type="button"
                        class="yktmvm-slider__nav yktmvm-slider__nav--next"
                        aria-label="<?php esc_attr_e('اسلاید بعدی', 'yktmvm'); ?>"
                        aria-controls="<?php echo esc_attr($instanceId); ?>"
                        data-yktmvm-slider-next
                    >
                        <?php echo ComponentRenderer::icon('chevron-left', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </button>

                    <div class="yktmvm-slider__controls">
                        <div class="yktmvm-slider__dots" role="group" aria-label="<?php esc_attr_e('انتخاب اسلاید', 'yktmvm'); ?>">
                            <?php for ($i = 0; $i < $total; $i++) : ?>
                                <button
                                    type="button"
                                    class="yktmvm-slider__dot<?php echo $i === 0 ? ' is-active' : ''; ?>"
                                    aria-label="<?php echo esc_attr(sprintf(
                                        /* translators: 1: slide number, 2: total slides */
                                        __('رفتن به اسلاید %1$d از %2$d', 'yktmvm'),
                                        $i + 1,
                                        $total
                                    )); ?>"
                                    aria-current="<?php echo $i === 0 ? 'true' : 'false'; ?>"
                                    data-yktmvm-slider-dot="<?php echo esc_attr((string) $i); ?>"
                                >
                                    <span class="yktmvm-slider__dot-pill" aria-hidden="true"></span>
                                </button>
                            <?php endfor; ?>
                        </div>

                        <button
                            type="button"
                            class="yktmvm-slider__toggle"
                            aria-label="<?php esc_attr_e('توقف پخش خودکار اسلایدر', 'yktmvm'); ?>"
                            aria-pressed="false"
                            data-yktmvm-slider-toggle
                        >
                            <span class="yktmvm-slider__toggle-icon yktmvm-slider__toggle-icon--pause" aria-hidden="true">
                                <?php echo ComponentRenderer::icon('pause', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                            <span class="yktmvm-slider__toggle-icon yktmvm-slider__toggle-icon--play" aria-hidden="true" hidden>
                                <?php echo ComponentRenderer::icon('play', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </span>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }

    /**
     * Derive order-independent desktop and mobile aspect-ratio CSS modifier classes from all
     * prepared slides in the collection using geometric-mean harmonization.
     *
     * Because multiplication is commutative, reordering slides produces the exact same frame
     * geometry. Mixed mobile/desktop availability naturally resolves to a balanced middle
     * ratio rather than forcing portrait cropping on desktop-fallback slides.
     *
     * @param array<int, array<string, mixed>> $slides
     * @return array<int, string>
     */
    public static function resolveFrameClasses(array $slides): array
    {
        $desktopRatios = [];
        $mobileRatios  = [];

        foreach ($slides as $slide) {
            $dw = (int) ($slide['desktop_width'] ?? 0);
            $dh = (int) ($slide['desktop_height'] ?? 0);
            $desktopRatio = ($dw > 0 && $dh > 0) ? ($dw / $dh) : null;

            if ($desktopRatio !== null) {
                $desktopRatios[] = max(1.0, min(4.0, $desktopRatio));
            }

            $mw = (int) ($slide['mobile_width'] ?? 0);
            $mh = (int) ($slide['mobile_height'] ?? 0);
            if (! empty($slide['has_mobile_image']) && $mw > 0 && $mh > 0) {
                $mobileRatios[] = max(0.5, min(3.0, $mw / $mh));
            } elseif ($desktopRatio !== null) {
                // Slide falls back to desktop image on mobile; include its ratio so mixed
                // collections resolve to a balanced compromise rather than extreme cropping.
                $mobileRatios[] = max(0.5, min(3.0, $desktopRatio));
            }
        }

        $desktopMean = self::geometricMean($desktopRatios);
        $mobileMean  = self::geometricMean($mobileRatios);

        if ($desktopMean === null) {
            $desktopClass = 'yktmvm-slider--desktop-wide';
        } elseif ($desktopMean >= 2.55) {
            $desktopClass = 'yktmvm-slider--desktop-ultrawide';
        } elseif ($desktopMean >= 2.02) {
            $desktopClass = 'yktmvm-slider--desktop-wide';
        } else {
            $desktopClass = 'yktmvm-slider--desktop-standard';
        }

        if ($mobileMean === null) {
            $mobileClass = 'yktmvm-slider--mobile-landscape';
        } elseif ($mobileMean <= 0.90) {
            $mobileClass = 'yktmvm-slider--mobile-portrait';
        } elseif ($mobileMean <= 1.15) {
            $mobileClass = 'yktmvm-slider--mobile-square';
        } elseif ($mobileMean <= 1.55) {
            $mobileClass = 'yktmvm-slider--mobile-balanced';
        } else {
            $mobileClass = 'yktmvm-slider--mobile-landscape';
        }

        return [$desktopClass, $mobileClass];
    }

    /**
     * Compute the order-independent geometric mean of positive aspect ratios.
     *
     * @param array<int, float> $values
     */
    private static function geometricMean(array $values): ?float
    {
        $count = count($values);
        if ($count === 0) {
            return null;
        }

        $logSum = 0.0;
        foreach ($values as $value) {
            $logSum += log($value);
        }

        return exp($logSum / $count);
    }

    /**
     * Fallback asset enqueuer for ad-hoc or dynamic slider renders.
     *
     * For normal template usage outside the homepage, declare active slider IDs before
     * `wp_enqueue_scripts` via the `yktmvm_preload_slider_ids` filter so `AssetManager`
     * enqueues `slider.css` in `<head>` and prevents late footer stylesheet loading.
     */
    public static function enqueueAssets(bool $needsInteractiveScript): void
    {
        if (! wp_style_is('yktmvm-slider', 'enqueued')) {
            if (! wp_style_is('yktmvm-slider', 'registered')) {
                wp_register_style(
                    'yktmvm-slider',
                    YKTMVM_URI . '/assets/css/slider.css',
                    ['yktmvm-tokens'],
                    YKTMVM_VERSION
                );
            }
            wp_enqueue_style('yktmvm-slider');
        }

        if ($needsInteractiveScript && ! wp_script_is('yktmvm-slider', 'enqueued')) {
            if (! wp_script_is('yktmvm-slider', 'registered')) {
                wp_register_script(
                    'yktmvm-slider',
                    YKTMVM_URI . '/assets/js/yktmvm-slider.js',
                    [],
                    YKTMVM_VERSION,
                    ['in_footer' => true, 'strategy' => 'defer']
                );
            }
            wp_enqueue_script('yktmvm-slider');
        }
    }
}
