<?php
/**
 * Meta read/write helpers compatible with JetEngine storage.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Support;

defined('ABSPATH') || exit;

final class Meta
{
    public static function canSavePost(int $post_id): bool
    {
        if ($post_id <= 0) {
            return false;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return false;
        }

        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return false;
        }

        if (!isset($_POST['esp_metabox_nonce'])) {
            return false;
        }

        $nonce = sanitize_text_field(wp_unslash((string) $_POST['esp_metabox_nonce']));
        if (!wp_verify_nonce($nonce, 'esp_save_metaboxes')) {
            return false;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return false;
        }

        return true;
    }

    public static function canSaveTerm(int $term_id): bool
    {
        if ($term_id <= 0) {
            return false;
        }

        if (!isset($_POST['esp_metabox_nonce'])) {
            return false;
        }

        $nonce = sanitize_text_field(wp_unslash((string) $_POST['esp_metabox_nonce']));
        if (!wp_verify_nonce($nonce, 'esp_save_metaboxes')) {
            return false;
        }

        if (!current_user_can('edit_term', $term_id)) {
            return false;
        }

        return true;
    }

    public static function get(int $id, string $key, string $type = 'post', mixed $default = ''): mixed
    {
        $value = $type === 'term'
            ? get_term_meta($id, $key, true)
            : get_post_meta($id, $key, true);

        if ($value === '' || $value === null || $value === false) {
            return $default;
        }

        return $value;
    }

    /**
     * Normalize JetEngine / mixed relation storage into a unique list of IDs.
     *
     * @return array<int, int>
     */
    public static function toIdArray(mixed $value): array
    {
        if ($value === null || $value === '' || $value === false) {
            return [];
        }

        if (is_array($value)) {
            $ids = [];
            foreach ($value as $item) {
                if (is_array($item)) {
                    $item = $item['id'] ?? $item['term_id'] ?? $item['ID'] ?? reset($item);
                }
                $id = absint($item);
                if ($id > 0) {
                    $ids[] = $id;
                }
            }

            return array_values(array_unique($ids));
        }

        if (is_numeric($value)) {
            $id = absint($value);
            return $id > 0 ? [$id] : [];
        }

        if (is_string($value)) {
            $maybe = maybe_unserialize($value);
            if (is_array($maybe)) {
                return self::toIdArray($maybe);
            }

            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return self::toIdArray($decoded);
            }

            $parts = preg_split('/\s*,\s*/', $value) ?: [];

            return self::toIdArray($parts);
        }

        return [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function getRepeater(int $id, string $key, string $type = 'post'): array
    {
        $raw = $type === 'term'
            ? get_term_meta($id, $key, true)
            : get_post_meta($id, $key, true);

        return self::normalizeRepeater($raw);
    }

    /**
     * Convert JetEngine `item-N` arrays (and numeric leftovers) into a stable map.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function normalizeRepeater(mixed $value): array
    {
        if (is_string($value) && $value !== '') {
            $maybe = maybe_unserialize($value);
            if (is_array($maybe)) {
                $value = $maybe;
            } else {
                $decoded = json_decode($value, true);
                $value   = is_array($decoded) ? $decoded : [];
            }
        }

        if (!is_array($value) || $value === []) {
            return [];
        }

        $rows = [];
        foreach ($value as $key => $row) {
            if (!is_array($row)) {
                continue;
            }
            $rows[(string) $key] = $row;
        }

        if ($rows === []) {
            return [];
        }

        uksort($rows, static function (string $a, string $b): int {
            preg_match('/(\d+)/', $a, $ma);
            preg_match('/(\d+)/', $b, $mb);

            return ((int) ($ma[1] ?? 0)) <=> ((int) ($mb[1] ?? 0));
        });

        $normalized = [];
        $i          = 0;
        foreach ($rows as $row) {
            $normalized['item-' . $i] = $row;
            $i++;
        }

        return $normalized;
    }

    /**
     * @param array<int, string>              $subKeys
     * @param array<string, 'text'|'html'|'url'|'int'> $sanitizeMap
     */
    public static function saveRepeaterFromPost(
        int $id,
        string $key,
        array $subKeys,
        array $sanitizeMap = [],
        string $type = 'post'
    ): void {
        $raw = $_POST[$key] ?? null;

        if ($raw === null) {
            $present = isset($_POST['esp_repeaters_present'])
                ? (array) wp_unslash($_POST['esp_repeaters_present'])
                : [];
            $present = array_map('sanitize_text_field', $present);

            if (!in_array($key, $present, true)) {
                return;
            }

            self::write($id, $key, [], $type);
            return;
        }

        if (!is_array($raw)) {
            self::write($id, $key, [], $type);
            return;
        }

        $clean = [];
        $i     = 0;

        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }

            $item    = [];
            $allEmpty = true;

            foreach ($subKeys as $sub) {
                $mode = $sanitizeMap[$sub] ?? 'text';
                $val  = $row[$sub] ?? '';

                if (is_array($val)) {
                    $val = '';
                }

                $val = wp_unslash((string) $val);
                $val = match ($mode) {
                    'html' => wp_kses_post($val),
                    'url'  => esc_url_raw(trim($val)),
                    'int'  => (string) absint($val),
                    default => sanitize_text_field($val),
                };

                $item[$sub] = $val;
                if (trim(wp_strip_all_tags((string) $val)) !== '') {
                    $allEmpty = false;
                }
            }

            if ($allEmpty) {
                continue;
            }

            $clean['item-' . $i] = $item;
            $i++;
        }

        self::write($id, $key, $clean, $type);
    }

    public static function saveHreflang(int $id, string $type = 'post'): void
    {
        foreach (['hrefmeta_en', 'hrefmeta_ar', 'hrefmeta_fa'] as $key) {
            if (!isset($_POST[$key])) {
                continue;
            }

            $url = esc_url_raw(trim((string) wp_unslash($_POST[$key])));
            self::write($id, $key, $url, $type);
        }
    }

    public static function saveViews(int $id, string $type = 'post'): void
    {
        foreach (['number-viewc', 'number2-viewc'] as $key) {
            if (!isset($_POST[$key])) {
                continue;
            }

            $n = max(0, (int) wp_unslash($_POST[$key]));
            self::write($id, $key, $n, $type);
        }
    }

    public static function saveText(int $id, string $key, string $type = 'post'): void
    {
        if (!isset($_POST[$key])) {
            return;
        }

        $value = sanitize_text_field((string) wp_unslash($_POST[$key]));
        self::write($id, $key, $value, $type);
    }

    public static function saveTextarea(int $id, string $key, string $type = 'post'): void
    {
        if (!isset($_POST[$key])) {
            return;
        }

        $value = sanitize_textarea_field((string) wp_unslash($_POST[$key]));
        self::write($id, $key, $value, $type);
    }

    public static function saveUrl(int $id, string $key, string $type = 'post'): void
    {
        if (!isset($_POST[$key])) {
            return;
        }

        $value = esc_url_raw(trim((string) wp_unslash($_POST[$key])));
        self::write($id, $key, $value, $type);
    }

    public static function saveInt(int $id, string $key, string $type = 'post'): void
    {
        if (!isset($_POST[$key])) {
            return;
        }

        $value = absint(wp_unslash($_POST[$key]));
        self::write($id, $key, $value > 0 ? $value : '', $type);
    }

    public static function saveTrueFalse(int $id, string $key, string $type = 'post'): void
    {
        if (!isset($_POST[$key])) {
            return;
        }

        $raw = (string) wp_unslash($_POST[$key]);
        $val = in_array($raw, ['true', '1', 'yes', 'on'], true) ? 'true' : 'false';
        self::write($id, $key, $val, $type);
    }

    public static function saveIdArray(int $id, string $key, string $type = 'post'): void
    {
        $present = isset($_POST['esp_relations_present'])
            ? array_map('sanitize_text_field', (array) wp_unslash($_POST['esp_relations_present']))
            : [];

        if (!isset($_POST[$key]) && !in_array($key, $present, true)) {
            return;
        }

        $ids = self::toIdArray($_POST[$key] ?? []);
        self::write($id, $key, $ids, $type);
    }

    public static function saveCommaIds(int $id, string $key, string $type = 'post'): void
    {
        if (!isset($_POST[$key])) {
            return;
        }

        $ids = self::toIdArray(wp_unslash($_POST[$key]));
        self::write($id, $key, implode(',', $ids), $type);
    }

    public static function write(int $id, string $key, mixed $value, string $type = 'post'): void
    {
        if ($type === 'term') {
            update_term_meta($id, $key, $value);
            return;
        }

        update_post_meta($id, $key, $value);
    }
}
