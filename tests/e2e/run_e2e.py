"""
Opaque-Box Playwright + CLI E2E Test Runner for ese-new-theme.

Usage:
  python tests/e2e/run_e2e.py --list
  python tests/e2e/run_e2e.py --mode=baseline
  python tests/e2e/run_e2e.py --mode=full
  python tests/e2e/run_e2e.py --mode=baseline --tier=1 --filter=F8
"""

from __future__ import annotations

import argparse
import json
import os
import shutil
import signal
import sys
import time
import urllib.request
from datetime import datetime, timezone
from pathlib import Path
from typing import Any, Dict, List, Optional

E2E_DIR = Path(__file__).resolve().parent
if str(E2E_DIR) not in sys.path:
    sys.path.insert(0, str(E2E_DIR))
if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(line_buffering=True)
if hasattr(sys.stderr, "reconfigure"):
    sys.stderr.reconfigure(line_buffering=True)

from playwright.sync_api import sync_playwright

from assertions import E2EEnv, TestCase, attach_collectors, run_wp_helper
from suites import get_all_tests


LOCK_FILE = E2E_DIR / ".e2e.lock"
RUNTIME_DIR = E2E_DIR / ".runtime"


def is_pid_alive(pid: int) -> bool:
    if pid <= 0:
        return False
    if os.name == "nt":
        import ctypes
        PROCESS_QUERY_LIMITED_INFORMATION = 0x1000
        handle = ctypes.windll.kernel32.OpenProcess(PROCESS_QUERY_LIMITED_INFORMATION, False, pid)
        if not handle:
            return False
        exit_code = ctypes.c_ulong()
        ok = ctypes.windll.kernel32.GetExitCodeProcess(handle, ctypes.byref(exit_code))
        ctypes.windll.kernel32.CloseHandle(handle)
        return bool(ok and exit_code.value == 259)  # STILL_ACTIVE
    try:
        os.kill(pid, 0)
        return True
    except OSError:
        return False


def check_no_active_lock() -> None:
    if not LOCK_FILE.is_file():
        return
    try:
        data = json.loads(LOCK_FILE.read_text(encoding="utf-8"))
        pid = int(data.get("pid", 0))
    except Exception:
        pid = 0
    if is_pid_alive(pid):
        raise RuntimeError(f"Another E2E --mode=full run is active (lockfile {LOCK_FILE}, pid={pid})")


def acquire_lock() -> None:
    check_no_active_lock()
    payload = {
        "pid": os.getpid(),
        "started_utc": datetime.now(timezone.utc).isoformat(),
    }
    LOCK_FILE.write_text(json.dumps(payload, indent=2), encoding="utf-8")


def release_lock() -> None:
    try:
        if LOCK_FILE.is_file():
            LOCK_FILE.unlink()
    except OSError:
        pass


def verify_http_home(base_url: str) -> int:
    url = base_url.rstrip("/") + "/"
    req = urllib.request.Request(url, method="GET")
    with urllib.request.urlopen(req, timeout=15) as resp:
        return int(resp.status)


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="ese-new-theme E2E Test Runner")
    parser.add_argument("--mode", choices=("baseline", "full"), default="baseline")
    parser.add_argument("--list", action="store_true", help="List all registered test cases and exit")
    parser.add_argument("--tier", type=int, choices=(1, 2, 3, 4), default=None)
    parser.add_argument("--filter", type=str, default="", help="Substring filter on id/feature/stage/name")
    parser.add_argument("--headed", action="store_true", help="Launch Chromium in headed mode")
    parser.add_argument("--base-url", type=str, default="http://ese-new-theme.test")
    parser.add_argument("--json-out", type=str, default="")
    return parser.parse_args()


def filter_tests(tests: List[TestCase], tier: Optional[int], substr: str) -> List[TestCase]:
    sub = substr.strip().lower()
    out: List[TestCase] = []
    for tc in tests:
        if tier is not None and tc.tier != tier:
            continue
        if sub:
            hay = f"{tc.id} {tc.feature} {tc.stage} {tc.name}".lower()
            if sub not in hay:
                continue
        out.append(tc)
    return out


