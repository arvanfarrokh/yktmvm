<?php
/**
 * FOWNIX 501 Theme — Reusable Slider Repository (`yktmvm_sliders`).
 *
 * Stores and resolves ordered slide collections keyed by slider identifier
 * (e.g. `homepage`, or any future reusable slider instance in the theme).
 *
 * Each slide strictly contains ONLY:
 *   - `desktop_image_id` (required valid WordPress image attachment ID)
 *   - `mobile_image_id`  (optional valid WordPress image attachment ID; 0 = desktop fallback)
 *   - `url`              (optional sanitized http/https destination URL)
 *
 * @package Yktmvm\Presentation\Slider
 */

declare(strict_types=1);

namespace Yktmvm\Presentation\Slider;

use Yktmvm\Integration\CoreAdapter;

if (! defined('ABSPATH')) {
    exit;
}

final class SliderRepository
{
    public const OPTION_KEY  = 'yktmvm_sliders';
    public const HOMEPAGE_ID = 'homepage';

    /** @var array<string, array<int, array{desktop_image_id: int, mobile_image_id: int, url: string}>>|null */
    private ?array $allCache = null;

    /** @var array<string, array<int, array<string, mixed>>> */
    private array $preparedCache = [];

    /**
     * Retrieve raw stored slide records for a slider ID in deterministic saved order.
     *
     * @return array<int, array{desktop_image_id: int, mobile_image_id: int, url: string}>
     */
    public function getRawSlides(string $sliderId): array
    {
        $key = self::sanitizeSliderId($sliderId);
        if ($key === '') {
            return [];
        }

        $all = $this->loadAll();
        return $all[$key] ?? [];
    }

    /**
     * Validate, sanitize, and persist an ordered list of slides for a slider ID.
     *
     * @param array<int|string, mixed> $rawSlides
     * @return array{
     *     slides: array<int, array{desktop_image_id: int, mobile_image_id: int, url: string}>,
     *     skipped_count: int,
     *     invalid_url_count: int
     * }
     */
    public function saveSlides(string $sliderId, array $rawSlides): array
    {
        $key = self::sanitizeSliderId($sliderId);
        if ($key === '') {
            return [
                'slides'            => [],
                'skipped_count'     => 0,
                'invalid_url_count' => 0,
            ];
        }

        $sanitized       = [];
        $skippedCount    = 0;
        $invalidUrlCount = 0;

        foreach ($rawSlides as $entry) {
            if (! is_array($entry)) {
                $skippedCount++;
                continue;
            }

            $desktopId = absint($entry['desktop_image_id'] ?? 0);
            if ($desktopId <= 0 || ! $this->isValidImageAttachment($desktopId)) {
                $skippedCount++;
                continue;
            }

            $mobileId = absint($entry['mobile_image_id'] ?? 0);
            if ($mobileId > 0 && ! $this->isValidImageAttachment($mobileId)) {
                $mobileId = 0;
            }

            $rawUrl   = isset($entry['url']) ? trim((string) $entry['url']) : '';
            $cleanUrl = CoreAdapter::sanitizeSafeUrl($rawUrl);
            if ($rawUrl !== '' && $cleanUrl === '') {
                $invalidUrlCount++;
            }

            $sanitized[] = [
                'desktop_image_id' => $desktopId,
                'mobile_image_id'  => $mobileId,
                'url'              => $cleanUrl,
            ];
        }

        $all       = $this->loadAll();
        $all[$key] = $sanitized;

        update_option(self::OPTION_KEY, $all, false);
        $this->allCache = $all;
        unset($this->preparedCache[$key]);

        return [
            'slides'            => $sanitized,
            'skipped_count'     => $skippedCount,
            'invalid_url_count' => $invalidUrlCount,
        ];
    }

