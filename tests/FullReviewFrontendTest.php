<?php
/**
 * Full frontend / a11y / i18n / performance review (2026-12-29). One block per item with its GOAL.
 * Source-level checks: the theme's JS/CSS/templates are read as text; PHP helpers run for real.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;
function fe_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function fe_goal(string $id, string $goal): void { echo "\n{$id}\n GOAL: {$goal}\n"; }
function fe_src(string $rel): string { return (string) @file_get_contents(dirname(__DIR__) . '/' . $rel); }
/** Body of a JS function `name(...) {...}` by brace matching; '' when absent. */
function fe_js_fn(string $src, string $name): string {
    if (!preg_match('/function\s+' . preg_quote($name, '/') . '\s*\([^)]*\)\s*\{/', $src, $m, PREG_OFFSET_CAPTURE)) {
        return '';
    }
    $start = $m[0][1] + strlen($m[0][0]);
    $depth = 1;
    $len = strlen($src);
    for ($i = $start; $i < $len; $i++) {
        $c = $src[$i];
        if ($c === '{') { $depth++; }
        elseif ($c === '}') { $depth--; if ($depth === 0) { return substr($src, $start, $i - $start); } }
    }
    return '';
}
function fe_min_has(string $rel, string $needle): bool { return str_contains(fe_src($rel), $needle); }

echo "=== Full frontend review fixes (2026-12-29) ===\n";

// -----------------------------------------------------------------------------
fe_goal('FE-1', 'Product lightbox: opening moves focus into the dialog, Tab is trapped inside it, closing returns focus to the control that opened it.');
$sp = fe_src('assets/js/single-product.js');
$open = fe_js_fn($sp, 'openLightbox');
$close = fe_js_fn($sp, 'closeLightbox');
fe_check(str_contains($open, 'document.activeElement') && str_contains($open, '.focus('), 'openLightbox stores the opener and focuses inside the dialog');
fe_check(str_contains($close, '.focus()'), 'closeLightbox restores focus to the opener');
fe_check(fe_js_fn($sp, 'getLightboxFocusables') !== '' && (bool) preg_match("/e\.key === 'Tab'[\s\S]{0,400}getLightboxFocusables\(\)/", $sp), 'Tab is trapped inside the lightbox');
fe_check(fe_min_has('assets/js/single-product.min.js', '"Tab"'), 'minified bundle rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-2', 'RFQ (inquiry) modal traps Tab while open and returns focus to the opener on close, via the shared main.js focus trap.');
$main = fe_src('assets/js/main.js');
fe_check((bool) preg_match('/window\.esFocusTrap\s*=\s*\{[^}]*enable:\s*enableModalFocusTrap[^}]*disable:\s*disableModalFocusTrap/', $main), 'main.js exposes enableModalFocusTrap/disableModalFocusTrap as window.esFocusTrap');
$sp = fe_src('assets/js/single-product.js');
fe_check(str_contains(fe_js_fn($sp, 'openInquiryModal'), 'esFocusTrap.enable(inquiryModal'), 'openInquiryModal enables the trap');
fe_check(str_contains(fe_js_fn($sp, 'closeInquiryModal'), 'esFocusTrap.disable(inquiryModal'), 'closeInquiryModal disables it (restores focus)');
fe_check(fe_min_has('assets/js/main.min.js', 'esFocusTrap') && fe_min_has('assets/js/single-product.min.js', 'esFocusTrap'), 'minified bundles rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-3', 'Gallery thumbnails keep a visible keyboard focus ring (outline:none is paired with a :focus-visible style).');
$wc = fe_src('assets/css/woocommerce-custom.css');
fe_check((bool) preg_match('/\.es-thumb-btn:focus-visible\s*\{[^}]*outline:\s*2px solid/', $wc), 'woocommerce-custom.css has .es-thumb-btn:focus-visible outline');
fe_check(str_contains(fe_src('assets/css/woocommerce-custom.min.css'), '.es-thumb-btn:focus-visible'), 'minified CSS rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-4', 'No real text is coloured slate-400 (#94a3b8, 2.56:1 on white) or lighter: text uses slate-500 or darker; icons/separators/placeholders/disabled controls may stay light.');
$tplFiles = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $rel = substr($f->getPathname(), strlen($root) + 1);
    if ($f->getExtension() !== 'php' || preg_match('#^(tests|node_modules|vendor|docs|scripts)/#', $rel)) { continue; }
    $tplFiles[] = $rel;
}
$offenders = [];
foreach ($tplFiles as $rel) {
    $src = fe_src($rel);
    if (!preg_match_all('/(?<![\w:-])text-slate-400\b/', $src, $mm, PREG_OFFSET_CAPTURE)) { continue; }
    foreach ($mm[0] as [, $off]) {
        $lineStart = strrpos(substr($src, 0, $off), "\n");
        $lineText  = substr($src, $lineStart === false ? 0 : $lineStart, 400);
        $lt = strrpos(substr($src, 0, $off), '<');
        $tag = $lt === false ? '' : substr($src, $lt, $off - $lt);
        $gt = strpos($src, '>', $off);
        $after = $gt === false ? '' : ltrim(substr($src, $gt + 1, 120));
        $isIcon = (bool) preg_match('/^<svg\b/', $tag)
            || str_starts_with($after, '<svg')
            || (bool) preg_match('/\$(arrowCls|iconCls|iconHtml)\b/', $lineText)
            || (bool) preg_match('/^(·|—)\s*</u', $after);
        if (!$isIcon) {
            $offenders[] = $rel . ':' . (substr_count(substr($src, 0, $off), "\n") + 1);
        }
    }
}
fe_check($offenders === [], 'no text-slate-400 on text in templates', count($offenders) . ' left, e.g. ' . implode(', ', array_slice($offenders, 0, 6)));
$cssText = [
    'assets/css/home-services.css' => '.es-svc__num',
    'assets/css/src/custom-theme.css' => '#ese-site-report-modal .ese-sr-optional',
    'assets/css/woocommerce-custom.css' => '.ese-pdp-hero-price del',
];
foreach ($cssText as $file => $sel) {
    $css = fe_src($file);
    $ok = (bool) preg_match('/' . preg_quote($sel, '/') . '\s*\{([^}]*)\}/', $css, $cm) && !preg_match('/(^|[^-])color:\s*#(94a3b8|cbd5e1)/', $cm[1]);
    fe_check($ok, "{$sel} text colour is not #94a3b8/#cbd5e1 ({$file})");
}
fe_check(!preg_match('/\.woocommerce-table del\s*\{[^}]*color:\s*#94a3b8/', fe_src('assets/css/woocommerce-custom.css')), 'order table struck-through price is not #94a3b8');
fe_check(!str_contains(fe_src('assets/css/styles.min.css'), 'ese-sr-optional{color:#94a3b8'), 'compiled styles.min.css rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-5', 'Star ratings are exposed to screen readers (role="img" + aria-label) and the label is a translatable sprintf string in the erfansanat domain.');
$rv = fe_src('template-parts/product/reviews.php');
fe_check((bool) preg_match('/role="img" aria-label="<\?php echo \$hasRatings \? sprintf\(esc_attr__\(\'میانگین امتیاز %s از ۵\', \'erfansanat\'\)/u', $rv), 'reviews.php summary stars: role=img + translatable label');
fe_check((bool) preg_match('/role="img" aria-label="<\?php echo sprintf\(esc_attr__\(\'امتیاز %s از ۵\', \'erfansanat\'\)/u', $rv), 'reviews.php per-review stars: role=img + translatable label');
$th = fe_src('inc/Core/Theme.php');
fe_check((bool) preg_match('/es-comment-rating[^\']*" role="img" aria-label="\' \. sprintf\(esc_attr__\(\'امتیاز %s از ۵\', \'erfansanat\'\)/u', $th), 'Theme.php comment rating: role=img + translatable label');
$cm = fe_src('comments.php');
fe_check((bool) preg_match('/role="img" aria-label="<\?php echo sprintf\(esc_attr__\(\'میانگین امتیاز %1\$s از ۵ بر اساس %2\$s رأی\', \'erfansanat\'\)/u', $cm), 'comments.php average: role=img + translatable label with ordered placeholders');
fe_check(!str_contains($rv, "'میانگین امتیاز ' . "), 'no concatenated rating sentence');

