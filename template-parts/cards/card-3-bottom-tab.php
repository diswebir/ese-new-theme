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
    <svg viewBox="0 0 28 22" preserveAspectRatio="none" aria-hidden="true" class="ese-card--3__bottom-fillet ese-card--3__bottom-fillet--left"><path fill="#ffffff" d="M 28 0 C 14.56 0, 13.44 22, 0 22 L 28 22 Z"></path></svg>
    <svg viewBox="0 0 28 22" preserveAspectRatio="none" aria-hidden="true" class="ese-card--3__bottom-fillet ese-card--3__bottom-fillet--right"><path fill="#ffffff" d="M 0 0 C 13.44 0, 14.56 22, 28 22 L 0 22 Z"></path></svg>
    <span><?php echo esc_html($tabText); ?></span>
</span>
