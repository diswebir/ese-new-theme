---
id: architecture
type: architecture-design
status: draft
title: معماری، ساختار داده و مرزهای ماژول‌های قالب عرفان صنعت
parent: goal
tags: [architecture, cpt, taxonomy, meta-keys, options-schema]
---

# ARCHITECTURE.md — مستند جامع معماری و ساختار داده‌های قالب عرفان صنعت (`ese-new-theme`)

> **نسخه قالب:** `2.6.4` | **آخرین به‌روزرسانی:** 2026-12-06

این سند مرجع فنی معماری نرم‌افزاری، پست‌تایپ‌ها، تکسونومی‌ها، کلیدهای متای دیتابیس، موقعیت‌های منو، اسکیمای تنظیمات و قالب‌های برگه در پوسته اختصاصی **عرفان صنعت اصفهان** است.

---

## ۱. مشخصات محیط فنی و سازگاری افزونه‌ها

- **محیط هدف:** WordPress `6.5+` (تست‌شده تا `7.1`) | PHP `8.2+` (تست‌شده تا `8.4`) | WooCommerce `8.0+` (`10.9+`)
- **واحد پول:** تومان (`IRT`) | **جهت چیدمان:** راست‌به‌چپ (`RTL`)
- **افزونه‌های حذف‌شده (ادغام‌شده در هسته قالب):** `Elementor`، `Elementor Pro`، `JetEngine`، `JetSearch`، `JetSmartFilters`، `JetTabs`
- **افزونه‌های همکار (سازگار ۱۰۰٪):** `WooCommerce`، `Variation Swatches for WooCommerce`، `WPC Product Quantity for WooCommerce`، `SEOPress / SEOPress PRO` (با پشتیبانی از متای قدیمی `rank_math_*`)، `LiteSpeed Cache`، `WP-Parsidate`، `voorodak` (ورود پیامکی OTP)، `fl-panel`، `hreflangpch`

---

## ۲. معماری شیءگرا (PSR-4 — `inc/`)