    /**
     * Prepare render-ready, validated slide data for frontend output.
     *
     * Re-validates media attachments at render time so deleted images never produce broken markup,
     * resolves responsive `srcset`, intrinsic dimensions, attachment `alt` text, and automatic
     * mobile-to-desktop fallback.
     *
     * @return array<int, array{
     *     desktop_id: int,
     *     desktop_src: string,
     *     desktop_srcset: string,
     *     desktop_width: int,
     *     desktop_height: int,
     *     mobile_id: int,
     *     mobile_src: string,
     *     mobile_srcset: string,
     *     mobile_width: int,
     *     mobile_height: int,
     *     has_mobile_image: bool,
     *     alt: string,
     *     link_label: string,
     *     url: string
     * }>
     */
    public function getPreparedSlides(string $sliderId): array
    {
        $key = self::sanitizeSliderId($sliderId);
        if ($key === '') {
            return [];
        }

        if (isset($this->preparedCache[$key])) {
            return $this->preparedCache[$key];
        }

        $rawSlides = $this->getRawSlides($key);
        $prepared  = [];

        foreach ($rawSlides as $slide) {
            $desktopId = absint($slide['desktop_image_id'] ?? 0);
            if ($desktopId <= 0 || ! $this->isValidImageAttachment($desktopId)) {
                continue;
            }

            $desktopMeta = wp_get_attachment_image_src($desktopId, 'full');
            if (! is_array($desktopMeta) || empty($desktopMeta[0])) {
                continue;
            }

            $desktopSrc    = (string) $desktopMeta[0];
            $desktopWidth  = max(0, (int) ($desktopMeta[1] ?? 0));
            $desktopHeight = max(0, (int) ($desktopMeta[2] ?? 0));
            $desktopSrcset = wp_get_attachment_image_srcset($desktopId, 'full');
            $desktopAlt    = trim((string) get_post_meta($desktopId, '_wp_attachment_image_alt', true));

            $mobileId       = absint($slide['mobile_image_id'] ?? 0);
            $hasMobileImage = false;
            $mobileSrc      = '';
            $mobileSrcset   = '';
            $mobileWidth    = 0;
            $mobileHeight   = 0;
            $mobileAlt      = '';

            if ($mobileId > 0 && $this->isValidImageAttachment($mobileId)) {
                $mobileMeta = wp_get_attachment_image_src($mobileId, 'full');
                if (is_array($mobileMeta) && ! empty($mobileMeta[0])) {
                    $hasMobileImage = true;
                    $mobileSrc      = (string) $mobileMeta[0];
                    $mobileWidth    = max(0, (int) ($mobileMeta[1] ?? 0));
                    $mobileHeight   = max(0, (int) ($mobileMeta[2] ?? 0));
                    $rawMobSrcset   = wp_get_attachment_image_srcset($mobileId, 'full');
                    $mobileSrcset   = is_string($rawMobSrcset) && $rawMobSrcset !== '' ? $rawMobSrcset : $mobileSrc;
                    $mobileAlt      = trim((string) get_post_meta($mobileId, '_wp_attachment_image_alt', true));
                } else {
                    $mobileId = 0;
                }
            } else {
                $mobileId = 0;
            }

            // Keep <img alt> strictly based on genuine WordPress attachment Alt Text.
            $alt = $desktopAlt !== '' ? $desktopAlt : $mobileAlt;

            // Resolve a separate accessible link fallback label from genuine attachment metadata
            // (caption first, then meaningful title) without copying metadata into <img alt>.
            $linkLabel = $alt === ''
                ? $this->resolveFallbackLinkLabel($desktopId, $mobileId)
                : '';

            $prepared[] = [
                'desktop_id'       => $desktopId,
                'desktop_src'      => $desktopSrc,
                'desktop_srcset'   => is_string($desktopSrcset) ? $desktopSrcset : '',
                'desktop_width'    => $desktopWidth,
                'desktop_height'   => $desktopHeight,
                'mobile_id'        => $mobileId,
                'mobile_src'       => $mobileSrc,
                'mobile_srcset'    => $mobileSrcset,
                'mobile_width'     => $mobileWidth,
                'mobile_height'    => $mobileHeight,
                'has_mobile_image' => $hasMobileImage,
                'alt'              => $alt,
                'link_label'       => $linkLabel,
                'url'              => CoreAdapter::sanitizeSafeUrl((string) ($slide['url'] ?? '')),
            ];
        }

        $this->preparedCache[$key] = $prepared;
        return $prepared;
    }

    /**
     * Count valid prepared slides for conditional asset enqueueing and template decisions.
     */
    public function countPreparedSlides(string $sliderId): int
    {
        return count($this->getPreparedSlides($sliderId));
    }

