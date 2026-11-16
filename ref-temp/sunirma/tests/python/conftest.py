"""
conftest.py — Shared pytest fixtures for the Sanirma theme test suite.

Configuration (env vars):
    SANIRMA_TEST_URL   — Base URL of the Sanirma test site (default: http://127.0.0.1:8080)
    SANIRMA_TEST_USER  — Admin username (default: admin)
    SANIRMA_TEST_PASS  — Admin password (default: sanirma123)

Fixtures:
    base_url      — The base URL string.
    client        — httpx.Client with base_url set.
    admin_session — httpx.Client that's logged in as admin (cookies set).
    wc_api_nonce  — A WC store-API nonce for AJAX calls (logged-in as admin).
"""
import os
import re
import pytest
import httpx
from bs4 import BeautifulSoup


# ----------------------------------------------------------------------------
# Configuration
# ----------------------------------------------------------------------------

BASE_URL = os.environ.get("SANIRMA_TEST_URL", "http://127.0.0.1:8080").rstrip("/")
ADMIN_USER = os.environ.get("SANIRMA_TEST_USER", "admin")
ADMIN_PASS = os.environ.get("SANIRMA_TEST_PASS", "sanirma123")


# ----------------------------------------------------------------------------
# Fixtures
# ----------------------------------------------------------------------------

@pytest.fixture(scope="session")
def base_url() -> str:
    """Return the base URL of the Sanirma test site."""
    return BASE_URL


@pytest.fixture(scope="session")
def client(base_url: str) -> httpx.Client:
    """A persistent httpx.Client with base_url set. Closes after session."""
    transport = httpx.HTTPTransport(retries=2)
    with httpx.Client(base_url=base_url, transport=transport, follow_redirects=True, timeout=30.0) as c:
        yield c


def _login(client: httpx.Client, user: str, password: str) -> bool:
    """Log in to WordPress admin. Returns True if successful."""
    # 1. Fetch login page to get cookies + hidden fields
    r = client.get("/wp-login.php")
    if r.status_code != 200:
        return False
    soup = BeautifulSoup(r.text, "html.parser")
    form = soup.find("form", {"name": "loginform"})
    if not form:
        return False
    inputs = {i.get("name", ""): i.get("value", "") for i in form.find_all("input")}
    inputs["log"] = user
    inputs["pwd"] = password
    inputs.pop("wp-submit", None)  # use the form's submit button value

    # 2. POST login
    r = client.post(
        "/wp-login.php",
        data=inputs,
        headers={"Referer": f"{client.base_url}/wp-login.php"},
    )
    # On successful login, WP redirects to /wp-admin/ (302) which httpx follows.
    # The final URL should contain /wp-admin/.
    return "/wp-admin/" in str(r.url)


@pytest.fixture(scope="session")
def admin_session(base_url: str) -> httpx.Client:
    """A persistent httpx.Client that is logged in as admin. Closes after session."""
    transport = httpx.HTTPTransport(retries=2)
    client = httpx.Client(base_url=base_url, transport=transport, follow_redirects=True, timeout=30.0)
    if not _login(client, ADMIN_USER, ADMIN_PASS):
        pytest.skip("Could not log in as admin. Skipping admin-only tests.")
    yield client
    client.close()


def _get_wc_api_nonce(client: httpx.Client) -> str:
    """Fetch a WC store-API nonce by visiting /wp-admin/ and extracting from page JS."""
    r = client.get("/wp-admin/")
    if r.status_code != 200:
        return ""
    # WC stores nonce in a window.wpApiSettings.nonce JS var
    m = re.search(r'"nonce"\s*:\s*"([a-f0-9]+)"', r.text)
    if m:
        return m.group(1)
    # Alt: look for wc_store_api_config
    m = re.search(r"wc_store_api_nonce\s*=\s*'([a-f0-9]+)'", r.text)
    return m.group(1) if m else ""


@pytest.fixture(scope="session")
def wc_api_nonce(admin_session: httpx.Client) -> str:
    """A WC store-API nonce for making AJAX calls as admin. May be empty if fetch fails."""
    return _get_wc_api_nonce(admin_session)


# ----------------------------------------------------------------------------
# Helpers (not fixtures — utility functions tests can call directly)
# ----------------------------------------------------------------------------

def fetch_html(client: httpx.Client, path: str = "/") -> str:
    """GET a path, return its HTML text. Raise on non-200."""
    r = client.get(path)
    r.raise_for_status()
    return r.text


def parse(html: str) -> BeautifulSoup:
    """Parse HTML with BeautifulSoup."""
    return BeautifulSoup(html, "html.parser")


