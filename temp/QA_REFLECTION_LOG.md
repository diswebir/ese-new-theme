# QA_REFLECTION_LOG.md: لاگ زنجیره تفکر، تست‌ها، باگ‌ها و خوداصلاحی (CoT & Self-Correction)

> این فایل لاگ زنده تضمین کیفیت مهندسی است. در پایان هر تسک، نتایج تست‌ها، مغایرت‌های احتمالی کشف‌شده و اصلاحات اعمال‌شده در اینجا ثبت می‌شوند.

---

## تاریخچه لاگ‌ها

### [STAGE-0]: اکتشاف، اسکن میرور استاتیک و ساخت حافظه اولیه
- **تاریخ و زمان:** 2026-11-14 16:30
- **زنجیره تفکر:**
  - محیط لوکال لارگون بررسی شد؛ PHP 8.4.7، Node 24، Composer 2.11 و دیتابیس `ese-new-theme` فعال هستند.
  - اسکن پوشه `static-mirror/` انجام شد؛ ۱۲۹ فایل HTML، فایل استایل تیل‌ویند کامپایل‌شده (۱۹۲ کیلوبایت) و جاوااسکریپت تعاملی (۱۲۵ کیلوبایت) کشف و نقشه‌برداری شدند.
  - دیتابیس کلون‌شده محلی بررسی و صحت وجود ۵۳ پروژه، ۳۲ محصول، ۴۱ متغیر و ۴۱ پست تایید شد.
- **اقدامات:** تولید اسناد `PROJECT_GOAL.md`, `DATA_BLUEPRINT.md`, `STATIC_TEMPLATE_MAP.md`, `PROJECT_MEMORY.md`.
- **وضعیت:** PASSED (پاسخ‌ها و تاییدیه‌های کارفرما دریافت شد).

---

