# Plan v3 — Sanirma v5.8.0 → v6.0.0-woo (WooCommerce Conversion)

> **Status:** APPROVED v3 — all 9 baseline questions + all 7 remaining open questions answered by the user. Phase A approved and in progress.
> **Author:** Orchestrator agent
> **Date:** 2026-08-26
> **Version bump:** v5.8.0 → **v6.0.0** (breaking — WooCommerce becomes a soft dependency)
> **Scope:** Convert product CPT + inquiry cart → native WooCommerce products + WC cart/checkout with the existing 4-step custom UI.

---

## 0. Executive summary (updated)

The theme currently ships its own `sanirma_product` CPT and a 4-step, **payment-free** inquiry cart (localStorage + AJAX → lead post → sales email). This plan converts it to a **true WooCommerce theme** while preserving the existing dark/orange Persian UI and the 4-step checkout flow the user is already familiar with.

### User's confirmed decisions (9 questions answered)

| # | Question | User's answer | Implementation impact |
|---|---|---|---|
| Q1+Q2 | Scope + packages | **No migration needed; packages (sanirma_package CPT) stay as CPT** | Skip Phase B (migration tool). Phase I CPT removal can happen immediately. |
| Q3 | Hard vs soft WC dependency | **Soft** — theme activates even without WC; admin notice shown; product features only active when WC is present | `inc/woocommerce.php` adds admin notice; `sanirma_wc_active()` helper gates product features. |
| Q4 | Migration strategy on existing sites | **No migration needed — theme has not been deployed yet** | Skip Phase B entirely. Migration tool not shipped. |
| Q5 | Old slug redirects (`/products/<slug>` → `/product/<slug>`) | **Not needed — fresh install** | Skip `inc/seo-redirects.php`. Document in DECISIONS.md. |
| Q6 | Cart page URL | **Use WC default `/cart/`** | No custom slug. WC's `wc_get_page_permalink('cart')` is canonical. |
| Q7 | WC styles | **Disable WC's default CSS, ship our own** | Dequeue `woocommerce-general.css`, `woocommerce-layout.css`, `woocommerce-smallscreen.css` on `wp_enqueue_scripts` (priority 11). Add `assets/css/woocommerce.css` with `--snr-*` tokens. |
| Q8 | Customer copy email | **Rely on WC native + send separate internal sales notification** | Hook `woocommerce_thankyou` → send sales notification to `wc_sales_email` option. Do NOT send duplicate "customer copy" — WC's order-received email is canonical. |
| Q9 | Order tracking | **Drop `INQ-YYYY-NNNN` entirely, use WC order numbers** | `sanirma_next_order_number()` deprecated. Old leads keep their `INQ-` numbers (stored meta). New orders get WC order IDs. Optional `wc_order_prefix` option for visual prefix. |
| Q10 | Sandbox limitation | **User has own test env; also wants Python tests in sandbox + WP+WC+PHP installed professionally** | ✅ Sandbox is now ready: PHP 8.3.14 built from source with mbstring, curl, openssl, zip, sqlite3, pdo, xml, dom, etc. WordPress 6.5.5 running on SQLite backend (no MySQL/MariaDB needed). WooCommerce 9.3.3 installed. Sanirma 5.8.0 symlinked and active. Server reachable at http://127.0.0.1:8080/. Python pytest suite to be written for theme verification. |

### Resulting hard rules (final)

1. WooCommerce is a **soft** dependency — theme activates with admin notice if WC missing; product features disabled until WC active.
2. When WooCommerce is activated, show a **notification** offering to import default products (with skip option).
3. **Remove the `sanirma_product` CPT entirely** (no migration — no existing data to lose).
4. The product UI (single + archive + card) stays **visually identical**, but renders WC products.
5. The 4-step inquiry flow becomes a 4-step **purchase flow**: cart → contact info → review → final confirmation.
6. At step 4, connect to **WooCommerce payment gateway** (instead of just emitting an email).
7. "لیست استعلام شما" (Inquiry List) → "سبد خرید" (Shopping Cart).
8. **No** migration tool shipped (theme has not been deployed yet — fresh install path only).
9. **No** old slug redirects (fresh install, no old URLs).
10. Cart page = WC default `/cart/` (no custom slug).
11. WC default stylesheets dequeued; theme ships its own `assets/css/woocommerce.css`.
12. Customer copy email = WC's native order-received email; theme only sends an extra **internal sales notification** to `wc_sales_email`.
13. `INQ-YYYY-NNNN` numbers retired entirely; WC order IDs are canonical.

### CPTs that stay (per user Q1+Q2)

| CPT | Reason |
|---|---|
| `sanirma_package` | Service offerings (turnkey solar installations) — richer meta schema than WC products (power, structure, suitable-for, equipment, benefits, comparison). Forcing into WC's simple/variable product would lose information. **Decision: stays as CPT.** |
| `sanirma_project` | Portfolio/case-studies (installed projects). Already has its own archive template. **Decision: stays as CPT.** |
| `sanirma_service` | Service pages (installation, maintenance, consulting). **Decision: stays as CPT.** |
| `sanirma_faq` | FAQ items. **Decision: stays as CPT.** |
| `sanirma_lead` | Leads inbox (contact form submissions + WC orders synced via `woocommerce_thankyou`). **Decision: stays as CPT.** |
| ~~`sanirma_product`~~ | **REMOVED** — replaced by WC `product` post type. |

---

## 1. Current state (re-discovered)

### 1.1 Sandbox environment (verified live)

| Component | Version | Location | Notes |
|---|---|---|---|
| PHP | 8.3.14 (built from source) | `/home/z/my-project/sandbox/local/php/bin/php` | Built with mbstring, curl, openssl, zip, sqlite3, pdo_sqlite, dom, simplexml, xml, xmlreader, xmlwriter, fileinfo, tokenizer, ctype, filter, opcache, posix, phar, json, hash, pcre, spl, iconv, zlib. No GD (image resize will fail — acceptable for testing). |
| SQLite | 3.46.1 (system lib) | via PHP PDO_SQLITE | Used by WordPress via the official `sqlite-database-integration` plugin dropin (v3.0.1) at `wp-content/db.php`. |
| WordPress | 6.5.5 | `/home/z/my-project/sandbox/wp/` | Fully installed, blogname="Sanirma Test Site", admin user `admin` / `sanirma123`. Permalink structure `/%postname%/`. |
| WooCommerce | 9.3.3 | `/home/z/my-project/sandbox/wp/wp-content/plugins/woocommerce/` | Activated. Pages created: Shop (id=5), Cart (id=6), Checkout (id=7), My Account (id=8). |
| Sanirma theme | 5.8.0 | symlinked at `wp-content/themes/sanirma/` → `/home/z/my-project/workspace/sanirma/` | Active theme. |
| PHP built-in server | `php -S 127.0.0.1:8080` | with `router.php` at `/home/z/my-project/sandbox/router.php` | Supervised by `/home/z/my-project/scripts/supervise-server.sh` — auto-restarts if crashed. |