# ---------------------------------------------------------------------------
# Phase A — WooCommerce state toggling via direct PHP CLI.
# ---------------------------------------------------------------------------

PHP_BIN = "/home/z/my-project/sandbox/local/php/bin/php"
TOGGLE_SCRIPT = "/home/z/my-project/scripts/wc-toggle-light.php"
RUN_PHP = "/home/z/my-project/scripts/run-php.sh"
WC_PLUGIN_SLUG = "woocommerce/woocommerce.php"


def _wc_toggle_cli(action: str) -> str:
    """Run the wc-toggle-light.php helper via the shell wrapper.

    Returns the stdout (one of: ACTIVE / INACTIVE / ACTIVATED / DEACTIVATED).
    Filters out PHP warning noise.
    """
    import subprocess
    if not os.path.exists(TOGGLE_SCRIPT):
        return "MISSING"
    try:
        out = subprocess.run(
            [RUN_PHP, TOGGLE_SCRIPT, action],
            capture_output=True,
            text=True,
            timeout=20,
        )
        # Filter out any PHP warning lines.
        lines = [
            line for line in out.stdout.splitlines()
            if not line.startswith("Warning:") and not line.startswith("PHP Warning")
        ]
        result = "\n".join(lines).strip()
        return result or "ERROR"
    except Exception as e:
        return f"EXC:{e.__class__.__name__}"


def wc_set_active(active: bool) -> str:
    """Force WC into the requested state."""
    return _wc_toggle_cli("activate" if active else "deactivate")


def wc_status() -> str:
    """Return 'ACTIVE' or 'INACTIVE'."""
    return _wc_toggle_cli("status")


@pytest.fixture
def wc_toggle():
    """Return a helper object with .activate(), .deactivate(), .status() methods.

    The fixture restores WC to ACTIVE state after the test exits — this is
    intentional because the rest of the test suite assumes WC is active.
    """
    class _T:
        def status(self) -> str:
            return wc_status()

        def activate(self) -> str:
            return wc_set_active(True)

        def deactivate(self) -> str:
            return wc_set_active(False)

    t = _T()
    yield t
    # Always restore WC to active after the test — the rest of the suite
    # assumes WC is active.
    wc_set_active(True)


def clear_wc_notice_dismiss_flag() -> str:
    """Clear the sanirma_wc_notice_dismissed option via direct SQLite edit.

    Used to reset the notice's dismissed state between tests. This bypasses
    WP entirely (no wp-load.php) to avoid OOM-killing the sandbox server.
    """
    import sqlite3
    db_path = "/home/z/my-project/sandbox/wp/wp-content/database/.ht.sqlite"
    try:
        con = sqlite3.connect(db_path, timeout=5.0)
        cur = con.cursor()
        # Delete the row if it exists.
        cur.execute(
            "DELETE FROM wp_options WHERE option_name = ?",
            ("sanirma_wc_notice_dismissed",),
        )
        con.commit()
        con.close()
        return "CLEARED"
    except Exception as e:
        return f"EXC:{e.__class__.__name__}"


def get_wc_option(key: str, default=""):
    """Fetch a single option value via direct SQLite read.

    Bypasses wp-load.php to avoid OOM-killing the sandbox server.
    Returns the option value (string) or `default` if not set.
    """
    import sqlite3
    db_path = "/home/z/my-project/sandbox/wp/wp-content/database/.ht.sqlite"
    try:
        con = sqlite3.connect(db_path, timeout=5.0)
        cur = con.cursor()
        cur.execute(
            "SELECT option_value FROM wp_options WHERE option_name = ? LIMIT 1",
            (key,),
        )
        row = cur.fetchone()
        con.close()
        if not row:
            return default
        return row[0]
    except Exception as e:
        return f"EXC:{e.__class__.__name__}"


def create_test_product(admin_session: httpx.Client, name: str = "Test Product", price: str = "100000") -> int:
    """Create a WC test product via wp-admin post-new.php. Returns product ID."""
    # Get the post-new page to extract _wpnonce and meta_box nonce values
    r = admin_session.get("/wp-admin/post-new.php?post_type=product")
    if r.status_code != 200:
        return 0
    # Look for the auto-draft ID — WC's product editor creates a draft on page load
    m = re.search(r'"id":(\d+)', r.text)
    if m:
        return int(m.group(1))
    m = re.search(r'post_ID"\s+value="(\d+)"', r.text)
    if m:
        return int(m.group(1))
    return 0


def delete_test_product(admin_session: httpx.Client, product_id: int) -> bool:
    """Delete a test product by ID."""
    r = admin_session.get(
        "/wp-admin/post.php",
        params={"post": product_id, "action": "trash"},
    )
    return r.status_code == 200
