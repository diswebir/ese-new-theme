#!/usr/bin/env bash
# Issue status helper for diswebir/ese-new-theme.
#
#   scripts/issue.sh start   N ["comment"]   status: open    -> status: active
#   scripts/issue.sh done    N ["comment"]   status: active  -> status: done, close as completed
#   scripts/issue.sh blocked N  "reason"     status: active  -> status: needs-reza, comment the reason
#
# Uses the GitHub REST API with $GITHUB_TOKEN when set, else `apicall github`.
set -uo pipefail
REPO="${ISSUE_REPO:-diswebir/ese-new-theme}"
OWNER="${REPO%/*}"; NAME="${REPO#*/}"
ACTION="${1:-}"; N="${2:-}"; COMMENT="${3:-}"

usage() { echo "usage: scripts/issue.sh start|done|blocked N [\"comment\"]" >&2; exit 2; }
[ -n "$ACTION" ] && [[ "$N" =~ ^[0-9]+$ ]] || usage

api() { # api METHOD PATH [JSON]
    curl -sS -X "$1" -H "Authorization: Bearer $GITHUB_TOKEN" -H "Accept: application/vnd.github+json" \
        "https://api.github.com/repos/$REPO$2" ${3:+-d "$3"}
}
json() { python3 -c 'import json,sys; print(json.dumps(sys.argv[1]))' "$1"; }

remove_label() {
    if [ -n "${GITHUB_TOKEN:-}" ]; then
        local enc; enc="$(python3 -c 'import urllib.parse,sys; print(urllib.parse.quote(sys.argv[1]))' "$1")"
        api DELETE "/issues/$N/labels/$enc" >/dev/null
    else
        apicall github issue_remove_label owner="$OWNER" repo="$NAME" issue_number="$N" name="$1" >/dev/null 2>&1
    fi
    echo "label -$1"
}
add_label() {
    if [ -n "${GITHUB_TOKEN:-}" ]; then
        api POST "/issues/$N/labels" "{\"labels\":[$(json "$1")]}" >/dev/null
    else
        apicall github issue_add_labels owner="$OWNER" repo="$NAME" issue_number="$N" labels="[$(json "$1")]" >/dev/null 2>&1
    fi
    echo "label +$1"
}
comment() {
    [ -z "$1" ] && return 0
    if [ -n "${GITHUB_TOKEN:-}" ]; then
        api POST "/issues/$N/comments" "{\"body\":$(json "$1")}" >/dev/null
    else
        apicall github issue_comment owner="$OWNER" repo="$NAME" issue_number="$N" body="$1" >/dev/null 2>&1
    fi
    echo "commented on #$N"
}
close_issue() {
    if [ -n "${GITHUB_TOKEN:-}" ]; then
        api PATCH "/issues/$N" '{"state":"closed","state_reason":"completed"}' >/dev/null
    else
        apicall github issue_update owner="$OWNER" repo="$NAME" issue_number="$N" state=closed state_reason=completed >/dev/null 2>&1
    fi
    echo "closed #$N (completed)"
}

case "$ACTION" in
start)
    remove_label "status: open"; add_label "status: active"; comment "$COMMENT" ;;
done)
    comment "$COMMENT"; remove_label "status: active"; add_label "status: done"; close_issue ;;
blocked)
    [ -n "$COMMENT" ] || { echo "blocked needs a reason" >&2; exit 2; }
    remove_label "status: active"; add_label "status: needs-reza"; comment "$COMMENT" ;;
*)
    usage ;;
esac
