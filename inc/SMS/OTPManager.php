<?php
/**
 * OTP State Machine & Security Guard.
 * Manages OTP generation, storage, attempt tracking, cooldown, daily caps, and lockouts.
 *
 * @package ErfanSanat\Theme\SMS
 */

namespace ErfanSanat\Theme\SMS;

defined('ABSPATH') || exit;

class OTPManager {

    private const OTP_PREFIX         = 'ese_otp_';
    private const ATTEMPTS_PREFIX    = 'ese_otp_att_';
    private const COOLDOWN_PREFIX    = 'ese_otp_cd_';
    private const IP_LIMIT_PREFIX    = 'ese_otp_ip_';
    private const DAILY_LIMIT_PREFIX = 'ese_otp_day_';
    private const LOCKOUT_PREFIX     = 'ese_otp_lock_';

    /**
     * Generate a cryptographically secure random numeric OTP and store it in transient.
     *
     * @param string $mobile Recipient mobile number.
     * @return string Generated OTP code.
     */
    public static function generate(string $mobile): string {
        $normalizedMobile = IPPanelClient::normalizeMobile($mobile);
        $key              = md5($normalizedMobile);

        $digits = function_exists('es_opt') ? (int) es_opt('sms_otp_digits', 5) : 5;
        $digits = max(4, min(8, $digits));

        $expiryMinutes = function_exists('es_opt') ? (int) es_opt('sms_otp_expiry', 3) : 3;
        $expirySeconds = max(1, min(10, $expiryMinutes)) * MINUTE_IN_SECONDS;

        $min  = (int) pow(10, $digits - 1);
        $max  = (int) pow(10, $digits) - 1;
        $code = (string) random_int($min, $max);

        // Store OTP code along with metadata
        set_transient(self::OTP_PREFIX . $key, [
            'code'       => $code,
            'created_at' => time(),
            'expires_at' => time() + $expirySeconds,
        ], $expirySeconds);

        // Reset attempts count on fresh OTP generation (unless locked out)
        delete_transient(self::ATTEMPTS_PREFIX . $key);

        // Set cooldown timer
        $cooldown = function_exists('es_opt') ? (int) es_opt('sms_cooldown', 120) : 120;
        $cooldown = max(15, min(600, $cooldown));
        set_transient(self::COOLDOWN_PREFIX . $key, time(), $cooldown);

        // Increment daily send count for this mobile (24 hours TTL)
        self::incrementDailySendCount($normalizedMobile);

        return $code;
    }

    /**
     * Verify submitted OTP code against stored transient.
     *
     * @param string $mobile
     * @param string $code
     * @return array{valid: bool, error: string|null}
     */
    public static function verify(string $mobile, string $code): array {
        $normalizedMobile = IPPanelClient::normalizeMobile($mobile);
        $key              = md5($normalizedMobile);

        // Check if phone is currently locked out
        $lockout = self::getLockoutStatus($normalizedMobile);
        if ($lockout['is_locked']) {
            return [
                'valid' => false,
                'error' => sprintf('این شماره به دلیل تلاش‌های مکرر اشتباه موقتاً مسدود شده است. لطفاً %d دقیقه دیگر تلاش فرمایید.', ceil($lockout['remaining_seconds'] / 60)),
            ];
        }

        // Convert potential Persian/Arabic digits in code
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latin   = ['0','1','2','3','4','5','6','7','8','9'];
        $code    = str_replace($persian, $latin, $code);
        $code    = str_replace($arabic, $latin, $code);
        $code    = trim($code);

        $maxTries = function_exists('es_opt') ? (int) es_opt('sms_otp_max_tries', 5) : 5;
        $maxTries = max(2, min(10, $maxTries));

        $attempts = (int) get_transient(self::ATTEMPTS_PREFIX . $key);
        if ($attempts >= $maxTries) {
            self::lockoutPhone($normalizedMobile);
            return [
                'valid' => false,
                'error' => 'حداکثر دفعات مجاز ورود کد به پایان رسید. شماره شما به مدت موقت مسدود گردید.',
            ];
        }

        $stored = get_transient(self::OTP_PREFIX . $key);
        if (empty($stored) || !is_array($stored) || empty($stored['code'])) {
            return [
                'valid' => false,
                'error' => 'کد تایید منقضی شده یا وجود ندارد. لطفاً درخواست ارسال مجدد کد نمایید.',
            ];
        }

        // Timing-safe comparison
        if (!hash_equals((string) $stored['code'], (string) $code)) {
            $newAttempts = $attempts + 1;
            set_transient(self::ATTEMPTS_PREFIX . $key, $newAttempts, 15 * MINUTE_IN_SECONDS);

            $remaining = max(0, $maxTries - $newAttempts);
            if ($remaining === 0) {
                delete_transient(self::OTP_PREFIX . $key);
                self::lockoutPhone($normalizedMobile);
                return [
                    'valid' => false,
                    'error' => 'کد وارد شده اشتباه است. حداکثر دفعات مجاز به پایان رسید و شماره شما موقتاً قفل شد.',
                ];
            }

            return [
                'valid' => false,
                'error' => sprintf('کد وارد شده صحیح نمی‌باشد. %d تلاش دیگر باقی‌مانده است.', $remaining),
            ];
        }

        // Successfully verified: invalidate active OTP, attempts and cooldown
        delete_transient(self::OTP_PREFIX . $key);
        delete_transient(self::ATTEMPTS_PREFIX . $key);
        delete_transient(self::COOLDOWN_PREFIX . $key);

        return [
            'valid' => true,
            'error' => null,
        ];
    }

