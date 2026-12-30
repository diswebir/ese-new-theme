<?php
/**
 * Issue #26: scanner for Persian string literals in PHP that bypass gettext.
 *
 * A literal counts when it holds at least one Persian/Arabic letter and is not:
 *  - an argument of a gettext call (__, _e, esc_html__, _x, … or self::t / self::tr, or the
 *    local `$tr` guard closure in inc/Helpers.php, whose strings are extracted via OptionsSchema),
 *  - an array key or match-arm condition (followed by =>),
 *  - one side of a comparison (==, ===, !=, !==, <=>) or a `case` label,
 *  - an argument of a string-logic function (str_contains, preg_*, in_array, …),
 *    including inside an array literal passed to one,
 *  - a URL slug: the value of a 'url'/'slug'/'slugs'/'href'/'link'/'key'/'id' array key, or a
 *    hyphen-joined token with no spaces (e.g. 'ریسه-بلوطی'),
 *  - a compile-time initialiser (class const, property default, parameter default,
 *    static variable), where a function call is not allowed,
 *  - listed in the explicit allow-list passed to es_i18n_scan().
 *
 * Shared by tests/I18nPersianLiteralsTest.php; no WordPress needed.
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

const ES_I18N_WRAPPERS = [
    '__', '_e', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e', '_x', '_ex',
    'esc_html_x', 'esc_attr_x', '_n', '_nx', '_n_noop', '_nx_noop',
];

const ES_I18N_LOGIC_KEYS = ['url', 'slug', 'slugs', 'href', 'link', 'key', 'id'];

const ES_I18N_LOGIC_FUNCTIONS = [
    'str_contains', 'str_starts_with', 'str_ends_with', 'strpos', 'stripos', 'strrpos', 'mb_strpos',
    'mb_stripos', 'preg_match', 'preg_match_all', 'preg_replace', 'preg_replace_callback', 'preg_split',
    'preg_quote', 'str_replace', 'str_ireplace', 'strtr', 'in_array', 'array_search', 'array_key_exists',
    'explode', 'implode', 'join', 'trim', 'rtrim', 'ltrim', 'mb_substr', 'substr_count', 'mb_substr_count',
    'define', 'defined', 'constant', 'sanitize_title', 'sanitize_key',
];

/** True when the literal holds a Persian/Arabic letter (digits and punctuation alone do not count). */
function es_i18n_has_persian_letter(string $literal): bool {
    return (bool) preg_match('/[\x{0620}-\x{064A}\x{066E}-\x{06D3}\x{06D5}\x{06FA}-\x{06FF}]/u', $literal);
}

/**
 * @return list<array{line:int, literal:string, index:int}> unwrapped literals; index is the token index.
 */