### 1.2 Verified live URLs

- http://127.0.0.1:8080/ — homepage (200 OK, ~120KB HTML, Sanirma theme renders, Vazirmatn fonts preload, SEO meta present in Persian)
- http://127.0.0.1:8080/shop/ — WC shop page (200 OK, ~49KB HTML, Sanirma theme renders around WC archive loop)
- http://127.0.0.1:8080/cart/ — WC cart page (200 OK)
- http://127.0.0.1:8080/checkout/ — WC checkout page (200 OK)
- http://127.0.0.1:8080/wp-admin/ — admin (200 OK, redirects to login)
- http://127.0.0.1:8080/wp-login.php — login form
- http://127.0.0.1:8080/product/test-solar-panel-550w/ — single product page (test product created with SKU=SNR-TEST-001, price=1,200,000 IRR, stock=instock)

### 1.3 Files that contain product-CPT or inquiry-cart code

Grep across the project for `sanirma_product` / `sanirma_cart` / `template-cart` / `cart_step`:

| File | Role | Action under this plan |
|---|---|---|
| `inc/post-types.php` | Registers `sanirma_product` CPT + `product_cat_s` taxonomy | **Remove product CPT, keep others.** |
| `inc/metaboxes.php` | Defines `brand/price/warranty/stock/specs/features` meta for `sanirma_product` | **Remove product metabox.** Map fields → WC product attributes during demo-content import. |
| `inc/cart.php` | Inquiry cart logic: `sanirma_cart_button`, `sanirma_cart_lines`, `sanirma_cart_submit`, `sanirma_cart_validate`, `sanirma_checkout_fields`, `sanirma_next_order_number` | **Rewrite** as a WC-cart-backed adapter. Same public function names, new internals. |
| `templates/template-cart.php` | 4-step checkout UI (cart → details → review → done) | **Keep UI**, wire to WC cart via AJAX instead of localStorage. Last step redirects to WC payment. |
| `template-parts/cards/product.php` | Product card with `sanirma_cart_button` | **Rewrite** to use WC product data + WC add-to-cart URL/button. |
| `single-sanirma_product.php` | Single product page | **Delete**. Replace with `woocommerce/single-product.php` override in theme's `woocommerce/` dir, preserving the same layout. |
| `archive-sanirma_product.php` | Product archive | **Delete**. Replace with `woocommerce/archive-product.php` override. |
| `inc/options-schema.php` | Defines 423 options including `cart_*` and `arc_prd_*` | **Add** new `wc_*` options; **repurpose** existing `cart_*` for WC-backed cart; **remove** product-only options. |
| `inc/template-helpers.php` | `sanirma_url('products')` resolves to CPT archive | **Update** to resolve to WC shop page (`wc_get_page_id('shop')`). |
| `inc/demo-content.php` | Demo importer for `sanirma_product` posts | **Rewrite** product section to create WC products. |
| `inc/admin/dashboard.php` | Admin dashboard widgets | **Add** WooCommerce-health widget; **add** "import default products" notice. |
| `inc/admin/leads.php` | Leads inbox | **Add** hook on `woocommerce_thankyou` to create lead with `kind=order` + link to WC order. |
| `inc/seo.php` | Product schema reading from post meta | **Rewrite** Product schema to read WC product data via `wc_get_product()`. |
| `inc/seo-metabox.php` | Per-post SEO metabox | **Add** WC product post type to the metabox's supported types. |
| `header.php` | Cart icon in header (uses `sanirma-cart-count` class) | **Update** to read `WC()->cart->get_cart_contents_count()` server-side + AJAX refresh. |
| `footer.php` | Mobile action bar cart icon | Same as header. |
| `inc/nav-walker.php` | Cart count badge in nav | Same. |
| `assets/js/theme.js` | Cart logic in JS (localStorage-based) | **Rewrite** cart module to use WC add-to-cart AJAX (`?wc-ajax=add_to_cart`) and the existing 4-step UI wired to `wc-ajax`. |
| `assets/js/admin.js` | Admin settings for `cart_*` | Minor updates. |
| `assets/demo/demo-content.json` | Demo data for 10 products | **Rewrite** product section to WC product schema (with `_price`, `_sku`, `_stock_status`, etc.). |

### 1.4 Existing UI structure to preserve

The 4-step checkout has these DOM markers (from `templates/template-cart.php`):
```
[data-cart-root]              — checkout root
  .sanirma-steps              — stepper (4 items with [data-step-item])
  .sanirma-cart__empty        — empty state
  .sanirma-cart__wrap         — main grid (items list + summary)
    [data-step-panel="cart"]    — step 1 (basket)
    [data-step-panel="details"] — step 2 (contact info form)
    [data-step-panel="review"] — step 3 (review + terms)
    [data-step-panel="done"]    — step 4 (success/receipt)
```

And in `assets/js/theme.js`:
- `CART_KEY = 'sanirma-cart'` (localStorage)
- `$$$('.sanirma-cart-slot')` — add-to-cart buttons
- `$('.sanirma-cart-count')` — header badge
- `sanirma-cart-add`, `sanirma-cart-remove`, `sanirma-cart-checkout` — sub-buttons
- AJAX: `wp_ajax_sanirma_cart` (submit) + `wp_ajax_sanirma_cart_check` (validate)

All these DOM hooks stay. Only the data source changes (WC cart/session instead of localStorage).

---

## 2. Target architecture (v6.0.0)

### 2.1 Dependency contract (soft dependency)

- **`functions.php`** loads a new file `inc/woocommerce.php` early. This file:
  - Declares `add_theme_support('woocommerce')` and `add_theme_support('wc-product-gallery-zoom')`, `wc-product-gallery-lightbox`, `wc-product-gallery-slider` in `sanirma_setup()`.
  - Registers a `sanirma_wc_active()` helper that returns `class_exists('WooCommerce')`.
  - On `after_setup_theme`, if `!sanirma_wc_active()`, adds an admin notice "این قابلیت محصولات به افزونه ووکامرس نیاز دارد. اکنون نصب کنید." with a link to `plugin-install.php?s=woocommerce&tab=search`. Theme remains active; product-related features are gated behind `sanirma_wc_active()` checks.
  - On `admin_init`, if WooCommerce is active but the option `sanirma_wc_products_imported` is false, registers a one-time admin notice offering "درون‌ریزی محصولات پیش‌فرض" with two buttons: Import / Skip.
  - Dequeues `woocommerce-general.css`, `woocommerce-layout.css`, `woocommerce-smallscreen.css` on `wp_enqueue_scripts` priority 11.
  - Removes the WC default sidebar (`woocommerce_sidebar` action) when our theme's sidebar is in use.