    /**
     * Check if a mobile is currently in cooldown period.
     *
     * @param string $mobile
     * @return array{limited: bool, remaining_seconds: int}
     */
    public static function checkCooldown(string $mobile): array {
        $normalizedMobile = IPPanelClient::normalizeMobile($mobile);
        $key              = md5($normalizedMobile);
        $timestamp        = get_transient(self::COOLDOWN_PREFIX . $key);

        if ($timestamp === false) {
            return ['limited' => false, 'remaining_seconds' => 0];
        }

        $cooldown = function_exists('es_opt') ? (int) es_opt('sms_cooldown', 120) : 120;
        $elapsed  = time() - (int) $timestamp;
        $rem      = max(0, $cooldown - $elapsed);

        return [
            'limited'           => $rem > 0,
            'remaining_seconds' => $rem,
        ];
    }

    /**
     * Track and check daily SMS send quota per phone number (Anti-SMS Bombing).
     *
     * @param string $mobile
     * @return array{limited: bool, count: int, max: int}
     */
    public static function checkDailyLimit(string $mobile): array {
        $normalizedMobile = IPPanelClient::normalizeMobile($mobile);
        $key              = self::DAILY_LIMIT_PREFIX . md5($normalizedMobile);
        $count            = (int) get_transient($key);

        $maxDaily = function_exists('es_opt') ? (int) es_opt('sms_daily_limit', 10) : 10;
        $maxDaily = max(3, min(50, $maxDaily));

        return [
            'limited' => $count >= $maxDaily,
            'count'   => $count,
            'max'     => $maxDaily,
        ];
    }

    /**
     * Increment the daily send count for a mobile number.
     *
     * @param string $normalizedMobile
     * @return void
     */
    private static function incrementDailySendCount(string $normalizedMobile): void {
        $key   = self::DAILY_LIMIT_PREFIX . md5($normalizedMobile);
        $count = (int) get_transient($key);
        set_transient($key, $count + 1, DAY_IN_SECONDS);
    }

    /**
     * Lockout a phone number temporarily after repeated failed attempts.
     *
     * @param string $normalizedMobile
     * @return void
     */
    public static function lockoutPhone(string $normalizedMobile): void {
        $key      = self::LOCKOUT_PREFIX . md5($normalizedMobile);
        $minutes  = function_exists('es_opt') ? (int) es_opt('sms_lockout_duration', 15) : 15;
        $duration = max(5, min(120, $minutes)) * MINUTE_IN_SECONDS;

        set_transient($key, time() + $duration, $duration);
    }

    /**
     * Get temporary lockout status of a mobile number.
     *
     * @param string $mobile
     * @return array{is_locked: bool, remaining_seconds: int}
     */
    public static function getLockoutStatus(string $mobile): array {
        $normalizedMobile = IPPanelClient::normalizeMobile($mobile);
        $key              = self::LOCKOUT_PREFIX . md5($normalizedMobile);
        $expiresAt        = get_transient($key);

        if ($expiresAt === false) {
            return ['is_locked' => false, 'remaining_seconds' => 0];
        }

        $rem = max(0, (int) $expiresAt - time());
        return [
            'is_locked'         => $rem > 0,
            'remaining_seconds' => $rem,
        ];
    }

    /**
     * Rate limit requests based on client IP (prevents SMS flood attacks).
     *
     * @param string $ip
     * @param int    $maxPerHour
     * @return bool True if IP is rate-limited, false otherwise.
     */
    public static function isIPRateLimited(string $ip, int $maxPerHour = 15): bool {
        if (empty($ip) || $ip === '127.0.0.1' || $ip === '::1') {
            return false;
        }

        $key   = self::IP_LIMIT_PREFIX . md5($ip);
        $count = (int) get_transient($key);

        if ($count >= $maxPerHour) {
            return true;
        }

        set_transient($key, $count + 1, HOUR_IN_SECONDS);
        return false;
    }
}
