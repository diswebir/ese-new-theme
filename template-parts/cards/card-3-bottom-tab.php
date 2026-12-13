<?php
/**
 * Shared Card-3 Bottom S-Curve Tab Partial.
 * Renders the centered white notch with symmetric Cubic Bezier S-curve wings.
 *
 * Expects `$bottomTabText` (string) and optional `$bottomTabDir` ('rtl'|'ltr').
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$tabText = isset($bottomTabText) ? trim((string) $bottomTabText) : '';
if ($tabText === '') {
    return;
}
$tabDir = (isset($bottomTabDir) && $bottomTabDir === 'ltr') ? 'ltr' : 'rtl';
?>
<span class="ese-card--3__bottom-tab" dir="<?php echo esc_attr($tabDir); ?>">
    <svg viewBox="0 0 42 27" preserveAspectRatio="none" aria-hidden="true" class="ese-card--3__bottom-fillet ese-card--3__bottom-fillet--left"><path fill="#ffffff" d="M 42 0 L 38 0 C 19.76 0, 18.24 27, 0 27 L 42 27 Z"></path></svg>
    <svg viewBox="0 0 42 27" preserveAspectRatio="none" aria-hidden="true" class="ese-card--3__bottom-fillet ese-card--3__bottom-fillet--right"><path fill="#ffffff" d="M 0 0 L 4 0 C 22.24 0, 23.76 27, 42 27 L 0 27 Z"></path></svg>
    <span><?php echo esc_html($tabText); ?></span>
</span>
