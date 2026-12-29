<?php
/**
 * Regenerate languages/erfansanat.pot from the theme's gettext calls (text domain 'erfansanat').
 *
 * Usage: php scripts/make-pot.php            (writes languages/erfansanat.pot)
 *        php scripts/make-pot.php --out=FILE (writes FILE instead, e.g. for tests)
 *        php scripts/make-pot.php --check    (exit 1 when the .pot is missing a string)
 *
 * A comment starting with «translators:» just before a call (as in wp i18n make-pot) is
 * written as a «#.» line above that entry.
 *
 * Reads every theme PHP file except tests/, scripts/, docs/, vendor/, node_modules/.
 * Recognised: __, _e, esc_html__, esc_html_e, esc_attr__, esc_attr_e, _x, _ex, esc_html_x,
 * esc_attr_x, _n, _nx, _n_noop, _nx_noop — only calls whose arguments are string literals and
 * whose domain is 'erfansanat' — plus self::t('…') / self::tr('…') (OptionsSchema / FieldRenderer __() wrappers). Entries are sorted by msgid (byte order), references by file/line.
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root   = dirname(__DIR__);
$domain = 'erfansanat';
$check  = in_array('--check', $argv, true);
$outArg = '';
foreach ($argv as $a) {
    if (str_starts_with($a, '--out=')) {
        $outArg = substr($a, 6);
    }
}

/**
 * The «translators:» comment that belongs to the gettext call at token $i, if any: walks back
 * over the tokens that can sit between such a comment and the call (array key, =>, =, (,
 * sprintf, echo, return …) and stops at anything else.
 *
 * @param array<int, mixed> $tokens
 */
function pot_translator_comment(array $tokens, int $i): ?string {
    $skip = [T_WHITESPACE, T_DOUBLE_ARROW, T_CONSTANT_ENCAPSED_STRING, T_VARIABLE, T_STRING, T_RETURN, T_ECHO, T_PRINT, T_DOUBLE_COLON, T_NS_SEPARATOR, T_OPEN_TAG];
    if (defined('T_NAME_FULLY_QUALIFIED')) {
        $skip[] = T_NAME_FULLY_QUALIFIED;
    }
    for ($k = $i - 1, $steps = 0; $k >= 0 && $steps < 40; $k--, $steps++) {
        $t = $tokens[$k];
        if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            $c = trim((string) preg_replace('#^/\*+|\*+/$|^//#', '', trim($t[1])));
            $c = trim((string) preg_replace('/\s*\n\s*\*?\s*/', ' ', $c));
            return stripos($c, 'translators:') === 0 ? $c : null;
        }
        if (is_array($t) ? in_array($t[0], $skip, true) : in_array($t, ['(', '=', '[', '.'], true)) {
            continue;
        }
        return null;
    }
    return null;
}

/** function => [msgid arg index, plural arg index|null, context arg index|null, domain arg index] */
$specs = [
    '__' => [0, null, null, 1], '_e' => [0, null, null, 1],
    'esc_html__' => [0, null, null, 1], 'esc_html_e' => [0, null, null, 1],
    'esc_attr__' => [0, null, null, 1], 'esc_attr_e' => [0, null, null, 1],
    '_x' => [0, null, 1, 2], '_ex' => [0, null, 1, 2], 'esc_html_x' => [0, null, 1, 2], 'esc_attr_x' => [0, null, 1, 2],
    '_n' => [0, 1, null, 3], '_n_noop' => [0, 1, null, 2], '_nx' => [0, 1, 3, 4], '_nx_noop' => [0, 1, 2, 3],
];

$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
    if ($f->getExtension() !== 'php' || preg_match('#^(tests|scripts|docs|vendor|node_modules|dist|languages)/#', $rel)) {
        continue;
    }
    $files[] = $rel;
}
sort($files);