def print_list(tests: List[TestCase]) -> None:
    by_tier: Dict[int, List[TestCase]] = {1: [], 2: [], 3: [], 4: []}
    for tc in tests:
        by_tier.setdefault(tc.tier, []).append(tc)
    for t in (1, 2, 3, 4):
        items = by_tier.get(t, [])
        print(f"Tier {t} ({len(items)} tests):")
        for tc in items:
            print(f"  [{tc.id}] ({tc.feature} | {tc.stage}) {tc.name}")
    print(f"\nTotal: {len(tests)} tests (T1={len(by_tier[1])}, T2={len(by_tier[2])}, T3={len(by_tier[3])}, T4={len(by_tier[4])})")


def run_stage_tests(
    stage_tests: List[TestCase],
    env: E2EEnv,
    results: List[Dict[str, Any]],
) -> None:
    for tc in stage_tests:
        t0 = time.perf_counter()
        status = "PASS"
        error = ""
        try:
            # Fresh collector reset before each test
            env.collector.reset()
            tc.fn(env)
        except Exception as exc:
            status = "FAIL"
            error = f"{type(exc).__name__}: {exc}"
        dt = time.perf_counter() - t0
        results.append({
            "id": tc.id,
            "tier": tc.tier,
            "feature": tc.feature,
            "stage": tc.stage,
            "name": tc.name,
            "status": status,
            "duration_s": round(dt, 3),
            "error": error,
        })
        if status == "PASS":
            print(f"  [PASS] {tc.id} ({tc.stage}) {tc.name} [{dt:.2f}s]")
        else:
            print(f"  [FAIL] {tc.id} ({tc.stage}) {tc.name} [{dt:.2f}s]\n         {error}")


def cleanup_and_restore(snapshot_path: Optional[Path], state_path: Optional[Path], base_url: str) -> bool:
    ok = True
    try:
        if state_path and state_path.is_file():
            run_wp_helper(["cleanup-fixtures", f"--state={state_path}"], check=False)
    except Exception as exc:
        print(f"[RESTORE WARN] cleanup-fixtures failed: {exc}", file=sys.stderr)
        ok = False

    try:
        if snapshot_path and snapshot_path.is_file():
            res = run_wp_helper(["restore", f"--in={snapshot_path}"], check=False)
            if not res.get("ok"):
                print(f"[RESTORE WARN] restore returned ok=false: {res}", file=sys.stderr)
                ok = False
    except Exception as exc:
        print(f"[RESTORE WARN] restore failed: {exc}", file=sys.stderr)
        ok = False

    try:
        pf = run_wp_helper(["preflight"], check=False)
        if not pf.get("ok"):
            print(f"[RESTORE WARN] post-restore preflight failed: {pf}", file=sys.stderr)
            ok = False
    except Exception as exc:
        print(f"[RESTORE WARN] preflight check failed: {exc}", file=sys.stderr)
        ok = False

    try:
        code = verify_http_home(base_url)
        if code != 200:
            print(f"[RESTORE WARN] GET {base_url}/ returned HTTP {code}", file=sys.stderr)
            ok = False
    except Exception as exc:
        print(f"[RESTORE WARN] HTTP check failed: {exc}", file=sys.stderr)
        ok = False

    return ok


