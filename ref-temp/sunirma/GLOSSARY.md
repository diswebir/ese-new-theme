# GLOSSARY.md — Sanirma Theme

Project-specific terminology (Persian + technical). Use these terms verbatim in user-facing strings.

## Persian terms used in the theme

| Term (Persian) | Latin transliteration | Meaning in context |
|---|---|---|
| سانیرما | Sanirma | The brand / theme name. Means roughly "the adobe-colored one" in colloquial Persian — used as a company brand for a solar EPC firm. |
| نیروگاه خورشیدی | Nirou-gah-e Khorsandi | Solar power plant (utility-scale). |
| پکیج | Pakij | "Package" — a turnkey solar offering (off-grid / on-grid / hybrid / large-scale). |
| پکیج آفگرید | Pakij-e Off-grid | Off-grid package (battery storage, no utility connection). |
| پکیج آن‌گرید | Pakij-e On-grid | On-grid package (grid-tied, exports surplus). |
| پکیج هیبرید | Pakij-e Hybrid | Hybrid package (grid + battery backup). |
| نیروگاه مقیاس بزرگ | Nirou-gah-e Meyar-e Bozorg | Large-scale (utility) solar plant. |
| پنل | Panel | Solar panel. |
| اینورتر | Inverter | Power inverter. |
| باتری | Battery | Energy storage battery. |
| استعلام | Estelam | Inquiry / quote request (key concept — the "cart" flow is called "inquiry cart" / "سبد استعلام"). |
| درخواست مشاوره | Darkhast-e Mashvere | Consultation request (a `sanirma_lead` kind). |
| استعلام قیمت | Estelam-e Gheymat | Price quote request (a `sanirma_lead` kind). |
| درخواست اجرای پروژه | Darkhast-e Ejray-e Proje | Project execution request (a `sanirma_lead` kind). |
| سفارش استعلام | Seferesh-e Estelam | Inquiry order (lead kind for completed cart checkout). |
| کد پیگیری | Kod-e Peigiri | Tracking code (returned to user after a successful form submission, format: `INQ-YYYY-NNNN`). |
| خدمت | Khedmat | "Service" — a custom post type (`sanirma_service`). |
| محصول | Mahsul | "Product" — a custom post type (`sanirma_product`). |
| پروژه | Proje | "Project" — a custom post type (`sanirma_project`). |
| پرسش متداول | Persh-e Motavavel | Frequently asked question (custom post type `sanirma_faq`). |
| پیشخوان | Pishkhan | Admin dashboard (used in admin menu labels). |
| دیس‌وب | DisWeb | The development company (disweb.ir). |
| وزیرمتن | Vazirmatn | The primary Persian font (9 weights, self-hosted). |
| لاله‌زار | Lalezar | The secondary Persian display font (self-hosted). |
| حالت شب | Halat-e Shab | Dark mode (default). |
| حالت روز | Halat-e Rouz | Light mode. |
| بازدهی | Bazdehi | Efficiency (often in spec tables). |
| پالت | Palette | A preset color theme (solar / ocean / forest / violet / ruby). |
| ریپیتر | Repeater | Repeating field group (admin panel). |
| کالرپیکر | Color picker | Color selection field. |
| مگا منو | Mega menu | Multi-column dropdown menu (admin adds class `mega` to a nav item). |
| منوی کشویی | Menuye Kashouyi | Off-canvas mobile menu. |
| نوار اقدام موبایل | Nivare Eghdam-e Mobile | Mobile action bar (sticky bottom navigation). |
| صندوق درخواست‌ها | Sandouq-e Darkhast-ha | Leads inbox (admin). |
| نمایش سریع | Namaiesh-e Sari | Quick view (admin lead popup). |

## Technical abbreviations