$entries = []; // key => ['ctxt'=>?, 'id'=>, 'plural'=>?, 'refs'=>[]]
foreach ($files as $rel) {
    $tokens = token_get_all((string) file_get_contents($root . '/' . $rel));
    $n = count($tokens);
    for ($i = 0; $i < $n; $i++) {
        $t = $tokens[$i];
        if (!is_array($t) || $t[0] !== T_STRING) {
            continue;
        }
        $prev = $i - 1;
        while ($prev >= 0 && is_array($tokens[$prev]) && $tokens[$prev][0] === T_WHITESPACE) { $prev--; }
        $prevTok = $prev >= 0 ? $tokens[$prev] : null;
        // OptionsSchema::t() / FieldRenderer::tr() wrap __($text, 'erfansanat'): self::t('…'), self::tr('…').
        $isSchemaT = in_array($t[1], ['t', 'tr'], true) && is_array($prevTok) && $prevTok[0] === T_DOUBLE_COLON
            && is_array($tokens[$prev - 1] ?? null) && in_array(strtolower($tokens[$prev - 1][1]), ['self', 'static'], true);
        if (!$isSchemaT && (!isset($specs[$t[1]]) || (is_array($prevTok) && in_array($prevTok[0], [T_FUNCTION, T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_NULLSAFE_OBJECT_OPERATOR], true)))) {
            continue;
        }
        $j = $i + 1;
        while ($j < $n && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) { $j++; }
        if (($tokens[$j] ?? null) !== '(') {
            continue;
        }
        // Collect top-level arguments; each is a literal string or null (not literal).
        $args = [];
        $cur = [];
        $depth = 0;
        for ($k = $j + 1; $k < $n; $k++) {
            $tk = $tokens[$k];
            if ($tk === '(' || $tk === '[') { $depth++; }
            if ($tk === ')' || $tk === ']') {
                if ($depth === 0) { $args[] = $cur; break; }
                $depth--;
            }
            if ($tk === ',' && $depth === 0) { $args[] = $cur; $cur = []; continue; }
            if (is_array($tk) && in_array($tk[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) { continue; }
            $cur[] = $tk;
        }
        $lit = static function (array $arg): ?string {
            if (count($arg) !== 1 || !is_array($arg[0]) || $arg[0][0] !== T_CONSTANT_ENCAPSED_STRING) {
                return null;
            }
            $raw = $arg[0][1];
            if ($raw[0] === "'") {
                return str_replace(["\\'", '\\\\'], ["'", '\\'], substr($raw, 1, -1));
            }
            return stripcslashes(substr($raw, 1, -1));
        };
        [$idI, $plI, $cxI, $dmI] = $isSchemaT ? [0, null, null, null] : $specs[$t[1]];
        if ($dmI !== null && $lit($args[$dmI] ?? []) !== $domain) {
            continue;
        }
        $id = $lit($args[$idI] ?? []);
        if ($id === null || $id === '') {
            continue;
        }
        $plural = $plI !== null ? $lit($args[$plI] ?? []) : null;
        $ctxt   = $cxI !== null ? $lit($args[$cxI] ?? []) : null;
        $key = ($ctxt ?? '') . "\x04" . $id;
        if (!isset($entries[$key])) {
            $entries[$key] = ['ctxt' => $ctxt, 'id' => $id, 'plural' => $plural, 'refs' => [], 'notes' => []];
        }
        $note = pot_translator_comment($tokens, $i);
        if ($note !== null && !in_array($note, $entries[$key]['notes'], true)) {
            $entries[$key]['notes'][] = $note;
        }
        $ref = $rel . ':' . $t[2];
        if (!in_array($ref, $entries[$key]['refs'], true)) {
            $entries[$key]['refs'][] = $ref;
        }
    }
}

uasort($entries, static fn(array $a, array $b): int => strcmp($a['id'], $b['id']) ?: strcmp((string) $a['ctxt'], (string) $b['ctxt']));

$potPath = $outArg !== '' ? $outArg : $root . '/languages/erfansanat.pot';
if ($check) {
    $existing = (string) @file_get_contents($potPath);
    $missing = [];
    foreach ($entries as $e) {
        if (!str_contains($existing, 'msgid ' . pot_quote($e['id']) . "\n")) {
            $missing[] = $e['id'];
        }
    }
    echo count($missing) . " string(s) missing from languages/erfansanat.pot\n";
    foreach (array_slice($missing, 0, 20) as $m) { echo "  - {$m}\n"; }
    exit($missing === [] ? 0 : 1);
}

function pot_quote(string $s): string {
    return '"' . addcslashes($s, "\0..\37\"\\") . '"';
}

preg_match('/^\s*Version:\s*(\S+)/m', (string) file_get_contents($root . '/style.css'), $vm);
$version = $vm[1] ?? '0.0.0';
$out  = "# Copyright (C) " . gmdate('Y') . " Erfan Sanat Esfahan\n";
$out .= "# This file is distributed under the GNU General Public License v2 or later.\n";
$out .= "msgid \"\"\nmsgstr \"\"\n";
$out .= "\"Project-Id-Version: Erfan Sanat {$version}\\n\"\n";
$out .= "\"Report-Msgid-Bugs-To: https://erfansanat.com\\n\"\n";
$out .= "\"Last-Translator: Erfan Sanat <info@erfansanat.com>\\n\"\n";
$out .= "\"Language-Team: Persian <info@erfansanat.com>\\n\"\n";
$out .= "\"MIME-Version: 1.0\\n\"\n";
$out .= "\"Content-Type: text/plain; charset=UTF-8\\n\"\n";
$out .= "\"Content-Transfer-Encoding: 8bit\\n\"\n";
$out .= "\"POT-Creation-Date: " . gmdate('Y-m-d H:i') . "+0000\\n\"\n";
$out .= "\"PO-Revision-Date: YEAR-MO-DA HO:MI+ZONE\\n\"\n";
$out .= "\"X-Generator: Erfan Sanat POT Generator (scripts/make-pot.php)\\n\"\n";
$out .= "\"X-Domain: erfansanat\\n\"\n";
foreach ($entries as $e) {
    $out .= "\n";
    foreach ($e['notes'] as $note) {
        $out .= '#. ' . $note . "\n";
    }
    $out .= '#: ' . implode(' ', $e['refs']) . "\n";
    if ($e['ctxt'] !== null) {
        $out .= 'msgctxt ' . pot_quote($e['ctxt']) . "\n";
    }
    $out .= 'msgid ' . pot_quote($e['id']) . "\n";
    if ($e['plural'] !== null) {
        $out .= 'msgid_plural ' . pot_quote($e['plural']) . "\nmsgstr[0] \"\"\nmsgstr[1] \"\"\n";
    } else {
        $out .= "msgstr \"\"\n";
    }
}
file_put_contents($potPath, $out);
echo count($entries) . ' strings written to ' . ($outArg !== '' ? $outArg : 'languages/erfansanat.pot') . "\n";