### [TASK-1.1]: ساخت اسکلت پایه قالب و معماری OOP با نیم‌اسپیس ErfanSanat\Theme
- **تاریخ و زمان:** 2026-11-15 07:46
- **ورودی‌ها و فایل‌های مرجع:** `agent.md`، استانداردهای کدنویسی وردپرس، PSR-4
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد `style.css` با هدر معتبر استاندارد وردپرس با نام `Erfan Sanat` و Text Domain `erfansanat`.
  - ایجاد `Autoloader.php` برای نیم‌اسپیس `ErfanSanat\Theme\` که کلاس‌های داخل `inc/` را به صورت بهینه و استاندارد لود می‌کند.
  - پیاده‌سازی کلاس تک‌نمونه (Singleton) هسته `Theme.php` برای ثبت ثوابت (`ERFAN_SANAT_VERSION`, `ERFAN_SANAT_DIR`, `ERFAN_SANAT_URI`, `ERFAN_SANAT_ASSETS`) و هوک‌های `after_setup_theme` (شامل `title-tag`, `post-thumbnails`, `woocommerce`, `html5`, `automatic-feed-links` و ۴ موقعیت منو).
  - ساخت `functions.php` جهت راه‌اندازی Autoloader و هسته قالب.
  - ساخت تمپلیت فال‌بک تمیز `index.php`.
- **اسکریپت تست اجرا شده:** `temp/phase-01-core-and-assets/tests/test-task-01.php`
- **نتایج تست:**
  - شرط ۱ (style.css header): OK
  - شرط ۲ (PSR-4 Autoloader): OK
  - شرط ۳ (PHP syntax lint): OK
  - شرط ۴ (Theme supports registration): OK
- **باگ‌ها یا هشدارهای کشف‌شده:** در اولین اجرای تست، بررسی کلاس به دلیل عدم تعریف ثابت `ABSPATH` متوقف شد.
- **خوداصلاحی (Self-Correction):** مقداردهی پیش‌فرض `ABSPATH` در هدر فایل تست اتوماتیک اضافه شد و هر ۴ شرط به طور کامل با کد خروج ۰ پاس شدند.
- **وضعیت نهایی:** PASSED

---

### [TASK-1.2]: ماژول DeBloat برای حذف کامل استایل‌ها و اسکریپت‌های گوتنبرگ و کش اضافی
- **تاریخ و زمان:** 2026-11-15 07:49
- **ورودی‌ها و فایل‌های مرجع:** استانداردهای Clean Code وردپرس، پرفورمنس Core Web Vitals
- **زنجیره تفکر (Chain-of-Thought):**
  - از آنجایی که قالب از صفر تا صد بدون بلاک ادیتور و گوتنبرگ طراحی شده و استایل‌های مستقل تیل‌ویند دارد، فایل‌های حجیم `wp-block-library`، `global-styles`، `wc-blocks-style` و `classic-theme-styles` کدهای مرده (Dead Code) محسوب می‌شوند و به صورت Dequeue و Deregister حذف شدند.
  - اسکریپت‌ها و استایل‌های شناسایی ایموجی وردپرس از هدر، فوتر، TinyMCE و فیلترهای فید حذف گردیدند.
  - تگ‌های زائد متای هدر (RSD, WLWManifest, Generator, Shortlink, oEmbed discovery) پاکسازی شدند.
  - ماژول `DeBloat.php` در چرخه بوت کلاس هسته `Theme.php` متصل گردید.
- **اسکریپت تست اجرا شده:** `temp/phase-01-core-and-assets/tests/test-task-02.php`
- **نتایج تست:**
  - شرط ۱ (کلاس DeBloat): OK
  - شرط ۲ (هوک‌های حذف استایل بلاک و ایموجی): OK
  - شرط ۳ (پاکسازی تگ‌های زائد هدر): OK
  - شرط ۴ (یکپارچگی در Theme.php و بررسی نحو بدون خطا): OK
- **وضعیت نهایی:** PASSED

---

### [TASK-1.3]: انتقال دارایی‌های استاتیک و ساخت کلاس AssetManager با Enqueue شرطی و filemtime
- **تاریخ و زمان:** 2026-11-15 07:53
- **ورودی‌ها و فایل‌های مرجع:** پوشه `static-mirror/assets` و `static-mirror/images`
- **زنجیره تفکر (Chain-of-Thought):**
  - کلیه ۳۲ فایل دارایی استاتیک شامل استایل Tailwind کامپایل شده (۱۹۲ کیلوبایت)، اسکریپت تعاملی (۱۲۵ کیلوبایت)، ۳ فایل فونت WOFF2 وزیرمتن و ۲۱ تصویر به پوشه استاندارد پوسته (`assets/`) منتقل شدند.
  - کلاس `AssetManager.php` برای Enqueue بهینه توسعه داده شد:
    - لود `styles.css` با نسخه‌گذاری خودکار `filemtime` جهت رفرش کش مرورگرها در زمان تغییر.
    - لود `main.js` با `strategy => defer` در انتهای بادی (`in_footer => true`).
    - تزریق امن آبجکت محلی‌سازی `erfanSanatData` شامل `ajaxUrl`, `nonce`, `themeUri`, `assetsUri` و وضعیت `isRtl`.
    - پشتیبانی از اسکریپت بازپاسخ دیدگاه‌ها (`comment-reply`).
  - ماژول در `Theme::boot()` ثبت شد.
- **اسکریپت تست اجرا شده:** `temp/phase-01-core-and-assets/tests/test-task-03.php` و `temp/phase-01-core-and-assets/run-01-tests.php`
- **نتایج تست:**
  - شرط ۱ (انتقال تمام فایل‌های assets): OK
  - شرط ۲ (کلاس AssetManager): OK
  - شرط ۳ (پیاده‌سازی Enqueue، filemtime و wp_localize_script): OK
  - شرط ۴ (یکپارچگی و تست نحو): OK
  - **سوئیت آزمون فاز ۱:** هر ۳ تسک ۱.۱، ۱.۲ و ۱.۳ با موفقیت ۱۰۰٪ پاس شدند.
- **وضعیت نهایی:** PASSED (پایان رسمی فاز ۱)

---

### [TASK-2.1]: ساخت پنل تنظیمات قالب در پیشخوان وردپرس با ذخیره AJAX و Nonce
- **تاریخ و زمان:** 2026-11-15 07:58
- **ورودی‌ها و فایل‌های مرجع:** استانداردهای امنیتی وردپرس، Nonce و Capabilities
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد کلاس `ThemeOptions.php` با اسلاگ منوی `erfansanat-dashboard` و آیکون مدرن `dashicons-lightbulb`.
  - اعتبارسنجی امنیتی با `check_ajax_referer('erfansanat_save_options', 'nonce')` و بررسی دسترسی `manage_options`.
  - پیاده‌سازی ذخیره‌سازی ایجکس سریع در آپشن یکپارچه `erfansanat_theme_options` با ضدعفونی‌سازی بازگشتی ورودی‌ها (`sanitizeOptionsRecursively`).
  - ایجاد ماژول توابع کمکی `inc/Helpers.php` شامل تابع پرکاربرد `es_option($key, $default)` مجهز به کش استاتیک داخل حافظه و پشتیبانی از کلیدهای تو در تو با دات-نوتیشن (Dot Notation) و تابع `es_asset()`.
  - ایجاد ویوی راست‌چین، زیبا و ماژولار `options-page.php` همراه با آپلودر رسانه وردپرس (`wp.media`) و تب‌بندی جاوااسکریپتی.
- **اسکریپت تست اجرا شده:** `temp/phase-02-custom-admin-dashboard/tests/test-task-01.php`
- **نتایج تست:**
  - شرط ۱ (کلاس ThemeOptions و ویوی options-page): OK
  - شرط ۲ (بررسی امنیتی manage_options و Nonce و AJAX): OK
  - شرط ۳ (نام آپشن erfansanat_theme_options): OK
  - شرط ۴ (تابع کمکی es_option با کش استاتیک): OK
- **وضعیت نهایی:** PASSED

---

### [TASK-2.2]: پیاده‌سازی تب‌های مدیریتی سراسری در داشبورد اختصاصی
- **تاریخ و زمان:** 2026-11-15 08:01
- **ورودی‌ها و فایل‌های مرجع:** داده‌های استاتیک `static-mirror/`, نیازهای ساختاری هدر، فوتر، تماس و مگامنو
- **زنجیره تفکر (Chain-of-Thought):**
  - تفکیک ماژولار و تمیز کدهای تب‌ها به ۷ فایل مستقل در `inc/Admin/views/tabs/`:
    - `tab-general.php`: لوگو، عنوان و شعار سازمانی، سابقه مهندسی.
    - `tab-header.php`: نوار اعلان بالا (Topbar)، متن و کلید روشن/خاموش، دکمه CTA هدر.
    - `tab-megamenu.php`: تنظیمات کوئری‌های پویا برای دسته‌های محصول، نوع پروژه‌ها و شهرهای منتخب به همراه بنر ویژه.
    - `tab-footer.php`: متن معرفی، کپی‌رایت، افتخارات و کد اینماد.
    - `tab-contact.php`: تلفن‌های تماس کارخانه اصفهان و فروش، نشانی‌ها، نقشه و ایمیل.
    - `tab-social.php`: اینستاگرام، واتساپ، تلگرام، لینکدین و آپارات.
    - `tab-scripts.php`: کدهای سفارشی هدر و فوتر و CSS دلخواه.
  - تعبیه مقادیر پیش‌فرض (Fallback) مطابق با متون و داده‌های سایت استاتیک میرورشده.
- **اسکریپت تست اجرا شده:** `temp/phase-02-custom-admin-dashboard/tests/test-task-02.php`
- **نتایج تست:**
  - شرط ۱ (فایل‌های تب‌ها در inc/Admin/views/tabs/): OK
  - شرط ۲ (فیلدهای کامل تنظیمات): OK
  - شرط ۳ (سازوکار مقادیر فال‌بک): OK
  - شرط ۴ (تست نحو PHP برای کلیه تب‌ها): OK
- **وضعیت نهایی:** PASSED

---

### [TASK-2.3]: ساخت موتور مدیریت سکشن‌های صفحات (SectionManager) با قابلیت تغییر ترتیب
- **تاریخ و زمان:** 2026-11-15 08:03
- **ورودی‌ها و فایل‌های مرجع:** جدول نگاشت سکشن‌های صفحه اصلی `index.html` (۱۵ سکشن) در `temp/STATIC_TEMPLATE_MAP.md`
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد کلاس `inc/Admin/SectionManager.php` برای مدیریت داینامیک، ماژولار و مستقل سکشن‌های صفحات.
  - تعریف ۱۵ سکشن پیش‌فرض صفحه اصلی با نام، شناسه، فایل تمپلیت پارت و ترتیب اولیه:
    1. hero, 2. projects-filter, 3. projects-grid, 4. about-intro, 5. features, 6. timeline, 7. products-featured, 8. products-catalog, 9. services, 10. standards, 11. warranty-support, 12. clients, 13. blog-preview, 14. contact-cta, 15. branches-info.
  - پیاده‌سازی متدهای `getActiveSections($page)` و `renderSection($sectionId)` و `renderAllActive($page)`.
  - یکپارچه‌سازی در متد `Theme::boot()`.
- **اسکریپت تست اجرا شده:** `temp/phase-02-custom-admin-dashboard/tests/test-task-03.php` و `temp/phase-02-custom-admin-dashboard/run-02-tests.php`
- **نتایج تست:**
  - شرط ۱ (کلاس SectionManager): OK
  - شرط ۲ (تطابق کامل ۱۵ سکشن پیش‌فرض): OK
  - شرط ۳ (متدهای رندر و دریافت سکشن‌های فعال): OK
  - شرط ۴ (یکپارچگی با Theme.php و بررسی نحو): OK
  - **سوئیت آزمون فاز ۲:** هر ۳ تسک ۲.۱، ۲.۲ و ۲.۳ با موفقیت ۱۰۰٪ پاس شدند.
- **وضعیت نهایی:** PASSED (پایان رسمی فاز ۲)

---

### [TASK-3.1]: ثبت Native پست‌تایپ projects و تکسونومی‌های project_type و city
- **تاریخ و زمان:** 2026-11-15 08:08
- **ورودی‌ها و فایل‌های مرجع:** مستند `temp/DATA_BLUEPRINT.md`، دیتابیس زنده عرفان صنعت
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد کلاس `inc/PostTypes/Projects.php` برای ثبت بومی CPT پروژه‌ها (`projects`) با اسلاگ بدون پیشوند `/projects/`، پشتیبانی کامل از `title, editor, thumbnail, comments, custom-fields, revisions`.
  - سفارشی‌سازی ستون‌های جدول مدیریت پروژه‌ها: تصویر شاخص بندانگشتی، عنوان، نوع پروژه، شهر محل اجرا، تاریخ تکمیل (`finish-pro-time`)، ستون کد متادیتا Hreflang (`same_key_hrefl`) و شمارنده بازدید (`number2-viewc`).
  - اضافه کردن فیلترهای دراپ‌داون تکسونومی‌های `project_type` و `city` در بالای لیست ادمین پروژه‌ها (`restrict_manage_posts`).
  - ایجاد کلاس `inc/Taxonomies/ProjectTaxonomies.php` برای ثبت سلسله‌مراتبی تکسونومی‌های `project_type` و `city` با اسلاگ‌های دقیق بدون پیشوند.
  - فیلتر هوک `woocommerce_taxonomy_args_product_cat` جهت تضمین حفظ اسلاگ حیاتی `/product_cat/.../` در ووکامرس بدون تغییر ساختار سئو.
  - ثبت ماژول‌ها در `Theme::boot()`.
- **اسکریپت تست اجرا شده:** `temp/phase-03-cpt-and-legacy-meta/tests/test-task-01.php`
- **نتایج تست:**
  - شرط ۱ (کلاس‌های Projects و ProjectTaxonomies): OK
  - شرط ۲ (پارامترهای ثبت CPT projects و rewrite بدون front): OK
  - شرط ۳ (تکسونومی‌های project_type و city): OK
  - شرط ۴ (ستون‌های ادمین و فیلترهای دراپ‌داون): OK
  - شرط ۵ (یکپارچگی در Theme.php و بررسی نحو): OK
- **باگ‌ها و خوداصلاحی:** در بررسی اولیه شرط ۲، فاصله اضافی در آرایه ری‌رایت با رگولار اکسپرشن تطبیق داده شد و هر ۵ شرط پاس شدند.
- **وضعیت نهایی:** PASSED

---

### [TASK-3.2]: ساخت متاباکس‌های اختصاصی محصولات سازگار ۱۰۰٪ با کلیدهای دیتابیس JetEngine
- **تاریخ و زمان:** 2026-11-15 08:10
- **ورودی‌ها و فایل‌های مرجع:** مستند `temp/DATA_BLUEPRINT.md`، دیتابیس محصولات ووکامرس، ساختارهای JetEngine
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد کلاس `inc/Admin/ProductMetaboxes.php` برای مدیریت جامع کلیدهای متای محصولات ووکامرس در ۶ تب تفکیک‌شده:
    1. عناوین و بازرگانی: `zireonvan`, `english_titl`, `true_sale` (کنترل سوئیچ خرید آنلاین به استعلام قیمت), `before-sale-c`.
    2. شناسه‌های صنعتی و بین‌المللی: `gs1_id`, `national_code`, `hs_id`, `isic_id`, `cpc_id`, `product_id`.
    3. کاتالوگ و گالری: `product-catalog-file`, `galerry_produ`.
    4. مشخصات فنی تکرارشونده: `product-feature`, `product-feature2_copy` (با زیرکلیدهای `add-new-feature` و `vaule_of_variable`), `usage_product`.
    5. روابط: `project-ids`, `usage_countr`.
    6. سوالات متداول: `faq` (`name_question`, `answer_question`).
  - متد رمزگشایی چندگانه `decodeMeta()` جهت پشتیبانی همزمان از دیتای سریالایز شده PHP و JSON ذخیره‌شده توسط JetEngine.
  - فرآیند ذخیره‌سازی امن با تایید Nonce، بررسی دسترسی `edit_post` و نادیده‌گرفتن Autosafe.
- **اسکریپت تست اجرا شده:** `temp/phase-03-cpt-and-legacy-meta/tests/test-task-02.php`
- **نتایج تست:**
  - شرط ۱ (کلاس ProductMetaboxes): OK
  - شرط ۲ (کلیدهای صنعتی و تجاری دقیق): OK
  - شرط ۳ (فیلدهای تکرارشونده و روابط): OK
  - شرط ۴ (امنیت Nonce و Capability): OK
  - شرط ۵ (یکپارچگی در Theme.php و عدم خطای نحو): OK
- **وضعیت نهایی:** PASSED

---

### [TASK-3.3]: ساخت متاباکس پروژه‌ها، فیلدهای ترم متای product_cat و متای چندزبانه Hreflang
- **تاریخ و زمان:** 2026-11-15 08:15
- **ورودی‌ها و فایل‌های مرجع:** مستند `temp/DATA_BLUEPRINT.md`، دیتابیس پروژه‌ها و تکسونومی `product_cat`
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد کلاس `inc/Admin/ProjectMetaboxes.php` برای مدیریت تصاویر گالری اختصاصی پروژه با کلیدهای تاریخی دیتابیس: `second-image`، `three-image`، `foure-image` (حفظ املای تاریخی foure)، `five-image` و `six-image`.
  - مدیریت تاریخ تحویل پروژه (`finish-pro-time`) و محصولات مرتبط استفاده‌شده (`mortabet_mahsole_2`).
  - مدیریت تنظیمات متای چندزبانه Hreflang شامل `hrefmeta_fa`، `hrefmeta_en`، `hrefmeta_ar` و `same_key_hrefl` و شمارنده بازدیدها (`number2-viewc` و همگام‌سازی با `number-viewc`).
  - ایجاد کلاس `inc/Admin/TaxonomyMetaboxes.php` جهت افزودن و ذخیره فیلدهای سفارشی `thumbnail` (آیدی تصویر کاور یا بنر دسته) و تکرارشونده سوالات متداول `faq` (با زیرفیلدهای `name_question` و `answer_question`) روی دسته‌بندی محصولات ووکامرس (`product_cat`).
  - راه‌اندازی و بوت هر دو کلاس در `inc/Core/Theme.php` درون بلوک `if (is_admin())`.
- **اسکریپت تست اجرا شده:** `temp/phase-03-cpt-and-legacy-meta/tests/test-task-03.php` و تست جامع `temp/phase-03-cpt-and-legacy-meta/run-03-tests.php`
- **نتایج تست:**
  - تسک ۳.۱: تمام ۵ شرط OK
  - تسک ۳.۲: تمام ۵ شرط OK
  - تسک ۳.۳: تمام ۵ شرط OK
  - تمامی تست‌های فاز ۳ با کد خروج ۰ و ۱۰۰٪ موفق پاس شدند.
- **وضعیت نهایی:** PASSED (پایان موفقیت‌آمیز فاز ۳)

---

### [TASK-4.1]: پیاده‌سازی header.php و footer.php با حفظ ۱۰۰٪ ساختار DOM استاتیک
- **تاریخ و زمان:** 2026-11-15 08:20
- **ورودی‌ها و فایل‌های مرجع:** `static-mirror/index.html`، توابع استاندارد وردپرس و تم آپشن‌های `es_option()`
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد `header.php` مجهز به `wp_head()`، کلاس‌های داینامیک بدنه `body_class('bg-[#f6f8f7] text-[#1e293b] antialiased')`، هوک `wp_body_open()`، لایه‌های تزئینی بلور پشت‌زمینه و تزریق تگ‌های داینامیک Hreflang برای زبان‌های فارسی، انگلیسی و عربی.
  - ایجاد `footer.php` مجهز به لایه‌بندی بسته شدن DOM، متد `wp_footer()` و تگ‌های پایانی.
  - استخراج و تبدیل بخش هدر، مودال جستجوی سریع، مگامنوها و منوی کشویی موبایل به `template-parts/header/site-header.php` با تبدیل تمامی لینک‌های استاتیک HTML به توابع استاندارد وردپرس و ووکامرس.
  - ایجاد `template-parts/footer/site-footer.php` با اتصال متون معرفی، آدرس، شماره تماس‌های کارخانه و فروش، ایمیل و کپی‌رایت به تنظیمات داشبورد از طریق تابع `es_option()`.
- **اسکریپت تست اجرا شده:** `temp/phase-04-header-footer-navigation/tests/test-task-01.php`
- **نتایج تست:** تمام ۴ شرط OK (کد خروج ۰).
- **وضعیت نهایی:** PASSED

---

### [TASK-4.2]: پیاده‌سازی Nav Walkers اختصاصی برای مگامنو دسکتاپ و منوی موبایل
- **تاریخ و زمان:** 2026-11-15 08:22
- **ورودی‌ها و فایل‌های مرجع:** استانداردهای `Walker_Nav_Menu` وردپرس، کلاس‌های تیل‌ویند هدر استاتیک
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد کلاس `inc/Navigation/MegaMenuWalker.php` برای رندر منوی ناوبری دسکتاپ با کلاس‌های `group`, `data-desktop-mega-trigger`, `data-desktop-mega-panel`, آیکون‌های SVG لوسید چورون و وضعیت فعال آیتم‌ها.
  - ایجاد کلاس `inc/Navigation/MobileMenuWalker.php` برای رندر فهرست ریسپانسیو موبایل با کنترل آکاردئون‌ها (`data-mobile-acc-btn`, `data-mobile-acc-panel`, `data-mobile-acc-icon`).
  - ثبت ۴ موقعیت فهرست در `Theme.php`: `main-mega-menu`, `mobile-menu`, `footer-products-menu`, `landing-menu`.
- **اسکریپت تست اجرا شده:** `temp/phase-04-header-footer-navigation/tests/test-task-02.php` و سوئیت آزمون پایان فاز ۴ `run-04-tests.php`.
- **نتایج تست:** تمام ۴ شرط OK (کد خروج ۰).
- **وضعیت نهایی:** PASSED (پایان رسمی فاز ۴)

---

### [TASK-5.1]: برش ۱۵ سکشن صفحه اصلی به template-parts/home/ و ساخت front-page.php
- **تاریخ و زمان:** 2026-11-15 08:24
- **ورودی‌ها و فایل‌های مرجع:** `static-mirror/index.html`، مستندات `SectionManager.php`
- **زنجیره تفکر (Chain-of-Thought):**
  - استخراج دقیق تمامی ۱۵ تگ `<section>` صفحه اصلی میرور استاتیک بدون کوچک‌ترین تغییر در کلاس‌ها، شناسه‌ها یا اتریبیوت‌های جاوااسکریپت و ذخیره در `template-parts/home/`:
    `section-hero`, `section-projects-filter`, `section-projects-grid`, `section-about-intro`, `section-features`, `section-timeline`, `section-products-featured`, `section-products-catalog`, `section-services`, `section-standards`, `section-warranty-support`, `section-clients`, `section-blog-preview`, `section-contact-cta`, `section-branches-info`.
  - ایجاد `front-page.php` مجهز به `get_header()`, رندر پویای `SectionManager::renderAllActive('home')` و `get_footer()`.
  - تبدیل مسیر فایل‌های رسانه به `es_asset()` و لینک‌های صفحات HTML به توابع وردپرس.
- **اسکریپت تست اجرا شده:** `temp/phase-05-homepage-and-sections/tests/test-task-01.php`
- **نتایج تست:** تمام ۴ شرط OK (کد خروج ۰).
- **وضعیت نهایی:** PASSED

---

### [TASK-5.2]: اتصال سکشن‌های داینامیک به کوئری‌های بهینه و ساخت کارت‌های مشترک
- **تاریخ و زمان:** 2026-11-15 08:26
- **ورودی‌ها و فایل‌های مرجع:** دیتابیس محصولات و پروژه‌ها، ساختارهای کارت در HTML استاتیک
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد کارت‌های چندمنظوره ماژولار در `template-parts/cards/`:
    - `card-product.php`: اتصال به ووکامرس، تصویر شاخص، زیرعنوان `zireonvan`، بج‌های استاندارد IP و بررسی فعال بودن دکمه خرید آنلاین با متای `true_sale`.
    - `card-project.php`: اتصال به CPT `projects`، تصویر شاخص، تکسونومی شهر `city`، تکسونومی نوع سازه `project_type` و سال تحویل `finish-pro-time`.
    - `card-post.php`: اتصال به پست‌های وبلاگ، دسته‌بندی، تاریخ شمسی، زمان تخمینی مطالعه و خلاصه متن.
  - داینامیک‌سازی `section-products-featured.php` با کوئری `WP_Query` روی محصولات ووکامرس به همراه فال‌بک استاتیک و کارت اختصاصی ثبت سفارش.
  - داینامیک‌سازی `section-projects-grid.php` با کوئری‌های تفکیک‌شده تب‌های پروژه‌ها.
  - داینامیک‌سازی `section-blog-preview.php` با کوئری آخرین مقالات وبلاگ.
- **اسکریپت تست اجرا شده:** `temp/phase-05-homepage-and-sections/tests/test-task-02.php` و تست جامع `temp/phase-05-homepage-and-sections/run-05-tests.php`.
- **نتایج تست:** تمام ۴ شرط OK (کد خروج ۰).
- **وضعیت نهایی:** PASSED (پایان رسمی فاز ۵)

---

### [TASK-6.1]: پیاده‌سازی صفحه تک‌محصول single-product.php با تمام متادیتاها و فرمت استعلامی
- **تاریخ و زمان:** 2026-11-15 08:34
- **ورودی‌ها و فایل‌های مرجع:** `static-mirror/product/*.html` (fandoghi-string.html), `inc/Admin/ProductMetaboxes.php`, دیتابیس محصولات ووکامرس.
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد تمپلیت‌پارت‌های مجزا در `template-parts/product/`:
    - `gallery.php`: نمایش تصویر شاخص اصلی با زوم، نوار بندانگشتی گالری (`get_gallery_image_ids` و کلید تاریخی `galerry_produ`) و بج‌های استاندارد ISO 9001 و GS1.
    - `summary.php`: نمایش عنوان، عنوان انگلیسی `english_titl`، زیرعنوان `zireonvan`، لیست ویژگی‌های کلیدی `product-feature`، دکمه دانلود کاتالوگ PDF (`product-catalog-file`)، و سوئیچ حالت خرید بر اساس `true_sale` (افزودن به سبد خرید آنلاین با سلکتور تعداد یا دکمه استعلام قیمت و مشاوره مهندسی با تماس مستقیم).
    - `specs-table.php`: استخراج و نمایش ۱۸ ویژگی فنی `pa_*` ووکامرس به همراه جدول مشخصات توسعه‌یافته `product-feature2_copy` (`add-new-feature` و `vaule_of_variable`) و باکس شناسه‌های رسمی کالا (`product_id`, `gs1_id`, `national_code`, `hs_id`, `isic_id`, `cpc_id`).
    - `faq.php`: رندر آکاردئون تعاملی سوالات متداول با دیکود امن دیتای جیسون/سریالایز کلید `faq` (`name_question` و `answer_question`).
  - ایجاد تمپلیت جامع `woocommerce/single-product.php` با حفظ کامل کلاس‌های Tailwind و شناسه بخش‌های میرور استاتیک، تب‌های معرفی و کاربردها (`usage_product` و `before-sale-c`)، پروژه‌های مرتبط با محصول (`mortabet_mahsole_2`) و محصولات مشابه.
- **اسکریپت تست اجرا شده:** `temp/phase-06-woocommerce-and-products/tests/test-task-01.php`
- **نتایج تست:** تمام ۴ شرط OK (کد خروج ۰).
- **وضعیت نهایی:** PASSED

---

### [TASK-6.2]: پیاده‌سازی آرشیو فروشگاه و صفحات دسته‌بندی محصولات (product_cat)
- **تاریخ و زمان:** 2026-11-15 08:39
- **ورودی‌ها و فایل‌های مرجع:** `static-mirror/shop.html`، `static-mirror/product_cat/*.html`، متای دسته‌بندی‌ها در `TaxonomyMetaboxes.php`.
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد تمپلیت کامل و سازگار `woocommerce/archive-product.php` برای فروشگاه و آرشیو دسته‌بندی‌ها:
    - سکشن ۱: هدر صفحه با مسیر نان‌ریزه (`breadcrumb`)، عنوان دسته‌بندی با `single_term_title` یا عنوان فروشگاه با `woocommerce_page_title`، توضیحات سئو با `term_description` و بنر تصویری با متای `thumbnail`.
    - سکشن ۲: ساختار ۲ ستونه استاندارد شامل سایدبار فیلترهای هوشمند با فرم جستجو، فیلتر دسته‌بندی‌ها با شمارنده و استایل فعال؛ شبکه گرید محصولات با فراخوانی کارت مشترک `card-product.php` و صفحه‌بندی اختصاصی `the_posts_pagination`.
    - آکاردئون سوالات متداول انتهای دسته‌بندی: استخراج و رندر اختصاصی متای `faq` دسته‌بندی با دیکود امن دیتای `name_question` و `answer_question` با تعامل کامل جاوااسکریپت و فال‌بک سازمانی.
  - ایجاد فایل `taxonomy-product_cat.php` جهت ارجاع بهینه به ساختار اصلی.
- **اسکریپت تست اجرا شده:** `temp/phase-06-woocommerce-and-products/tests/test-task-02.php`
- **نتایج تست:** تمام ۴ شرط OK (کد خروج ۰).
- **وضعیت نهایی:** PASSED

---

### [TASK-6.3]: تطبیق استایل‌های سبد خرید، تسویه حساب و حساب کاربری با پوسته استاتیک
- **تاریخ و زمان:** 2026-11-15 08:43
- **ورودی‌ها و فایل‌های مرجع:** `static-mirror/cart.html`، `static-mirror/checkout.html`، `static-mirror/my-account.html`، استانداردهای هوک‌های ووکامرس، افزونه‌های ورودک (`voorodak`) و پنل کاربری (`fl-panel`).
- **زنجیره تفکر (Chain-of-Thought):**
  - بازنویسی قالب‌های سبد خرید در `woocommerce/cart/`:
    - `cart.php`: استایل‌دهی کامل ۲ ستونه با نشانگر مراحل خرید، جدول اقلام، تغییر تعداد ایجکس/فرم، دکمه حذف آیتم، اعمال کد تخفیف و خلاصه صورت‌حساب به همراه دکمه پیش‌فاکتور رسمی.
    - `cart-empty.php`: حالت سبد خرید خالی با استایل مینیمال، پیام راهنما و دکمه بازگشت به فروشگاه.
  - بازنویسی فرم تسویه‌حساب در `woocommerce/checkout/form-checkout.php`:
    - ساختار ۲ ستونه: ستون اول فرم‌های مشخصات خریدار (`billing`) و آدرس تحویل کالا (`shipping`)؛ ستون دوم مرور اقلام سفارش، محاسبات مالیات/حمل‌ونقل، و هوک درگاه‌های پرداخت استاندارد بانکی (`woocommerce_checkout_payment`).
  - بازنویسی پیشخوان حساب کاربری در `woocommerce/myaccount/my-account.php`:
    - هدر معرفی کاربر و خروج سریع، سایدبار ناوبری هوک‌شده به `woocommerce_account_navigation`، محتوای داینامیک هوک‌شده به `woocommerce_account_content` و باکس پشتیبانی سفارشات، با تضمین هماهنگی ۱۰۰٪ با افزونه‌های ورودک و fl-panel.
- **اسکریپت تست اجرا شده:** `temp/phase-06-woocommerce-and-products/tests/test-task-03.php` و سوئیت جامع `temp/phase-06-woocommerce-and-products/run-06-tests.php`.
- **نتایج تست:** تمام تست‌های فاز ۶ با موفقیت و کد خروج ۰ پاس شدند (100% GREEN).
- **وضعیت نهایی:** PASSED (پایان رسمی فاز ۶)

---

### [TASK-7.1]: پیاده‌سازی صفحه تک‌پروژه single-projects.php و آرشیوهای پروژه
- **تاریخ و زمان:** 2026-11-15 08:46
- **ورودی‌ها و فایل‌های مرجع:** `static-mirror/projects.html`، `static-mirror/projects/*.html`، متادیتا و تکسونومی‌های CPT `projects`.
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد تمپلیت `single-projects.php`:
    - هدر صفحه با مسیر نان‌ریزه، بج‌های شهر (`city`)، نوع پروژه (`project_type`) و سال تحویل پروژه (`finish-pro-time`).
    - گالری ترکیبی ۵ تایی با زوم و سوییچ بندانگشتی با پشتیبانی کامل از کلیدهای تصویری تاریخی دیتابیس (`second-image`, `three-image`, `foure-image`, `five-image`, `six-image`).
    - باکس شناسنامه اجرایی و شمارنده بازدید داینامیک با افزایش خودکار متای `number2-viewc`.
    - رندر بخش محصولات ووکامرس استفاده‌شده در پروژه بر اساس متای `mortabet_mahsole_2` با فراخوانی کارت مشترک `card-product.php` و لینک خرید مستقیم.
    - بخش سایر پروژه‌های شاخص با کوئری مرتبط و کارت `card-project.php`.
  - ایجاد تمپلیت `archive-projects.php` و فایل‌های `taxonomy-project_type.php` و `taxonomy-city.php`:
    - هدر داینامیک، تب‌های فیلتر دسته‌بندی پروژه‌ها با شمارنده، گرید کارت‌های پروژه، صفحه‌بندی استاندارد و دایرکتوری شهرهای اجرایی در انتهای صفحه.
- **اسکریپت تست اجرا شده:** `temp/phase-07-projects-blog-and-pages/tests/test-task-01.php`
- **نتایج تست:** تمام ۳ شرط OK (کد خروج ۰).
- **وضعیت نهایی:** PASSED

---

### [TASK-7.2]: پیاده‌سازی وبلاگ، تک‌نوشته single.php، دسته‌ها و صفحات 404 و جستجو
- **تاریخ و زمان:** 2026-11-15 08:49
- **ورودی‌ها و فایل‌های مرجع:** `static-mirror/blog.html`، `static-mirror/blog/*.html`، استانداردهای وبلاگ و قالب‌های وردپرس.
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد تمپلیت `single.php`:
    - هدر مقاله شامل مسیر نان‌ریزه، دسته‌بندی، تاریخ شمسی، زمان تخمینی مطالعه و شمارنده بازدید متصل به افزایش خودکار متای `number2-viewc`.
    - موتور خودکار استخراج سرفصل‌ها (Table of Contents / TOC) از تگ‌های H2 و H3 متن با اسکرول نرم.
    - دکمه‌های اشتراک‌گذاری در شبکه‌های اجتماعی (واتساپ، تلگرام، کپی پیوند) و بخش دیدگاه‌ها.
    - سایدبار مشاوره مهندسی و بخش مقالات مرتبط با کارت مشترک `card-post.php`.
  - ایجاد تمپلیت‌های آرشیو `home.php` (شاخص وبلاگ) و `category.php`:
    - هدر صفحه با تب‌های دسته‌بندی‌ها و شمارنده مقالات، گرید مقالات و صفحه‌بندی اختصاصی.
  - ایجاد تمپلیت‌های عمومی:
    - `search.php`: صفحه نتایج جستجو با تفکیک نوع پست (محصول، پروژه، مقاله) با شمارنده نتایج و فرم جستجوی مجدد.
    - `404.php`: صفحه خطای ۴۰۴ با تایپوگرافی مدرن، فرم جستجو و لینک‌های مستقیم بازگشت به صفحه اصلی و فروشگاه.
- **اسکریپت تست اجرا شده:** `temp/phase-07-projects-blog-and-pages/tests/test-task-02.php`
- **نتایج تست:** تمام ۳ شرط OK (کد خروج ۰).
- **وضعیت نهایی:** PASSED

---

### [TASK-7.3]: پیاده‌سازی قالب‌های برگه درباره ما، تماس، خدمات، استخدام، گارانتی و لندینگ‌ها
- **تاریخ و زمان:** 2026-11-15 08:54
- **ورودی‌ها و فایل‌های مرجع:** فایل‌های استاتیک برگه‌ها در `static-mirror/*.html`، مستند `DATA_BLUEPRINT.md` بخش برگه‌های اصلی و تنظیمات `ThemeOptions`.
- **زنجیره تفکر (Chain-of-Thought):**
  - ایجاد ۸ قالب اختصاصی در دایرکتوری `page-templates/`:
    - `page-about.php`: معرفی کارخانه، دستاوردها و اصول سازمانی ESE متصل به شماره‌ها و ایمیل تنظیمات قالب.
    - `page-contact.php`: کارت‌های آدرس کارخانه و دفتر مرکزی، شماره‌های تماس و فرم درخواست مشاوره و استعلام پروژه.
    - `page-licenses.php`: نمایش شبکه گواهینامه‌های ایزو ۹۰۰۱، دانش‌بنیان، IP68، صمت و سامانه ستاد.
    - `page-faq.php`: آکاردئون‌های تفکیک‌شده پرسش‌های متداول در ۴ حوزه سفارش، فنی، گارانتی و باربری با تعامل کامل جاوااسکریپت.
    - `page-recruitment.php`: عناوین شغلی فعال و فرم ارسال رزومه با آپلود فایل PDF.
    - `page-warranty.php`: معرفی خدمات ۲۴ ماهه تعویض، ۵ سال تامین قطعات و کنترل کیفیت ۴ مرحله‌ای کارخانه.
    - `page-landing-arya.php`: لندینگ پیج پرمخاطب درب‌بازکن کارتی و ریموتی آریا با ویژگی‌های فنی و دکمه‌های سفارش.
    - `page-services.php`: معرفی ۵ خدمت مهندسی تخصصی نورپردازی شهری با کارت‌های اختصاصی و دکمه مشاوره مهندسی.
  - اتصال تمام برگه‌ها به `get_header()`, `get_footer()` و متغیرهای پویا از طریق تابع کمکی `es_option()`.
- **اسکریپت تست اجرا شده:** `temp/phase-07-projects-blog-and-pages/tests/test-task-03.php` و سوئیت جامع `temp/phase-07-projects-blog-and-pages/run-07-tests.php`.
- **نتایج تست:** تمام تست‌های فاز ۷ با موفقیت و کد خروج ۰ پاس شدند (100% GREEN).
- **وضعیت نهایی:** PASSED (پایان رسمی فاز ۷)

---

### [TASK-8.1]: پیاده‌سازی موتور جستجوی زنده ایجکس و فیلتر هوشمند محصولات و پروژه‌ها
- **تاریخ و زمان:** 2026-11-15 08:57
- **ورودی‌ها و فایل‌های مرجع:** استانداردهای جایگزینی افزونه‌های JetSearch و JetSmartFilters، تعاملات فرم جستجو و سایدبار فیلتر محصولات.
- **زنجیره تفکر (Chain-of-Thought):**
  - پیاده‌سازی کلاس `inc/Ajax/SearchHandler.php`:
    - هندلینگ اکشن‌های ایجکس `es_live_search` با امنیت کامل، بررسی نانس و ضدعفونی رشته با `sanitize_text_field`.
    - اجرای کوئری همزمان روی `product`, `projects`, `post` و خروجی استاندارد جیسون به همراه برچسب، قیمت و تصویر بندانگشتی.
  - پیاده‌سازی کلاس `inc/Ajax/FilterHandler.php`:
    - فیلتر محصولات ووکامرس بر اساس دسته‌بندی (`product_cat`)، کلیدواژه جستجو، وضعیت خرید آنلاین (`true_sale`) و انبار.
    - فیلتر پروژه‌های شهری بر اساس نوع سازه (`project_type`)، شهر (`city`) و کلیدواژه.
    - رندر سریع کارت‌های فرانت‌اند از طریق بافر خروجی و تولید صفحه‌بندی داینامیک.
  - پیاده‌سازی اسکریپت `assets/js/live-filters.js`:
    - دی‌بانس هوشمند تایپ کاربر (۳۰۰ میلی‌ثانیه)، ارسال ایجکس با `fetch()`، به‌روزرسانی بدون رفرش محتوای گرید و شمارنده محصولات.
    - همگام‌سازی خودکار کوئری در آدرس‌بار مرورگر با `window.history.pushState`.
  - انکیو و لوکالایز متغیرهای ایجکس در `AssetManager.php` و راه‌اندازی سرویس‌ها در `Theme.php`.
- **اسکریپت تست اجرا شده:** `temp/phase-08-ajax-filters-and-audit/tests/test-task-01.php`
- **نتایج تست:** تمام ۴ شرط OK (کد خروج ۰).
- **وضعیت نهایی:** PASSED

---

## بررسی تسک 8.2: سیستم مدیریت فرم‌های اختصاصی در ادمین (تماس، استعلام، استخدام چندمرحله‌ای)
- **تاریخ:** 2026-11-15
- **فاز:** Phase 8: جایگزینی Native برای JetSearch، JetSmartFilters، فرم‌ها و ممیزی نهایی
- **تسک:** Task 8.2
- **اقدامات انجام شده:**
  - ساخت ماژول `inc/Forms/FormHandler.php`:
    - ثبت پست‌تایپ خصوصی `es_submission` برای ذخیره‌سازی داده‌های ساخت‌یافته پیام‌ها، استعلام‌ها و استخدام بدون نیاز به ساخت جدول‌های سفارشی دیتابیس.
    - هندلرهای ایجکس `es_submit_contact`، `es_submit_recruitment` و `es_submit_inquiry` برای کاربران وارد شده و مهمان (`nopriv`).
    - محافظت چندلایه با توکن‌های امنیتی `wp_verify_nonce` و تله ضداسپم Honeypot.
    - آپلود امن فایل رزومه کاری متقاضیان استخدام با `wp_handle_upload`، کنترل سخت‌گیرانه تایپ‌های مجاز (`.pdf`, `.doc`, `.docx`) و محدودیت حجم ۵ مگابایت.
    - ارسال ایمیل اطلاع‌رسانی خودکار با قالب استاندارد سازمانی به ایمیل مدیریت سایت با `wp_mail()`.
  - ساخت ماژول `inc/Admin/SubmissionsManager.php`:
    - ثبت صفحه اختصاصی «پیام‌ها و فرم‌ها» در پیشخوان ادمین با آیکون `dashicons-email-alt` و نشانگر تعداد پیام‌های جدید و خوانده‌نشده.
    - تب‌بندی هوشمند بر اساس نوع پیام (همه، تماس، استخدام و رزومه، استعلام قیمت).
    - جدول جامع با قابلیت دانلود رزومه‌ها، تغییر وضعیت به خوانده‌شده/جدید، حذف پیام و خروجی اکسل (`CSV` با UTF-8 BOM جهت پشتیبانی کامل از حروف فارسی در اکسل).
  - اتصال فرم‌های تماس و استخدام در تمپلیت‌های برگه با فیلدهای امنیتی و اضافه کردن ارسال ایجکس و پیام‌های بازخورد در `assets/js/live-filters.js`.
  - بوت ماژول‌ها در `Theme.php`.
- **اسکریپت تست اجرا شده:** `temp/phase-08-ajax-filters-and-audit/tests/test-task-02.php`
- **نتایج تست:** تمام ۵ شرط OK (کد خروج ۰).
- **وضعیت نهایی:** PASSED

---

## بررسی تسک 8.3: ممیزی نهایی کدها، سئو، پرفورمنس و اجرای سوئیت آزمون سرتاسری
- **تاریخ:** 2026-11-15
- **فاز:** Phase 8: جایگزینی Native برای JetSearch، JetSmartFilters، فرم‌ها و ممیزی نهایی
- **تسک:** Task 8.3
- **اقدامات انجام شده:**
  - ممیزی کامل کدهای قالب: اجرای بررسی نحو (Syntax Lint) روی تمام ۸۰ فایل PHP پروژه بدون حتی یک خطای نحو یا اخطار.
  - ساخت ماژول `inc/SEO/SchemaManager.php` برای تزریق ساخت‌یافته اسکیماهای JSON-LD گوگل:
    - اسکیما `Organization` با مشخصات کارخانه، اطلاعات تماس و زبان‌ها.
    - اسکیما `WebSite` با اکشن جستجوی درجا (`SearchAction`).
    - اسکیما `Product` برای محصولات ووکامرس (نام، قیمت، انبار، SKU، برند، تصویر).
    - اسکیما `BreadcrumbList` برای ناوبری ساخت‌یافته صفحات و دسته‌بندی‌ها.
  - اعتبارسنجی تگ‌های چندزبانه Hreflang (`hreflang="fa"`, `en`, `ar`) در هدر.
  - اعتبارسنجی توابع امنیت، بهداشتی‌سازی ورودی‌ها (`sanitize_*`) و فرار خروجی‌ها (`esc_*`).
  - ساخت اسکریپت رانر جامع سرتاسری `temp/run-all-phases-e2e.php` و `temp/run-all-phases-e2e.sh`.
  - اجرای سوئیت کامل آزمون سرتاسری روی تمام ۸ فاز و ۲۴ تسک پروژه.
- **اسکریپت تست اجرا شده:** `temp/phase-08-ajax-filters-and-audit/tests/test-task-03.php` و `temp/run-all-phases-e2e.php`
- **نتایج تست:**
  - تمام ۴ شرط تست تسک ۸.۳ با موفقیت پاس شدند (کد خروج ۰).
  - تمام ۸ فاز پروژه با ۱۰۰٪ موفقیت (GREEN) پاس شدند:
    - Phase 1: Core Theme Architecture & De-bloat [ PASSED [100%] ]
    - Phase 2: Custom Admin Dashboard & Customizer [ PASSED [100%] ]
    - Phase 3: CPTs, Taxonomies & Legacy Meta [ PASSED [100%] ]
    - Phase 4: Header, Footer & Responsive Nav [ PASSED [100%] ]
    - Phase 5: Homepage 15 Sections & Query Engine [ PASSED [100%] ]
    - Phase 6: WooCommerce Single, Archives & Cart [ PASSED [100%] ]
    - Phase 7: Projects, Blog, Pages & Landings [ PASSED [100%] ]
    - Phase 8: AJAX Filters, Forms Engine & SEO [ PASSED [100%] ]
- **وضعیت نهایی:** PASSED (پروژه با موفقیت ۱۰۰٪ تکمیل شد)
