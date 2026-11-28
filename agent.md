# AGENT.md — راهنمای جامع مهندسی، معماری و مسیر کار قالب عرفان صنعت (`ese-new-theme`)

این سند مرجع رسمی هدایت توسعه‌دهندگان و ایجنت‌های هوشمند در مخزن قالب اختصاصی وردپرس **عرفان صنعت اصفهان (Erfan Sanat)** است. تمام تغییرات کد، تنظیمات ادمین، تمپلیت‌ها، تست‌ها، مستندات و بسته‌بندی نهایی باید دقیقاً طبق این مسیر و قراردادها انجام شوند.

---

## ۱. مشخصات پروژه (Project Identity)

| ویژگی | مقدار |
| :--- | :--- |
| **نام قالب (Theme Name)** | `Erfan Sanat` |
| **اسلاگ / پوشه قالب** | `ese-new-theme` |
| **نسخه فعلی (Version)** | `2.6.0` (`ERFAN_SANAT_VERSION`) |
| **نوع قالب** | Classic Custom Theme (Zero-Bloat / Non-Block / بدون صفحه‌ساز) |
| **نیم‌اسپیس PSR-4** | `ErfanSanat\Theme\` (مپ‌شده به پوشه `inc/`) |
| **Text Domain** | `erfansanat` (فایل ترجمه: `languages/erfansanat.pot`) |
| **کلید اصلی تنظیمات (Option Key)** | `ese_theme_options` (با میگریشن امن از کلید قدیمی `erfansanat_theme_options`) |
| **حداقل نیازمندی‌ها** | WordPress 6.5+ (Tested up to 7.1), PHP 8.2+, WooCommerce 8+ |
| **جهت و تایپوگرافی** | راست‌به‌چپ (`RTL`) با فونت محلی `Vazirmatn` (WOFF2) |

---

## ۲. نقشه ساختار مخزن (Repository Map)

```text
ese-new-theme/
├── functions.php              # نقطه ورود: بارگذاری Helpers، Autoloader و Theme::init()
├── style.css                  # هدر استاندارد قالب وردپرس (استایل اصلی در assets/css/styles.css)
├── header.php / footer.php    # شِل اصلی صفحه (ارجاع به template-parts/header و footer)
├── front-page.php             # صفحه اصلی ماژولار (رندر از طریق SectionManager::renderAllActive)
├── archive-projects.php       # آرشیو پروژه‌ها با فیلتر ایجکس
├── single-projects.php        # صفحه تک‌پروژه (گالری، لایت‌باکس، ویدیو، محصولات مرتبط)
├── taxonomy-*.php             # آرشیو تکسونومی‌ها (product_cat, project_type, city)
├── home.php / single.php / category.php / archive.php / search.php / 404.php / page.php
├── page-templates/            # قالب‌های برگه اختصاصی (contact, about, licenses, faq, services, warranty, recruitment, landing-arya)
├── template-parts/            # قطعات ماژولار UI
│   ├── home/                  # ۱۵ سکشن صفحه اصلی
│   ├── about/                 # ۵ سکشن برگه درباره ما
│   ├── licenses/              # ۵ سکشن برگه مجوزها و افتخارات
│   ├── product/               # قطعات صفحه تک‌محصول (gallery, summary, specs-table, faq, reviews)
│   ├── cards/                 # کارت‌های مشترک (card-product, card-project, card-post)
│   ├── header/ & footer/      # هدر، مگامنو، مودال سبد خرید، مودال احراز هویت و فوتر
│   └── common/                # قطعات عمومی (breadcrumb)
├── woocommerce/               # بازنویسی استاندارد تمپلیت‌های ووکامرس (archive, single, cart, checkout, myaccount)
├── inc/                       # هسته شیءگرا (PSR-4: ErfanSanat\Theme\)
│   ├── Helpers.php            # توابع سراسری: es_opt(), es_option(), es_is_on(), es_rows(), es_clean_phone(), es_fa_num()
│   ├── Core/                  # Autoloader, Theme, AssetManager, DeBloat, FontManager
│   ├── Admin/                 # ThemeOptions, OptionsSchema (14 tabs / 500 fields), FieldRenderer, SectionManager, Metaboxes, SubmissionsManager
│   ├── Ajax/                  # CartHandler, FilterHandler, SearchHandler
│   ├── Forms/                 # FormHandler (فرم‌های تماس، استعلام و استخدام)
│   ├── Integrations/          # Elementor (سازگاری کامل با Elementor Free & Pro Theme Builder)
│   ├── Navigation/            # MegaMenuWalker, MobileMenuWalker, MenuRegistry, MenuSeeder, NavMenuMetaBox
│   ├── PostTypes/             # Projects (CPT: projects)
│   ├── Taxonomies/            # ProjectTaxonomies (project_type, city)
│   ├── SEO/                   # MetaManager, SchemaManager (JSON-LD @graph)
│   └── WooCommerce/           # ShopManager
├── assets/                    # CSS, JS, Fonts (Vazirmatn WOFF2), Images
├── languages/                 # فایل POT ترجمه (erfansanat.pot)
├── tests/                     # ۵۵ سوئیت تست خودکار PHP + اجراکننده (tests/run-all.php) + E2E (tests/e2e/run_e2e.py)
├── docs/                      # مستندات معماری، نقشه راه، گزارش ممیزی و پلن‌ها (docs/plans/)
├── agent.md                   # همین فایل دستورالعمل مهندسی
├── README.md / CHANGELOG.md / readme.txt
└── .gitignore / .distignore
```

---

## ۳. قوانین غیرقابل‌نقض مهندسی (Non-Negotiable Rules)

### ۳.۱. حفظ ۱۰۰٪ سازگاری داده‌های دیتابیس زنده (Zero Data Loss)
- این قالب جایگزین `Elementor`، `JetEngine`، `JetSearch`، `JetSmartFilters` و `JetTabs` شده است.
- **هرگز نام کلیدهای متای تاریخی دیتابیس را تغییر ندهید** (حتی کلیدهای دارای املای تاریخی مانند `english_titl`، `galerry_produ`، `foure-image`، `vaule_of_variable`، `usage_countr`، `mortabet_mahsole_2`، `number2-viewc`). فهرست کامل در `docs/ARCHITECTURE.md` ثبت شده است.
- **اسلاگ دسته‌بندی محصول** باید دقیقاً `product_cat` باقی بماند (برای حفظ سئوی URLهای زنده).
- **کلید آپشن قالب** منحصراً `ese_theme_options` است؛ هرگونه دسترسی در تمپلیت‌ها فقط از طریق `es_opt()`، `es_is_on()` یا `es_rows()` انجام شود.

### ۳.۲. امنیت دفاعی و استانداردهای وردپرس
- هر فایل PHP باید در ابتدای خود `defined('ABSPATH') || exit;` داشته باشد.
- هر عملیات تغییردهنده وضعیت در ادمین باید همزمان **`current_user_can('manage_options')`** و **`wp_verify_nonce()`** داشته باشد (Nonce جایگزین Capability نیست).
- پیش از پاک‌سازی هر ورودی از `$_POST`/`$_GET`، حتماً **`wp_unslash()`** فراخوانی شود.
- تمام خروجی‌ها باید متناسب با Context اسکیپ شوند: `esc_html()`، `esc_attr()`، `esc_url()`، `wp_kses_post()`.
- برای لینک‌های تلفن همیشه از `es_clean_phone()` استفاده شود تا ارقام فارسی به لاتین استاندارد تبدیل شوند و هرگز `tel:` خالی یا `tel:tel:` تولید نشود.
- در صفحات ووکامرس، هوک‌های استاندارد (`do_action`) هرگز حذف نشوند تا سازگاری با افزونه‌های همکار (`SEOPress`، `LiteSpeed Cache`، `WP-Parsidate`، `voorodak`، `Variation Swatches`) حفظ شود.

### ۳.۳. پاکیزگی مخزن (Clean Repository Policy)
- **هرگز** فایل‌های موقت، اسکرین‌شات تست، خروجی HTML خام، میرور استاتیک یا اسکریپت‌های یک‌بارمصرف را در ریشه یا داخل پوشه قالب قرار ندهید.
- در صورت نیاز به فضای کاری موقت، فقط از پوشه `.ai-workspace/` (که در `.gitignore` و `.distignore` است) استفاده کنید و پیش از تحویل آن را پاکسازی نمایید.
- تمام مستندات جدید باید در `docs/` و پلن‌های اجرایی در `docs/plans/` با نام‌گذاری `YYYY-MM-DD-<topic>.md` ذخیره شوند.

---

## ۴. مسیر استاندارد اجرای کارها (Standard Engineering Workflow)

برای هر تسک (رفع باگ، افزودن قابلیت جدید یا بهینه‌سازی)، این ۵ گام را به ترتیب اجرا کنید:

### گام ۱: بررسی و کشف (Discovery — Read-Only)
1. فایل‌های مرتبط را در `inc/`، `template-parts/`، `woocommerce/` و `assets/` مطالعه کنید.
2. مستندات `docs/ARCHITECTURE.md` و `docs/MASTER_PLAN.md` را برای اطمینان از عدم تعارض با کلیدهای موجود بررسی کنید.
3. اگر تسک جدید یا پیچیده است، یک پلن مختصر در `docs/plans/YYYY-MM-DD-<slug>.md` ثبت کنید.

### گام ۲: پیاده‌سازی ماژولار (Implementation)
- **افزودن تنظیم جدید در پنل ادمین:**
  1. تعریف فیلد در تب متناظر داخل `inc/Admin/OptionsSchema.php` با `default` معتبر فارسی.
  2. بررسی قوانین پاک‌سازی در `inc/Admin/ThemeOptions.php` (`sanitizeOptionsRecursively`) — به‌خصوص دقت به پسوندهای `_text`/`_title`/`_url`/`_width`.
  3. مصرف مقدار در تمپلیت از طریق `es_opt('key', 'پیش‌فرض')` یا `es_rows('key')` با Escaping کامل.
- **افزودن سکشن جدید در صفحات ماژولار:**
  1. ایجاد فایل در `template-parts/{page}/section-{slug}.php`.
  2. ثبت سکشن در `inc/Admin/SectionManager.php`.
  3. افزودن فیلدهای کنترلی در `inc/Admin/OptionsSchema.php`.
- **تغییر JS / CSS:**
  - عدم تزریق `<script>` یا `<style>` اینلاین غیرضروری داخل تمپلیت‌ها؛ قرار دادن منطق در `assets/js/` و استایل‌ها در `assets/css/` با بارگذاری شرطی در `inc/Core/AssetManager.php`.

### گام ۳: تست و راستی‌آزمایی (Verification & QA)
پیش از اتمام هر تسک، دستورات زیر را اجرا کنید:
1. **بررسی سینتکس PHP:**
   ```bash
   find . -name "*.php" -not -path "./vendor/*" -exec php -l {} \;
   ```
2. **بررسی سینتکس JavaScript:**
   ```bash
   for f in assets/js/*.js; do node --check "$f"; done
   ```
3. **اجرای کامل سوئیت تست‌های خودکار:**
   ```bash
   php tests/run-all.php
   ```
4. **برای هر باگ یا قابلیت جدید:** یک فایل تست در `tests/<FeatureName>Test.php` اضافه کنید و از پاس شدن ۱۰۰٪ تمام تست‌ها (بدون رگرسیون) مطمئن شوید.

### گام ۴: به‌روزرسانی مستندات (Documentation Sync)
هر تغییر معنادار باید در همان نوبت کاری در این فایل‌ها منعکس شود:
- `CHANGELOG.md` و `readme.txt` (ثبت تغییرات نسخه)
- `docs/MASTER_PLAN.md` یا پلن مرتبط در `docs/plans/` (تیک زدن تسک‌های تکمیل‌شده)
- `docs/ARCHITECTURE.md` (در صورت افزودن CPT، متا، تب تنظیمات یا تمپلیت جدید)
- در صورت تغییر نسخه، همگام‌سازی همزمان در: `style.css`، `inc/Core/Theme.php` (`ERFAN_SANAT_VERSION`)، `readme.txt` و `languages/erfansanat.pot`.

### گام ۵: بسته‌بندی انتشار (Release Packaging)
برای ساخت فایل ZIP آماده نصب روی وردپرس پروداکشن، فایل‌های توسعه‌ای فهرست‌شده در `.distignore` (`docs/`, `tests/`, `agent.md`, `README.md`, `CHANGELOG.md`, `.git/`, `.gitignore`, `.distignore`) حذف می‌شوند و فقط فایل‌های اجرایی قالب درون پوشه ریشه `ese-new-theme/` فشرده می‌گردند. برای تحویل کامل مخزن توسعه (شامل مستندات، پلن‌ها و تست‌ها)، کل ساختار پاکسازی‌شده مخزن بدون فایل‌های موقت فشرده می‌شود.

---

## ۵. چک‌لیست سریع پیش از تحویل (Pre-Delivery Gate)

- [ ] هیچ فایل موقت، اسکرین‌شات دیباگ، `scratch/`، `temp/`، `static-mirror/` یا `ref-temp/` در پروژه وجود ندارد.
- [ ] تمام فایل‌های PHP دارای `defined('ABSPATH') || exit;` و بدون خطای سینتکس هستند.
- [ ] تمام فایل‌های JS بدون خطای سینتکس (`node --check`) و بدون `console.log` دیباگ هستند.
- [ ] تمام تست‌های `tests/run-all.php` با موفقیت اجرا می‌شوند.
- [ ] نسخه‌ها در `style.css`، `inc/Core/Theme.php` و `readme.txt` یکسان هستند.
- [ ] فایل‌های `README.md`، `CHANGELOG.md`، `docs/MASTER_PLAN.md` و `docs/plans/*.md` کاملاً به‌روز هستند.