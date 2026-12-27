<?php
/**
 * FOWNIX 501 Core — Security, Rate Limiting, Idempotency Lock, Flash State & Privacy-Safe Logging.
 *
 * @package YktmvmCore\Domain\Security
 */

declare(strict_types=1);

namespace YktmvmCore\Domain\Security;

use YktmvmCore\Domain\Validation\PersianNormalizer;
use YktmvmCore\Domain\Validation\RequestTypeValidator;

if (! defined('ABSPATH')) {
    exit;
}

final class SecurityGuard
{
    private const IDEMPOTENCY_PREFIX = 'yktmvm_idem_';
    private const LOCK_PREFIX        = 'yktmvm_lock_';
    private const FLASH_PREFIX       = 'yktmvm_flash_';

    public static function generateSubmissionToken(): string
    {
        try {
            return bin2hex(random_bytes(16));
        } catch (\Throwable) {
            return wp_generate_password(32, false, false);
        }
    }

    public static function getCompletedOrderIdForToken(string $token): int
    {
        $clean = self::sanitizeToken($token);
        if ($clean === '') {
            return 0;
        }
        $stored = get_transient(self::IDEMPOTENCY_PREFIX . $clean);
        return is_numeric($stored) ? (int) $stored : 0;
    }

    public static function acquireSubmissionLock(string $token, int $ttlSeconds = 30): bool
    {
        $clean = self::sanitizeToken($token);
        if ($clean === '') {
            return false;
        }
        $lockKey = self::LOCK_PREFIX . $clean;
        if (get_transient($lockKey) !== false) {
            return false;
        }
        set_transient($lockKey, '1', max(10, $ttlSeconds));
        return true;
    }

    public static function releaseSubmissionLock(string $token): void
    {
        $clean = self::sanitizeToken($token);
        if ($clean !== '') {
            delete_transient(self::LOCK_PREFIX . $clean);
        }
    }

    public static function markTokenCompleted(string $token, int $orderId): void
    {
        $clean = self::sanitizeToken($token);
        if ($clean !== '' && $orderId > 0) {
            set_transient(self::IDEMPOTENCY_PREFIX . $clean, $orderId, DAY_IN_SECONDS);
            delete_transient(self::LOCK_PREFIX . $clean);
        }
    }

    public static function sanitizeToken(string $token): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($token)) ?? '';
        return strlen($clean) >= 16 && strlen($clean) <= 64 ? $clean : '';
    }

    /**
     * Store short-lived non-sensitive form recovery state for no-JS validation retries.
     * STRICTLY EXCLUDES National ID so sensitive identity data is never cached in transients or URLs.
     *
     * @param array<string, mixed> $input
     * @param array<string, string> $fieldErrors
     */
    public static function storeNoJsFlashState(array $input, string $message, array $fieldErrors): string
    {
        $flashKey = self::generateSubmissionToken();
        $reqCheck = RequestTypeValidator::validate(isset($input['yktmvm_request_type']) ? (string) wp_unslash((string) $input['yktmvm_request_type']) : '');
        $payload  = [
            'full_name'    => isset($input['yktmvm_full_name']) ? sanitize_text_field(wp_unslash((string) $input['yktmvm_full_name'])) : '',
            'phone'        => isset($input['yktmvm_phone']) ? sanitize_text_field(wp_unslash((string) $input['yktmvm_phone'])) : '',
            'request_type' => $reqCheck['valid'] ? $reqCheck['key'] : RequestTypeValidator::DEFAULT_KEY,
            'message'      => sanitize_text_field($message),
            'field_errors' => array_map('sanitize_text_field', $fieldErrors),
        ];
        set_transient(self::FLASH_PREFIX . $flashKey, $payload, 180);
        return $flashKey;
    }

    /**
     * Consume and delete one-time no-JS validation recovery state.
     *
     * @return array{full_name: string, phone: string, request_type: string, message: string, field_errors: array<string, string>}|null
     */
    public static function consumeNoJsFlashState(string $flashKey): ?array
    {
        $clean = self::sanitizeToken($flashKey);
        if ($clean === '') {
            return null;
        }
        $stored = get_transient(self::FLASH_PREFIX . $clean);
        delete_transient(self::FLASH_PREFIX . $clean);
        return is_array($stored) ? $stored : null;
    }

    public static function isRateLimited(string $bucket, int $maxHits = 12, int $windowSeconds = 600): bool
    {
        $ip      = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        $salt    = function_exists('wp_salt') ? wp_salt('nonce') : 'yktmvm_salt';
        $hash    = substr(hash('sha256', $bucket . '|' . $ip . '|' . $salt), 0, 24);
        $key     = 'yktmvm_rl_' . $hash;
        $current = (int) get_transient($key);

        if ($current >= $maxHits) {
            return true;
        }

        set_transient($key, $current + 1, max(30, $windowSeconds));
        return false;
    }

    /**
     * @return array{valid: bool, normalized: string, error: string}
     */
    public static function validateIranianPhone(string $rawPhone): array
    {
        $ascii = PersianNormalizer::toAsciiDigits(trim($rawPhone));
        $ascii = (string) preg_replace('/[\s\-().]+/', '', $ascii);

        if (str_starts_with($ascii, '+98')) {
            $ascii = '0' . substr($ascii, 3);
        } elseif (str_starts_with($ascii, '0098')) {
            $ascii = '0' . substr($ascii, 4);
        }

        if ($ascii === '') {
            return [
                'valid'      => false,
                'normalized' => '',
                'error'      => __('لطفاً شماره تلفن همراه خود را وارد کنید.', 'yktmvm-core'),
            ];
        }

        if (! preg_match('/^09[0-39][0-9]{8}$/', $ascii)) {
            return [
                'valid'      => false,
                'normalized' => '',
                'error'      => __('لطفاً شماره تلفن همراه معتبر ایران (۱۱ رقم با شروع ۰۹) وارد کنید.', 'yktmvm-core'),
            ];
        }

        return [
            'valid'      => true,
            'normalized' => $ascii,
            'error'      => '',
        ];
    }

    public static function sanitizeSafeUrl(string $rawUrl): string
    {
        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            return '';
        }
        $clean = esc_url_raw($trimmed, ['http', 'https']);
        if ($clean === '' || ! preg_match('#^https?://#i', $clean)) {
            return '';
        }
        return $clean;
    }

    /**
     * @param array<string, scalar> $context
     */
    public static function logEvent(string $level, string $message, array $context = []): void
    {
        if (! function_exists('wc_get_logger')) {
            return;
        }
        unset($context['national_id'], $context['yktmvm_national_id'], $context['password']);

        $logger = wc_get_logger();
        $logger->log($level, $message, array_merge(['source' => 'yktmvm-fownix'], $context));
    }
}