function es_i18n_scan_source(string $source): array {
    $all = token_get_all($source);
    $sig = []; // significant token indexes
    foreach ($all as $k => $t) {
        if (is_array($t) && in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_INLINE_HTML, T_OPEN_TAG, T_CLOSE_TAG, T_OPEN_TAG_WITH_ECHO], true)) {
            if ($t[0] === T_CLOSE_TAG || $t[0] === T_OPEN_TAG_WITH_ECHO || $t[0] === T_INLINE_HTML) {
                $sig[] = $k; // statement boundary
            }
            continue;
        }
        $sig[] = $k;
    }
    $tok = static fn(int $s) => $s >= 0 && isset($sig[$s]) ? $all[$sig[$s]] : null;
    $id  = static fn($t) => is_array($t) ? $t[0] : $t;
    $out = [];

    foreach ($sig as $s => $k) {
        $t = $all[$k];
        if (!is_array($t) || $t[0] !== T_CONSTANT_ENCAPSED_STRING || !es_i18n_has_persian_letter($t[1])) {
            continue;
        }
        $prev = $tok($s - 1);
        $next = $tok($s + 1);
        if ($id($next) === T_DOUBLE_ARROW) {
            continue; // array key / match arm
        }
        if (preg_match('/^([\'"])[\p{L}\p{N}_]+(?:-[\p{L}\p{N}_]+)+\1$/u', $t[1])) {
            continue; // slug
        }
        $isLogicKey = static function (int $arrowPos) use ($tok, $id): bool {
            $key = $tok($arrowPos - 1);
            return $id($tok($arrowPos)) === T_DOUBLE_ARROW && is_array($key) && $key[0] === T_CONSTANT_ENCAPSED_STRING
                && in_array(trim($key[1], '\'"'), ES_I18N_LOGIC_KEYS, true);
        };
        if ($isLogicKey($s - 1)) {
            continue;
        }
        $cmp = [T_IS_EQUAL, T_IS_IDENTICAL, T_IS_NOT_EQUAL, T_IS_NOT_IDENTICAL, T_SPACESHIP];
        if (in_array($id($prev), $cmp, true) || in_array($id($next), $cmp, true) || $id($prev) === T_CASE) {
            continue;
        }

        // Walk outwards through enclosing brackets.
        $skip  = false;
        $first = true;
        $depth = 0;
        $stmtStart = 0;
        for ($j = $s - 1; $j >= 0; $j--) {
            $x  = $tok($j);
            $xi = $id($x);
            if ($xi === ')' || $xi === ']' || $xi === '}') {
                if ($xi === '}' && $depth === 0) { $stmtStart = $j + 1; break; }
                $depth++;
                continue;
            }
            if ($xi === '(' || $xi === '[' || $xi === '{' || $xi === T_CURLY_OPEN || $xi === T_DOLLAR_OPEN_CURLY_BRACES) {
                if ($depth > 0) { $depth--; continue; }
                if ($xi === '{' || $xi === T_CURLY_OPEN || $xi === T_DOLLAR_OPEN_CURLY_BRACES) { $stmtStart = $j + 1; break; }
                if ($xi === '(') {
                    $p  = $tok($j - 1);
                    $pi = $id($p);
                    $name = ($pi === T_STRING || $pi === T_NAME_FULLY_QUALIFIED) ? ltrim((string) $p[1], '\\') : null;
                    if ($name !== null) {
                        $isStaticT = in_array($name, ['t', 'tr'], true) && $id($tok($j - 2)) === T_DOUBLE_COLON;
                        $isFnDecl  = $id($tok($j - 2)) === T_FUNCTION;
                        if ($first && (in_array($name, ES_I18N_WRAPPERS, true) || $isStaticT)) { $skip = true; break; }
                        if ($isFnDecl) { $skip = true; break; } // parameter default
                        if (in_array(strtolower($name), ES_I18N_LOGIC_FUNCTIONS, true)) { $skip = true; break; }
                    } elseif ($first && $pi === T_VARIABLE && $p[1] === '$tr') {
                        $skip = true; break; // Helpers' local __() guard closure
                    } elseif ($pi === T_FUNCTION || $pi === T_FN) {
                        $skip = true; break; // closure parameter default
                    }
                    if ($pi === T_ARRAY) {
                        if ($isLogicKey($j - 2)) { $skip = true; break; }
                        $first = false;
                        continue;
                    }
                }
                if ($xi === '[' && $isLogicKey($j - 1)) { $skip = true; break; }
                $first = false;
                continue;
            }
            if ($depth === 0 && ($xi === ';' || $xi === T_CLOSE_TAG || $xi === T_OPEN_TAG_WITH_ECHO || $xi === T_INLINE_HTML)) {
                $stmtStart = $j + 1;
                break;
            }
        }
        if ($skip) {
            continue;
        }
        // Compile-time initialisers: const, property defaults, static variables.
        $h = $id($tok($stmtStart));
        if ($h === T_CONST || $h === T_CASE) {
            continue;
        }
        if (in_array($h, [T_PUBLIC, T_PROTECTED, T_PRIVATE, T_VAR, T_STATIC, T_READONLY], true)) {
            $isMethod = false;
            for ($m = $stmtStart; $m < $s; $m++) {
                if ($id($tok($m)) === T_FUNCTION) { $isMethod = true; break; }
                if ($id($tok($m)) === '=') { break; }
            }
            if (!$isMethod) {
                continue;
            }
        }
        $out[] = ['line' => (int) $t[2], 'literal' => $t[1], 'index' => $k];
    }
    return $out;
}

/**
 * @param array<string, list<string>> $allow relative path => exact literal tokens (quotes included) allowed.
 * @return array<string, list<array{line:int, literal:string, index:int}>>
 */
function es_i18n_scan(string $root, array $dirs, array $allow = []): array {
    $found = [];
    foreach ($dirs as $dir) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getExtension() !== 'php') {
                continue;
            }
            $rel  = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
            $hits = es_i18n_scan_source((string) file_get_contents($f->getPathname()));
            $ok   = $allow[$rel] ?? [];
            $hits = array_values(array_filter($hits, static fn(array $h): bool => !in_array($h['literal'], $ok, true)));
            if ($hits !== []) {
                $found[$rel] = $hits;
            }
        }
    }
    ksort($found);
    return $found;
}
