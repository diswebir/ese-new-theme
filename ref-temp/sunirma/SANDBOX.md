# Sanirma Sandbox Test Environment

> Professional, no-sudo WordPress + WooCommerce test environment built from source.

## What's installed

| Component | Version | Location |
|---|---|---|
| PHP (CLI + built-in server) | 8.3.14 (built from source) | `/home/z/my-project/sandbox/local/php/bin/php` |
| WordPress | 6.5.5 | `/home/z/my-project/sandbox/wp/` |
| WooCommerce | 9.3.3 | `/home/z/my-project/sandbox/wp/wp-content/plugins/woocommerce/` |
| Sanirma theme | 5.8.0 (symlinked) | `/home/z/my-project/sandbox/wp/wp-content/themes/sanirma/` → `/home/z/my-project/workspace/sanirma/` |
| Database | SQLite 3.46.1 (no MySQL needed!) | `/home/z/my-project/sandbox/wp/wp-content/.sqlite-db/wp.sqlite` |

## Live URLs

- **Site:** http://127.0.0.1:8080/
- **Shop:** http://127.0.0.1:8080/shop/
- **Cart:** http://127.0.0.1:8080/cart/
- **Checkout:** http://127.0.0.1:8080/checkout/
- **WP Admin:** http://127.0.0.1:8080/wp-admin/
- **WP Login:** http://127.0.0.1:8080/wp-login.php

## Admin credentials

- Username: `admin`
- Password: `sanirma123`
- Email: `admin@sanirma-test.local`

## Why no MySQL?

We use the official **SQLite Database Integration** plugin (v3.0.1) from WordPress as a dropin at `wp-content/db.php`. It implements `wpdb` over PDO SQLite. This avoids installing MariaDB/MySQL in the sandbox (which would require sudo). SQLite is for testing only — your production site should use MySQL/MariaDB.

## How the environment was built

### 1. PHP 8.3.14 from source

System has `gcc`, `make`, `autoconf`, `automake`, `pkg-config` + dev headers for `sqlite3`, `libxml2`, `openssl`, `libcurl`, `libpng`, `libjpeg`, `freetype`, `zlib`.

Missing dev headers (`libonig-dev`, `libzip-dev`, `libcurl4-openssl-dev`, `libssl-dev`, `libreadline-dev`) were obtained via `apt-get download` (works without sudo) and extracted locally:

```bash
apt-get download libonig-dev libzip-dev libcurl4-openssl-dev libssl-dev libreadline-dev
for deb in *.deb; do dpkg-deb -x "$deb" /home/z/my-project/sandbox/local/; done

# Fix broken symlinks (point to system .so files)
ln -sfv /usr/lib/x86_64-linux-gnu/libcurl.so.4.8.0 /home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu/libcurl.so
ln -sfv /usr/lib/x86_64-linux-gnu/libssl.so.3 /home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu/libssl.so
ln -sfv /usr/lib/x86_64-linux-gnu/libcrypto.so.3 /home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu/libcrypto.so
ln -sfv /usr/lib/x86_64-linux-gnu/libonig.so.5.4.0 /home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu/libonig.so
apt-get download libzip5 && dpkg-deb -x libzip5_*.deb /home/z/my-project/sandbox/local/

# Build
cd /home/z/my-project/sandbox/src/php-8.3.14
./configure --prefix=/home/z/my-project/sandbox/local/php \
    --enable-cli --disable-cgi --disable-phpdbg \
    --enable-mbstring --with-curl --with-openssl --with-zlib --with-zip \
    --with-sqlite3 --with-pdo-sqlite --enable-xml --with-libxml \
    --enable-simplexml --enable-xmlreader --enable-xmlwriter --enable-dom \
    --enable-tokenizer --enable-ctype --enable-filter --enable-fileinfo \
    --enable-opcache --without-readline --with-pear=no --enable-intl=no --with-gd=no
make -j2
make install
```

**PHP modules enabled:** Core, ctype, curl, date, dom, fileinfo, filter, hash, iconv, json, libxml, mbstring, openssl, pcre, PDO, pdo_sqlite, Phar, posix, random, Reflection, session, SimpleXML, SPL, sqlite3, standard, tokenizer, xml, xmlreader, xmlwriter, zip, zlib.

**Notable missing extensions:** GD (image resize — acceptable for testing), intl (internationalization — WC may complain but works), mysqli (we use SQLite).

### 2. SQLite dropin

The official `sqlite-database-integration` plugin (v3.0.1) from WordPress.org plugin directory was downloaded and its `wp-includes/` tree merged with WordPress's `wp-includes/`. The dropin `db.php` was symlinked into `wp-content/db.php`.

