<?php
/**
 * Language switcher, model 2 «قرص پرچم‌ها» (#33).
 *
 * Three round flags in a pill. The current language is expanded with its name; the
 * others show theirs on hover (hover devices) or keyboard focus as an overlay that opens
 * over the neighbouring element, so nothing in the header row moves and no space is
 * reserved at rest (B-17, B2-7, B2-8). An orange dot + «صفحه اصلی»
 * marks a language whose twin of this page is missing or broken: that link goes to the
 * language home. Rendered by ErfanSanat\Theme\LanguageMap\Switcher.
 *
 * @package ErfanSanat\Theme
 *
 * @var array{variant?: string, items?: list<array<string, mixed>>} $args
 */

defined('ABSPATH') || exit;

$esLswVariant = isset($args['variant']) && in_array($args['variant'], ['mobile', 'drawer'], true) ? (string) $args['variant'] : 'desktop';
$esLswItems   = isset($args['items']) && is_array($args['items']) ? $args['items'] : [];
if (count($esLswItems) === 0) {
    return;
}
$esLswAnchor = isset($args['anchor']) && $args['anchor'] === 'start' ? 'start' : 'end';
// The overlay opens away from the container edge: at the end of the actions toward the start
// (over the neighbouring action), at the start toward the end. The bar pill sits between the
// bar actions and the menu button and opens toward the actions.
$esLswGrow  = $esLswVariant === 'desktop' && $esLswAnchor === 'start' ? 'end' : 'start';
$esLswClass = 'es-lsw es-lsw--' . $esLswVariant . ($esLswVariant === 'mobile' ? ' es-lsw--sm' : '') . ($esLswVariant !== 'drawer' ? ' es-lsw--grow-' . $esLswGrow : '');
$esLswPageDir = function_exists('is_rtl') && is_rtl() ? 'rtl' : 'ltr';
$esLswLegend  = [];
if ($esLswVariant === 'drawer') :
    ?><div class="es-lsw-drawer"><?php
endif;
?>
<nav class="<?php echo esc_attr($esLswClass); ?>" aria-label="<?php esc_attr_e('زبان سایت', 'erfansanat'); ?>" data-es-lsw="<?php echo esc_attr($esLswVariant); ?>">
<?php foreach ($esLswItems as $esLswItem) :
    $esLswLang     = (string) ($esLswItem['lang'] ?? '');
    $esLswFallback = !empty($esLswItem['fallback']);
    $esLswFlag     = \ErfanSanat\Theme\LanguageMap\Flags::inline((string) ($esLswItem['flag'] ?? 'none'));
    $esLswItemDir  = (string) ($esLswItem['dir'] ?? 'rtl');
    // is-flip: the item's dir differs from the page, so its logical sides are mirrored; the CSS
    // mirrors the overlay back so every name opens on the same side.
    $esLswItemCls  = 'es-lsw__item' . ($esLswFallback ? ' is-fallback' : '') . (!empty($esLswItem['current']) ? ' is-current' : '') . ($esLswItemDir !== $esLswPageDir ? ' is-flip' : '');
    ?><a class="<?php echo esc_attr($esLswItemCls); ?>" href="<?php echo esc_url((string) ($esLswItem['url'] ?? '')); ?>" hreflang="<?php echo esc_attr($esLswLang); ?>" lang="<?php echo esc_attr($esLswLang); ?>" dir="<?php echo esc_attr($esLswItemDir); ?>"<?php echo !empty($esLswItem['current']) ? ' aria-current="page"' : ''; ?><?php echo $esLswFallback ? ' data-fallback="' . esc_attr((string) ($esLswItem['reason'] ?? '')) . '"' : ''; ?>><?php
    if ($esLswFlag !== '') :
        ?><span class="es-lsw__flag" aria-hidden="true"><?php echo $esLswFlag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG flag built from constants in Flags::body() ?></span><?php
    else :
        ?><span class="es-lsw__code" aria-hidden="true"><?php echo esc_html((string) ($esLswItem['code'] ?? '')); ?></span><?php
    endif;
    $esLswName  = $esLswVariant === 'mobile' ? (string) ($esLswItem['short'] ?? $esLswItem['name'] ?? '') : (string) ($esLswItem['name'] ?? '');
    $esLswShort = $esLswName !== (string) ($esLswItem['name'] ?? '');
    // B2-23: for a fallback link the «،» that joins the name and the reason sits inside the name
    // span (transparent, not hidden), so the accessible name reads «العربية، …» with no stray space.
    $esLswComma = $esLswFallback ? '<span class="es-lsw__comma" lang="fa">،</span>' : '';
    ?><span class="es-lsw__name"<?php echo $esLswShort ? ' aria-hidden="true"' : ''; ?>><?php echo esc_html($esLswName); echo $esLswShort ? '' : $esLswComma; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant markup above ?></span><?php
    if ($esLswShort) :
        ?><span class="es-lsw__sr"><?php echo esc_html((string) ($esLswItem['name'] ?? '')); echo $esLswComma; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant markup above ?></span><?php
    endif;
    if ($esLswFallback) :
        $esLswReason = (string) ($esLswItem['reason'] ?? '');
        if ($esLswReason === 'broken') {
            $esLswWhy = __('لینک ثبت‌شده خراب است', 'erfansanat');
        } elseif ($esLswReason === 'invalid') {
            $esLswWhy = __('لینک ثبت‌شده نامعتبر است', 'erfansanat');
        } else {
            $esLswWhy = __('ترجمه این صفحه موجود نیست', 'erfansanat');
        }
        /* translators: %s: why the translated page is not linked, e.g. «ترجمه این صفحه موجود نیست». Read by screen readers after the language name, and shown as a hint under the flag on hover, focus or a first tap; the link goes to that language's home page. */
        $esLswHint = sprintf(__('%s؛ صفحه اصلی', 'erfansanat'), $esLswWhy);
        $esLswLegend[] = ['lang' => $esLswLang, 'name' => (string) ($esLswItem['name'] ?? ''), 'dir' => $esLswItemDir, 'hint' => $esLswHint];
        // B-8: the reason is always in the accessible name; the dot and the hint are visual only.
        ?><span class="es-lsw__sr" lang="fa" dir="rtl"><?php echo esc_html($esLswHint); ?></span><span class="es-lsw__dot" aria-hidden="true"></span><span class="es-lsw__hint" lang="fa" dir="rtl" aria-hidden="true"><?php echo esc_html($esLswHint); ?></span><?php
    endif;
    ?></a><?php
endforeach; ?>
</nav><?php
if ($esLswVariant === 'drawer') :
    // B2-17: on touch there is no hover or focus hint, so the drawer spells out what each dot
    // means. Visual only: every link's accessible name already says it.
    foreach ($esLswLegend as $esLswLine) :
        ?><p class="es-lsw__legend" lang="fa" dir="rtl" aria-hidden="true"><span class="es-lsw__legend-dot"></span><span><bdi lang="<?php echo esc_attr($esLswLine['lang']); ?>" dir="<?php echo esc_attr($esLswLine['dir']); ?>"><?php echo esc_html($esLswLine['name']); ?></bdi>: <?php echo esc_html($esLswLine['hint']); ?></span></p><?php
    endforeach;
    ?></div><?php
endif;
