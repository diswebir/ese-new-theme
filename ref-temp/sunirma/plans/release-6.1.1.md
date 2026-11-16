# Plan — v6.1.1 Release (Phase H closeout) — 2026-09-06

**Objective:** bump version 6.1.0 → 6.1.1 across all pins, align docs with the package name, build the installable theme zip, verify, close Phase H.

**Affected files:**
- `style.css` (Version header) · `functions.php` (SANIRMA_VERSION; woo-cart ver auto-follows via constant)
- Pins: `tests/python/test_smoke.py` (EXPECTED_VERSION), `test_wc_badge.py` (version test), `test_phase_g_bug_hunter.py` (TestPhaseGVersionBumped ×3), `test_demo_import.py` (version pin)
- Limited T-103: theme-root resolution env-overridable (`SANIRMA_THEME_DIR`) in the 3 pin-bearing files so release verification can run in this workspace
- Docs: `docs/INSTALL-FA.md` (package filename ×2 + example), `docs/README-FA.md` (آخرین نسخه), `docs/TROUBLESHOOTING-FA.md` (example)
- Memory: AGENTS.md version line, phase-status.json (H→done), TASKS.md T-100/T-103, SESSION_SUMMARY Session 10

**Steps:** bump → port test roots → run pinned version tests → build `download/sanirma-v6.1.1-final.zip` (root=`sanirma/`) → validate zip structure + in-zip Version → update docs/memory.

**Risks:** no PHP here → no `php -l` (bumps are single-token string edits; risk negligible); live-site tests remain unrunnable (T-103 remainder); CHANGELOG 6.1.1 entry pre-existed and matches shipped code (T-102).

**DoD:** all version pins say 6.1.1 and their source-inspection tests PASS here; zip validates; docs consistent; Phase H closed with evidence.