| Abbr. | Meaning |
|---|---|
| CPT | Custom Post Type (WordPress). |
| EPC | Engineering, Procurement, Construction — the industry vertical this theme serves. |
| RTL | Right-to-Left (text direction; the theme ships `rtl.css` and uses RTL-aware Tailwind utilities). |
| GA4 | Google Analytics 4. |
| GTM | Google Tag Manager. |
| LCP | Largest Contentful Paint (hero image gets `fetchpriority=high`). |
| CLS | Cumulative Layout Shift (mitigated by explicit image `width`/`height`). |
| WCAG | Web Content Accessibility Guidelines. The theme targets WCAG AA (4.5:1 text contrast) across all 5 palettes × 2 modes. |
| JSON-LD | JSON-Linked Data (Schema.org) emitted in `<head>` as `<script type="application/ld+json">`. |
| SVG | Self-hosted brand SVG icon helper lives in `inc/icons.php` and `inc/icons-data.php` (38 icons). |

## Internal function-name conventions

All theme functions are prefixed with `sanirma_` (snake_case). Common patterns:

| Pattern | Purpose |
|---|---|
| `sanirma_opt($key, $fallback)` | Read a single option from the merged defaults array. |
| `sanirma_is_on($key)` | Boolean helper for toggle fields. |
| `sanirma_rows($key)` | Read a repeater option as an array of rows (drops empty rows). |
| `sanirma_row($row, $key, $fb)` | Read one field from a repeater row. |
| `sanirma_url($link)` | Resolve an admin-entered link (slug, page id, CPT archive, fragment, query). |
| `sanirma_num($v)` | Convert latin digits to Persian digits when `persian_nums` is on. |
| `sanirma_image_url($id_or_url)` | Resolve a media-library attachment id OR raw URL to a usable image URL. |
| `sanirma_esc_src($url)` | Escape a src attribute; allows `data:` URIs (fixes the `esc_url` placeholder bug from v2). |
| `sanirma_container()` | Get the Tailwind container class from options. |
| `sanirma_grid_cols($n)` | Get responsive grid column classes for 2/3/4. |
| `sanirma_palette_values($name)` | All dark+light colors for a palette as a flat array. |
| `sanirma_assigned_page($slug)` | Find the page assigned to a logical slug (home/about/contact/faq/cart/blog/…) in the "Pages & Routes" admin tab. |
| `sanirma_cart_check($items)` | Validate cart items against real published products/packages; returns cleaned list. |
| `sanirma_lead_kind_label($kind)` | Translate a lead kind slug to a Persian label for the admin inbox. |

## Custom post-type & meta prefixes

- Post type slugs: `sanirma_package`, `sanirma_project`, `sanirma_product`, `sanirma_service`, `sanirma_faq`, `sanirma_lead`.
- Post meta keys are prefixed `_sanirma_*` (private meta — not exposed in custom-fields UI). Examples:
  - `_sanirma_package_power`, `_sanirma_package_price`, `_sanirma_package_specs`
  - `_sanirma_project_capacity`, `_sanirma_project_year`, `_sanirma_project_sector`
  - `_sanirma_product_brand`, `_sanirma_product_warranty`, `_sanirma_product_stock`
  - `_sanirma_service_duration`, `_sanirma_service_cost`, `_sanirma_service_steps`
  - `_sanirma_lead_kind` (= `counseling` / `quote` / `project` / `newsletter` / `inquiry` / `service`)
  - `_sanirma_lead_phone`, `_sanirma_lead_email`, `_sanirma_lead_city`, `_sanirma_lead_source_url`, `_sanirma_lead_notes`
  - `_sanirma_order_number`, `_sanirma_order_items` (JSON), `_sanirma_order_qty` (int)

## Option key prefixes (informal — see options-schema.php for canonical list)

- `color_*` / `lcolor_*` — dark / light mode colors
- `home_*` — home-page section toggles + content
- `cart_*` — inquiry cart / checkout settings
- `menu_*`, `submenu_*`, `mobile_*`, `mbar_*` — menu / mobile action bar settings
- `seo_*` — SEO engine settings
- `form_*`, `forms_*` — contact form settings
- `logo_*`, `typo_*` — branding / typography
- `page_*` — assigned page slugs (home, about, contact, faq, cart, blog, packages, services, projects, products)

## Admin tabs (16) — `sanirma_options_schema()`

