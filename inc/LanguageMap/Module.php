<?php
/**
 * Wires the language map feature (#33). One call from Theme::boot().
 *
 * @package ErfanSanat\Theme\LanguageMap
 */

namespace ErfanSanat\Theme\LanguageMap;

defined('ABSPATH') || exit;

final class Module {

    private static bool $booted = false;

    public static function init(): void {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        foreach (['added', 'updated', 'deleted'] as $action) {
            add_action("{$action}_post_meta", [self::class, 'onPostMeta'], 10, 3);
            add_action("{$action}_term_meta", [self::class, 'onTermMeta'], 10, 3);
        }

        LinkChecker::init();
        Switcher::init();
        Hreflang::init();

        if (is_admin()) {
            AjaxController::init();
            AdminPage::init();
            CsvTransfer::init();
        }
    }

    /**
     * @param int|array<int, int> $metaId
     */
    public static function onPostMeta($metaId, $objectId, $metaKey): void {
        LanguageMap::onMetaChanged('post', (int) $objectId, (string) $metaKey);
    }

    /**
     * @param int|array<int, int> $metaId
     */
    public static function onTermMeta($metaId, $objectId, $metaKey): void {
        LanguageMap::onMetaChanged('term', (int) $objectId, (string) $metaKey);
    }
}
