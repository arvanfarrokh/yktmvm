<?php
/**
 * FOWNIX 501 Core — Request Type (نوع درخواست) Allowlist Validator.
 *
 * Strictly enforces the exact four permitted dealership request types:
 *   1. ثبت نام (default)
 *   2. سرویس
 *   3. خرید و فروش
 *   4. طرح جایگزینی
 *
 * @package YktmvmCore\Domain\Validation
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Validation;

if (! defined('ABSPATH')) {
    exit;
}

final class RequestTypeValidator
{
    public const DEFAULT_KEY = 'registration';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            'registration' => 'ثبت نام',
            'service'      => 'سرویس',
            'buy_sell'     => 'خرید و فروش',
            'trade_in'     => 'طرح جایگزینی',
        ];
    }

    public static function defaultLabel(): string
    {
        return self::options()[self::DEFAULT_KEY];
    }

    /**
     * @return array{valid: bool, key: string, label: string, error: string}
     */
    public static function validate(string $rawInput): array
    {
        $clean   = trim($rawInput);
        $options = self::options();

        if ($clean === '') {
            return [
                'valid' => false,
                'key'   => '',
                'label' => '',
                'error' => __('لطفاً نوع درخواست خود را انتخاب کنید.', 'yktmvm-core'),
            ];
        }

        if (array_key_exists($clean, $options)) {
            return [
                'valid' => true,
                'key'   => $clean,
                'label' => $options[$clean],
                'error' => '',
            ];
        }

        $normalized = PersianNormalizer::normalizeQuery($clean);
        foreach ($options as $key => $label) {
            if ($clean === $label || $normalized === PersianNormalizer::normalizeQuery($label)) {
                return [
                    'valid' => true,
                    'key'   => $key,
                    'label' => $label,
                    'error' => '',
                ];
            }
        }

        return [
            'valid' => false,
            'key'   => '',
            'label' => '',
            'error' => __('نوع درخواست انتخاب‌شده معتبر نیست. لطفاً یکی از چهار گزینه مجاز را انتخاب کنید.', 'yktmvm-core'),
        ];
    }
}
