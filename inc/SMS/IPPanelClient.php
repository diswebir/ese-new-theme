<?php
/**
 * IPPanel Edge API HTTP Client.
 * Communicates with edge.ippanel.com/v1 for pattern-based OTP delivery and credit checks.
 *
 * @package ErfanSanat\Theme\SMS
 */

namespace ErfanSanat\Theme\SMS;

defined('ABSPATH') || exit;

class IPPanelClient {

    private string $apiKey;
    private string $lineNumber;
    private const BASE_URL = 'https://edge.ippanel.com/v1';

    /**
     * Constructor.
     *
     * @param string $apiKey     IPPanel API Key or Bearer Token.
     * @param string $lineNumber Sender line number in E.164 format (e.g. +983000505).
     */
    public function __construct(string $apiKey, string $lineNumber) {
        $this->apiKey     = trim($apiKey);
        $this->lineNumber = trim($lineNumber);
    }

    /**
     * Create client instance populated from theme options.
     *
     * @return self
     */
    public static function fromOptions(): self {
        $apiKey = function_exists('es_opt') ? (string) es_opt('sms_api_key', '') : '';
        $line   = function_exists('es_opt') ? (string) es_opt('sms_line_number', '+983000505') : '+983000505';

        return new self($apiKey, $line);
    }

    /**
     * Send a pattern-based SMS (for OTP or transactional messages).
     *
     * @param string               $mobile      Recipient mobile (any Iranian format).
     * @param string               $patternCode The registered & approved pattern code in IPPanel.
     * @param array<string, string> $values      Key-value map of pattern placeholders (e.g. ['code' => '48291']).
     * @return array{success: bool, message_id: int|string|null, error: string|null}
     */
    public function sendPattern(string $mobile, string $patternCode, array $values): array {
        if (empty($this->apiKey)) {
            return [
                'success'    => false,
                'message_id' => null,
                'error'      => 'کلید API پنل پیامکی تنظیم نشده است.',
            ];
        }

        $normalizedMobile = self::normalizeMobile($mobile);
        if (empty($normalizedMobile)) {
            return [
                'success'    => false,
                'message_id' => null,
                'error'      => 'شماره موبایل نامعتبر است.',
            ];
        }

        $sender = !empty($this->lineNumber) ? $this->lineNumber : '+983000505';
        if (!str_starts_with($sender, '+')) {
            $sender = '+' . ltrim($sender, '0');
        }

        $payload = [
            'sending_type' => 'pattern',
            'sender'       => $sender,
            'recipient'    => $normalizedMobile,
            'pattern_code' => trim($patternCode),
            'values'       => (object) $values,
        ];

        $response = wp_remote_post(self::BASE_URL . '/api/send', [
            'headers' => [
                'Authorization' => $this->apiKey,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ],
            'body'    => wp_json_encode($payload),
            'timeout' => 15,
        ]);

        if (is_wp_error($response)) {
            return [
                'success'    => false,
                'message_id' => null,
                'error'      => $response->get_error_message(),
            ];
        }

        $httpCode = wp_remote_retrieve_response_code($response);
        $rawBody  = wp_remote_retrieve_body($response);
        $body     = json_decode($rawBody, true);

        if ($httpCode === 200 && !empty($body['meta']['status'])) {
            $msgId = $body['data']['message_id'] ?? ($body['data'] ?? null);
            return [
                'success'    => true,
                'message_id' => $msgId,
                'error'      => null,
            ];
        }

        $errorMsg = 'خطای ارتباط با سرور پیامک';
        if (!empty($body['meta']['message'])) {
            $errorMsg = (string) $body['meta']['message'];
        } elseif (!empty($body['meta']['errors']) && is_array($body['meta']['errors'])) {
            $firstErr = reset($body['meta']['errors']);
            $errorMsg = is_array($firstErr) ? implode(' - ', $firstErr) : (string) $firstErr;
        }

        return [
            'success'    => false,
            'message_id' => null,
            'error'      => sprintf('%s (کد %d)', $errorMsg, $httpCode),
        ];
    }

    /**
     * Check current IPPanel credit balance.
     *
     * @return array{credit: float, currency: string}|false
     */
    public function getCredit(): array|false {
        if (empty($this->apiKey)) {
            return false;
        }

        $response = wp_remote_get(self::BASE_URL . '/api/payment/my-credit', [
            'headers' => [
                'Authorization' => $this->apiKey,
                'Accept'        => 'application/json',
            ],
            'timeout' => 10,
        ]);

        if (is_wp_error($response)) {
            return false;
        }

        $httpCode = wp_remote_retrieve_response_code($response);
        $rawBody  = wp_remote_retrieve_body($response);
        $body     = json_decode($rawBody, true);

        if ($httpCode === 200 && isset($body['data']['credit'])) {
            return [
                'credit'   => (float) $body['data']['credit'],
                'currency' => (string) ($body['data']['currency'] ?? 'IRR'),
            ];
        }

        return false;
    }

    /**
     * Normalize Iranian mobile numbers to E.164 international format (+989xxxxxxxxx).
     * Converts Persian and Arabic digits to ASCII and handles common variations:
     * 0912..., 912..., 0098912..., +98912...
     *
     * @param string $phone Raw phone string.
     * @return string Normalized international number or empty string if invalid.
     */
    public static function normalizeMobile(string $phone): string {
        if (empty($phone)) {
            return '';
        }

        // Convert Persian & Arabic numbers to Latin
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latin   = ['0','1','2','3','4','5','6','7','8','9'];
        $phone   = str_replace($persian, $latin, $phone);
        $phone   = str_replace($arabic, $latin, $phone);

        // Strip everything except numbers and leading '+'
        $phone = preg_replace('/[^0-9+]/', '', trim($phone));

        if (str_starts_with($phone, '00989')) {
            $phone = '+98' . substr($phone, 4);
        } elseif (str_starts_with($phone, '09')) {
            $phone = '+98' . substr($phone, 1);
        } elseif (str_starts_with($phone, '989')) {
            $phone = '+' . $phone;
        } elseif (str_starts_with($phone, '9') && strlen($phone) === 10) {
            $phone = '+98' . $phone;
        }

        // Must match E.164 format for Iranian mobiles: +989 + 9 digits = 13 chars total
        if (!preg_match('/^\+989\d{9}$/', $phone)) {
            return '';
        }

        return $phone;
    }

    /**
     * Validate whether a string is a valid Iranian mobile number.
     *
     * @param string $phone
     * @return bool
     */
    public static function isValidMobile(string $phone): bool {
        return !empty(self::normalizeMobile($phone));
    }
}