// -----------------------------------------------------------------------------
fe_goal('FE-6', 'Counts are always shown in Persian digits: server-printed counts go through es_fa_num(), and live-filters.js converts the count it writes, so digits never flip ۱۲ ↔ 12.');
fe_check(function_exists('es_fa_num') && es_fa_num(120) === '۱۲۰', 'es_fa_num() exists and converts');
$visibleIntCounts = [
    'archive-projects.php' => ['$totalProjectsCount', "wp_count_posts('projects')", '$pType->count', '$topC->count'],
    'woocommerce/archive-product.php' => ['$productCount; ?></span>', "wp_count_posts('product')"],
    'single-projects.php' => ['$currentViews'],
];
foreach ($visibleIntCounts as $file => $needles) {
    $src = fe_src($file);
    foreach ($needles as $n) {
        $raw = preg_quote($n, '/');
        $bad = preg_match_all('/<\?php echo \(int\) \(?' . $raw . '/', $src);
        fe_check($bad === 0, "{$file}: {$n} not echoed as Latin (int)", "{$bad} left");
    }
}
fe_check(!str_contains(fe_src('single-projects.php'), 'aria-label="تصویر <?php echo ($idx + 1); ?>"'), 'single-projects.php thumbnail label uses Persian digits');
$lf = fe_src('assets/js/live-filters.js');
fe_check(fe_js_fn($lf, 'toFa') !== '' && str_contains($lf, 'badge.textContent = toFa(totalCount)') && str_contains($lf, 'badge.textContent = toFa(initialCountValue)'), 'live-filters.js writes counts through toFa()');
fe_check(!str_contains($lf, 'badge.textContent = String(totalCount)'), 'no raw String(totalCount) count');
fe_check(str_contains(fe_src('assets/js/live-filters.min.js'), '۰'), 'live-filters.min.js rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-7', 'The product page makes no fixed compliance claims: the IP rating and certifications shown come from the product (attributes/meta) and the cell/badge is hidden when the product has none.');
fe_check(function_exists('es_product_compliance'), 'es_product_compliance() helper exists');
if (function_exists('es_product_compliance')) {
    $mk = static fn(array $attrs) => new class($attrs) { public function __construct(private array $a) {} public function get_attribute(string $k): string { return $this->a[$k] ?? ''; } };
    $c = es_product_compliance(990001, $mk(['pa_ip-rating' => 'IP68', 'pa_certification' => 'ISO 9001, CE']));
    fe_check($c === ['ip' => 'IP68', 'certs' => 'ISO 9001 · CE'], 'reads IP and certifications from attributes', json_encode($c, JSON_UNESCAPED_UNICODE));
    $c = es_product_compliance(990002, $mk([]));
    fe_check($c === ['ip' => '', 'certs' => ''], 'empty when the product has no data', json_encode($c, JSON_UNESCAPED_UNICODE));
}
$sum = fe_src('template-parts/product/summary.php');
$gal = fe_src('template-parts/product/gallery.php');
fe_check(!str_contains($sum, 'IP67 · ISO 9001'), 'summary.php: no hard-coded "IP67 · ISO 9001"');
fe_check((bool) preg_match('/if \(\$complianceText !== \'\'\) : \?>\s*<div class="ese-pdp-spec-cell">/', $sum), 'summary.php: standard cell only when the product has data');
fe_check(!str_contains($gal, 'ISO 9001:2015 · GS1'), 'gallery.php: no hard-coded "ISO 9001:2015 · GS1" badge');
fe_check((bool) preg_match('/if \(\$galleryCerts !== \'\'\) : \?>\s*<span class="es-prod-gallery-badge"/', $gal), 'gallery.php: badge only when the product has certifications');

// #29.2: no invented ESE-{ID} code on the product page when the product has no SKU / product_id.
foreach (['template-parts/product/summary.php', 'template-parts/product/specs-table.php'] as $tpl) {
    $html = (string) shell_exec('ES_ROOT=' . escapeshellarg($root) . ' ES_TPL=' . escapeshellarg($tpl) . ' ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/render-product-part.php') . ' 2>&1');
    fe_check($html !== '' && !str_contains($html, 'Fatal') && !str_contains($html, 'ESE-'), "#29.2 {$tpl}: product without SKU renders no invented ESE- code", (string) (preg_match('/ESE-\\S*|Fatal[^\\n]*/', $html, $mm) ? $mm[0] : 'empty output'));
}
fe_check(str_contains(fe_src('template-parts/product/summary.php'), 'ese-sku-copy-btn'), '#29.2 summary still has the SKU copy chip for products that have a code');

// -----------------------------------------------------------------------------
fe_goal('FE-8', 'With prefers-reduced-motion: reduce, no infinite animation keeps running site-wide (ping/pulse/spin/bounce/marquee/float stop; everything else runs at most once).');
$ct = fe_src('assets/css/src/custom-theme.css');
$ok = (bool) preg_match('/@media \(prefers-reduced-motion: reduce\) \{\s*\/\* FE-8[^*]*\*\/\s*\*,\s*\*::before,\s*\*::after \{\s*animation-iteration-count: 1 !important;/', $ct);
fe_check($ok, 'global rule caps every animation at one iteration');
foreach (['animate-ping', 'animate-pulse', 'animate-spin', 'animate-bounce', 'animate-marquee', 'animate-float', 'animate-spin-slow'] as $cls) {
    fe_check((bool) preg_match('/\.' . preg_quote($cls, '/') . '\b[^{]*\{\s*animation: none !important;/', substr($ct, (int) strpos($ct, '/* FE-8')) ?: ''), ".{$cls} stopped under reduced motion");
}
fe_check(str_contains(fe_src('assets/css/styles.min.css'), 'animation-iteration-count:1!important'), 'styles.min.css rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-9', 'Cart coupon field has a real (visually hidden) label; its placeholder and button text are translatable.');
$cart = fe_src('woocommerce/cart/cart.php');
fe_check((bool) preg_match('/<label for="coupon_code" class="sr-only"><\?php esc_html_e\(\'کد تخفیف\', \'erfansanat\'\); \?><\/label>/u', $cart), 'visually hidden <label for="coupon_code">');
fe_check(str_contains($cart, 'placeholder="<?php esc_attr_e(\'کد تخفیف یا هدیه...\', \'erfansanat\'); ?>"'), 'placeholder translatable');
fe_check(str_contains($cart, "<?php esc_html_e('اعمال کد', 'erfansanat'); ?>"), 'apply button text translatable');

// -----------------------------------------------------------------------------
fe_goal('FE-10', 'Mobile drawer is announced as a modal dialog, and the hamburger toggle label says "open" or "close" to match its state; both strings translatable.');
$hdr = fe_src('template-parts/header/site-header.php');
fe_check((bool) preg_match('/<aside data-mobile-sidebar="true" role="dialog" aria-modal="true" aria-label="<\?php esc_attr_e\(\'منوی موبایل\', \'erfansanat\'\); \?>"/u', $hdr), 'drawer <aside> has role=dialog aria-modal=true and a translatable label');
fe_check((bool) preg_match('/data-mobile-toggle="true"[^>]*aria-label="<\?php esc_attr_e\(\'باز کردن منوی موبایل\', \'erfansanat\'\); \?>"[^>]*data-label-open="<\?php esc_attr_e\(\'باز کردن منوی موبایل\', \'erfansanat\'\); \?>" data-label-close="<\?php esc_attr_e\(\'بستن منوی موبایل\', \'erfansanat\'\); \?>"/u', $hdr), 'toggle carries translatable open/close labels');
$main = fe_src('assets/js/main.js');
fe_check((bool) preg_match('/isOpen \? toggleBtn\.getAttribute\("data-label-close"\) : toggleBtn\.getAttribute\("data-label-open"\);\s*if \(toggleLabel\) toggleBtn\.setAttribute\("aria-label", toggleLabel\)/', $main), 'main.js swaps the toggle label on open/close');
fe_check(str_contains(fe_src('assets/js/main.min.js'), 'data-label-close'), 'main.min.js rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-11', 'License lightbox traps Tab while open and returns focus to the card that opened it.');
$main = fe_src('assets/js/main.js') . fe_src('assets/js/license-lightbox.js'); // FE-19a moved the lightbox out of main.js
fe_check((bool) preg_match("/licenseModal\.classList\.add\('flex'\);\s*document\.body\.style\.overflow = 'hidden';\s*enableModalFocusTrap\(licenseModal, \{ initialFocus: '#ese-license-lightbox-close' \}\);/", $main), 'openLicenseItem enables the focus trap');
fe_check((bool) preg_match("/var closeLicenseModal = function \(\) \{[^}]*disableModalFocusTrap\(licenseModal\);/", $main), 'closeLicenseModal disables it (restores focus)');