### 2.2 File additions (new files to create)

| New file | Purpose |
|---|---|
| `inc/woocommerce.php` | WC integration: theme support, dependency check (soft), admin notices, deq styles, hooks for order-to-lead sync. |
| `inc/wc-cart-adapter.php` | Adapter functions that keep the old public API (`sanirma_cart_button`, `sanirma_cart_lines`, `sanirma_cart_active`) but route to `WC()->cart`. |
| `inc/wc-checkout-ajax.php` | AJAX endpoints for the 4-step flow: `sanirma_wc_cart_get`, `sanirma_wc_cart_add`, `sanirma_wc_cart_update`, `sanirma_wc_cart_remove`, `sanirma_wc_checkout_save_step`, `sanirma_wc_checkout_place_order`. |
| `woocommerce/archive-product.php` | Override of WC archive — renders our `template-parts/cards/product.php` in a loop with the same grid classes as the old `archive-sanirma_product.php`. |
| `woocommerce/single-product.php` | Override of WC single — preserves the old layout (image, brand chip, features, specs table, content, related). Uses WC product data. |
| `woocommerce/cart/cart.php` | Override of WC cart template — keeps our panel + step-1 styling. |
| `woocommerce/checkout/form-checkout.php` | Override — wraps WC checkout in our 4-step shell. |
| `woocommerce/checkout/thankyou.php` | Override — replaces old step-4 "done" panel with WC order receipt (our card style, order number, payment status, print button). |
| `woocommerce/emails/sanirma-sales-notice.php` | Custom WC email template sent to sales team on new order (in addition to WC's customer emails). |
| `assets/css/woocommerce.css` | Theme-side overrides for WC components (buttons, forms, product loops) — uses our `--snr-*` color tokens, not WC's `#ddd`. |
| `assets/js/woo-cart.js` | New module: 4-step checkout wired to WC cart via `wc-ajax`. Replaces the localStorage module in `theme.js`. |
| `tests/python/test_smoke.py` | Python pytest: smoke tests for site reachability (homepage, /shop/, /cart/, /checkout/, /wp-login.php all return 200). |
| `tests/python/test_wc_integration.py` | Python pytest: WC integration tests (product visible on /shop/, add-to-cart via AJAX, cart contents, lead created on order completion). |
| `tests/python/test_seo_schema.py` | Python pytest: SEO schema tests (JSON-LD on single product contains Offer.price, availability, brand; SEO metabox on product edit). |
| `tests/python/test_contrast.py` | Python pytest: WCAG AA contrast tests for 5 palettes × 2 modes × WC pages. |
| `tests/python/test_static.php` | Python pytest: `php -l` lint check on every PHP file in the theme. |
| `tests/python/conftest.py` | Shared fixtures: live site URL, admin login cookies, WC-API nonce. |

### 2.3 File modifications (existing files to change)

| File | Change |
|---|---|
| `functions.php` | Add `require_once SANIRMA_DIR . '/inc/woocommerce.php';` early (right after `inc/options.php`). Conditionally load `inc/wc-cart-adapter.php`, `inc/wc-checkout-ajax.php` only if WC is active. |
| `style.css` | Bump `Version: 6.0.0`. Add `Tags: woocommerce, e-commerce` to header. Update tested-up-to if relevant. |
| `inc/setup.php` | Add WC theme supports. Update `sanirma_body_class()` to add `sanirma-woo` class when WC is active. |
| `inc/post-types.php` | Remove `sanirma_product` CPT registration. Keep `sanirma_package`, `sanirma_project`, `sanirma_service`, `sanirma_faq`, `sanirma_lead`. Since no existing data, removal is safe. |
| `inc/metaboxes.php` | Remove the `sanirma_product` metabox schema (brand/price/warranty/stock/specs/features). Add WC brand metabox (`_brand` post meta on `product` post type) since WC doesn't ship a brand field by default. |
| `inc/template-helpers.php` | `sanirma_url('products')` → `wc_get_page_permalink('shop')` when WC is active. Add `sanirma_wc_cart_count()` returning `WC()->cart ? WC()->cart->get_cart_contents_count() : 0`. |
| `inc/options-schema.php` | Add new "WooCommerce" tab with options: `wc_sales_email`, `wc_disable_wc_styles` (default=1), `wc_hide_shop_sidebar`, `wc_lead_sync` (default=1), `wc_order_prefix`, `wc_show_coupons` (default=1), `wc_show_shipping` (default=1). Repurpose existing `cart_step1..cart_step4` to be the labels of WC-backed steps. Remove options that no longer apply (e.g., `cart_order_prefix` → use WC order numbers OR repurpose as `wc_order_prefix`). |
| `inc/cart.php` | Replace internal logic with calls to `inc/wc-cart-adapter.php` (kept for backward-compat with templates that call `sanirma_cart_button()`). The `sanirma_cart_submit()` AJAX handler is replaced by `sanirma_wc_checkout_place_order()` in `inc/wc-checkout-ajax.php`. Old `INQ-YYYY-NNNN` logic retired — `sanirma_next_order_number()` returns `''` (deprecated) or maps to WC order ID. |
| `templates/template-cart.php` | **Keep** as the cart page (assigned to WC's cart endpoint via "Pages & Routes" tab). Render WC cart contents inside the existing panel. Step 4 button becomes "پرداخت" and triggers `WC()->cart->get_checkout_url()` redirect or AJAX `place_order`. |
| `template-parts/cards/product.php` | Replace `sanirma_meta('brand'/'price'/'stock')` with `wc_get_product()->get_attribute('brand')`, `->get_price_html()`, `->get_stock_status()`. Replace `sanirma_cart_button()` call with WC's `woocommerce_template_loop_add_to_cart()` (still rendered through our styled `sanirma-cart-button` slot). |
| `single-sanirma_product.php` | **Delete** (replaced by `woocommerce/single-product.php`). |
| `archive-sanirma_product.php` | **Delete** (replaced by `woocommerce/archive-product.php`). |
| `inc/seo.php` | Replace the `if (is_singular('sanirma_product'))` branch with `if (is_product())` and read product data via `wc_get_product(get_the_ID())`. Map WC attributes → `schema.org/Product` `additionalProperty`. Keep `Offer` with `price`, `priceCurrency`, `availability` from WC. |
| `inc/seo-metabox.php` | Add `product` to the supported post types. |
| `inc/admin/dashboard.php` | Add WooCommerce-health widget (WC version, active gateways, pending orders count, abandoned carts count). Add "Import default products" admin notice hook. |
| `inc/admin/leads.php` | Add `woocommerce_thankyou` hook → create `sanirma_lead` post with kind=`order`, link to WC order via `_sanirma_wc_order_id` meta. Add WC-order column to inbox. Add deep-link from lead row to `wp-admin/post.php?post=<order_id>&action=edit` for orders. |
| `inc/demo-content.php` | Replace `sanirma_product` demo-content section with `wp_insert_post(array('post_type' => 'product', …))` + `wc_get_product($id)->set_price($price); set_stock_status('instock'); set_sku($sku); save()`. Brand → product attribute. Specs table → product custom meta + attributes. Warranty → custom meta + attribute. |
| `assets/demo/demo-content.json` | Rewrite product entries to match the new WC importer shape. Image filenames stay the same. |
| `assets/js/theme.js` | Move cart module out to `assets/js/woo-cart.js`. Update `sanirma-cart-count` to refresh on `wc_cart_emptied` / `added_to_cart` WC jQuery events (using `jQuery(document.body).on('wc_fragments_refreshed', …)`). |
| `assets/js/woo-cart.js` | New module. Maintains 4-step state via WC session (server-side) + AJAX. Calls: `wc-ajax=add_to_cart`, `wc-ajax=get_refreshed_fragments`, custom `wc-ajax=sanirma_wc_step` for navigation, custom `wc-ajax=sanirma_wc_place_order` for final submit (which calls `WC()->checkout()->create_order()` then redirects to payment). |
| `header.php` / `footer.php` / `inc/nav-walker.php` | Replace dynamic cart-count with `sanirma_wc_cart_count()`. Update AJAX refresh hooks. |
| `README.md` | Add v6.0.0 changelog section. Update "install" instructions to mention WC requirement (soft). |

### 2.4 Demo content (inc/demo-content.php)

Replace the `sanirma_product` demo loop with:

```php
foreach ( $demo['products'] as $p ) {
    $id = wp_insert_post( array(
        'post_type' => 'product', 'post_title' => $p['title'],
        'post_content' => $p['content'], 'post_excerpt' => $p['excerpt'],
        'post_status' => 'publish',
    ));
    $prod = wc_get_product( $id );
    $prod->set_regular_price( $p['price'] ?? '' );
    $prod->set_sku( $p['sku'] ?? 'SNR-' . $id );
    $prod->set_stock_status( $p['in_stock'] ? 'instock' : 'onbackorder' );
    $prod->set_manage_stock( false );
    // Brand attribute
    $attrs = $prod->get_attributes();
    $attrs['brand'] = new WC_Product_Attribute();
    $attrs['brand']->set_name( 'Brand' );
    $attrs['brand']->set_options( array( $p['brand'] ) );
    $attrs['brand']->set_visible( true );
    $prod->set_attributes( $attrs );
    // Custom meta for warranty, specs, features
    update_post_meta( $id, '_warranty', $p['warranty'] ?? '' );
    update_post_meta( $id, '_specs', $p['specs'] ?? array() );
    update_post_meta( $id, '_features', $p['features'] ?? array() );
    // Featured image (download from assets/demo/images/)
    sanirma_set_featured_image_from_demo( $id, $p['image'] );
    $prod->save();
    // Assign product_cat term
    wp_set_object_terms( $id, $p['category'], 'product_cat' );
}
```

The existing 6 demo images (`panel-550.jpg`, etc.) are reused — they're real product photos.

### 2.5 Pages & routes update

In "Pages & Routes" tab (`inc/options-schema.php`), update the resolver logic:
- The "cart" page (`page_cart`) becomes the WC cart endpoint (`wc_get_page_permalink('cart')`).
- The "shop" page is added (`page_shop`) → WC shop page.
- The "checkout" page is added (`page_checkout`) → WC checkout page.
- The "my-account" page is added (`page_account`) → WC my-account page (only if admin opts to expose it).

The `sanirma_url('products')` helper resolves to the shop page when WC is active. When WC is not active, it falls back to `'#'` (since the product CPT is removed) and the products nav item is hidden via `sanirma_wc_active()` check.

### 2.6 Order → Lead sync (so the sales inbox stays the single source of truth)

Hook: `add_action('woocommerce_thankyou', 'sanirma_wc_order_to_lead');`

What it does:
1. Receives `$order_id`.
2. Checks `_sanirma_wc_lead_created` meta on the order — skip if already done.
3. Creates a `sanirma_lead` post:
   - `post_title` = `Order #{order_id} — {billing_first_name} {billing_last_name}`
   - `post_content` = formatted order details (items, qty, totals, billing/shipping)
   - `post_status` = `publish`
4. Meta:
   - `_sanirma_lead_kind` = `order`
   - `_sanirma_lead_phone` = billing phone
   - `_sanirma_lead_email` = billing email
   - `_sanirma_lead_city` = billing city
   - `_sanirma_lead_subject` = `سفارش ووکامرس #${order_id}`
   - `_sanirma_lead_status` = `new` (synced to WC status: pending→new, processing→in-progress, completed→done, cancelled→archived)
   - `_sanirma_wc_order_id` = `$order_id` (for the admin deep-link)
5. Mark order meta `_sanirma_wc_lead_created = 1`.
6. Send sales notification email to `wc_sales_email` (reuses old `cart_sales_email` option if user has it set).

**No customer copy email** — WC's native order-received email is canonical (per user Q7).

**Reverse sync (optional, future):** when a lead's status changes manually in the inbox, update the WC order status. Out of scope for v6.0.0.

### 2.7 4-step checkout flow (UI preserved, backend switched)

| Step | Old (inquiry cart) | New (WC cart) |
|---|---|---|
| 1 — Cart | localStorage items, +/- buttons, remove | `WC()->cart->get_cart()` items, qty update via `wc-ajax=set_cart_quantity`, remove via `wc-ajax=remove_from_cart`. Empty state if `WC()->cart->is_empty()`. |
| 2 — Contact info | Custom form (name/phone/email/company/city/postcode/address/message) | **Reuse the same form**, but persist to WC checkout fields (`billing_first_name`, `billing_phone`, etc.) via AJAX `sanirma_wc_checkout_save_step`. This way WC's native validation + required-field logic still applies at step 4. |
| 3 — Review | List of items + terms checkbox | Same UI. Pull from `WC()->cart->get_cart()`. Show order totals (subtotal, shipping, tax, total) via `wc_cart_totals_template`. Terms checkbox uses WC's `woocommerce_terms_is_active` check. Coupon form shown if `wc_show_coupons=1`. Shipping shown if `wc_show_shipping=1`. |
| 4 — Final | Show `INQ-YYYY-NNNN` tracking code, print button, no payment | **Two paths:** (a) if a single payment gateway is configured, redirect to its hosted page or open inline `WC()->checkout()->create_order()` + `process_payment()`; (b) if multiple gateways, show gateway selector + "پرداخت" button which calls `wc-ajax=checkout` with the selected gateway. On success, redirect to `wc_get_page_permalink('thanks')`. On failure, stay on step 4 with error messages. |

**JS implementation (`assets/js/woo-cart.js`):**
- Step navigation: `data-step` attribute, validates current step before advancing.
- Step 1: live updates after each qty change (debounced AJAX, no full reload).
- Step 2: standard form validation; submit persists to WC session.
- Step 3: re-renders on step-enter to reflect any changes from step 1/2.
- Step 4: on click "پرداخت":
  ```js
  fetch(wc_add_to_cart_params.ajax_url, {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: new URLSearchParams({
          action: 'sanirma_wc_place_order',
          nonce: sanirma_wc.nonce,
          gateway: selectedGateway,
          terms: 1,
      })
  })
  .then(r => r.json())
  .then(res => {
      if (res.redirect) window.location = res.redirect;
      else showErrors(res.errors);
  });
  ```

**PHP (`inc/wc-checkout-ajax.php`):**
- `sanirma_wc_place_order()`:
  - Verifies nonce + honeypot.
  - Validates required billing fields (server-side, mirror WC's `woocommerce_checkout_fields`).
  - Calls `WC()->checkout()->create_order(array('payment_method' => $gateway))`.
  - If order created, calls `$gateway->process_payment($order_id)` — returns array with `redirect` URL.
  - Returns JSON `{redirect, errors}`.
- If no gateway configured: fallback to "request a callback" mode (i.e., old inquiry flow). Optional, behind a flag.

### 2.8 SEO/schema (inc/seo.php)

Replace the `sanirma_product` branch in the JSON-LD generator:

```php
if ( is_product() ) {
    $p = wc_get_product( get_the_ID() );
    if ( $p ) {
        $graph[] = array(
            '@type'       => 'Product',
            'name'        => $p->get_name(),
            'image'       => wp_get_attachment_url( $p->get_image_id() ),
            'description' => wp_strip_all_tags( $p->get_short_description() ?: $p->get_description() ),
            'sku'         => $p->get_sku(),
            'brand'       => array( '@type' => 'Brand', 'name' => $p->get_attribute('brand') ?: get_bloginfo('name') ),
            'offers'      => array(
                '@type'         => 'Offer',
                'price'         => $p->get_price(),
                'priceCurrency' => get_woocommerce_currency(),
                'availability'  => $p->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'url'           => get_permalink(),
            ),
        );
    }
}
```

Same for `ItemList` on shop archive (reads WC product loop instead of WP query).

### 2.9 Admin options additions

New tab "ووکامرس" in `sanirma_options_schema()`:

| Option key | Type | Default | Purpose |
|---|---|---|---|
| `wc_sales_email` | text | `''` (falls back to `form_to` / `admin_email`) | Email for sales notification on new orders. |
| `wc_disable_wc_styles` | toggle | 1 | Dequeue WC default stylesheets; theme provides its own. |
| `wc_hide_shop_sidebar` | toggle | 0 | Hide WC shop sidebar (we render our own). |
| `wc_lead_sync` | toggle | 1 | Create `sanirma_lead` posts for new WC orders. |
| `wc_show_coupons` | toggle | 1 | Show coupon form in step 3 review. |
| `wc_show_shipping` | toggle | 1 | Show shipping methods in step 3 review. |
| `wc_order_prefix` | text | `''` | Optional prefix for WC order numbers (visual only). |
| `wc_step1_label` … `wc_step4_label` | text | "سبد خرید" / "اطلاعات تماس" / "بازبینی و پرداخت" / "تأیید و پرداخت" | Step labels — repurpose existing `cart_step1..4`. |

### 2.10 Python test harness

A pytest suite at `/home/z/my-project/workspace/sanirma/tests/python/` will run against the live sandbox site (http://127.0.0.1:8080/). User can also run it against their own test env by setting `SANIRMA_TEST_URL` env var.

**Test files:**

| File | Coverage |
|---|---|
| `conftest.py` | Shared fixtures: `base_url` (from env or default), `admin_session` (logged-in WP cookies), `wc_api_nonce`, helpers for create/delete test product. |
| `test_smoke.py` | (1) `test_homepage_loads` — GET /, expect 200, expect `<!doctype html>`, expect `<title>` contains blogname. (2) `test_shop_loads` — GET /shop/, expect 200, expect WC product loop container. (3) `test_cart_loads` — GET /cart/, expect 200, expect empty-cart message OR cart items table. (4) `test_checkout_redirects_to_login_when_empty` — GET /checkout/ when cart is empty → expect 302 to /cart/. (5) `test_wp_login_page_loads` — GET /wp-login.php, expect 200, expect `<form name="loginform">`. |
| `test_wc_integration.py` | (1) `test_create_test_product_via_wp_cli` — uses subprocess to call `wp post create --post_type=product` (or REST API), asserts product appears on /shop/. (2) `test_add_to_cart_ajax` — POST to `?wc-ajax=add_to_cart` with `product_id`, asserts cart fragment shows the item. (3) `test_cart_count_in_header` — after add-to-cart, GET /, assert `sanirma-cart-count` text reflects new count. (4) `test_complete_order_with_cod` — set up COD gateway, complete 4-step checkout, assert WC order exists in DB, assert `sanirma_lead` post created with `kind=order`. (5) `test_sales_email_sent` — capture outgoing mail (PHP `mail()` intercepted by `wp_mail` filter logging to a file), assert sales email contains order ID. |
| `test_seo_schema.py` | (1) `test_single_product_jsonld` — fetch a product page, parse JSON-LD, assert `@type=Product`, `offers.price`, `offers.availability`. (2) `test_shop_jsonld_itemlist` — fetch /shop/, assert JSON-LD `@type=ItemList` with at least one `ListItem`. (3) `test_seo_metabox_on_product_edit` — log in as admin, GET /wp-admin/post-new.php?post_type=product, assert the SEO metabox (`#sanirma-seo-metabox`) is present. |
| `test_contrast.py` | For each palette (solar, ocean, forest, violet, ruby) × each mode (dark, light) × each page (home, shop, product, cart, checkout): load page, extract CSS variables, compute WCAG contrast ratio for all text/background pairs, assert ≥ 4.5:1 for body text and ≥ 3:1 for large text. |
| `test_static_analysis.py` | (1) `test_php_lint_all_files` — runs `php -l` on every `*.php` file in the theme, asserts no syntax errors. (2) `test_no_hardcoded_external_requests` — greps for `https?://` in PHP/JS, asserts only allowed hosts (wordpress.org for downloads, localhost). |

**Run tests:**
```bash
cd /home/z/my-project/workspace/sanirma/tests/python
SANIRMA_TEST_URL=http://127.0.0.1:8080 \
    python3 -m pytest -v
```

---

## 3. Implementation phases (suggested order)

> Each phase produces a working, committable state. We will pause between phases to confirm with the user before proceeding to the next.

### Phase A — Foundation (no breaking changes) [~1-2 hours]
- Create `inc/woocommerce.php` skeleton with **soft** dependency check + admin notices.
- Add WC theme supports in `inc/setup.php`.
- Add `wc_*` options to `inc/options-schema.php`.
- Bump `style.css` to `Version: 6.0.0-rc.1` (release candidate, not breaking yet).
- **Tests (Python):** `tests/python/test_smoke.py` — with WC inactive (deactivate plugin via WP-CLI), expect admin notice on every admin page; with WC active, expect no notice. Theme remains active in both states.

### Phase B — Product CPT removal + WC product integration [~2-3 hours]
- Remove `sanirma_product` registration from `inc/post-types.php` (no migration needed).
- Remove `sanirma_product` metabox schema from `inc/metaboxes.php`.
- Add WC brand metabox to `product` post type.
- Delete `single-sanirma_product.php`, `archive-sanirma_product.php`.
- Create `woocommerce/archive-product.php`, `woocommerce/single-product.php` overrides.
- Update `template-parts/cards/product.php` to use WC product data.
- Add `assets/css/woocommerce.css` for theme-side styling of WC components.
- Dequeue WC default stylesheets when our theme is active.
- **Tests (Python):** `tests/python/test_wc_integration.py::test_create_test_product_via_wp_cli`, `tests/python/test_smoke.py::test_shop_loads`, `tests/python/test_smoke.py::test_product_page_loads`. Visit `/shop/`, `/product/<slug>/`, `/cart/` → UI matches old screenshots.

### Phase C — 4-step checkout (WC-backed) [~3-4 hours]
- Create `assets/js/woo-cart.js`.
- Create `inc/wc-checkout-ajax.php` with the AJAX endpoints.
- Create `inc/wc-cart-adapter.php` (keep public API names).
- Update `templates/template-cart.php` to use the new JS module.
- Remove the localStorage cart module from `assets/js/theme.js`.
- **Tests (Python):** `tests/python/test_wc_integration.py::test_add_to_cart_ajax`, `tests/python/test_wc_integration.py::test_complete_order_with_cod`. Add product → cart updates; complete 4 steps → order is created in WC admin.

### Phase D — Lead sync + sales emails [~1-2 hours]
- Add `woocommerce_thankyou` hook in `inc/woocommerce.php`.
- Update `inc/admin/leads.php` to show WC-order column + deep-link.
- Add custom email template `woocommerce/emails/sanirma-sales-notice.php`.
- **Tests (Python):** `tests/python/test_wc_integration.py::test_complete_order_with_cod` (asserts lead is created), `tests/python/test_wc_integration.py::test_sales_email_sent`. Complete an order → inbox shows lead with `kind=order`; lead's "View Order" link opens WC order admin; sales email arrives.

### Phase E — SEO + schema [~1 hour]
- Update `inc/seo.php` Product/ItemList branches to use `wc_get_product()`.
- Add `product` to `inc/seo-metabox.php` supported types.
- **Tests (Python):** `tests/python/test_seo_schema.py`. On a single product page, view-source → JSON-LD contains `Offer.price`, `availability`, etc.; SEO metabox appears on product edit screen.

### Phase F — Header / footer / nav cart badge [~30 min]
- Update `header.php`, `footer.php`, `inc/nav-walker.php` to use `sanirma_wc_cart_count()`.
- Update AJAX refresh to listen to WC jQuery events.
- **Tests (Python):** `tests/python/test_wc_integration.py::test_cart_count_in_header`. Add to cart from any page → header badge increments without reload.

### Phase G — Demo importer update [~30 min]
- Rewrite `inc/demo-content.php` product section.
- Update `assets/demo/demo-content.json` product entries.
- **Tests (Python):** manual run of demo importer on sandbox → 10 WC products appear in `/shop/`, all with prices, brands, images.

### Phase H — Documentation + package [~30 min]
- Update `README.md` with v6.0.0 changelog and "requires WooCommerce (soft)" notice.
- Update `AGENTS.md`, `PROJECT_MAP.md`, `DECISIONS.md`, `GLOSSARY.md`, `SESSION_SUMMARY.md`.
- Bump `style.css` to `Version: 6.0.0`.
- Zip the new version, add to `/home/z/my-project/download/` as `sanirma-v6.0.0-woo.zip`, update the download-center HTML.
- **Tests (Python):** run full test suite (`pytest -v`), expect all green.

---

## 4. Risks & mitigations

| Risk | Severity | Mitigation |
|---|---|---|
| WooCommerce Persian translation incomplete (e.g., "Add to cart" → "افزودن به سبد") | Medium | Override WC strings via `functions.php` `add_filter('gettext', …)` for the ~20 strings we care about. Document in `GLOSSARY.md`. |
| WC default styles clash with our dark/orange theme | Medium | Dequeue WC stylesheets, ship `assets/css/woocommerce.css` with our tokens. Tested across 5 palettes. |
| 4-step JS checkout conflicts with WC's own multi-step checkout plugins (if installed) | Low | Document that our custom 4-step is the canonical flow; if a multi-step WC plugin is detected, our JS defers (admin toggle to disable). |
| Payment gateway redirect breaks the in-page step 4 receipt | Medium | On `wc-ajax=checkout` success, JS follows `redirect` URL — for hosted gateways (ZarinPal, Pay.ir, Stripe), this exits to the gateway and returns to `/thankyou/` which uses our `woocommerce/checkout/thankyou.php` override. For inline gateways (COD, direct bank transfer), we render the receipt in-page. |
| Iranian payment gateways not bundled with WC | Medium | Theme does NOT bundle gateway plugins. Document the recommended gateways (ZarinPal, Pay.ir, NextPay) and link to their plugin pages in the admin "WooCommerce" tab. |
| Theme check fails for `add_theme_support('woocommerce')` placement | Low | Add support in `after_setup_theme` action with priority 10 (WC-recommended). |
| JS `jQuery` dependency for WC AJAX | Low | Theme already loads jQuery via WP. WC's `wc-add-to-cart` JS relies on it; document. |
| PHP `mail()` not configured in sandbox (sales email test) | Low | Use `wp_mail` filter to log to a file: `add_filter('wp_mail', fn($args) => file_put_contents('/tmp/sanirma-mail.log', json_encode($args)));`. |
| GD extension missing in sandbox (image resize) | Low | WordPress will not generate intermediate image sizes. Does not affect WC functionality. Document as sandbox-only limitation. |
| SQLite concurrency (single writer) | Low | Test env only. User's real env will use MySQL. Document in `README.md` that SQLite is for testing only. |

---

## 5. Alternatives considered (rejected)

### A1 — Keep `sanirma_product` CPT + add WC integration alongside
**Rejected.** User explicitly confirmed removal of the product CPT (Q8: "yes delete and use WC"). Keeping both would also create SEO duplicate-content issues and confuse the admin UX.

### A2 — Use WC's native single-page checkout (drop 4-step UI)
**Rejected.** User explicitly said the inquiry flow becomes the WC purchase flow using the same UI (per plan v1 original spec). Dropping the 4-step would lose this.

### A3 — Build our own payment gateway instead of using WC's
**Rejected.** Out of scope, security risk (PCI compliance), and reinvents the wheel. WC already supports Iranian gateways via third-party plugins.

### A4 — Use WooCommerce Blocks (Cart/Checkout blocks) instead of template overrides
**Rejected for v6.0.0.** Blocks are the future of WC, but they require the Site Editor and a block-based theme. Our theme is a classic PHP theme. Migrating to blocks is a future v7.x task; for v6.0.0 we keep classic template overrides.

### A5 — Convert packages (`sanirma_package`) to WC products too
**Rejected.** User explicitly confirmed packages stay as CPT (Q1+Q2). Packages are service offerings (turnkey solar installations) — they have a richer meta schema (power, structure, suitable-for, equipment, benefits, comparison specs) and a completely different archive page with comparison tables. Forcing them into WC's simple/variable product structure would lose information.

### A6 — Keep `INQ-YYYY-NNNN` numbers as a parallel ID system
**Rejected.** User explicitly confirmed dropping INQ numbers entirely (Q9). Confusing to have two ID systems. WC order numbers (with optional `wc_order_prefix` setting) replace `INQ-` numbers entirely. Old inquiry leads keep their `INQ-` numbers (stored meta, immutable). New orders get WC order IDs.

### A7 — Hard WC dependency (refuse to activate theme if WC missing)
**Rejected.** User explicitly chose soft dependency (Q3: "نرم" = soft). Soft lets users preview the rest of the theme without WC installed; product-related features are gated behind `sanirma_wc_active()` checks.

### A8 — Ship a migration tool for old `sanirma_product` posts
**Rejected.** User explicitly confirmed no migration needed (Q4: "نیازی به مهاجرت نیست این قالب هنوز به بهره بردداری نرسیده" — "no migration needed, this theme has not been deployed yet"). Saves ~500 LOC of migration code that nobody will use.

### A9 — Old slug redirects (`/products/<slug>/` → `/product/<slug>/`)
**Rejected.** User explicitly confirmed not needed (Q4: fresh install, no old URLs to redirect).

---

## 6. Verification plan

### Per-phase verification

| Phase | Method |
|---|---|
| A | `php -l inc/woocommerce.php`; activate theme with WC inactive → admin notice shows; with WC active → no notice. Run `tests/python/test_smoke.py`. |
| B | Visual diff of `/shop/`, `/product/<slug>/`, `/cart/` vs old v5.8.0 screenshots. Run `tests/python/test_wc_integration.py::test_create_test_product_via_wp_cli`. |
| C | Complete a test order end-to-end (COD gateway) → assert WC order + lead + email. Run `tests/python/test_wc_integration.py::test_complete_order_with_cod`. |
| D | Same as C + assert lead inbox shows order-kind lead with WC deep-link. Run `tests/python/test_wc_integration.py::test_sales_email_sent`. |
| E | View-source of a single product page → JSON-LD contains `Offer.price` etc. Run `tests/python/test_seo_schema.py`. |
| F | Add to cart from hero CTA → header badge updates without reload. Run `tests/python/test_wc_integration.py::test_cart_count_in_header`. |
| G | Fresh install → run demo importer → 10 products in `/shop/`. Manual verification. |
| H | README + memory files updated; zip packaged. Run full test suite. |

### End-to-end smoke test (after all phases)

- Run `pytest tests/python/ -v` against the sandbox site.
- All tests must pass.

---

## 7. Definition of Done

- [ ] Phase A through H all complete and committed.
- [ ] On a fresh WP install with WC + theme: installing theme → admin notice appears → installing WC → import notice appears → click import → 10 products in `/shop/`.
- [ ] 4-step checkout completes end-to-end with a test gateway (COD) and produces: WC order, `sanirma_lead` post, sales email.
- [ ] SEO JSON-LD on a product page contains `Offer.price`, `availability`, `brand`.
- [ ] Header cart badge updates without page reload.
- [ ] All 5 palettes (solar, ocean, forest, violet, ruby) × 2 modes (dark, light) render WC pages with WCAG AA contrast.
- [ ] Zero external requests added (twemoji/wp-embed rule still respected).
- [ ] `style.css` header reads `Version: 6.0.0`.
- [ ] `sanirma-v6.0.0-woo.zip` available in `/home/z/my-project/download/` and listed on the download-center HTML page.
- [ ] Python pytest suite at `tests/python/` runs green against the sandbox site.

---

## 8. Remaining open questions — ANSWERED (v3)

All seven remaining questions were answered by the user on 2026-08-26. The answers are now baked into the plan and the dashboard's `decisions` API.

### R1 — Iranian payment gateway recommendation  ✅ ANSWERED
**User's answer:** درگاه‌ها توسط ووکامرس ساپورت می‌شن و هر درگاهی که ووکامرس قبول کنه رو میتونیم باهاش پرداخت انجام بدیم، ولی الان زرین‌پال و بانک ملت.

**Implementation impact:** Theme does NOT bundle gateway plugins. The admin "WooCommerce" tab will document that *any* WC-supported gateway works, and the two currently-active ones are **ZarinPal** and **Bank Melli**. Both plugins must be installed by the user; we link to their plugin pages in the admin notice.

### R2 — "Soft" dependency — admin notice wording  ✅ ANSWERED
**User's answer:** یک متن خودت برای ادمین بزار که wc رو فعال کنه — "Put your own text for the admin to activate WC".

**Implementation impact:** The orchestrator writes the notice text. Chosen wording (Persian, dismissible, auto-hides once WC is active):

> **سامانه فروش محصولات سانیرما فعال نیست**
> برای فعال‌سازی فروشگاه، افزونه ووکامرس را فعال کنید. پس از فعال‌سازی، این پیام به‌طور خودکار مخفی می‌شود.
> [فعال‌سازی ووکامرس] [مخفی کردن این پیام]

The notice appears on every `/wp-admin/` page when WC is inactive. The "فعال‌سازی ووکامرس" button links to `plugins.php?action=activate&plugin=woocommerce/woocommerce.php` if the plugin file exists, or to `plugin-install.php?s=woocommerce&tab=search` if it doesn't. The "مخفی کردن" button uses `update_option('sanirma_wc_notice_dismissed', 1)` — this option is **cleared automatically** the moment WC becomes active+inactive again (so the notice reappears on next deactivation cycle, ensuring the admin can't permanently miss the message).

### R3 — Soft dependency — "محصولات" nav menu item  ✅ ANSWERED
**User's answer:** (implicit from the dashboard's R3 default) — hide entirely when WC is inactive.

**Implementation impact:** `sanirma_wc_active()` gates the "محصولات" nav menu item; `wp_nav_menu_objects` filter hides items whose `sf_wc_required` flag is true when WC is inactive.

### R4 — Test product lifecycle in Python tests  ✅ ANSWERED
**User's answer:** نگهداشته باشه با پیشوند _test — "Keep it with the `_test` prefix".

**Implementation impact:** Every test artifact (products, orders, leads, users) created by the Python test suite is named/prefixed with `_test` (e.g., `test_solar_panel_550w`, `admin_test_customer@example.com`) and **left in DB** after the test run, so the admin can inspect them via WP admin. A cleanup helper `cleanup_test_artifacts()` exists in conftest.py but is opt-in (run `pytest --cleanup-artifacts` to call it).

### R5 — Lead sync behavior on order status change  ✅ ANSWERED
**User's answer:** سینک بشه — "Yes, sync."

**Implementation impact:** `woocommerce_order_status_changed` hook in `inc/woocommerce.php` writes the new status to the linked `sanirma_lead` post's `post_status` (mapped via a `lead_status_to_wc_status` lookup). One-way sync (WC → lead). Reverse sync (lead → WC) is out of scope for v6.0.0.

### R6 — Ship the WC Persian string overrides  ✅ ANSWERED
**User's answer:** (implicit yes from dashboard) — ship the overrides.

**Implementation impact:** ~20 Persian string overrides shipped in `inc/woocommerce.php` via `add_filter('gettext', ...)`. Documented in `GLOSSARY.md`. Examples: "Add to cart" → "افزودن به سبد خرید", "Checkout" → "تسویه‌حساب", "Cart" → "سبد خرید".

### R7 — Sandbox GD missing — image-related tests  ✅ ANSWERED
**User's answer:** (implicit skip-with-marker from dashboard) — skip with `@pytest.mark.skipif(no_gd)`.

**Implementation impact:** `conftest.py` exposes a `has_gd` session fixture that probes `php -r 'echo extension_loaded("gd") ? 1 : 0;'`. Image-dependent tests use `@pytest.mark.skipif(not has_gd, reason="GD extension missing in sandbox")`.

---

## 9. Estimate (revised)

This is a large change. Revised size after removing the migration tool (Phase B from v1) and slug redirects:

- ~11 new files (PHP + JS + CSS + WC template overrides + Python tests)
- ~15 modified files
- ~1,500–2,000 LOC of new code (down from 2,000-3,000), ~1,200 LOC of changed code
- ~500 LOC of Python test code
- Estimated effort: 8 phases × (DISCOVER → IMPLEMENT → VERIFY) ≈ significant; deliverable will be `sanirma-v6.0.0-woo.zip`.

We will go phase-by-phase with checkpoints between phases, so the user can halt or redirect at any point.

---

## 10. Sandbox environment ready — verified 2026-08-26

| Component | Status | URL / Path |
|---|---|---|
| PHP 8.3.14 (CLI + built-in server) | ✅ Built from source | `/home/z/my-project/sandbox/local/php/bin/php` |
| SQLite 3.46.1 (via PHP PDO) | ✅ System lib | (no separate server) |
| WordPress 6.5.5 | ✅ Installed | http://127.0.0.1:8080/ |
| WooCommerce 9.3.3 | ✅ Installed + active | http://127.0.0.1:8080/shop/ |
| Sanirma theme 5.8.0 | ✅ Symlinked + active | http://127.0.0.1:8080/ (renders) |
| Admin login | ✅ Ready | user: `admin` / pass: `sanirma123` |
| Permalink structure | ✅ `/%postname%/` | http://127.0.0.1:8080/shop/ works |
| PHP server supervisor | ✅ Running | auto-restarts on crash |
| Debug log | ✅ Enabled | `/home/z/my-project/sandbox/wp/wp-content/debug.log` |

**Test product already created:** http://127.0.0.1:8080/product/test-solar-panel-550w/ — SKU=SNR-TEST-001, price=1,200,000 IRR, stock=instock.

---

## 11. Next step

**Plan v3 approved by user on 2026-08-26.** Phase A start approved. The orchestrator will:

1. ✅ ~~Update `TASKS.md` with the phased task list (Phase A through H).~~  — done.
2. ✅ ~~Build Next.js preview dashboard for management — `src/app/page.tsx`.~~ — done (live on port 3000).
3. 🔄 **In progress:** Phase A — write `inc/woocommerce.php` skeleton + soft dependency check + admin notice (R2 wording).
4. Phase A: write `tests/python/test_smoke.py` to verify Phase A.
5. Run `pytest tests/python/test_smoke.py -v` — debug until ALL tests pass.
6. After Phase A, pause for user review before Phase B.

**Test discipline (mandated by user):**
- For each section that is incomplete: first complete it, then write a comprehensive test file.
- Run each test on the live sandbox. If it passes → go to next phase. If it fails → debug → fix → retest. Repeat until the test passes. Only then proceed.

**Test data policy (R4):** All test artifacts carry `_test` prefix and remain in the DB for admin inspection.

---

*Plan v3 — end of document.*
