<?php
/**
 * SMS Delivery and Verification Audit Logger.
 * Stores recent SMS activities in an option for admin auditing, metrics, and diagnostics.
 *
 * @package ErfanSanat\Theme\SMS
 */

namespace ErfanSanat\Theme\SMS;

defined('ABSPATH') || exit;

class SMSLogger {

    public const OPTION_KEY = 'ese_sms_log';
    public const MAX_LOGS   = 200;

    /**
     * Record an SMS event.
     *
     * @param string $mobile Raw or normalized phone number.
     * @param string $event  Event type: 'send' | 'verify_ok' | 'verify_fail' | 'rate_limited' | 'locked_out' | 'error'.
     * @param string $detail Extra diagnostic info.
     * @return void
     */
    public static function log(string $mobile, string $event, string $detail = ''): void {
        $logs = get_option(self::OPTION_KEY, []);
        if (!is_array($logs)) {
            $logs = [];
        }

        // Mask phone for privacy: +989123456789 -> +98912***6789
        $cleanPhone = IPPanelClient::normalizeMobile($mobile) ?: $mobile;
        if (strlen($cleanPhone) >= 9) {
            $masked = substr($cleanPhone, 0, 6) . '***' . substr($cleanPhone, -4);
        } else {
            $masked = $cleanPhone;
        }

        $entry = [
            'time'   => current_time('mysql'),
            'mobile' => $masked,
            'event'  => sanitize_key($event),
            'detail' => mb_substr(sanitize_text_field($detail), 0, 200),
            'ip'     => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
        ];

        array_unshift($logs, $entry);

        if (count($logs) > self::MAX_LOGS) {
            $logs = array_slice($logs, 0, self::MAX_LOGS);
        }

        update_option(self::OPTION_KEY, $logs, false);
    }

    /**
     * Fetch recent log entries, optionally filtered by event type.
     *
     * @param int    $limit
     * @param string $eventFilter
     * @return array<int, array{time: string, mobile: string, event: string, detail: string, ip: string}>
     */
    public static function getRecent(int $limit = 50, string $eventFilter = ''): array {
        $logs = get_option(self::OPTION_KEY, []);
        if (!is_array($logs)) {
            return [];
        }

        if (!empty($eventFilter)) {
            $logs = array_filter($logs, function ($l) use ($eventFilter) {
                return isset($l['event']) && $l['event'] === $eventFilter;
            });
        }

        return array_slice(array_values($logs), 0, $limit);
    }

    /**
     * Clear all recorded logs.
     *
     * @return bool
     */
    public static function clear(): bool {
        return update_option(self::OPTION_KEY, [], false);
    }
}
