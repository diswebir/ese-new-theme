#!/usr/bin/env bash
# Tiered quality gate for the theme.
#
#   scripts/gate.sh fast [tests/FooTest.php ...]
#       Quick loop while working. Runs the given test files (or, with none, the
#       tests changed vs $GATE_BASE), php -l and PHPStan on changed PHP only
#       (result cache in .phpstan-cache/), and rebuilds + node --check the assets
#       only when assets/js or assets/css changed.
#   scripts/gate.sh full
#       Before every push and on CI: whole suite (0 failed), php -l on every file,
#       full PHPStan, POT check, phpcs (warnings fail), minified assets up to date.
#
# GATE_BASE defaults to origin/hark-edite-version.
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT" || exit 2
[ -d /workspace/tools ] && export PATH="/workspace/tools:$PATH"

MODE="${1:-}"
[ $# -gt 0 ] && shift
BASE="${GATE_BASE:-origin/hark-edite-version}"
FAILS=()

usage() {
    echo "usage: scripts/gate.sh fast [test files...] | full" >&2
    exit 2
}

step() { echo; echo "## $*"; }
fail() { FAILS+=("$1"); echo "!! FAIL: $1"; }

changed_files() {
    {
        if git rev-parse -q --verify "$BASE" >/dev/null 2>&1; then
            git diff --name-only --diff-filter=d "$BASE...HEAD"
        fi
        git diff --name-only --diff-filter=d HEAD
        git ls-files --others --exclude-standard
    } 2>/dev/null | sort -u | while IFS= read -r f; do [ -f "$f" ] && echo "$f"; done
}

phpstan_config() {
    # $1 = extra neon lines. Writes a generated config that keeps the cache in .phpstan-cache.
    mkdir -p .phpstan-cache/tmp
    local cfg=".phpstan-cache/gate-$2.neon"
    {
        echo "includes:"
        echo "    - ../phpstan.neon.dist"
        echo "parameters:"
        echo "    tmpDir: $ROOT/.phpstan-cache/tmp"
        [ -n "$1" ] && echo "    $1"
    } > "$cfg"
    echo "$cfg"
}

run_test_file() {
    local out code
    out="$(php "$1" 2>&1)"; code=$?
    if [ $code -ne 0 ] || grep -qE '^\s*\[FAIL\]|Fatal error:|Parse error:' <<<"$out"; then
        echo "$out" | grep -E '\[FAIL\]|Fatal|Parse error|Result' | head -40
        fail "test $1"
    else
        echo "ok  $1 ($(grep -E 'Result|passed' <<<"$out" | tail -1))"
    fi
}

lint_files() {
    local bad=0 f
    for f in "$@"; do
        if ! php -l "$f" >/dev/null 2>&1; then php -l "$f"; bad=1; fi
    done
    return $bad
}

min_hash() {
    find assets/css assets/js -maxdepth 1 -type f \( -name '*.min.css' -o -name '*.min.js' -o -name 'styles.css' \) -print0 \
        | sort -z | xargs -0 sha1sum
}

case "$MODE" in
fast)
    mapfile -t CHANGED < <(changed_files)
    if [ $# -gt 0 ]; then TESTS=("$@"); else
        mapfile -t TESTS < <(printf '%s\n' "${CHANGED[@]}" | grep -E '^tests/[^/]+Test\.php$')
    fi
    step "tests (${#TESTS[@]})"
    for t in "${TESTS[@]}"; do [ -n "$t" ] && run_test_file "$t"; done

    mapfile -t PHP < <(printf '%s\n' "${CHANGED[@]}" | grep -E '\.php$' | grep -vE '^(vendor|node_modules)/')
    step "php -l (${#PHP[@]} changed)"
    [ ${#PHP[@]} -gt 0 ] && { lint_files "${PHP[@]}" || fail "php -l"; }

    mapfile -t STAN < <(printf '%s\n' "${PHP[@]}" | grep -E '^inc/' | grep -v '^inc/Admin/OptionsSchema.php$')
    step "phpstan (${#STAN[@]} changed in inc/)"
    if [ ${#STAN[@]} -gt 0 ]; then
        CFG="$(phpstan_config 'reportUnmatchedIgnoredErrors: false' fast)"
        vendor/bin/phpstan analyse -c "$CFG" --no-progress --memory-limit=1G "${STAN[@]}" || fail "phpstan"
    fi

    if printf '%s\n' "${CHANGED[@]}" | grep -qE '^assets/(js|css)/'; then
        step "assets"
        node scripts/build-assets.mjs >/dev/null || fail "build-assets"
        for f in assets/js/*.js; do node --check "$f" || fail "node --check $f"; done
    fi
    ;;
full)
    step "suite"
    mkdir -p .phpstan-cache
    if php tests/run-all.php > .phpstan-cache/suite.log 2>&1; then
        grep -E '=== Summary' .phpstan-cache/suite.log
    else
        grep -E '^\[FAIL\]|=== Summary' .phpstan-cache/suite.log
        sed -n '/--- Failure Details ---/,$p' .phpstan-cache/suite.log | head -80
        fail "suite"
    fi
    rm -f .phpstan-cache/suite.log

    step "php -l (all)"
    mapfile -d '' ALLPHP < <(find . -type f -name '*.php' -not -path './.git/*' -not -path './vendor/*' \
        -not -path './node_modules/*' -not -path './static-mirror/*' -not -path './.phpstan-cache/*' -print0)
    printf '%s\0' "${ALLPHP[@]}" | xargs -0 -n 20 -P 8 php -l 2>&1 | grep -v '^No syntax errors' | grep . && fail "php -l"
    echo "linted ${#ALLPHP[@]} files"

    step "phpstan (full)"
    CFG="$(phpstan_config '' full)"
    vendor/bin/phpstan analyse -c "$CFG" --no-progress --memory-limit=1G || fail "phpstan"

    step "pot"
    php scripts/make-pot.php --check || fail "make-pot --check"

    step "phpcs (security sniffs, warnings fail)"
    vendor/bin/phpcs --standard=phpcs.xml.dist -q --report=summary --no-colors && echo "phpcs: 0 findings" || fail "phpcs"

    step "assets up to date"
    BEFORE="$(min_hash)"
    if node scripts/build-assets.mjs >/dev/null; then
        for f in assets/js/*.js; do node --check "$f" || fail "node --check $f"; done
        if [ "$BEFORE" != "$(min_hash)" ]; then
            fail "minified assets were stale (rebuilt now; commit them)"
        fi
        if [ -n "${CI:-}" ]; then
            git diff --exit-code --stat -- assets/ || fail "assets differ from the committed build"
        fi
    else
        fail "build-assets"
    fi
    ;;
*)
    usage
    ;;
esac

echo
if [ ${#FAILS[@]} -gt 0 ]; then
    echo "GATE $MODE: FAILED (${#FAILS[@]}): ${FAILS[*]}"
    exit 1
fi
echo "GATE $MODE: OK"
exit 0