def main() -> int:
    args = parse_args()
    all_tests = get_all_tests()
    selected = filter_tests(all_tests, args.tier, args.filter)

    if args.list:
        print_list(selected)
        return 0

    results: List[Dict[str, Any]] = []

    if args.mode == "baseline":
        check_no_active_lock()
        pf = run_wp_helper(["preflight"])
        if not pf.get("ok"):
            print(f"Preflight failed: {pf}", file=sys.stderr)
            return 1
        print(f"[PREFLIGHT] OK (db={pf['db_name']}, plugins_inactive=True)")

        baseline_tests = [tc for tc in selected if tc.stage == "baseline"]
        gated_tests = [tc for tc in selected if tc.stage != "baseline"]

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=not args.headed)
            context = browser.new_context(viewport={"width": 1440, "height": 900}, ignore_https_errors=True)
            page = context.new_page()
            collector = attach_collectors(page, args.base_url)
            env = E2EEnv(
                base_url=args.base_url,
                mode="baseline",
                context=context,
                page=page,
                collector=collector,
            )
            print(f"\n=== Stage 1: Baseline (Elementor Inactive) — {len(baseline_tests)} tests ===")
            run_stage_tests(baseline_tests, env, results)
            context.close()
            browser.close()

        for tc in gated_tests:
            results.append({
                "id": tc.id,
                "tier": tc.tier,
                "feature": tc.feature,
                "stage": tc.stage,
                "name": tc.name,
                "status": "SKIP",
                "duration_s": 0.0,
                "error": f"Requires --mode=full (stage={tc.stage})",
            })

        return summarize_and_exit(results, args, full_mode=False, restore_ok=True)

    # ── Full Mode (Stages 1-4 with lockfile + signals + try/finally restore) ──
    acquire_lock()
    RUNTIME_DIR.mkdir(parents=True, exist_ok=True)
    snap_path = RUNTIME_DIR / f"snapshot_{os.getpid()}.json"
    state_path = RUNTIME_DIR / f"fixtures_{os.getpid()}.json"
    restored_already = False
    restore_ok = True

    def handle_signal(signum, _frame) -> None:
        print(f"\n[SIGNAL {signum}] Aborting and restoring baseline state...", file=sys.stderr)
        cleanup_and_restore(snap_path, state_path, args.base_url)
        shutil.rmtree(RUNTIME_DIR, ignore_errors=True)
        release_lock()
        sys.exit(130)

    signal.signal(signal.SIGINT, handle_signal)
    if hasattr(signal, "SIGTERM"):
        signal.signal(signal.SIGTERM, handle_signal)

    try:
        pf = run_wp_helper(["preflight"])
        if not pf.get("ok"):
            raise RuntimeError(f"Initial preflight failed: {pf}")
        run_wp_helper(["snapshot", f"--out={snap_path}"])
        print(f"[SNAPSHOT] Saved baseline state to {snap_path}")

        with sync_playwright() as p:
            browser = p.chromium.launch(headless=not args.headed)
            context = browser.new_context(viewport={"width": 1440, "height": 900}, ignore_https_errors=True)
            page = context.new_page()
            collector = attach_collectors(page, args.base_url)
            env = E2EEnv(
                base_url=args.base_url,
                mode="full",
                context=context,
                page=page,
                collector=collector,
                snapshot_path=str(snap_path),
                state_path=str(state_path),
            )

            # Stage 1: Baseline
            s1 = [tc for tc in selected if tc.stage == "baseline"]
            print(f"\n=== Stage 1: Baseline (Elementor Inactive) — {len(s1)} tests ===")
            run_stage_tests(s1, env, results)

            # Stage 2: Elementor Free
            s2 = [tc for tc in selected if tc.stage == "free"]
            if s2 or any(tc.stage in ("pro_legacy", "pro_tb") for tc in selected):
                print("\n[STAGE 2] Activating Elementor Free & seeding ephemeral fixtures...")
                run_wp_helper(["activate-elementor"])
                seed_res = run_wp_helper(["seed-fixtures", f"--state={state_path}"])
                state_data = json.loads(state_path.read_text(encoding="utf-8"))
                env.fixtures = state_data.get("fixtures", {})
                env.admin = state_data.get("admin", {})
                print(f"[SEED] Created {seed_res.get('created_posts', 0)} ephemeral posts")
                print(f"\n=== Stage 2: Elementor Free Active — {len(s2)} tests ===")
                run_stage_tests(s2, env, results)

            # Stage 3a: Elementor Pro (Legacy DB conditions)
            s3a = [tc for tc in selected if tc.stage == "pro_legacy"]
            s3b = [tc for tc in selected if tc.stage == "pro_tb"]
            if s3a or s3b:
                print("\n[STAGE 3a] Activating Elementor Pro (legacy DB conditions)...")
                run_wp_helper(["activate-elementor-pro"])
                print(f"\n=== Stage 3a: Elementor Pro Legacy Conditions — {len(s3a)} tests ===")
                run_stage_tests(s3a, env, results)

            # Stage 3b: Elementor Pro (Controlled Ephemeral TB conditions)
            if s3b:
                print("\n[STAGE 3b] Swapping to controlled ephemeral Theme Builder conditions...")
                run_wp_helper(["set-tb-conditions", "--mode=ephemeral", f"--state={state_path}"])
                print(f"\n=== Stage 3b: Elementor Pro Controlled TB — {len(s3b)} tests ===")
                run_stage_tests(s3b, env, results)

            context.close()
            browser.close()

        # Restore baseline BEFORE Stage 4 static/post-restore verification
        print("\n[RESTORE] Cleaning ephemeral fixtures & restoring baseline snapshot...")
        restore_ok = cleanup_and_restore(snap_path, state_path, args.base_url)
        restored_already = True

        # Stage 4: Static & Post-Restore Checks
        s4 = [tc for tc in selected if tc.stage == "static_full"]
        print(f"\n=== Stage 4: Static & Post-Restore Verification — {len(s4)} tests ===")
        # Create lightweight dummy env for Stage 4 CLI tests
        dummy_env = E2EEnv(
            base_url=args.base_url,
            mode="full",
            context=None,  # type: ignore[arg-type]
            page=None,  # type: ignore[arg-type]
            collector=attach_collectors_noop(args.base_url),
            snapshot_path=str(snap_path),
            state_path=str(state_path),
        )
        run_stage_tests(s4, dummy_env, results)

    finally:
        if not restored_already:
            print("\n[FINALLY RESTORE] Ensuring clean baseline restoration...")
            restore_ok = cleanup_and_restore(snap_path, state_path, args.base_url) and restore_ok
        shutil.rmtree(RUNTIME_DIR, ignore_errors=True)
        release_lock()

    return summarize_and_exit(results, args, full_mode=True, restore_ok=restore_ok)


