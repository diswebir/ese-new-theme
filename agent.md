# AGENT.md — راهنمای جامع مهندسی، معماری و مسیر کار قالب عرفان صنعت (`ese-new-theme`)

این سند مرجع رسمی هدایت توسعه‌دهندگان و ایجنت‌های هوشمند در مخزن قالب اختصاصی وردپرس **عرفان صنعت اصفهان (Erfan Sanat)** است. تمام تغییرات کد، تنظیمات ادمین، تمپلیت‌ها، تست‌ها، مستندات و بسته‌بندی نهایی باید دقیقاً طبق این مسیر و قراردادها انجام شوند.

---

## ۱. مشخصات پروژه (Project Identity)

| ویژگی | مقدار |
| :--- | :--- |
| **نام قالب (Theme Name)** | `Erfan Sanat` |
| **اسلاگ / پوشه قالب** | `ese-new-theme` |
| **نسخه فعلی (Version)** | `2.6.4` (`ERFAN_SANAT_VERSION`) |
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
│   ├── faq/                   # ۴ سکشن برگه سوالات متداول
│   ├── product/               # قطعات صفحه تک‌محصول (gallery, summary, specs-table, faq, reviews)
│   ├── cards/                 # کارت‌های مشترک (card-product, card-project, card-post)
│   ├── header/ & footer/      # هدر، مگامنو، مودال سبد خرید، مودال احراز هویت و فوتر
│   └── common/                # قطعات عمومی (breadcrumb)
├── woocommerce/               # بازنویسی استاندارد تمپلیت‌های ووکامرس (archive, single, cart, checkout, myaccount)
├── inc/                       # هسته شیءگرا (PSR-4: ErfanSanat\Theme\)
│   ├── Helpers.php            # توابع سراسری: es_opt(), es_option(), es_is_on(), es_rows(), es_clean_phone(), es_fa_num()
│   ├── Core/                  # Autoloader, Theme, AssetManager, DeBloat, FontManager
│   ├── Admin/                 # ThemeOptions, OptionsSchema (15 tabs / 78 panels / 512 fields / 559 fieldMap / 592 w/ subfields), FieldRenderer, SectionManager (29 sections), Metaboxes, SubmissionsManager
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
├── tests/                     # ۸۲ سوئیت تست خودکار PHP + اجراکننده (tests/run-all.php) + E2E (tests/e2e/run_e2e.py)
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

### ۳.۳. پاکیزگی مخزن و قرارداد ابزار (Clean Repository & Tooling)
- **هرگز** فایل‌های موقت، اسکرین‌شات تست، خروجی HTML خام، میرور استاتیک یا اسکریپت‌های یک‌بارمصرف را در ریشه یا داخل پوشه قالب قرار ندهید.
- در صورت نیاز به فضای کاری موقت، فقط از پوشه `.ai-workspace/` (که در `.gitignore` و `.distignore` است) استفاده کنید و پیش از تحویل آن را پاکسازی نمایید.
- **مسیر واحد مستندات و پلن‌ها:** تمام مستندات جدید باید در `docs/` و پلن‌های اجرایی (در صورت نیاز) فقط در `docs/plans/YYYY-MM-DD-<topic>.md` ذخیره شوند (از ساخت زیرپوشه `docs/superpowers/` خودداری کنید).
- **محیط ویندوز / PowerShell:** در جستجوی کد از `Select-String` یا `git grep` استفاده کنید (به‌جای `rg` در صورت نصب نبودن) تا خطای اضافی تولید نشود.

---

## ۴. مسیر استاندارد و سطح‌بندی‌شده اجرای کارها (Tiered Engineering Workflow)

متناسب با نوع درخواست، فقط سطح متناظر را اجرا کنید (از تحمیل گام‌های سنگین به تسک‌های سبک یا موقت خودداری کنید):

### سطح ۰: حالت سریع (`fastedite` / `fastedit` / `/fast-edit`)
هرگاه کاربر در پیام خود `fastedite`، `fastedit`، `/fast-edit` یا «مسیر سریع» را نوشت:
1. **بدون** `brainstorming`، **بدون** فایل `spec` یا `plan`، **بدون** خواندن `docs/MASTER_PLAN.md` و **بدون** ویرایش `CHANGELOG.md` یا `docs/`.
2. فقط فایل‌های مستقیمِ مرتبط با درخواست را بخوانید، تغییر یا برگه تمپ را با رعایت قوانین امنیتی بخش ۳ (`ABSPATH` و Escaping) پیاده‌سازی کنید.
3. **راستی‌آزمایی مینیمال:** فقط `php -l <file>` و `node --check <file>` را روی **همان فایل‌های تغییریافته/ایجادشده** اجرا کنید (نه کل مخزن و نه `tests/run-all.php`).