    /**
     * Check whether a slider currently has at least one valid renderable slide.
     */
    public function hasSlides(string $sliderId): bool
    {
        return $this->countPreparedSlides($sliderId) > 0;
    }

    /**
     * @return array<string, array<int, array{desktop_image_id: int, mobile_image_id: int, url: string}>>
     */
    private function loadAll(): array
    {
        if ($this->allCache !== null) {
            return $this->allCache;
        }

        $stored = get_option(self::OPTION_KEY, []);
        if (! is_array($stored)) {
            $this->allCache = [];
            return $this->allCache;
        }

        $normalized = [];
        foreach ($stored as $rawKey => $rawList) {
            $cleanKey = self::sanitizeSliderId((string) $rawKey);
            if ($cleanKey === '' || ! is_array($rawList)) {
                continue;
            }

            $list = [];
            foreach ($rawList as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $desktopId = absint($item['desktop_image_id'] ?? 0);
                if ($desktopId <= 0) {
                    continue;
                }
                $list[] = [
                    'desktop_image_id' => $desktopId,
                    'mobile_image_id'  => absint($item['mobile_image_id'] ?? 0),
                    'url'              => CoreAdapter::sanitizeSafeUrl((string) ($item['url'] ?? '')),
                ];
            }

            $normalized[$cleanKey] = $list;
        }

        $this->allCache = $normalized;
        return $this->allCache;
    }

    /**
     * Resolve a fallback accessible link label from real WordPress attachment metadata
     * (caption first, then meaningful title) when attachment Alt Text is empty.
     */
    private function resolveFallbackLinkLabel(int $desktopId, int $mobileId): string
    {
        $attachmentIds = array_values(array_unique(array_filter([$desktopId, $mobileId], static fn (int $id): bool => $id > 0)));

        // 1. Prefer explicit WordPress attachment caption
        foreach ($attachmentIds as $attachmentId) {
            if (! $this->isValidImageAttachment($attachmentId)) {
                continue;
            }
            $caption = trim(wp_strip_all_tags((string) wp_get_attachment_caption($attachmentId)));
            if ($caption !== '') {
                return $caption;
            }
        }

        // 2. Fall back to meaningful attachment title (ignoring raw filename-like titles)
        foreach ($attachmentIds as $attachmentId) {
            if (! $this->isValidImageAttachment($attachmentId)) {
                continue;
            }
            $title = trim(wp_strip_all_tags((string) get_the_title($attachmentId)));
            if ($title !== '' && ! self::isGenericFilenameTitle($title)) {
                return $title;
            }
        }

        return '';
    }

    /**
     * Detect unedited camera/export/placeholder filename-like attachment titles.
     */
    public static function isGenericFilenameTitle(string $title): bool
    {
        $normalized = trim($title);
        if ($normalized === '') {
            return true;
        }

        // Reject raw file extensions (e.g. "hero.webp", "banner-01.jpg")
        if (preg_match('/\.(jpe?g|png|webp|gif|avif|svg|bmp|tiff?)$/i', $normalized) === 1) {
            return true;
        }

        // Reject purely numeric, dimension-like ("1920x600"), or punctuation-only strings
        if (preg_match('/^[\d\s._\-x×]+$/iu', $normalized) === 1) {
            return true;
        }

        // Reject hex/UUID-like generated identifiers
        if (preg_match('/^[a-f0-9]{16,}$/i', str_replace(['-', '_'], '', $normalized)) === 1) {
            return true;
        }

        // Reject generic camera/placeholder/export prefixes + numbers/suffixes
        if (preg_match(
            '/^(?:img|image|dsc|dscf|dscn|pxl|mvimg|vid|photo|pic|picture|screenshot|screen[\s_-]?shot|capture|banner|slide|slider|hero|untitled|copy|final|web|desktop|mobile|whatsapp[\s_-]?image|telegram)(?:[\s._\-]*(?:\d+|v\d+|copy|final|desktop|mobile|edit|edited|scaled|min))*$/i',
            $normalized
        ) === 1) {
            return true;
        }

        return false;
    }

    private function isValidImageAttachment(int $attachmentId): bool
    {
        return $attachmentId > 0
            && get_post_type($attachmentId) === 'attachment'
            && wp_attachment_is_image($attachmentId);
    }

    public static function sanitizeSliderId(string $sliderId): string
    {
        return sanitize_key($sliderId);
    }
}