اتولودر اختصاصی `ErfanSanat\Theme\Core\Autoloader` نیم‌اسپیس `ErfanSanat\Theme\` را به پوشه `inc/` نگاشت می‌کند:

| پوشه / ماژول | کلاس‌ها | مسئولیت کلیدی |
| :--- | :--- | :--- |
| `inc/Helpers.php` | توابع گلوبال | `es_opt()`، `es_option()`، `es_is_on()`، `es_rows()`، `es_clean_phone()`، `es_fa_num()`، `es_asset()`، `es_asset_version()`، `es_get_client_ip()`، `es_render_image()`، `es_maybe_migrate_options()` |
| `inc/Core/` | `Autoloader`, `Theme`, `AssetManager`, `DeBloat`, `FontManager` | بوت‌استرپ قالب، ثبت هوک‌ها، Enqueue شرطی فایل‌های مینیفای‌شده (`.min.css`/`.min.js`)، مدیریت متمرکز و قابل‌حمل فونت‌ها، Preload هوشمند و حذف سربار وردپرس |
| `inc/Admin/` | `ThemeOptions`, `OptionsSchema`, `FieldRenderer`, `SectionManager`, `ProductMetaboxes`, `ProjectMetaboxes`, `TaxonomyMetaboxes`, `SubmissionsManager` | پنل تنظیمات (۱۵ تب / ۷۸ پنل / ۵۱۲ فیلد سطح بالا / ۵۵۹ کلید قابل ذخیره در `getFieldMap()` / ۵۹۲ مورد با ۸۰ زیرفیلد ریپیتر)، مدیریت ۲۹ سکشن ماژولار و کنترل سکشن‌های برگه‌ها، متاباکس‌ها و مدیریت فرم‌های ارسالی |
| `inc/Ajax/` | `CartHandler`, `FilterHandler`, `SearchHandler` | همگام‌سازی لحظه‌ای سبد خرید، فیلتر هوشمند ایجکس محصولات/پروژه‌ها و جستجوی زنده ایمن |
| `inc/Forms/` | `FormHandler` | پردازش ایمن فرم‌های تماس، استعلام قیمت و استخدام همراه با ذخیره در دیتابیس و اعلان ایمیل |
| `inc/Integrations/` | `Elementor` | سازگاری کامل با Elementor Free & Pro Theme Builder، ایزوله‌سازی CSS، ثبت فونت `Vazirmatn` و محافظت از صفحات بوم/تمام‌عرض |
| `inc/Navigation/` | `MegaMenuWalker`, `MobileMenuWalker`, `MenuRegistry`, `MenuSeeder`, `NavMenuMetaBox` | مگامنو دسکتاپ، منوی کشویی موبایل و فیلدهای سفارشی آیتم‌های منو |
| `inc/PostTypes/` | `Projects` | ثبت پست‌تایپ سفارشی `projects` |
| `inc/Taxonomies/` | `ProjectTaxonomies` | ثبت تکسونومی‌های `project_type` و `city` و فیلترهای ستون ادمین |
| `inc/SEO/` | `MetaManager`, `SchemaManager` | مدیریت تگ‌های متا، OpenGraph، Twitter Cards، Hreflang و JSON-LD `@graph` با گارد افزونه‌های سئو |
| `inc/WooCommerce/` | `ShopManager` | مدیریت نمایش قیمت، حالت کاتالوگ، موجودی و تنظیمات سفارش ووکامرس |
| `inc/LanguageMap/` | `Module`, `LanguageMap`, `UrlValidator`, `Settings`, `RowRepository`, `AdminPage`, `AjaxController`, `LinkChecker`, `SitemapSuggester`, `CsvTransfer`, `Switcher`, `Hreflang`, `Flags` | نقشه زبان‌ها (#33): اتصال هر صفحه فارسی به معادلش در وردپرس‌های جدای `/en` و `/ar`، صفحه «عرفان صنعت › نقشه زبان‌ها»، بررسی لینک، پیشنهاد از سایت‌مپ، CSV، سوییچر مدل ۲ هدر و hreflang (پلن: `docs/plans/language-map.md`) |

---

## ۳. اسکیمای تنظیمات و مدیریت سکشن‌ها

- **کلید واحد ذخیره در `wp_options`:** `ese_theme_options` (با میگریشن یک‌باره خودکار از `erfansanat_theme_options`).
- **۱۵ تب تعریف‌شده در `OptionsSchema.php`:**
  `general`، `typography`، `header`، `menus_mega`، `sections_order`، `home_content`، `singles`، `woocommerce`، `pages`، `about_page`، `licenses_page`، `faq_page`، `footer`، `seo_scripts`، `more_settings`
- **۲۹ سکشن ثبت‌شده در `SectionManager.php`:**
  - صفحه اصلی (`home`): ۱۵ سکشن در `template-parts/home/section-*.php`
  - برگه درباره ما (`about`): ۵ سکشن در `template-parts/about/section-*.php`
  - برگه مجوزها و افتخارات (`licenses`): ۵ سکشن در `template-parts/licenses/section-*.php`
  - برگه سوالات متداول (`faq`): ۴ سکشن در `template-parts/faq/section-*.php`

---

## ۴. پست‌تایپ‌ها و تکسونومی‌ها

### پست‌تایپ‌ها
- **`projects`:** عمومی، دارای آرشیو، `rewrite => ['slug' => 'projects', 'with_front' => false]`، `show_in_rest => true`، پشتیبانی از `title, editor, thumbnail, comments, custom-fields, revisions`.
- **`product` (WooCommerce):** آرشیو اصلی روی `/shop/` و تک‌محصول روی `/product/{slug}/`.

### تکسونومی‌ها
- **`project_type` (نوع پروژه):** سلسله‌مراتبی، متصل به `projects`، اسلاگ `project_type`.
- **`city` (شهر/محل پروژه):** سلسله‌مراتبی، متصل به `projects`، اسلاگ `city`.
- **`product_cat` (دسته‌بندی محصولات):** **اسلاگ حیاتی سئو `product_cat`** (نه `product-category`)؛ دارای متای `thumbnail_id` / `thumbnail` و ریپیتر `faq` (`name_question`, `answer_question`).
- **`product_tag`** و **`product_brand`** همراه با ۱۸ ویژگی فنی استاندارد (`pa_after-sales-support`، `pa_beam-angle`، `pa_body-material`، `pa_brand`، `pa_bulb-type`، `pa_cable-material`، `pa_certifications`، `pa_color`، `pa_diameter`، `pa_diffuser-color`، `pa_input-voltage`، `pa_intensity`، `pa_ip-rating`، `pa_led-chip-type`، `pa_lifespan`، `pa_size`، `pa_warranty`، `pa_wattage`).

---

## ۵. نقشه دقیق کلیدهای متای دیتابیس (Legacy-Compatible Meta Keys)

> **هشدار مهندسی:** املای دقیق کلیدهای زیر (حتی موارد دارای غلط املایی تاریخی) باید بدون تغییر حفظ شود تا سازگاری ۱۰۰٪ با دیتابیس زنده حفظ گردد.

### الف) متادیتاهای محصول (`product`)
- **شناسه‌های صنعتی/کاتالوگی:** `gs1_id`، `national_code`، `hs_id`، `isic_id`، `cpc_id`، `product_id`
- **عناوین و وضعیت فروش:** `zireonvan`، `english_titl` (بدون `e` پایانی)، `before-sale-c`، `true_sale` (`"true"` خرید آنلاین / `"false"` استعلامی)
- **کاتالوگ و گالری:** `product-catalog-file`، `galerry_produ` (فهرست آیدی با کاما + Fallback از `_product_image_gallery`، `gallery-filed` و `image-2` تا `image-6`)
- **روابط:** `project-ids` (شناسه‌های پروژه‌ها)، `usage_countr` (شناسه‌های ترم `project_type`)
- **ریپیترها:** `product-feature` (`add-new-feature`)، `product-feature2_copy` (`add-new-feature`, `vaule_of_variable`)، `usage_product` (`add-new-usage`)، `faq` (`name_question`, `answer_question`)

### ب) متادیتاهای پروژه (`projects`)
- **گالری پروژه:** `second-image`، `three-image`، `foure-image` (با حرف `e`)، `five-image`، `six-image`
- **جزئیات اجرایی:** `finish-pro-time`، `mortabet_mahsole_2` (آیدی محصولات مرتبط)، و فیلد لینک ویدیوی پروژه

### ج) متادیتاهای عمومی (Hreflang و بازدید)
- **چندزبانه:** `hrefmeta_fa`، `hrefmeta_en`، `hrefmeta_ar`، `same_key_hrefl`
- **نقشه زبان‌ها (#33):** `hrefmeta_en` / `hrefmeta_ar` روی همه پست‌تایپ‌های عمومی و term meta دسته/برند/نوع پروژه/شهر؛ وضعیت بررسی `_es_lang_status` + کد مسطح `_es_lang_code_en` / `_es_lang_code_ar`؛ تاریخچه `_es_lang_history` (۱۰ مورد)؛ پیشنهاد ردشده `_es_lang_dismissed`؛ گزینه‌ها: `es_lang_map_static` (صفحه اصلی، فروشگاه، بلاگ، آرشیو پروژه‌ها)، `es_lang_map_last_check`، `es_lang_map_ver`، `es_lang_map_cron_cursor`
- **شمارنده بازدید:** `number2-viewc` (با Fallback خواندن از `number-viewc`)

---

## ۶. موقعیت‌های منو و قالب‌های برگه

### موقعیت‌های منو (`register_nav_menus` در `Theme.php`)
- `main-mega-menu`: مگامنوی اصلی دسکتاپ
- `mobile-menu`: فهرست موبایل چندسطحی
- `topbar-menu`: منوی لینک‌های سریع نوار بالایی
- `footer-products-menu`: منوی تولیدات شرکت (فوتر)
- `landing-menu`: منوی اسکرول لندینگ‌ها
- `tolidat-sherkat` و `landing`: کلیدهای سنتی جهت سازگاری با داده‌های پیشین

### قالب‌های برگه اختصاصی (`page-templates/`)
- `contact.php` (و alias قدیمی `page-contact.php`)
- `page-about.php` (به‌علاوه `page-about.php` در ریشه برای اسلاگ `/about/`)
- `page-licenses.php` (به‌علاوه `page-licenses-and-honors.php` در ریشه برای اسلاگ `/licenses-and-honors/`)
- `page-faq.php` (به‌علاوه `page-faq.php` در ریشه برای اسلاگ `/faq/`)، `page-services.php`، `page-warranty.php`، `page-recruitment.php`، `page-landing-arya.php`

---

## ۷. امنیت، تشخیص IP پشت Proxy/Cloudflare و کارایی

- **تشخیص امن IP کلاینت (`es_get_client_ip()`):** نرخ‌محدودیت فرم‌ها (`FormHandler`)، جستجو (`SearchHandler`) و فیلتر ایجکس (`FilterHandler`) از `es_get_client_ip()` استفاده می‌کنند. در حالت پیش‌فرض، هدرهای پروکسی (`CF-Connecting-IP`، `X-Real-IP`، `X-Forwarded-For`) فقط زمانی پذیرفته می‌شوند که `REMOTE_ADDR` در شبکه خصوصی/پروکسی محلی باشد. برای محیط‌های پشت Cloudflare یا Reverse Proxy با IP عمومی، تعریف `define('ES_TRUST_PROXY_HEADERS', true);` در `wp-config.php` یا استفاده از فیلتر `es_trust_proxy_headers` الزامی است.
- **ابطال کش فیلتر محصولات (`FilterHandler`):** علاوه بر هوک‌های ذخیره/حذف محصول و تغییر تنظیمات، هوک‌های موجودی ووکامرس (`woocommerce_product_set_stock`، `woocommerce_variation_set_stock`، `woocommerce_product_set_stock_status`، `woocommerce_variation_set_stock_status`) نیز ترنزینت `es_prod_flt_idx_v1` را ابطال می‌کنند.