### سطح ۱: برگه تمپ / پیش‌نمایش / تغییر محدود UI
برای ساخت برگه تمپ در `page-templates/` یا بهبود ظاهری یک سکشن:
1. فقط فایل‌های تمپلیت/CSS/JS مرتبط را بخوانید (نیازی به خواندن `MASTER_PLAN.md` یا کل سوئیت تست نیست).
2. پیاده‌سازی ماژولار را انجام دهید و فقط سینتکس فایل‌های تغییریافته را با `php -l` و `node --check` بررسی کنید.
3. نیازی به آپدیت `CHANGELOG.md` و `docs/ARCHITECTURE.md` یا نوشتن تست جدید نیست مگر این‌که کار از حالت موقت به نسخه نهایی ارتقا یابد.

### سطح ۲: رفع باگ یا تغییر محدود منطقی
1. بررسی محدوده باگ و ویرایش هدفمند.
2. چک سینتکس فایل‌های تغییریافته + اجرای **فقط تست مرتبط** (`php tests/<RelatedTest>.php`).
3. آپدیت `CHANGELOG.md` فقط در صورت رفع باگ معنادار محصولی.

### سطح ۳: تغییر معماری / هسته (`inc/`) / ادمین (`OptionsSchema`, `ThemeOptions`) / انتشار
این ۵ گام کامل فقط برای تسک‌های بزرگ، تغییر دیتابیس/ادمین یا آماده‌سازی انتشار است:

#### گام ۱: بررسی و کشف (Discovery — Read-Only)
1. فایل‌های مرتبط را در `inc/`، `template-parts/`، `woocommerce/` و `assets/` مطالعه کنید.
2. مستندات `docs/ARCHITECTURE.md` و `docs/MASTER_PLAN.md` را برای اطمینان از عدم تعارض با کلیدهای موجود بررسی کنید.
3. اگر تسک جدید یا پیچیده است، یک پلن مختصر در `docs/plans/YYYY-MM-DD-<slug>.md` ثبت کنید.

#### گام ۲: پیاده‌سازی ماژولار (Implementation)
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

#### گام ۳: تست و راستی‌آزمایی (Verification & QA)
پیش از اتمام تسک‌های سطح ۳، دستورات زیر را اجرا کنید:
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
4. **برای هر باگ یا قابلیت جدید هسته:** یک فایل تست در `tests/<FeatureName>Test.php` اضافه کنید و از پاس شدن تمام تست‌ها مطمئن شوید.

#### گام ۴: به‌روزرسانی مستندات (Documentation Sync)
در تسک‌های سطح ۳، تغییرات را در این فایل‌ها منعکس کنید:
- `CHANGELOG.md` و `readme.txt` (ثبت تغییرات نسخه)
- `docs/MASTER_PLAN.md` یا پلن مرتبط در `docs/plans/` (تیک زدن تسک‌های تکمیل‌شده)
- `docs/ARCHITECTURE.md` (در صورت افزودن CPT، متا، تب تنظیمات یا تمپلیت جدید)
- در صورت تغییر نسخه، همگام‌سازی همزمان در: `style.css`، `inc/Core/Theme.php` (`ERFAN_SANAT_VERSION`)، `readme.txt`، `languages/erfansanat.pot` و `package.json` (قابل راستی‌آزمایی با `python scripts/build-release-zip.py --version <VER> --verify-sync --check-only`).

#### گام ۵: بسته‌بندی انتشار (Release Packaging)
برای ساخت فایل ZIP آماده نصب روی وردپرس پروداکشن، فایل‌های توسعه‌ای فهرست‌شده در `.distignore` (`docs/`, `tests/`, `agent.md`, `README.md`, `CHANGELOG.md`, `.git/`, `.gitignore`, `.distignore`) حذف می‌شوند و فقط فایل‌های اجرایی قالب درون پوشه ریشه `ese-new-theme/` فشرده می‌گردند. برای تحویل کامل مخزن توسعه (شامل مستندات، پلن‌ها و تست‌ها)، کل ساختار پاکسازی‌شده مخزن بدون فایل‌های موقت فشرده می‌شود.