| Key | Persian label |
|---|---|
| `general` | عمومی و برندینگ |
| `colors` | رنگ‌ها و ظاهر |
| `typography` | تایپوگرافی |
| `header` | هدر و منو |
| `hero` | هیرو |
| `sections` | بخش‌های صفحه اصلی |
| `inner` | صفحات داخلی |
| `single` | صفحات تکی و برچسب‌ها |
| `contact` | تماس، فرم و شبکه‌ها |
| `footer` | فوتر |
| `seo` | سئو و کدها |
| `tools` | ابزارها و دمو |
| `pages` | برگه‌ها و مسیرها |
| `cart` | سبد استعلام |
| `service_single` | صفحه تکی خدمات |
| `palette` / `palette_light` | (Palettes live inside `colors` tab but have dedicated UI) |


## WooCommerce Persian string overrides (Phase D, R6)

Canonical storefront wording — shipped in `inc/woocommerce.php` via the
`gettext` filter (toggle: `wc_override_strings`, filterable via
`sanirma_wc_string_overrides`). Use these terms verbatim in WC-related UI.

| English source (WC) | Sanirma Persian |
|---|---|
| Add to cart | افزودن به سبد خرید |
| View cart | مشاهده سبد خرید |
| Cart | سبد خرید |
| Cart totals | جمع سبد خرید |
| Update cart | به‌روزرسانی سبد خرید |
| Empty cart | سبد خرید خالی است |
| Checkout | تسویه‌حساب |
| Proceed to checkout | ادامه فرآیند خرید |
| Place order | ثبت سفارش |
| Your order | سفارش شما |
| Order details | جزئیات سفارش |
| Thank you. Your order has been received. | سپاسگزاریم. سفارش شما ثبت شد. |
| Product / Products | محصول / محصولات |
| Price | قیمت |
| Quantity | تعداد |
| Total | جمع کل |
| Subtotal | جمع جزء |
| Shipping | هزینه ارسال |
| Coupon code | کد تخفیف |
| Apply coupon | اعمال کد تخفیف |
| Sale! | تخفیف! |
| Related products | محصولات مرتبط |
| Default sorting | مرتب‌سازی پیش‌فرض |
| Cash on delivery | پرداخت در محل |
| Direct bank transfer | کارت به کارت / انتقال بانکی |
| Sorry, this product cannot be purchased. | شرمنده، این محصول در حال حاضر قابل خرید نیست. |

## Order → Lead sync terminology (Phase D, R5)

| Term | Meaning |
|---|---|
| سفارش فروشگاه | Lead kind for storefront orders (`_sanirma_lead_kind = order`). |
| سینک یک‌طرفه | One-way sync: WC order status changes write to the linked lead; never the reverse. |
| وضعیت‌ها | Lead inbox statuses: جدید (new) / در حال پیگیری (progress) / انجام شد (done) / بایگانی (archived). |
| نگاشت وضعیت | pending→جدید، processing + on-hold→در حال پیگیری، completed→انجام شد، cancelled + refunded + failed→بایگانی. |
| فروش جدید — سفارش … | Sales notice email subject prefix sent to the sales team (`wc_sales_email_recipient`). |

## SEO schema terminology (Phase E)