// -----------------------------------------------------------------------------
fe_goal('FE-12', 'Escape on an open desktop mega menu returns focus to its trigger when focus was inside it; product mega-menu tabs expose role=tab, aria-selected and aria-controls tied to their panels.');
$main = fe_src('assets/js/main.js');
fe_check((bool) preg_match('/function closeDesktopMegaMenuOnEscape\(\)[\s\S]{0,900}aria-expanded"\) === "true"[\s\S]{0,900}\.focus\(\)/', $main), 'Escape handler finds the open trigger and focuses it');
fe_check((bool) preg_match('/\(e\.key === "Escape" \|\| e\.keyCode === 27\)\s*\{\s*closeDesktopMegaMenuOnEscape\(\);/', $main), 'keydown Escape uses it');
$act = fe_js_fn($main, 'activateProdTab');
fe_check(str_contains($act, 'btn.setAttribute("aria-selected", String(isActive))'), 'activateProdTab keeps aria-selected in sync');
fe_check((bool) preg_match('/prodTabs\[i\]\.setAttribute\("role", "tab"\);[\s\S]{0,600}setAttribute\("aria-controls", /', $main) && str_contains($main, 'setAttribute("role", "tabpanel")'), 'tabs wired to panels with role=tab/tabpanel and aria-controls');
fe_check(str_contains(fe_src('assets/js/main.min.js'), 'tabpanel'), 'main.min.js rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-13', 'FAQ category filters are toggle buttons (aria-pressed) in a labelled group, not an incomplete ARIA tab pattern.');
$acc = fe_src('template-parts/faq/section-accordions.php');
fe_check(!str_contains($acc, 'role="tab"') && !str_contains($acc, 'role="tablist"') && !str_contains($acc, 'aria-selected'), 'no role=tab/tablist/aria-selected on the filters');
fe_check(str_contains($acc, '<div class="es-faq-cat-list" role="group"') && substr_count($acc, 'aria-pressed=') >= 2, 'filters are a role=group of aria-pressed buttons');
$fj = fe_src('assets/js/faq-page.js');
fe_check(str_contains($fj, "btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');") && !str_contains($fj, 'aria-selected'), 'faq-page.js keeps aria-pressed in sync');
fe_check(str_contains(fe_src('assets/js/faq-page.min.js'), 'aria-pressed'), 'faq-page.min.js rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-14', 'Every <img> on these templates reserves its space (width/height from the attachment or the local file) so it causes no layout shift; the blog hero LCP image also has srcset.');
$imgFiles = [
    'home.php', 'template-parts/home/section-about-intro.php', 'template-parts/home/section-projects-filter.php',
    'template-parts/licenses/section-grid.php', 'template-parts/about/section-overview.php', 'template-parts/about/section-hero.php',
    'template-parts/home/section-products-catalog.php', 'template-parts/cards/card-post.php', 'template-parts/cards/card-product.php',
    'template-parts/cards/card-project.php',
];
foreach ($imgFiles as $file) {
    $src = fe_src($file);
    $tags = [];
    $pos = 0;
    while (($start = strpos($src, '<img', $pos)) !== false) {
        $i = $start + 4;
        $n = strlen($src);
        while ($i < $n) {
            if (substr($src, $i, 5) === '<?php') { $e = strpos($src, '?>', $i); $i = $e === false ? $n : $e + 2; continue; }
            $two = substr($src, $i, 2);
            if ($two === '->' || $two === '=>') { $i += 2; continue; }
            if ($src[$i] === '>') { break; }
            $i++;
        }
        $tags[] = substr($src, $start, $i - $start + 1);
        $pos = $i + 1;
    }
    $bad = [];
    foreach ($tags as $tag) {
        if (str_contains($tag, ' hidden ')) { continue; } // JS-filled modal image, not in the layout flow
        if (!preg_match('/width=|es_image_size_attributes|\$\w*[Ss]izeAttrs?\b/', $tag)) {
            $bad[] = trim(substr(preg_replace('/\s+/', ' ', $tag), 0, 70));
        }
    }
    fe_check($bad === [], "{$file}: every <img> has width/height", implode(' | ', $bad));
}
$home = fe_src('home.php');
fe_check(str_contains($home, 'wp_get_attachment_image_srcset('), 'home.php blog hero slide uses the attachment srcset');
if (function_exists('es_image_size_attributes')) {
    fe_check((bool) preg_match('/^ width="\d+" height="\d+"$/', es_image_size_attributes(es_asset('images/light-element.jpg'))), 'es_image_size_attributes() reads a theme asset');
}

// -----------------------------------------------------------------------------
fe_goal('FE-15', 'header.php cannot emit en/ar hreflang alternates for pages that do not exist: every alternate passes MetaManager::filterHreflangTarget (verified already fixed by SEO-01/W1-3; locked here).');
$hd = fe_src('header.php');
fe_check(str_contains($hd, '$hrefEn = $filterAlternate($hrefEn);') && str_contains($hd, '$hrefAr = $filterAlternate($hrefAr);'), 'en/ar alternates pass the shared filter before output');
$enEcho = strpos($hd, 'hreflang="en"');
$gate   = strpos($hd, '$hrefEn = $filterAlternate($hrefEn);');
fe_check($gate !== false && $enEcho !== false && $gate < $enEcho, 'filter runs before the en alternate is printed');
fe_check(\ErfanSanat\Theme\SEO\MetaManager::filterHreflangTarget('https://example.test/ar/x/') === '', '/ar/ target dropped without live translations');

// -----------------------------------------------------------------------------
fe_goal('FE-16', 'The release zip does not ship hero.jpg / team/*.jpg, which are never served (es_asset() serves their .webp siblings) but are still named as option defaults, so they stay in the repo.');
$probe = 'import importlib.util,sys; s=importlib.util.spec_from_file_location("r", sys.argv[1]); m=importlib.util.module_from_spec(s); s.loader.exec_module(m); '
    . 'f=getattr(m,"superseded_by_webp",None); '
    . 'print("missing" if f is None else ",".join("1" if f(x) else "0" for x in ["assets/images/hero.jpg","assets/images/team/kamrani.jpg","assets/images/hero.webp","assets/images/light-element.jpg"]))';
$out = trim((string) shell_exec('python3 -B -c ' . escapeshellarg($probe) . ' ' . escapeshellarg($root . '/scripts/build-release-zip.py') . ' 2>&1'));
fe_check($out === '1,1,0,0', 'superseded_by_webp(): hero.jpg and team/*.jpg excluded, webp and other images kept', $out);
fe_check((bool) preg_match('/if is_excluded\(rel_posix, parts, dirs, globs\) or superseded_by_webp\(rel_posix\):/', fe_src('scripts/build-release-zip.py')), 'build_zip() applies the rule');
fe_check(is_file($root . '/assets/images/hero.jpg') && is_file($root . '/assets/images/hero.webp'), 'source files kept (still referenced as defaults)');

