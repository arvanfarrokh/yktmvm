<?php
/**
 * FOWNIX 501 Core — Persian & Arabic Character/Numeral Normalizer.
 *
 * Pure stateless text utility used across SearchEngine, NationalIdValidator, and customer forms.
 * Never mutates stored database text — normalizes strictly in memory for matching & validation.
 *
 * @package YktmvmCore\Domain\Validation
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Validation;

if (! defined('ABSPATH')) {
    exit;
}

final class PersianNormalizer
{
    private const PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    private const ARABIC_DIGITS  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    private const ASCII_DIGITS   = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    public static function toAsciiDigits(string $value): string
    {
        $step = str_replace(self::PERSIAN_DIGITS, self::ASCII_DIGITS, $value);
        return str_replace(self::ARABIC_DIGITS, self::ASCII_DIGITS, $step);
    }

    public static function toPersianDigits(string $value): string
    {
        return str_replace(self::ASCII_DIGITS, self::PERSIAN_DIGITS, self::toAsciiDigits($value));
    }

    public static function normalizeQuery(string $raw): string
    {
        $text = self::toAsciiDigits($raw);

        $charMap = [
            'ي'        => 'ی',
            'ى'        => 'ی',
            'ئ'        => 'ی',
            'ك'        => 'ک',
            'ة'        => 'ه',
            'ۀ'        => 'ه',
            'أ'        => 'ا',
            'إ'        => 'ا',
            'آ'        => 'ا',
            'ؤ'        => 'و',
            "\u{200C}" => ' ',
            "\u{200F}" => '',
            "\u{200E}" => '',
            'ـ'        => '',
        ];

        $text = strtr($text, $charMap);
        $text = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text);
        $text = (string) preg_replace('/\s+/u', ' ', trim($text));

        return $text;
    }

    public static function toArabicVariant(string $normalizedPersian): string
    {
        return strtr($normalizedPersian, [
            'ی' => 'ي',
            'ک' => 'ك',
        ]);
    }
}
