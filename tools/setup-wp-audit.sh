#!/usr/bin/env bash
# Reproducible disposable WordPress installation for CI; never connects to production.
set -euo pipefail
ROOT="$(pwd)/.cache/wp-audit"
if [ -e "$ROOT/wp-config.php" ]; then
  echo "Refusing to overwrite an existing audit installation: $ROOT" >&2
  exit 1
fi
mkdir -p "$ROOT" .cache
curl --fail --location --silent --show-error https://codeload.github.com/WordPress/WordPress/tar.gz/refs/tags/7.1.2 -o .cache/wp-audit.tar.gz
tar -xzf .cache/wp-audit.tar.gz -C "$ROOT" --strip-components=1
mkdir -p "$ROOT/wp-content/plugins/sqlite-database-integration"
curl --fail --location --silent --show-error https://codeload.github.com/WordPress/sqlite-database-integration/tar.gz/d2082798c7371934a3565d692bf7aeb6a20376da -o .cache/sqlite-audit.tar.gz
tar -xzf .cache/sqlite-audit.tar.gz -C "$ROOT/wp-content/plugins/sqlite-database-integration" --strip-components=1
cp "$ROOT/wp-content/plugins/sqlite-database-integration/db.copy" "$ROOT/wp-content/db.php"
ln -s "$(pwd)" "$ROOT/wp-content/themes/erfansanat-pro"
cat > "$ROOT/wp-config.php" <<'PHP'
<?php
// Disposable CI SQLite database, never use this configuration for a public site.
define('DB_NAME', 'audit'); define('DB_USER', 'audit'); define('DB_PASSWORD', ''); define('DB_HOST', 'localhost');
define('DB_CHARSET', 'utf8'); define('DB_COLLATE', ''); define('DB_ENGINE', 'sqlite');
define('WP_DEBUG', true); define('WP_DEBUG_DISPLAY', true); define('WP_ENVIRONMENT_TYPE', 'local');
define('WPLANG', 'fa_IR');
define('AUTH_KEY', 'local-audit-only'); define('SECURE_AUTH_KEY', 'local-audit-only-secure');
define('LOGGED_IN_KEY', 'local-audit-only-login'); define('NONCE_KEY', 'local-audit-only-nonce');
$table_prefix = 'wp_';
if (!defined('ABSPATH')) { define('ABSPATH', __DIR__ . '/'); }
require_once ABSPATH . 'wp-settings.php';
PHP
cat > "$ROOT/install-audit.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST'] = 'audit.test'; $_SERVER['SERVER_NAME'] = 'audit.test'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/';
define('WP_INSTALLING', true);
require __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
if (!is_blog_installed()) { wp_install('عرفان صنعت اصفهان', 'audit', 'audit@example.test', false, '', wp_generate_password(32, true)); }
switch_theme('erfansanat-pro');
update_option('blogdescription', 'نورپردازی شهری و المان‌های نوری');
echo "Local WordPress audit installation ready.\n";
PHP
php "$ROOT/install-audit.php"
printf 'ERFANSANAT_WP_TEST_ROOT=%s\n' "$ROOT"
