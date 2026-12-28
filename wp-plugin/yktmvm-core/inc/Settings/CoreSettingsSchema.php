<?php
/**
 * FOWNIX 501 Core — Operational Business Settings Schema & Sanitizer.
 *
 * Strictly owns theme-independent operational rules (Request workflow, WooCommerce order status,
 * Search query parameters, Account operational toggles, Dealership official contact details).
 * Visual design tokens, colors, hero layouts, and mobile bar presentation stay in the theme.
 *
 * @package YktmvmCore\Settings
 */

declare(strict_types=1);

namespace YktmvmCore\Settings;

use YktmvmCore\Domain\Security\SecurityGuard;

if (! defined('ABSPATH')) {
    exit;
}

final class CoreSettingsSchema
{
    public const VERSION = '1.0.0';

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            '_schema_version' => self::VERSION,
            'request'         => [
                'action_label'    => 'درخواست',
                'auto_redirect'   => true,
                'page_id'         => 0,
                'order_status'    => 'on-hold',
                'page_title'      => 'ثبت درخواست خودرو و خدمات',
                'page_intro'      => 'مدل یا خدمت انتخاب‌شده خود را بررسی کنید و با تکمیل اطلاعات زیر، درخواست رسمی خود را در نمایندگی فونیکس ۵۰۱ اصفهان ثبت نمایید.',
                'submit_label'    => 'ثبت نهایی درخواست',
                'privacy_notice'  => 'اطلاعات هویتی و کد ملی شما صرفاً برای ثبت رسمی درخواست در نمایندگی فونیکس ۵۰۱ استفاده می‌شود و محرمانه باقی می‌ماند.',
                'success_message' => 'درخواست شما با موفقیت ثبت شد. کارشناسان فروش و خدمات نمایندگی فونیکس ۵۰۱ اصفهان در کوتاه‌ترین زمان با شما تماس می‌گیرند.',
            ],
            'search'          => [
                'min_chars'        => 2,
                'debounce_ms'      => 260,
                'results_per_page' => 12,
            ],
            'account'         => [
                'show_addresses'   => true,
                'welcome_subtitle' => 'در این بخش می‌توانید وضعیت درخواست‌ها و سفارش‌های ثبت‌شده خود در نمایندگی فونیکس ۵۰۱ را پیگیری کنید.',
            ],
            'dealership'      => [
                'city'             => 'اصفهان',
            ],
            'contact'         => [
                'phone'            => '',
                'support_phone'    => '',
                'email'            => '',
                'address'          => '',
                'working_hours'    => '',
                'instagram_url'    => '',
                'telegram_url'     => '',
                'whatsapp_url'     => '',
            ],
            'calculator'      => [
                'min_down_payment'     => 50,
                'max_down_payment'     => 80,
                'down_payment_step'    => 5,
                'annual_interest_rate' => 23,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitize(array $raw): array
    {
        $def = self::defaults();
        $out = $def;

        // Request & Orders
        $r = is_array($raw['request'] ?? null) ? $raw['request'] : [];
        $out['request']['action_label'] = sanitize_text_field((string) ($r['action_label'] ?? $def['request']['action_label']));
        if ($out['request']['action_label'] === '') {
            $out['request']['action_label'] = 'درخواست';
        }
        $out['request']['auto_redirect']   = ! empty($r['auto_redirect']);
        $out['request']['page_id']         = max(0, (int) ($r['page_id'] ?? 0));
        $status                            = sanitize_key((string) ($r['order_status'] ?? 'on-hold'));
        $out['request']['order_status']    = in_array($status, ['on-hold', 'pending'], true) ? $status : 'on-hold';
        $out['request']['page_title']      = sanitize_text_field((string) ($r['page_title'] ?? $def['request']['page_title']));
        $out['request']['submit_label']    = sanitize_text_field((string) ($r['submit_label'] ?? $def['request']['submit_label']));
        $out['request']['page_intro']      = sanitize_textarea_field((string) ($r['page_intro'] ?? $def['request']['page_intro']));
        $out['request']['privacy_notice']  = sanitize_textarea_field((string) ($r['privacy_notice'] ?? $def['request']['privacy_notice']));
        $out['request']['success_message'] = sanitize_textarea_field((string) ($r['success_message'] ?? $def['request']['success_message']));

        // Search Engine
        $s = is_array($raw['search'] ?? null) ? $raw['search'] : [];
        $out['search']['min_chars']        = self::clampInt($s['min_chars'] ?? 2, 1, 5, 2);
        $out['search']['debounce_ms']      = self::clampInt($s['debounce_ms'] ?? 260, 150, 800, 260);
        $out['search']['results_per_page'] = self::clampInt($s['results_per_page'] ?? 12, 4, 24, 12);

        // Account Operations
        $a = is_array($raw['account'] ?? null) ? $raw['account'] : [];
        $out['account']['show_addresses']   = ! empty($a['show_addresses']);
        $out['account']['welcome_subtitle'] = sanitize_textarea_field((string) ($a['welcome_subtitle'] ?? $def['account']['welcome_subtitle']));

        // Dealership & Official Contact (strictly empty by default — zero fabrication)
        $d = is_array($raw['dealership'] ?? null) ? $raw['dealership'] : [];
        $out['dealership']['city'] = sanitize_text_field((string) ($d['city'] ?? 'اصفهان'));

        $ct = is_array($raw['contact'] ?? null) ? $raw['contact'] : [];
        $out['contact']['phone']         = sanitize_text_field((string) ($ct['phone'] ?? ''));
        $out['contact']['support_phone'] = sanitize_text_field((string) ($ct['support_phone'] ?? ''));
        $out['contact']['email']         = sanitize_email((string) ($ct['email'] ?? ''));
        $out['contact']['address']       = sanitize_textarea_field((string) ($ct['address'] ?? ''));
        $out['contact']['working_hours'] = sanitize_text_field((string) ($ct['working_hours'] ?? ''));
        $out['contact']['instagram_url'] = SecurityGuard::sanitizeSafeUrl((string) ($ct['instagram_url'] ?? ''));
        $out['contact']['telegram_url']  = SecurityGuard::sanitizeSafeUrl((string) ($ct['telegram_url'] ?? ''));
        $out['contact']['whatsapp_url']  = SecurityGuard::sanitizeSafeUrl((string) ($ct['whatsapp_url'] ?? ''));

        // Vehicle Installment Calculator
        $calc = is_array($raw['calculator'] ?? null) ? $raw['calculator'] : [];
        $minDown = self::clampInt($calc['min_down_payment'] ?? 50, 5, 95, 50);
        $maxDown = self::clampInt($calc['max_down_payment'] ?? 80, 5, 95, 80);
        if ($maxDown < $minDown) {
            $maxDown = $minDown;
        }
        $out['calculator']['min_down_payment']     = $minDown;
        $out['calculator']['max_down_payment']     = $maxDown;
        $out['calculator']['down_payment_step']    = self::clampInt($calc['down_payment_step'] ?? 5, 1, 25, 5);
        $out['calculator']['annual_interest_rate'] = self::clampFloat($calc['annual_interest_rate'] ?? 23, 0.0, 100.0, 23.0);

        return $out;
    }

    private static function clampInt(mixed $val, int $min, int $max, int $fallback): int
    {
        if (! is_numeric($val)) {
            return $fallback;
        }
        return max($min, min($max, (int) $val));
    }

    private static function clampFloat(mixed $val, float $min, float $max, float $fallback): float
    {
        if (! is_numeric($val)) {
            return $fallback;
        }
        return round(max($min, min($max, (float) $val)), 2);
    }
}