// -----------------------------------------------------------------------------
fe_goal('FE-17', 'Template UI text and a11y attributes are translatable (esc_html_e/esc_attr_e, domain erfansanat) and listed in languages/erfansanat.pot; output unchanged. cart.php is left to the WooCommerce branch (merge-conflict risk).');
$tplList = array_merge(glob($root . '/*.php') ?: [], glob($root . '/page-templates/*.php') ?: []);
foreach (['template-parts', 'woocommerce'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getExtension() === 'php') { $tplList[] = $f->getPathname(); }
    }
}
$hardCoded = [];
foreach ($tplList as $path) {
    $rel = substr($path, strlen($root) + 1);
    if ($rel === 'woocommerce/cart/cart.php') { continue; }
    foreach (token_get_all((string) file_get_contents($path)) as $tk) {
        if (!is_array($tk) || $tk[0] !== T_INLINE_HTML) { continue; }
        $h = (string) preg_replace(['#<script\b.*?</script>#is', '#<!--.*?-->#s', '#\s(data-[\w-]+|value|content|class|href)="[^"]*"#u'], '', $tk[1]);
        if (preg_match_all('/[\x{0600}-\x{06FF}][^<>]*/u', $h, $hm)) {
            foreach ($hm[0] as $txt) { $hardCoded[] = $rel . ': ' . mb_substr(trim($txt), 0, 30); }
        }
    }
}
fe_check(count($hardCoded) <= 2, 'at most 2 hard-coded Persian text nodes/attributes left in templates (excluding cart.php)', count($hardCoded) . ': ' . implode(' | ', array_slice($hardCoded, 0, 5)));
$pot = fe_src('languages/erfansanat.pot');
foreach (['فیلترهای هوشمند', 'پروژه موجود', 'منوی موبایل', 'مرتب‌سازی:'] as $msg) {
    fe_check(str_contains($pot, 'msgid "' . $msg . '"'), "erfansanat.pot lists \"{$msg}\"");
}
$potCheck = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/scripts/make-pot.php') . ' --check 2>&1');
fe_check(str_starts_with($potCheck, '0 string(s) missing'), 'scripts/make-pot.php --check: .pot is complete', trim(strtok($potCheck, "\n") ?: ''));

// -----------------------------------------------------------------------------
fe_goal('FE-18', 'Persian UI strings in front-end JS go through esT(), backed by window.erfanSanatI18n (wp_localize_script on the main bundle, translated entries only) with the Persian literal as fallback; every esT() string is a gettext msgid in ScriptStrings.');
$jsFiles = ['main', 'single-product', 'faq-page', 'live-filters', 'archive-ui', 'account-auth', 'single-project', 'home-timeline', 'home-hero'];
$esTStrings = [];
foreach ($jsFiles as $jf) {
    $js = fe_src("assets/js/{$jf}.js");
    $js = (string) preg_replace(['#/\*.*?\*/#s', '#(?<![:"\'\\\\])//[^\n]*#'], '', $js);
    // Collect and strip complete esT("…") calls first so a wrapped literal nested inside a concatenated selector string is not re-read as raw.
    $js = (string) preg_replace_callback('/esT\(\s*(["\'])((?:(?!\1)[^\\\\\n])*)\1\s*\)/u', static function (array $c) use (&$esTStrings): string { $esTStrings[$c[2]] = true; return 'esT()'; }, $js);
    preg_match_all('/(esT\(\s*)?(["\'])((?:(?!\2)[^\\\\\n])*?[\x{0600}-\x{06FF}](?:(?!\2)[^\\\\\n])*?)\2/u', $js, $mm, PREG_SET_ORDER);
    $raw = [];
    foreach ($mm as $m) {
        $text = $m[3];
        if ($m[1] !== '') { $esTStrings[$text] = true; continue; }
        if (mb_strlen($text) <= 1 || preg_match('/^[۰-۹٠-٩]+$/u', $text) || $text === 'همه') { continue; } // digits/normalisation/logic sentinel
        $raw[] = $text;
    }
    fe_check($raw === [], "{$jf}.js: no raw Persian UI literal", count($raw) . ': ' . implode(' | ', array_slice($raw, 0, 4)));
    fe_check(str_contains(fe_src("assets/js/{$jf}.min.js"), 'erfanSanatI18n'), "{$jf}.min.js rebuilt with the i18n helper");
}
$ssClass = '\\ErfanSanat\\Theme\\Core\\ScriptStrings';
fe_check(class_exists($ssClass), 'ScriptStrings class exists');
if (class_exists($ssClass)) {
    $map = $ssClass::map();
    $missing = array_diff(array_keys($esTStrings), array_keys($map));
    fe_check($esTStrings !== [] && $missing === [], 'every esT() string is listed in ScriptStrings::map()', implode(' | ', array_slice($missing, 0, 4)));
    fe_check($ssClass::forBrowser() === [], 'untranslated (Persian) site prints an empty object — no payload');
}
fe_check(str_contains(fe_src('inc/Core/AssetManager.php'), "wp_localize_script('erfansanat-main', 'erfanSanatI18n', \\ErfanSanat\\Theme\\Core\\ScriptStrings::forBrowser())"), 'AssetManager localizes erfanSanatI18n on the main bundle');

// -----------------------------------------------------------------------------
fe_goal('FE-17b', 'cart.php UI text is translatable too (esc_html_e/esc_attr_e, domain erfansanat), and the two concatenated template strings ("پروژه‌های X", "تصویر N") are sprintf-translatable; no hard-coded Persian text node/attribute is left in any template.');
// value="" is skipped globally (inquiry-modal.php radio values are stored submission data, not UI text) but checked on cart.php, whose button values are labels.
$hardAll = [];
$hardCart = [];
foreach ($tplList as $path) {
    $rel = substr($path, strlen($root) + 1);
    foreach (token_get_all((string) file_get_contents($path)) as $tk) {
        if (!is_array($tk) || $tk[0] !== T_INLINE_HTML) { continue; }
        foreach ([false, true] as $withValue) {
            if ($withValue && $rel !== 'woocommerce/cart/cart.php') { continue; }
            $h = (string) preg_replace(['#<script\b.*?</script>#is', '#<!--.*?-->#s', '#\s(data-[\w-]+|content|class|href' . ($withValue ? '' : '|value') . ')="[^"]*"#u'], '', $tk[1]);
            if (preg_match_all('/[\x{0600}-\x{06FF}][^<>]*/u', $h, $hm)) {
                foreach ($hm[0] as $txt) {
                    if ($withValue) { $hardCart[] = mb_substr(trim($txt), 0, 30); } else { $hardAll[] = $rel . ': ' . mb_substr(trim($txt), 0, 30); }
                }
            }
        }
    }
}
fe_check($hardCart === [], 'woocommerce/cart/cart.php: no hard-coded Persian text node/attribute (button value="" included)', count($hardCart) . ': ' . implode(' | ', array_slice($hardCart, 0, 5)));
fe_check($hardAll === [], 'no hard-coded Persian text node/attribute left in any template', count($hardAll) . ': ' . implode(' | ', array_slice($hardAll, 0, 5)));
$pot = fe_src('languages/erfansanat.pot');
foreach (['۱. بررسی سبد خرید', 'اقلام موجود در سبد سفارش شما', 'بروزرسانی سبد خرید', 'تعداد:', '%s کالا', 'پروژه‌های %s', 'تصویر %s'] as $msg) {
    fe_check(str_contains($pot, 'msgid "' . $msg . '"'), "erfansanat.pot lists \"{$msg}\"");
}
$potCheck = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/scripts/make-pot.php') . ' --check 2>&1');
fe_check(str_starts_with($potCheck, '0 string(s) missing'), 'scripts/make-pot.php --check: .pot is complete after FE-17b', trim(strtok($potCheck, "\n") ?: ''));

// -----------------------------------------------------------------------------
fe_goal('FE-12b', 'Product tabs and the products mega-menu tabs follow the ARIA tabs keyboard pattern: one roving tabindex=0 tab, Left/Right/Home/End move focus (RTL-aware: in RTL ArrowLeft goes to the next tab) and activate it. The other mega groups (data-mega-tab, data-mega-proj-tab) are not role=tab, so they keep plain button keyboard behaviour.');
$main = fe_src('assets/js/main.js');
$nav = fe_js_fn($main, 'esTabKeyNav');
fe_check($nav !== '' && str_contains($main, 'window.esTabKeyNav = esTabKeyNav'), 'main.js defines and exposes esTabKeyNav()');
// Behaviour: run the real helper in node against a minimal DOM stub (RTL, then LTR).
$nodeJs = 'var window={getComputedStyle:function(el){return {direction:el.dir};}};var document={documentElement:{dir:"rtl"}};'
    . 'function mk(dir,sel){var h={};return {dir:dir,tabIndex:0,focused:false,attrs:{"aria-selected":sel?"true":"false"},getAttribute:function(k){return this.attrs[k];},setAttribute:function(k,v){this.attrs[k]=String(v);},addEventListener:function(t,f){h[t]=f;},fire:function(k){var pd=false;h.keydown.call(this,{key:k,preventDefault:function(){pd=true;}});return pd;},focus:function(){out.focus=this.id;}};}'
    . 'var out={};function esTabKeyNav(tabs, onActivate){' . $nav . '}'
    . 'function run(dir){var t=[mk(dir,false),mk(dir,true),mk(dir,false)];t.forEach(function(x,i){x.id=i;});var act=[];esTabKeyNav(t,function(n){act.push(n.id);t.forEach(function(x){x.setAttribute("aria-selected",x===n?"true":"false");});});'
    . 'var r={ti:t.map(function(x){return x.tabIndex;}).join(",")};t[1].fire("ArrowLeft");r.left=out.focus;t[1].fire("ArrowRight");r.right=out.focus;t[0].fire("End");r.end=out.focus;t[2].fire("Home");r.home=out.focus;t[0].fire(dir==="rtl"?"ArrowRight":"ArrowLeft");r.wrap=out.focus;r.ti2=t.map(function(x){return x.tabIndex;}).join(",");r.act=act.join(",");r.pd=t[1].fire("Tab");return r;}'
    . 'console.log(JSON.stringify({rtl:run("rtl"),ltr:run("ltr")}));';