def attach_collectors_noop(base_url: str):
    from assertions import NetworkCollector
    return NetworkCollector(base_url=base_url.rstrip("/"))


def summarize_and_exit(
    results: List[Dict[str, Any]],
    args: argparse.Namespace,
    full_mode: bool,
    restore_ok: bool,
) -> int:
    passed = sum(1 for r in results if r["status"] == "PASS")
    failed = sum(1 for r in results if r["status"] == "FAIL")
    skipped = sum(1 for r in results if r["status"] == "SKIP")

    print("\n" + "=" * 72)
    print(f"SUMMARY ({args.mode}): PASS={passed}  FAIL={failed}  SKIP={skipped}  TOTAL={len(results)}")
    for tier in (1, 2, 3, 4):
        tr = [r for r in results if r["tier"] == tier]
        if not tr:
            continue
        tp = sum(1 for r in tr if r["status"] == "PASS")
        tf = sum(1 for r in tr if r["status"] == "FAIL")
        ts = sum(1 for r in tr if r["status"] == "SKIP")
        print(f"  Tier {tier}: PASS={tp} FAIL={tf} SKIP={ts} (Total={len(tr)})")
    print("=" * 72)

    if args.json_out:
        out_p = Path(args.json_out)
        out_p.parent.mkdir(parents=True, exist_ok=True)
        out_p.write_text(
            json.dumps(
                {
                    "mode": args.mode,
                    "base_url": args.base_url,
                    "restore_ok": restore_ok,
                    "counts": {"pass": passed, "fail": failed, "skip": skipped, "total": len(results)},
                    "results": results,
                },
                ensure_ascii=False,
                indent=2,
            ),
            encoding="utf-8",
        )

    if failed > 0 or not restore_ok:
        return 1
    if full_mode and not args.filter and args.tier is None and skipped > 0:
        return 1
    if not full_mode and passed == 0:
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
