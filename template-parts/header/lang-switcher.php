<?php
/**
 * Language switcher, model 2 «قرص پرچم‌ها» (#33).
 *
 * Three round flags in a pill. The current language is expanded with its name; the
 * others widen on hover (hover devices) or keyboard focus. An orange dot + «صفحه اصلی»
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
$esLswClass = 'es-lsw es-lsw--' . $esLswVariant . ($esLswVariant === 'mobile' ? ' es-lsw--sm' : '');
$esLswAnchor = isset($args['anchor']) && $args['anchor'] === 'start' ? 'start' : 'end';
if ($esLswVariant === 'drawer') :
    ?><div class="es-lsw-drawer"><?php
elseif ($esLswVariant === 'desktop') :
    // B-17: a slot as wide as the pill with its widest inactive name open, so a flag can widen
    // on hover / focus without moving anything else in the header row.
    ?><div class="es-lsw-slot es-lsw-slot--at-<?php echo esc_attr($esLswAnchor); ?>"><?php
endif;
?>
<nav class="<?php echo esc_attr($esLswClass); ?>" aria-label="<?php esc_attr_e('زبان سایت', 'erfansanat'); ?>" data-es-lsw="<?php echo esc_attr($esLswVariant); ?>">
<?php foreach ($esLswItems as $esLswItem) :
    $esLswLang     = (string) ($esLswItem['lang'] ?? '');
    $esLswFallback = !empty($esLswItem['fallback']);
    $esLswFlag     = \ErfanSanat\Theme\LanguageMap\Flags::inline((string) ($esLswItem['flag'] ?? 'none'));
    $esLswItemCls  = 'es-lsw__item' . ($esLswFallback ? ' is-fallback' : '') . (!empty($esLswItem['current']) ? ' is-current' : '');
    ?><a class="<?php echo esc_attr($esLswItemCls); ?>" href="<?php echo esc_url((string) ($esLswItem['url'] ?? '')); ?>" hreflang="<?php echo esc_attr($esLswLang); ?>" lang="<?php echo esc_attr($esLswLang); ?>" dir="<?php echo esc_attr((string) ($esLswItem['dir'] ?? 'rtl')); ?>"<?php echo !empty($esLswItem['current']) ? ' aria-current="page"' : ''; ?><?php echo $esLswFallback ? ' data-fallback="' . esc_attr((string) ($esLswItem['reason'] ?? '')) . '"' : ''; ?>><?php
    if ($esLswFlag !== '') :
        ?><span class="es-lsw__flag" aria-hidden="true"><?php echo $esLswFlag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG flag built from constants in Flags::body() ?></span><?php
    else :
        ?><span class="es-lsw__code" aria-hidden="true"><?php echo esc_html((string) ($esLswItem['code'] ?? '')); ?></span><?php
    endif;
    $esLswName = $esLswVariant === 'mobile' ? (string) ($esLswItem['short'] ?? $esLswItem['name'] ?? '') : (string) ($esLswItem['name'] ?? '');
    $esLswShort = $esLswName !== (string) ($esLswItem['name'] ?? '');
    ?><span class="es-lsw__name"<?php echo $esLswShort ? ' aria-hidden="true"' : ''; ?>><?php echo esc_html($esLswName); ?></span><?php
    if ($esLswShort) :
        ?><span class="es-lsw__sr"><?php echo esc_html((string) ($esLswItem['name'] ?? '')); ?></span><?php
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
        /* translators: %s: why the translated page is not linked, e.g. «ترجمه این صفحه موجود نیست». Read by screen readers after the language name. */
        $esLswSr = sprintf(__('، %s؛ صفحه اصلی', 'erfansanat'), $esLswWhy);
        /* translators: %s: why the translated page is not linked. Visual hint under the flag on hover/focus; the link goes to that language's home page. */
        $esLswHint = sprintf(__('%s؛ صفحه اصلی', 'erfansanat'), $esLswWhy);
        // B-8: the reason is always in the accessible name; the dot and the hover/focus hint are visual only.
        ?><span class="es-lsw__sr" lang="fa" dir="rtl"><?php echo esc_html($esLswSr); ?></span><span class="es-lsw__dot" aria-hidden="true"></span><span class="es-lsw__hint" lang="fa" dir="rtl" aria-hidden="true"><?php echo esc_html($esLswHint); ?></span><?php
    endif;
    ?></a><?php
endforeach; ?>
</nav><?php
if ($esLswVariant === 'desktop') :
    ?><span class="es-lsw-slot__sizer" aria-hidden="true"><?php
    foreach ($esLswItems as $esLswItem) :
        if (!empty($esLswItem['current'])) :
            ?><span class="es-lsw-slot__cur" dir="<?php echo esc_attr((string) ($esLswItem['dir'] ?? 'rtl')); ?>"><?php echo esc_html((string) ($esLswItem['name'] ?? '')); ?></span><?php
        endif;
    endforeach;
    ?><span class="es-lsw-slot__max"><?php
    foreach ($esLswItems as $esLswItem) :
        if (empty($esLswItem['current'])) :
            ?><span dir="<?php echo esc_attr((string) ($esLswItem['dir'] ?? 'rtl')); ?>"><?php echo esc_html((string) ($esLswItem['name'] ?? '')); ?></span><?php
        endif;
    endforeach;
    ?></span></span><?php
endif;
if ($esLswVariant === 'drawer' || $esLswVariant === 'desktop') :
    ?></div><?php
endif;