$res = $nav !== '' ? json_decode((string) shell_exec('node -e ' . escapeshellarg($nodeJs) . ' 2>&1'), true) : null;
fe_check(is_array($res) && $res['rtl']['ti'] === '-1,0,-1', 'roving tabindex: only the selected tab is in the Tab order', json_encode($res['rtl']['ti'] ?? $res));
fe_check(is_array($res) && $res['rtl']['left'] === 2 && $res['rtl']['right'] === 0, 'RTL: ArrowLeft moves to the next tab, ArrowRight to the previous', json_encode($res['rtl'] ?? null));
fe_check(is_array($res) && $res['ltr']['left'] === 0 && $res['ltr']['right'] === 2, 'LTR: ArrowRight moves to the next tab, ArrowLeft to the previous', json_encode($res['ltr'] ?? null));
fe_check(is_array($res) && $res['rtl']['end'] === 2 && $res['rtl']['home'] === 0 && $res['rtl']['wrap'] === 2, 'Home/End jump to first/last; arrows wrap around', json_encode($res['rtl'] ?? null));
fe_check(is_array($res) && $res['rtl']['act'] !== '' && $res['rtl']['ti2'] === '-1,-1,0' && $res['rtl']['pd'] === false, 'arrow keys activate the focused tab and move tabindex=0 with it; Tab is left alone', json_encode($res['rtl'] ?? null));
$sp = fe_src('assets/js/single-product.js');
fe_check((bool) preg_match('/window\.esTabKeyNav\(tabBtns/', $sp) && str_contains($sp, 'syncTabs()'), 'single-product.js wires the PDP tabs (.es-pdp-tab-btn) and re-syncs tabindex after a click');
fe_check((bool) preg_match('/esTabKeyNav\(prodTabs/', $main) && str_contains(fe_js_fn($main, 'activateProdTab'), 'prodTabSync'), 'main.js wires the products mega-menu tabs and re-syncs tabindex after hover/click activation');
$walker = fe_src('inc/Navigation/MegaMenuWalker.php') . fe_src('template-parts/header/site-header.php');
fe_check(!preg_match('/<button[^>]*role="tab"[^>]*data-mega-(proj-)?tab=|<button[^>]*data-mega-(proj-)?tab=[^>]*role="tab"/', $walker) && !preg_match('/projTabs\[[^\]]+\]\.setAttribute\("role", "tab"\)|\[data-mega-tab\][\s\S]{0,80}setAttribute\("role", "tab"\)/', $main), 'data-mega-tab / data-mega-proj-tab are plain buttons (no role=tab), so no arrow-key pattern is owed');
fe_check(fe_min_has('assets/js/main.min.js', 'esTabKeyNav') && fe_min_has('assets/js/single-product.min.js', 'esTabKeyNav'), 'minified bundles rebuilt');

// -----------------------------------------------------------------------------
// FE-19 helpers: run AssetManager::enqueueFrontendAssets() for real against the test WP stubs.
foreach (['is_author', 'is_date'] as $fn) {
    if (!function_exists($fn)) { eval('function ' . $fn . '(...$a): bool { return false; }'); }
}
/** @return array{scripts: array<string, array>, styles: array<string, array>} */
function fe_enqueued(array $query = [], string $template = ''): array {
    $GLOBALS['__es_scripts'] = [];
    $GLOBALS['__es_styles'] = [];
    $prevQuery = $GLOBALS['wp_query'] ?? null;
    $prevTpl = $GLOBALS['__es_test_page_template'] ?? null;
    $GLOBALS['wp_query'] = (object) $query;
    $GLOBALS['__es_test_page_template'] = $template;
    (new \ErfanSanat\Theme\Core\AssetManager())->enqueueFrontendAssets();
    $out = ['scripts' => $GLOBALS['__es_scripts'], 'styles' => $GLOBALS['__es_styles']];
    $GLOBALS['wp_query'] = $prevQuery;
    $GLOBALS['__es_test_page_template'] = $prevTpl;
    return $out;
}
/** A page module split out of main.js: gone from main, lives in its own built file, initialises on DOM ready, enqueued only where its markup renders. */
function fe_check_split_js(string $id, string $file, array $mustMove, array $onPages, array $offPages): void {
    $main = fe_src('assets/js/main.js');
    $mod = fe_src("assets/js/{$file}.js");
    $left = array_values(array_filter($mustMove, static fn(string $n): bool => str_contains($main, $n)));
    fe_check($left === [], "{$id}: main.js no longer contains the module code", implode(' | ', $left));
    $missing = array_values(array_filter($mustMove, static fn(string $n): bool => !str_contains($mod, $n)));
    fe_check($mod !== '' && $missing === [], "{$id}: assets/js/{$file}.js holds it", implode(' | ', $missing));
    fe_check((bool) preg_match('/document\.readyState === "loading"[\s\S]{0,120}DOMContentLoaded/', $mod), "{$id}: {$file}.js initialises on DOM ready like main.js did");
    fe_check(fe_src("assets/js/{$file}.min.js") !== '' && str_contains(fe_src("assets/js/{$file}.min.js"), $mustMove[0]), "{$id}: {$file}.min.js built");
    $handle = 'erfansanat-' . $file;
    foreach ($onPages as $label => [$q, $t]) {
        $sc = fe_enqueued($q, $t)['scripts'];
        fe_check(isset($sc[$handle]) && in_array('erfansanat-main', $sc[$handle]['deps'], true), "{$id}: enqueued (after erfansanat-main) on {$label}");
    }
    foreach ($offPages as $label => [$q, $t]) {
        fe_check(!isset(fe_enqueued($q, $t)['scripts'][$handle]), "{$id}: not enqueued on {$label}");
    }
}

// -----------------------------------------------------------------------------
fe_goal('FE-19a', 'The licenses & honors lightbox JS loads only on the licenses page (page-templates/page-licenses.php, or the licenses-and-honors slug that requires it), not in main.js on every page.');
fe_check_split_js('FE-19a', 'license-lightbox', ['ese-license-lightbox', 'openLicenseItem', 'data-license-zoom'],
    ['the page-licenses.php template' => [[], 'page-templates/page-licenses.php']],
    ['a plain page' => [[], ''], 'the front page' => [['is_front_page' => true], '']]);
fe_check((bool) preg_match("/is_page\('licenses-and-honors'\)[\s\S]{0,400}erfansanat-license-lightbox|erfansanat-license-lightbox[\s\S]{0,400}is_page\('licenses-and-honors'\)/", fe_src('inc/Core/AssetManager.php')) || (bool) preg_match("/\\\$isLicensesPage\s*=[^;]*is_page\('licenses-and-honors'\)/", fe_src('inc/Core/AssetManager.php')), 'FE-19a: the licenses-and-honors slug (page-licenses-and-honors.php) is gated too');

// -----------------------------------------------------------------------------
fe_goal('FE-19b', 'The home history timeline JS (template-parts/home/section-timeline.php, rendered only by the front page section manager) loads only on the front page, not in main.js on every page.');
fe_check_split_js('FE-19b', 'home-timeline', ['data-history-scroll-track', 'activateH2History', 'data-home2-history-btn'],
    ['the front page' => [['is_front_page' => true], '']],
    ['a plain page' => [[], ''], 'the licenses page' => [[], 'page-templates/page-licenses.php']]);
