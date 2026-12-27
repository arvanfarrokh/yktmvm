<?php
/**
 * FOWNIX 501 Core — Iranian National ID (کد ملی) Validator.
 *
 * Strictly enforces:
 * - Required, exact 10 digits, numeric only
 * - Persian & Arabic-Indic numeral normalization
 * - Rejects repeated digits (0000000000..9999999999)
 * - Official Iranian National ID Mod-11 checksum validation
 *
 * @package YktmvmCore\Domain\Validation
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Validation;

if (! defined('ABSPATH')) {
    exit;
}

final class NationalIdValidator
{
    /**
     * @return array{valid: bool, normalized: string, error: string}
     */
    public static function validate(string $rawInput): array
    {
        $trimmed = trim($rawInput);
        if ($trimmed === '') {
            return [
                'valid'      => false,
                'normalized' => '',
                'error'      => __('لطفاً کد ملی ۱۰ رقمی خود را وارد کنید.', 'yktmvm-core'),
            ];
        }

        $ascii = PersianNormalizer::toAsciiDigits($trimmed);

        if (! preg_match('/^[0-9]+$/', $ascii)) {
            return [
                'valid'      => false,
                'normalized' => '',
                'error'      => __('کد ملی فقط باید شامل ارقام ۰ تا ۹ باشد (بدون حروف یا خط تیره).', 'yktmvm-core'),
            ];
        }

        if (strlen($ascii) !== 10) {
            return [
                'valid'      => false,
                'normalized' => '',
                'error'      => __('کد ملی باید دقیقاً ۱۰ رقم باشد.', 'yktmvm-core'),
            ];
        }

        if (preg_match('/^(\d)\1{9}$/', $ascii)) {
            return [
                'valid'      => false,
                'normalized' => '',
                'error'      => __('کد ملی واردشده معتبر نیست.', 'yktmvm-core'),
            ];
        }

        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += ((int) $ascii[$i]) * (10 - $i);
        }
        $remainder  = $sum % 11;
        $checkDigit = (int) $ascii[9];
        $expected   = $remainder < 2 ? $remainder : (11 - $remainder);

        if ($checkDigit !== $expected) {
            return [
                'valid'      => false,
                'normalized' => '',
                'error'      => __('کد ملی واردشده با الگوریتم رسمی مطابقت ندارد. لطفاً ارقام را بررسی کنید.', 'yktmvm-core'),
            ];
        }

        return [
            'valid'      => true,
            'normalized' => $ascii,
            'error'      => '',
        ];
    }

    public static function mask(string $nationalId): string
    {
        $ascii = PersianNormalizer::toAsciiDigits(trim($nationalId));
        if (strlen($ascii) !== 10) {
            return '**********';
        }
        return substr($ascii, 0, 3) . '****' . substr($ascii, 7, 3);
    }
}