---

## ۵. چک‌لیست سریع پیش از تحویل (Pre-Delivery Gate)

- [ ] تمام فایل‌های PHP تغییریافته دارای `defined('ABSPATH') || exit;` و بدون خطای سینتکس (`php -l`) هستند.
- [ ] تمام فایل‌های JS تغییریافته بدون خطای سینتکس (`node --check`) و بدون `console.log` دیباگ هستند.
- [ ] *(فقط سطح ۳ / تحویل نهایی — در `fastedite` و کارهای تمپ سطح ۰–۱ الزامی نیست):* هیچ فایل موقت غیرهدف در پروژه باقی نمانده است.
- [ ] *(فقط سطح ۳ / تحویل نهایی):* تمام تست‌های `tests/run-all.php` با موفقیت اجرا می‌شوند.
- [ ] *(فقط هنگام تغییر نسخه و تحویل نهایی):* نسخه‌ها در `style.css`، `inc/Core/Theme.php` و `readme.txt` یکسان و فایل‌های `README.md`، `CHANGELOG.md`، `docs/MASTER_PLAN.md` و `docs/plans/*.md` به‌روز هستند.
- [ ] *(الزامی پیش از هر `git commit` و `git push` به گیت‌هاب):* تمام ویرایش‌های جدید بررسی، فایل `CHANGELOG.md` به‌روزرسانی و نسخه قالب در تمامی فایل‌های همگام (`style.css`، `inc/Core/Theme.php`، `readme.txt`، `package.json`، `languages/erfansanat.pot`) متناسب با تغییرات افزایش داده شود تا CI بسته انتشار جدید را بسازد.

---

## ۶. حافظه الگوهای طراحی UI (Project Design Memory)

الگوهای بصری تأییدشده قالب در [`docs/DESIGN_PATTERNS.md`](docs/DESIGN_PATTERNS.md) نگهداری می‌شوند. هنگام طراحی کارت‌های تصویر، اسلایدرها یا زبانه‌های پیوسته در بخش‌های جدید، از این سبک مرجع پیروی کنید:

- **قاب موزه‌ای کارت اسلایدر («Clean Museum Frame Card» — مرجع: `woocommerce/archive-product.php` و `.es-shop-hero__frame.ese-cat-hero-card`):** کادر سفید `#ffffff` با حاشیه `#e2e8f0`، `border-radius: 1.25rem`، پدینگ `0.625rem`، ویوپورت `16/10` (`border-radius: 0.875rem`) همراه با حاشیه داخلی `::after` (`1px solid #cbd5e1`)، دکمه‌های ناوبری شیشه‌ای و نوار کپشن پایین با دکمه کاتالوگ سبز ملایم (`#ecfdf5` / `#a7f3d0` / `#065f46`).
- **ناچ خم‌دار با فیلت Sشکل («Curved Dots Notch / S-Curve Fillet» — `.es-shop-hero__dots-fillet`):** زبانه‌ی کپسولیِ چسبیده به لبه‌ی پایین ویوپورت که گوشه‌های چپ و راست آن با دو SVG (`viewBox="0 0 36 26"`, `preserveAspectRatio="none"`, منحنی بزیه مکعبی `C` و `vector-effect="non-scaling-stroke"`)، همپوشانی `1px` (`-27px` موبایل / `-35px` دسکتاپ برای حذف درز ساب‌پیکسل) و `filter: drop-shadow(...)` به حاشیه `#cbd5e1` متصل می‌شود (کد کامل در `docs/DESIGN_PATTERNS.md`).
- **کارت‌های محصول `style-1` و `style-2` (`template-parts/cards/card-product.php:473-550` — تصمیم ثبت‌شده `WOO-18`):** طراحی این دو کارت **عمداً مینیمال** است؛ نبود بج ناموجود، بج درصد تخفیف و متن جایگزین قیمت مخفی در `style-1` و `style-2` عمدی بوده و نباید در ممیزی‌های آینده به‌عنوان باگ گزارش یا بازطراحی شود (جزئیات در `docs/DESIGN_PATTERNS.md`).