fe_check(str_contains(fe_src('assets/js/main.js'), '/* Home 2: Portfolio Category Filter Tabs') && str_contains(fe_src('assets/js/main.js'), 'function initHomeHeroVariants()'), 'FE-19b: the rest of initHomeHeroVariants (portfolio, Home 3) stays in main.js');

// -----------------------------------------------------------------------------
fe_goal('FE-19c', 'The home hero (Home 1 scene switcher + inline video, glass notch, LED matrix; template-parts/home/section-hero.php, a front-page section only) loads only on the front page. Shared pieces stay in main.js: carved-corner cards (also on other sections) and the unified S-curve tabs (window.esSyncUnifiedTabs, used by live-filters.js on archives).');
fe_check_split_js('FE-19c', 'home-hero', ['data-home1-scene-btn', 'warmHeroVideo', 'initHeroGlassNotchClip', 'initHeroEseLedMatrix', 'syncH1VideoUI', 'exitH1FullVideo'],
    ['the front page' => [['is_front_page' => true], '']],
    ['a plain page' => [[], ''], 'the licenses page' => [[], 'page-templates/page-licenses.php']]);
$main = fe_src('assets/js/main.js');
fe_check(str_contains($main, 'function initCarvedCornerCards()') && str_contains($main, 'window.esSyncUnifiedTabs = bindTabs') && str_contains($main, '/* Home 2: Portfolio Category Filter Tabs'), 'FE-19c: carved cards, unified tabs and the portfolio block stay in main.js');

// -----------------------------------------------------------------------------
fe_goal('FE-19d', 'The home history timeline CSS (.es-tl-*, data-history-*; ~945 lines of custom-theme.css) ships in its own stylesheet loaded only on the front page, after erfansanat-styles; no rule is lost or duplicated.');
require_once __DIR__ . '/css-fixtures.php';
$stylesCss = fe_src('assets/css/styles.css');
$tlCss = fe_src('assets/css/home-timeline.css');
fe_check(!str_contains($stylesCss, '.es-tl-deck') && !str_contains($stylesCss, '@keyframes esTlOrbitHaloSpin') && !str_contains(fe_src('assets/css/src/custom-theme.css'), '.es-tl-deck'), 'FE-19d: styles.css / custom-theme.css no longer carry the timeline rules');
fe_check(str_contains($tlCss, '.es-tl-deck') && str_contains($tlCss, '@keyframes esTlOrbitHaloSpin') && str_contains($tlCss, '.es-tl-section [data-history-reveal]'), 'FE-19d: assets/css/home-timeline.css holds them');
fe_check(str_contains(fe_src('assets/css/home-timeline.min.css'), 'es-tl-deck'), 'FE-19d: home-timeline.min.css built');
$baseCustom = (string) shell_exec('git -C ' . escapeshellarg($root) . ' show ed04e05:assets/css/src/custom-theme.css 2>/dev/null');
if ($baseCustom !== '') {
    $before = es_test_css_selectors($baseCustom);
    $after = array_merge(es_test_css_selectors(fe_src('assets/css/src/custom-theme.css')), es_test_css_selectors($tlCss), es_test_css_selectors(fe_src('assets/css/shop-price-range.css'))); // FE-19f moved the price slider rules out too
    sort($before);
    sort($after);
    fe_check($before === $after, 'FE-19d: custom-theme.css + home-timeline.css have exactly the selectors custom-theme.css had (nothing lost or duplicated)', count($before) . ' vs ' . count($after));
}
$onFront = fe_enqueued(['is_front_page' => true], '')['styles'];
fe_check(isset($onFront['erfansanat-home-timeline']) && in_array('erfansanat-styles', $onFront['erfansanat-home-timeline']['deps'], true), 'FE-19d: enqueued (after erfansanat-styles) on the front page');
fe_check(!isset(fe_enqueued([], '')['styles']['erfansanat-home-timeline']) && !isset(fe_enqueued([], 'page-templates/page-licenses.php')['styles']['erfansanat-home-timeline']), 'FE-19d: not enqueued on other pages');

// -----------------------------------------------------------------------------
// FE-19e/f helpers: page conditionals the shared bootstrap does not stub (read from the test wp_query).
foreach (['is_shop', 'is_product'] as $fn) {
    if (!function_exists($fn)) { eval('function ' . $fn . '(): bool { return (bool) ($GLOBALS[\'wp_query\']->' . $fn . ' ?? false); }'); }
}
/** Enqueued scripts/styles with the header account action option set, for a given user. */
function fe_enqueued_as(int $userId, string $accountAction, array $query = [], string $template = ''): array {
    $prevUser = $GLOBALS['__es_current_user'] ?? 0;
    $GLOBALS['__es_current_user'] = $userId;
    add_filter('pre_option_ese_theme_options', static fn() => ['header_account_action' => $accountAction]);
    es_option('__CLEAR_CACHE__');
    $out = fe_enqueued($query, $template);
    remove_all_filters('pre_option_ese_theme_options');
    es_option('__CLEAR_CACHE__');
    $GLOBALS['__es_current_user'] = $prevUser;
    return $out;
}

// -----------------------------------------------------------------------------
fe_goal('FE-19e', 'The auth (quick login) modal JS loads only where template-parts/header/auth-modal.php renders: for guests when the header account action is modal_login, on single product pages, or on the recruitment page (page-recruitment.php or the recruitment slug). Never for logged-in users. Shared helpers (esFocusTrap, body-scroll unlock, mobile drawer close) stay in main.js.');
fe_check_split_js('FE-19e', 'auth-modal', ['data-auth-modal-backdrop', 'openAuthModal', 'closeAuthModal', 'data-auth-fallback-url'],
    ['a guest on the recruitment template' => [[], 'page-templates/page-recruitment.php'], 'a guest on a single product page' => [['is_product' => true], '']],
    ['a guest on a plain page (direct_link account action)' => [[], ''], 'a guest on the front page' => [['is_front_page' => true], '']]);