`wp-config.php` defines `DB_ENGINE = 'sqlite'` to enable it.

### 3. WordPress install

A PHP CLI script (`/home/z/my-project/scripts/04-wp-install.php`) calls `wp_install()` to create the admin user + default tables. Site URL set to `http://localhost:8080`. Permalink structure set to `/%postname%/`.

### 4. WooCommerce install

WooCommerce 9.3.3 was downloaded as a plugin zip from `downloads.wordpress.org/plugin/woocommerce.9.3.3.zip`, extracted to `wp-content/plugins/woocommerce/`, and activated via `activate_plugin()` PHP call. Default pages (Shop, Cart, Checkout, My Account) auto-created by WC's install routine.

### 5. Sanirma theme

The theme directory at `/home/z/my-project/workspace/sanirma/` is **symlinked** into `wp-content/themes/sanirma/`. This means any change to the theme source is immediately reflected in the live site — perfect for iterative development.

### 6. PHP built-in server

We use `php -S 127.0.0.1:8080 -t wp/ router.php` instead of Apache. The custom `router.php` rewrites pretty URLs (`/shop/`, `/product/<slug>/`) to `index.php` for WordPress to handle.

A supervisor script (`/home/z/my-project/scripts/supervise-server.sh`) checks every 5 seconds if the PHP server is alive and restarts it if it crashed.

## Running Python tests

```bash
cd /home/z/my-project/workspace/sanirma/tests/python
SANIRMA_TEST_URL=http://127.0.0.1:8080 python3 -m pytest -v
```

## Switching to user's own test env

The Python tests can run against any Sanirma test site by setting `SANIRMA_TEST_URL`:

```bash
SANIRMA_TEST_URL=https://my-sanirma-test.example.com \
    python3 -m pytest -v
```

Admin login for tests is configured via `SANIRMA_TEST_USER` and `SANIRMA_TEST_PASS` env vars (default to `admin`/`sanirma123` for the sandbox).

## Restart everything

If the sandbox server dies:

```bash
# Kill any old server + supervisor
pkill -9 -f "php -S 127.0.0.1:8080"
pkill -9 -f "supervise-server"

# Restart supervisor
nohup setsid bash /home/z/my-project/scripts/supervise-server.sh \
    > /home/z/my-project/sandbox/supervisor.log 2>&1 &
disown $!

# Verify
sleep 5
curl -sI http://127.0.0.1:8080/
```

## File layout

```
/home/z/my-project/
├── scripts/                          # Persistent scripts (Rule 9)
│   ├── 01-build-php.sh              # Build PHP from source (one-time)
│   ├── 02-build-php-clean.sh        # Clean rebuild
│   ├── 03-install-wp-wc-sqlite.sh   # Download WP + WC, set up SQLite
│   ├── 04-wp-install.php             # Run wp_install()
│   ├── 05-activate-wc-sanirma.php    # Activate WC + Sanirma
│   ├── 06-run-server.sh             # Start PHP server (one-shot)
│   ├── start-wp-server.sh           # Start server + verify
│   └── supervise-server.sh          # Keep server alive
├── sandbox/                          # Sandbox runtime data
│   ├── local/
│   │   ├── php/bin/php              # PHP binary
│   │   └── usr/                      # Extracted dev headers + libs
│   ├── src/php-8.3.14/              # PHP source tree
│   ├── wp/                           # WordPress install
│   │   ├── wp-config.php
│   │   ├── wp-content/
│   │   │   ├── db.php (symlink → wp-includes/sqlite/db.php)
│   │   │   ├── .sqlite-db/wp.sqlite
│   │   │   ├── plugins/woocommerce/
│   │   │   └── themes/sanirma (symlink → workspace)
│   │   └── ...
│   ├── router.php                   # PHP built-in server router
│   ├── debs/                         # Downloaded .deb files
│   ├── server.log                    # PHP server log
│   ├── supervisor.log                # Supervisor log
│   └── test/                         # Saved HTML for inspection
├── workspace/sanirma/                 # Theme source (git repo)
│   ├── plans/woocommerce-conversion.md  # This is the plan v2 doc
│   ├── inc/                          # Theme PHP modules
│   ├── woocommerce/                  # NEW: WC template overrides (to be created in Phase B)
│   ├── assets/                       # CSS + JS + fonts
│   └── tests/python/                 # NEW: Python pytest suite (to be created)
└── download/                          # Final deliverables
    └── sanirma-v6.0.0-woo.zip        # (to be built at end of Phase H)
```