| Term | Meaning |
|---|---|
| داده ساختاریافته (Schema) | JSON-LD `@graph` printed by `sanirma_seo_schema()` in `<head>`; stands down automatically when Yoast/RankMath/SEOPress/AIOSEO is active. |
| اسکیمای مقالات | `seo_schema_article` controller → `BlogPosting` node on posts. |
| اسکیمای برگه‌ها | `seo_schema_page` controller → `WebPage` node on pages (isPartOf #website). |
| اسکیمای محصولات | `seo_schema_product` controller → `Product` + `Offer` from `wc_get_product()` (price, sale `priceSpecification`, `availability` from stock status, `sku`, gallery, `aggregateRating` only with real reviews). |
| اسکیمای پکیج‌ها / خدمات | `seo_schema_package` / `seo_schema_service` controllers → `Service` nodes. |
| اسکیمای پروژه‌ها | `seo_schema_project` controller → `CreativeWork` node (locationCreated from `_sanirma_location`). |
| اسکیمای آرشیوها | `seo_schema_list` controller → `ItemList` on shop, blog home, categories and CPT archives. |
| واحد پول محصولات | `seo_currency` option (default IRR) — used for `Offer.priceCurrency`. |
| حذف اسکیمای تکراری ووکامرس | `sanirma_wc_dedupe_structured_data()` removes WC's own footer structured-data block while the theme Product schema is active, so exactly one graph ships (no USD/IRR conflict). |

## Cart badge + fragment terminology (Phase F)

| Term | Meaning |
|---|---|
| بج سبد خرید (badge) | Live item-count dot rendered by `sanirma_wc_cart_badge_html()` — one renderer, three variants (header `--hdr` / bottom-bar `--bar` / nav `__badge`). |
| فرگمنت‌های ووکامرس (WC fragments) | WooCommerce's native refresh pipeline (`woocommerce_add_to_cart_fragments` → `?wc-ajax=get_refreshed_fragments`): WC's own JS swaps server-rendered HTML in place, no reload. |
| آیتم سبد در منو (nav cart item) | `sanirma_wc_nav_cart_item()` — appended to the primary menu via the `wp_nav_menu_items` filter (assigned menus) or directly in the fallback menu; walker-mirroring markup. |
| ردیف سبد در منوی موبایل | `sanirma_wc_mobile_cart_row()` — cart row at the top of the mobile drawer (`mmenu_cart` controller). |
| جمع کل کنار سبد | `nav_cart_subtotal` controller → `.sanirma-nav-cart__subtotal` span (wc_price markup; «سبد خالی» when empty keeps the selector stable). |
| انیمیشن pop | `snr-badge-pop` keyframe replayed by woo-cart.js whenever the count changes (`.is-pop`). |
| شمارنده زنده | Badges stay in sync through BOTH the WC fragment pipeline and woo-cart.js event listeners (`added_to_cart`, `removed_from_cart`, `wc_fragments_refreshed`, `updated_wc_div`, …). |

## Demo importer terminology (Phase G)

| Term | Meaning |
|---|---|
| درون‌ریز دمو (demo importer) | `sanirma_import_demo_content()` in `inc/demo-content.php` — idempotent (slug-based create-or-update), three admin buttons: کامل (با تصاویر) / بدون تصاویر (سریع) / با بازنشانی (reset). |
| محصول دمو ووکامرسی | `sanirma_import_wc_product()`: post + `_sanirma_brand/warranty/stock/specs/features` through the shared importer, then commerce data (regular/sale price, SKU, stock, visibility) through the WC CRUD API so lookup tables stay consistent. |
| قیمت و SKU دمو | Every demo product in `demo-content.json` carries a Toman `price`, an optional `salePrice` (< regular) and a unique `SNR-*` SKU. |
| دسته محصول (product_cat) | The Persian `catLabel` becomes a real WooCommerce category term per demo product. |
| حالت سریع (بدون تصاویر) | `$with_images = false` — no media sideload at all (attachment count frozen); already-set thumbnails are never destroyed. |
| اسکیپ محصول بدون ووکامرس | With WC inactive the products section is skipped and reported as «محصولات (نیازمند ووکامرس): 0» — the retired `sanirma_product` CPT is never re-created. |
| باز‌محلی‌سازی صفحات WC | `sanirma_create_pages()` re-titles Shop/Cart/Checkout/My account to فروشگاه/سبد خرید/تسویه حساب/حساب کاربری while they still carry the English install defaults. |
| فیلتر ناوبری WC-off | `sanirma_nav_strip_wc_pages_when_off()` on `wp_nav_menu_objects` (+ footer column reuse): links to the four WC core pages vanish from every menu while the plugin is inactive — works without WC functions (page ids read from `wp_options`). |
| runner تست | `tests/php/run-demo-import.php` — CLI wrapper printing the Persian report as a `REPORT:` JSON line for pytest. |