$authHandle = 'erfansanat-auth-modal';
$sc = fe_enqueued_as(0, 'modal_login')['scripts'];
fe_check(isset($sc[$authHandle]) && in_array('erfansanat-main', $sc[$authHandle]['deps'], true), 'FE-19e: enqueued for a guest on any page when the header account action is modal_login');
fe_check(!isset(fe_enqueued_as(1, 'modal_login')['scripts'][$authHandle]), 'FE-19e: not enqueued for a logged-in user (modal_login)');
fe_check(!isset(fe_enqueued_as(1, 'direct_link', [], 'page-templates/page-recruitment.php')['scripts'][$authHandle]) && !isset(fe_enqueued_as(1, 'direct_link', ['is_product' => true])['scripts'][$authHandle]), 'FE-19e: not enqueued for a logged-in user on recruitment / product pages');
fe_check((bool) preg_match("/\\\$needAuthModal\s*=[^;]*is_page\('recruitment'\)/", fe_src('inc/Core/AssetManager.php')), 'FE-19e: the recruitment slug is gated too, like site-header.php');
$authJs = fe_src('assets/js/auth-modal.js');
fe_check(str_contains($authJs, 'window.esFocusTrap') && str_contains($authJs, 'window.esUnlockBodyScroll') && str_contains($authJs, 'window.esCloseMobileDrawer'), 'FE-19e: auth-modal.js uses the main.js helpers (focus trap, body-scroll unlock, mobile drawer close)');
$main = fe_src('assets/js/main.js');
fe_check(str_contains($main, 'window.esUnlockBodyScroll = unlockBodyScrollIfNoneOpen') && (bool) preg_match('/window\.esCloseMobileDrawer\s*=\s*function/', $main) && str_contains($main, 'function hasOpenBlockingOverlay()'), 'FE-19e: main.js exposes those helpers and still counts the auth modal as a blocking overlay');
fe_check(fe_min_has('assets/js/main.min.js', 'esUnlockBodyScroll') && fe_min_has('assets/js/auth-modal.min.js', 'esUnlockBodyScroll'), 'FE-19e: minified bundles rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-19f', 'The shop price range slider ([data-product-price-range], rendered only by woocommerce/archive-product.php) ships nothing on other pages: its JS lives only in live-filters.js (main.js carried a second copy inside initProductsArchive, which the archive skips via data-filters-ready), and its CSS moves out of styles.css into shop-price-range.css, loaded only on the shop / product taxonomy archives; no rule is lost or duplicated.');
$main = fe_src('assets/js/main.js');
fe_check(!str_contains($main, 'data-product-price-range') && !str_contains($main, 'data-product-price-label'), 'FE-19f: main.js no longer carries the price slider handler');
fe_check(str_contains(fe_src('assets/js/live-filters.js'), 'data-product-price-range'), 'FE-19f: live-filters.js still drives the slider');
fe_check(!fe_min_has('assets/js/main.min.js', 'data-product-price-range'), 'FE-19f: main.min.js rebuilt');
$sc = fe_enqueued(['is_shop' => true], '')['scripts'];
fe_check(isset($sc['erfansanat-live-filters']) && !isset(fe_enqueued([], '')['scripts']['erfansanat-live-filters']), 'FE-19f: live-filters.js is enqueued on the shop and not on a plain page');
$stylesCss = fe_src('assets/css/styles.css');
$prCss = fe_src('assets/css/shop-price-range.css');
fe_check(!str_contains($stylesCss, 'data-product-price-range') && !str_contains(fe_src('assets/css/src/custom-theme.css'), 'data-product-price-range'), 'FE-19f: styles.css / custom-theme.css no longer carry the slider rules');
fe_check(str_contains($prCss, 'input[type="range"][data-product-price-range="true"]::-webkit-slider-thumb') && str_contains($prCss, '::-moz-range-thumb') && str_contains($prCss, ':focus-visible'), 'FE-19f: assets/css/shop-price-range.css holds them');
fe_check(str_contains(fe_src('assets/css/shop-price-range.min.css'), 'data-product-price-range'), 'FE-19f: shop-price-range.min.css built');
$baseCustom = (string) shell_exec('git -C ' . escapeshellarg($root) . ' show 35ed482:assets/css/src/custom-theme.css 2>/dev/null');
if ($baseCustom !== '') {
    $before = es_test_css_selectors($baseCustom);
    $after = array_merge(es_test_css_selectors(fe_src('assets/css/src/custom-theme.css')), es_test_css_selectors($prCss));
    sort($before);
    sort($after);
    fe_check($before === $after, 'FE-19f: custom-theme.css + shop-price-range.css have exactly the selectors custom-theme.css had (nothing lost or duplicated)', count($before) . ' vs ' . count($after));
}
$onShop = fe_enqueued(['is_shop' => true], '')['styles'];
fe_check(isset($onShop['erfansanat-shop-price-range']) && in_array('erfansanat-styles', $onShop['erfansanat-shop-price-range']['deps'], true), 'FE-19f: enqueued (after erfansanat-styles) on the shop');
fe_check(!isset(fe_enqueued([], '')['styles']['erfansanat-shop-price-range']) && !isset(fe_enqueued(['is_front_page' => true], '')['styles']['erfansanat-shop-price-range']) && !isset(fe_enqueued(['is_product' => true], '')['styles']['erfansanat-shop-price-range']), 'FE-19f: not enqueued on a plain page, the front page or a single product');
fe_check((bool) preg_match("/is_product_taxonomy\(\)[\s\S]{0,300}erfansanat-shop-price-range|\\\$isShopArchive\s*=[^;]*is_product_taxonomy\(\)/", fe_src('inc/Core/AssetManager.php')), 'FE-19f: product category / tag archives are gated too');

// -----------------------------------------------------------------------------
fe_goal('FE-20', 'theme-components.css and faq-page.css use logical properties (margin/padding-inline-*, inset-inline-*, border-inline-*, text-align:start/end) wherever the RTL output is identical; physically named parts, decorative shape geometry (gradients/masks/clip/offset shadows), transforms, direction-specific rules and LTR-isolated elements keep physical properties.');
/** Resolve a stylesheet to RTL physical properties, comments stripped and whitespace normalised. */
function fe_rtl_physical(string $css): string {
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
    $map = [
        'inset-inline-start' => 'right', 'inset-inline-end' => 'left',
        'margin-inline-start' => 'margin-right', 'margin-inline-end' => 'margin-left',
        'padding-inline-start' => 'padding-right', 'padding-inline-end' => 'padding-left',
        'border-inline-start' => 'border-right', 'border-inline-end' => 'border-left',
    ];
    $css = (string) preg_replace_callback('/(?<![\w-])(inset|margin|padding|border)-inline-(start|end)(?=[-\s:])/', static fn(array $m): string => $map[$m[1] . '-inline-' . $m[2]], $css);
    $css = (string) preg_replace_callback('/text-align(\s*:\s*)(start|end)\b/', static fn(array $m): string => 'text-align' . $m[1] . ($m[2] === 'start' ? 'right' : 'left'), $css);
    return trim((string) preg_replace('/\s+/', ' ', $css));
}
$physRe = '/(?<![\w-])(margin-(left|right)|padding-(left|right)|left|right|border-(left|right)(-color|-width|-style)?)\s*:|text-align\s*:\s*(left|right)\b/';
foreach (['theme-components' => 52, 'faq-page' => 0] as $cssName => $maxPhysical) {
    $now = fe_src("assets/css/{$cssName}.css");
    $base = (string) shell_exec('git -C ' . escapeshellarg($root) . ' show 77b04f5:' . escapeshellarg("assets/css/{$cssName}.css") . ' 2>/dev/null');
    if ($base !== '') {
        // Later, intentional edits to the same files are applied to the snapshot so this stays a
        // logical-properties equivalence check: #25 placeholder colour #94a3b8 → #64748b (4.5:1).
        $base = (string) preg_replace_callback('/(::placeholder\s*\{[^}]*?(?<![-\w])color\s*:\s*)#94a3b8/', static fn(array $m): string => $m[1] . '#64748b', $base);
        fe_check(fe_rtl_physical($now) === fe_rtl_physical($base), "FE-20: {$cssName}.css resolves to exactly the pre-FE-20 rules in RTL (right=inline-start, left=inline-end)");
    }
    $physical = preg_match_all($physRe, (string) preg_replace('#/\*.*?\*/#s', '', $now));
    fe_check($physical <= $maxPhysical, "FE-20: {$cssName}.css keeps at most {$maxPhysical} physical left/right declarations (the documented skips)", "{$physical} left");
    fe_check(preg_match('/inset-inline-(start|end)|margin-inline-(start|end)|text-align:\s*start/', $now) === 1 && preg_match('/inset-inline-(start|end)|margin-inline-(start|end)|text-align:start/', fe_src("assets/css/{$cssName}.min.css")) === 1, "FE-20: {$cssName}.css and its .min.css use logical properties");
}
$tc = fe_src('assets/css/theme-components.css');
fe_check((bool) preg_match('/\.es-contact-phone\s*\{[^}]*direction:\s*ltr/', $tc) && (bool) preg_match('/\.ese-card--1__badge-bl\s*\{[^}]*\bleft:/', $tc) && (bool) preg_match('/\.ese-filter-search-icon\s*\{[^}]*\bright:[^}]*transform/s', $tc), 'FE-20: LTR-isolated and transform-centred rules keep physical properties');

// -----------------------------------------------------------------------------
fe_goal('FE-12c (#30)', 'Every role="tab" in the front-end templates sits after a role="tablist", points aria-controls at an id the same template renders, and the JS that owns its group handles ArrowLeft/ArrowRight/Home/End (esTabKeyNav or an equivalent handler).');
/** Full start tag around $off, skipping embedded <?php ... ?> blocks (their ">" are not the tag end). */
function fe_tag_at(string $src, int $off): string {
    $lt = $off;
    while ($lt > 0) {
        $lt = strrpos(substr($src, 0, $lt), '<');
        if ($lt === false) { return ''; }
        if (substr($src, $lt, 5) !== '<?php' && substr($src, $lt, 2) !== '<?') { break; }
    }
    $len = strlen($src);
    for ($i = $lt + 1; $i < $len; $i++) {
        if (substr($src, $i, 5) === '<?php') {
            $end = strpos($src, '?>', $i);
            if ($end === false) { return ''; }
            $i = $end + 1;
            continue;
        }
        if ($src[$i] === '>') { return substr($src, $lt, $i - $lt + 1); }
    }
    return '';
}
$jsFiles = array_values(array_filter(glob($root . '/assets/js/*.js') ?: [], static fn(string $f): bool => !str_ends_with($f, '.min.js')));
$tabProblems = [];
$tabGroups = [];
foreach ($tplFiles as $rel) {
    if (str_starts_with($rel, 'inc/')) { continue; } // admin screens are not theme templates
    $src = fe_src($rel);
    if (!preg_match_all('/\brole="tab"/', $src, $tm, PREG_OFFSET_CAPTURE)) { continue; }
    foreach ($tm[0] as [, $off]) {
        $line = substr_count(substr($src, 0, $off), "\n") + 1;
        $tag = fe_tag_at($src, $off);
        $where = "{$rel}:{$line}";
        $listOff = strrpos(substr($src, 0, $off), 'role="tablist"');
        if ($listOff === false) { $tabProblems[] = "{$where} no role=tablist before it"; }
        if (!preg_match('/\baria-controls="([^"<]*)/', $tag, $am) || $am[1] === '') {
            $tabProblems[] = "{$where} no literal aria-controls";
        } elseif (!str_contains($src, 'id="' . $am[1])) {
            $tabProblems[] = "{$where} aria-controls={$am[1]}… has no matching id in the template";
        }
        if (!preg_match('/\b(data-[a-z0-9-]+)=/', $tag, $dm)) { $tabProblems[] = "{$where} no data-* hook for its JS"; continue; }
        // JS may select the group by its data-* hook or by its first class name.
        $hooks = [$dm[1]];
        if (preg_match('/\bclass="(es[e]?-[\w-]*)/', $tag, $cm2)) { $hooks[] = $cm2[1]; }
        $tabGroups[$dm[1]] = ['hooks' => $hooks, 'where' => $tabGroups[$dm[1]]['where'] ?? $where];
    }
}
foreach ($tabGroups as $grp) {
    $ok = false;
    $owners = [];
    foreach ($grp['hooks'] as $attr) {
      $hookOwners = array_values(array_filter($jsFiles, static fn(string $f): bool => str_contains((string) file_get_contents($f), $attr)));
      $owners = array_merge($owners, $hookOwners);
      foreach ($hookOwners as $f) {
        $js = (string) file_get_contents($f);
        // esTabKeyNav(VAR, …) where VAR was selected by this hook (e.g. tabs = root.querySelectorAll('[data-x]')).
        if (preg_match_all('/(?<!function )esTabKeyNav\(\s*([A-Za-z_$][\w$]*)/', $js, $vm)) {
            foreach (array_unique($vm[1]) as $var) {
                if (preg_match('/\b' . preg_quote($var, '/') . '\s*=\s*[^;]*' . preg_quote($attr, '/') . '/', $js)) { $ok = true; }
            }
        }
        if (str_contains($js, "'ArrowLeft'") || str_contains($js, '"ArrowLeft"')) {
            $hasAll = true;
            foreach (['ArrowLeft', 'ArrowRight', 'Home', 'End'] as $k) {
                if (!str_contains($js, "'{$k}'") && !str_contains($js, "\"{$k}\"")) { $hasAll = false; }
            }
            if ($hasAll && preg_match('/' . preg_quote($attr, '/') . '[\s\S]{0,2500}(\'|")Home\1/', $js)) { $ok = true; }
        }
      }
    }
    if (!$ok) { $tabProblems[] = '[' . implode('|', $grp['hooks']) . '] (' . $grp['where'] . ') no Arrow/Home/End handler in ' . ($owners === [] ? 'any JS' : implode(',', array_unique(array_map('basename', $owners)))); }
}
fe_check(count($tabGroups) >= 6, 'scanner found the role="tab" groups', implode(', ', array_keys($tabGroups)));
fe_check($tabProblems === [], 'every role="tab" group: in a tablist, aria-controls → existing id, Arrow/Home/End keys', count($tabProblems) . ': ' . implode(' | ', $tabProblems));
$spJs = fe_src('assets/js/single-product.js');
fe_check((bool) preg_match("/b\.setAttribute\('aria-selected', 'false'\)[\s\S]{0,1200}this\.setAttribute\('aria-selected', 'true'\)/", $spJs), 'product tabs update aria-selected on click');

// -----------------------------------------------------------------------------
fe_goal('FE-4b (#25)', 'Placeholders, disabled controls and light text on dark backgrounds reach 4.5:1: no #94a3b8/#cbd5e1 placeholder (CSS ::placeholder or placeholder:text-slate-300/400 classes), the disabled add-to-cart text reaches 4.5:1 on its background, and no CSS rule with a dark background sets text below 4.5:1.');
function fe_hex(string $v): ?string {
    $v = strtolower(trim(str_replace('!important', '', $v)));
    if (preg_match('/^#([0-9a-f]{6})$/', $v, $m)) { return '#' . $m[1]; }
    if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $v, $m)) { return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3]; }
    return null;
}
function fe_lum(string $hex): float {
    $c = array_map(static fn(string $h): float => hexdec($h) / 255, str_split(substr($hex, 1), 2));
    $c = array_map(static fn(float $x): float => $x <= 0.03928 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4, $c);
    return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
}
function fe_contrast(string $a, string $b): float {
    $la = fe_lum($a); $lb = fe_lum($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
}
$feCss = array_values(array_filter(array_merge(glob($root . '/assets/css/*.css') ?: [], glob($root . '/assets/css/src/*.css') ?: []), static fn(string $f): bool => !str_ends_with($f, '.min.css') && !str_contains(basename($f), 'admin-') && basename($f) !== 'styles.css'));
$phBad = []; $disBad = []; $darkBad = [];
foreach ($feCss as $f) {
    $css = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($f));
    if (!preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $rm, PREG_SET_ORDER)) { continue; }
    foreach ($rm as [, $sel, $body]) {
        $sel = trim((string) preg_replace('/\s+/', ' ', $sel));
        if (!preg_match('/(?<![-\w])color\s*:\s*([^;]+)/', $body, $cm3) || ($fg = fe_hex($cm3[1])) === null) { continue; }
        $bg = preg_match('/background(?:-color)?\s*:\s*(#[0-9a-fA-F]{3,6})\b/', $body, $bm) ? fe_hex($bm[1]) : null;
        $tag = basename($f) . ' ' . substr($sel, -70);
        if (str_contains($sel, '::placeholder')) {
            // Inputs sit on white or slate-50: take the worse of the two when the rule has no background.
            $r = $bg !== null ? fe_contrast($fg, $bg) : min(fe_contrast($fg, '#ffffff'), fe_contrast($fg, '#f8fafc'));
            if ($r < 4.5) { $phBad[] = "{$tag} {$fg} " . round($r, 2); }
        } elseif (preg_match('/:disabled|\.disabled\b/', $sel) && !str_contains($sel, ':not(:disabled)') && $bg !== null) {
            $r = fe_contrast($fg, $bg);
            if ($r < 4.5) { $disBad[] = "{$tag} {$fg}/{$bg} " . round($r, 2); }
        } elseif ($bg !== null && fe_lum($bg) < 0.1) {
            $r = fe_contrast($fg, $bg);
            if ($r < 4.5) { $darkBad[] = "{$tag} {$fg}/{$bg} " . round($r, 2); }
        }
    }
}
$phClass = [];
foreach ($tplFiles as $rel) {
    if (str_starts_with($rel, 'inc/Admin/')) { continue; }
    if (preg_match_all('/(?<![\w-])placeholder(?::text-|-)slate-(?:300|400)\b/', fe_src($rel), $pm, PREG_OFFSET_CAPTURE)) {
        foreach ($pm[0] as [, $off]) { $phClass[] = $rel . ':' . (substr_count(substr(fe_src($rel), 0, $off), "\n") + 1); }
    }
}
fe_check($phBad === [], '::placeholder colours reach 4.5:1 on the input background', implode(' | ', $phBad));
fe_check($phClass === [], 'no placeholder:text-slate-300/400 (or placeholder-slate-*) classes in templates', count($phClass) . ': ' . implode(', ', array_slice($phClass, 0, 6)));
fe_check($disBad === [], 'disabled control text reaches 4.5:1 on its own background', implode(' | ', $disBad));
fe_check($darkBad === [], 'no CSS rule with a dark background sets text below 4.5:1', implode(' | ', $darkBad));
fe_check(!str_contains(fe_src('assets/css/woocommerce-custom.min.css'), 'color:#94a3b8!important;box-shadow:none'), 'woocommerce-custom.min.css rebuilt');

//@@NEXT@@

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
