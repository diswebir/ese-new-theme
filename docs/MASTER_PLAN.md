# MASTER_PLAN.md — نقشه راه جامع و وضعیت پروژه قالب عرفان صنعت (`ese-new-theme`)

> **آخرین به‌روزرسانی:** 2026-12-06 | **نسخه قالب:** `2.6.4` | **وضعیت کلی:** ✅ **تکمیل‌شده و آماده انتشار (100%)**

---

## خلاصه وضعیت پیشرفت (Progress Overview)

- **فازهای تکمیل‌شده:** ۱۱ از ۱۱ فاز (`100%`)
- **سوئیت تست‌های خودکار PHP:** ۸۲ فایل تست در `tests/` همراه با `tests/bootstrap.php` مقاوم در برابر حالت آفلاین و اجرای یکپارچه `tests/run-all.php`
- **تست‌های مرورگر E2E:** ۹۵ تست Playwright در `tests/e2e/run_e2e.py` (۴ تیِر: Baseline، Elementor Free و Elementor Pro)
- **پنل تنظیمات و سکشن‌ها:** ۱۵ تب مدیریتی، ۷۸+ پنل، ۵۱۲+ فیلد سطح بالا (همراه با کنترل کامل سکشن‌ها، فوتر و هیروی فروشگاه) و ۲۹ سکشن ماژولار (`home`: ۱۵، `about`: ۵، `licenses`: ۵، `faq`: ۴).
- **خط تولید و CI/CD:** خط تولید Tailwind CSS v4 و مینیفای دارایی‌ها (`npm run build:assets` / `check:css`) و گردش‌کار خودکار `.github/workflows/release-ci.yml` برای تست و انتشار خودکار بسته نصبی cPanel/WordPress فعال است.

---

## فازهای تکمیل‌شده

### Phase 11 (v2.6.2 → v2.6.3): ممیزی جامع سئو و CWV، مینیفای دارایی‌ها و انتشار خودکار CI — `✅ PASSED`
- [x] **Task 11.1 (5-Wave SEO & Schema Overhaul):** بازمهندسی `SchemaManager` (`IRT` → `IRR × 10`، `@id` پایدار، `BreadcrumbList` کامل) و `MetaManager` (قواعد `canonical`، `robots`، سایت‌مپ و گارد افزونه‌های سئو) همراه با ساختار معنایی HTML و لینک‌های قابل‌خزش.
- [x] **Task 11.2 (Zero Inline Assets & Minification Pipeline):** حذف ۱۰۰٪ تگ‌های `<style>` و `<script>` درون‌خطی تمپلیت‌ها، استخراج `iran-map-ese.svg`، بهینه‌سازی تصاویر `WebP`، راه‌اندازی `scripts/build-assets.mjs` (`*.min.css` / `*.min.js`) و نسخه‌گذاری هش محتوا (`es_asset_version()`).
- [x] **Task 11.3 (Shop Hero, Mobile UX & Full Admin Footer):** افزودن سوییچر `shop_hero_show_status`، چیدمان تک‌خطی دکمه‌ها و تولبار موبایل آرشیو، کنترل کامل فوتر از پنل ادمین و بازطراحی متاباکس محصول.
- [x] **Task 11.4 (CI/CD Release Pipeline & 82 Test Suites):** سخت‌سازی `.github/workflows/release-ci.yml` برای اجرای کامل گیت‌های کیفیت و انتشار خودکار `erfansanat-theme-2.6.3.zip` در GitHub Releases و ارتقای سوئیت تست‌ها به ۸۲ فایل تست PHP.

### Phase 10 (v2.5.1 → v2.6.0): مدیریت متمرکز فونت، تطبیق کامل المنتور و کنترل ۱۰۰٪ ادمین — `✅ PASSED`
- [x] **Task 10.1 (`FontManager`):** مدیریت متمرکز و قابل‌حمل فونت `Vazirmatn` و فونت‌های سفارشی در `inc/Core/FontManager.php` و `assets/css/fonts.css` همراه با تب مستقل `typography`.
- [x] **Task 10.2 (Elementor Full Compatibility):** ماژول `inc/Integrations/Elementor.php`، استایل ایزوله `assets/css/elementor-compat.css` و پشتیبانی کامل از `es_elementor_do_location()` در تمام قالب‌های هسته و ووکامرس.
- [x] **Task 10.3 (100% Admin Option Wiring & Page Section Controls):** اتصال ۱۰۰٪ فیلدهای `OptionsSchema` (`۱۴ تب / ۵۰۰ فیلد`) و افزودن کنترل ترتیب و نمایش سکشن‌های تمامی برگه‌ها و ووکامرس در پنل ادمین.
- [x] **Task 10.4 (Hardened QA & Testing):** رفع باگ False-Pass در `tests/run-all.php`، افزودن `tests/bootstrap.php` و سوئیت‌های `AdminOptionsFullWiringTest.php`، `PageSectionsAdminControlTest.php` و `ElementorCompatibilityTest.php`.

### Phase 1: زیرساخت هسته قالب، Autoloader و مدیریت Assets — `✅ PASSED`
- [x] **Task 1.1:** اسکلت پایه قالب (`style.css`, `functions.php`, `index.php`) و معماری OOP با نیم‌اسپیس `ErfanSanat\Theme\` (`inc/Core/Autoloader.php`, `inc/Core/Theme.php`).
- [x] **Task 1.2:** ماژول `inc/Core/DeBloat.php` برای حذف کدهای اضافی گوتنبرگ، ایموجی‌ها و تگ‌های زائد `wp_head`.
- [x] **Task 1.3:** سازمان‌دهی دارایی‌ها در `assets/` و کلاس `inc/Core/AssetManager.php` با Enqueue شرطی، نسخه‌گذاری `filemtime` و Preload فونت‌های WOFF2 و تصویر LCP.

### Phase 2: داشبورد اختصاصی ادمین و Section Builder — `✅ PASSED`
- [x] **Task 2.1:** کنترلر `inc/Admin/ThemeOptions.php` با ذخیره ایجکس، Nonce، Capability Check، `wp_unslash`، پاک‌سازی دقیق و کلید واحد `ese_theme_options`.
- [x] **Task 2.2:** اسکیمای جامع `inc/Admin/OptionsSchema.php` (۱۳ تب و ۴۰۲ فیلد/زیرفیلد) و رندرر ماژولار `inc/Admin/FieldRenderer.php`.
- [x] **Task 2.3:** موتور مدیریت سکشن‌ها (`inc/Admin/SectionManager.php`) برای ۲۵ سکشن (۱۵ سکشن صفحه اصلی + ۵ سکشن درباره ما + ۵ سکشن مجوزها) با قابلیت روشن/خاموش و مرتب‌سازی Drag & Drop.

### Phase 3: معماری داده‌ها، CPTها، تکسونومی‌ها و متاباکس‌ها — `✅ PASSED`
- [x] **Task 3.1:** ثبت کدنویسی‌شده CPT `projects` و تکسونومی‌های `project_type` و `city` (`inc/PostTypes/Projects.php`, `inc/Taxonomies/ProjectTaxonomies.php`) با حفظ اسلاگ حیاتی `product_cat`.
- [x] **Task 3.2:** متاباکس اختصاصی محصولات (`inc/Admin/ProductMetaboxes.php`) با پشتیبانی کامل از کلیدهای تاریخی دیتابیس (`gs1_id`, `zireonvan`, `english_titl`, `galerry_produ`, `true_sale`, `product-feature`, `vaule_of_variable`, `usage_countr`).
- [x] **Task 3.3:** متاباکس پروژه‌ها (`inc/Admin/ProjectMetaboxes.php`: `second-image` تا `six-image` با `foure-image`، `finish-pro-time`، `mortabet_mahsole_2`، ویدیوی پروژه) و متاباکس تکسونومی‌ها (`inc/Admin/TaxonomyMetaboxes.php`).

### Phase 4: هدر، مگامنو، منوی موبایل و فوتر — `✅ PASSED`
- [x] **Task 4.1:** پیاده‌سازی `header.php`، `footer.php` و قطعات `template-parts/header/` و `template-parts/footer/` متصل به ۳۱+ تنظیم داینامیک هدر و فوتر.
- [x] **Task 4.2:** پیاده‌سازی واکرهای اختصاصی ناوبری (`inc/Navigation/MegaMenuWalker.php`, `MobileMenuWalker.php`, `MenuRegistry.php`, `MenuSeeder.php`, `NavMenuMetaBox.php`).

### Phase 5: صفحه اصلی ماژولار — `✅ PASSED`
- [x] **Task 5.1:** ایجاد ۱۵ سکشن مستقل در `template-parts/home/section-*.php` و اتصال کامل به `front-page.php` و `SectionManager`.
- [x] **Task 5.2:** اتصال تمام سکشن‌ها به `es_opt()` / `es_rows()` و کوئری‌های بهینه `WP_Query` همراه با کارت‌های مشترک (`template-parts/cards/`).

### Phase 6: یکپارچگی کامل ووکامرس و پنل مشتریان — `✅ PASSED`
- [x] **Task 6.1:** بازطراحی کامل صفحه تک‌محصول (`woocommerce/single-product.php` و `template-parts/product/`) با حفظ هوک‌های استاندارد ووکامرس، پشتیبانی از محصولات متغیر، گالری لایت‌باکس، جدول مشخصات، FAQ و دیدگاه‌ها.
- [x] **Task 6.2:** آرشیو فروشگاه و دسته‌بندی محصولات (`woocommerce/archive-product.php`, `taxonomy-product_cat.php`) با بنر دسته، فیلتر زنده و توضیحات آکاردئونی سئو.
- [x] **Task 6.3:** بازطراحی سبد خرید (`cart/`), تسویه حساب (`checkout/`) و پنل حساب کاربری مشتریان (`myaccount/` شامل داشبورد، سفارشات، تایم‌لاین تولید، دانلودها، آدرس‌ها و فرم ورود/ثبت‌نام).

### Phase 7: پروژه‌ها، وبلاگ و برگه‌های اختصاصی — `✅ PASSED`
- [x] **Task 7.1:** صفحه تک‌پروژه (`single-projects.php` با لایت‌باکس و ویدیو) و آرشیو پروژه‌ها (`archive-projects.php`, `taxonomy-project_type.php`, `taxonomy-city.php`).
- [x] **Task 7.2:** وبلاگ (`home.php`), تک‌نوشته (`single.php`), دسته‌بندی (`category.php`), آرشیو (`archive.php`), جستجو (`search.php`) و `404.php`.
- [x] **Task 7.3:** تمپلیت‌های اختصاصی در `page-templates/` (درباره ما، تماس با ما، مجوزها، سوالات متداول، استخدام، گارانتی، خدمات و لندینگ آریا).

### Phase 8: جستجوی زنده، فیلترهای ایجکس، فرم‌ها و سئو — `✅ PASSED`
- [x] **Task 8.1:** جایگزینی کامل `JetSearch` و `JetSmartFilters` با `SearchHandler`، `FilterHandler` و `CartHandler` (`inc/Ajax/`) و `assets/js/live-filters.js`.
- [x] **Task 8.2:** موتور مدیریت فرم‌ها (`inc/Forms/FormHandler.php`) و مدیریت پیام‌ها در پیشخوان (`inc/Admin/SubmissionsManager.php`).
- [x] **Task 8.3:** سیستم سئو و اسکیمای ساختاریافته (`inc/SEO/MetaManager.php`, `SchemaManager.php`) با گارد عدم تداخل با افزونه‌های سئو.

### Phase 9: پاکسازی مخزن، به‌روزرسانی مستندات و بسته‌بندی نهایی — `✅ PASSED`
- [x] **Task 9.1:** حذف کامل پوشه‌ها و فایل‌های زائد (`static-mirror/`, `ref-temp/`, `scratch/`, `temp/`, `preview-project-filters.html`, `bugs.md`).
- [x] **Task 9.2:** پاکسازی کامنت‌های منسوخ و یکپارچه‌سازی پلن‌ها در `docs/plans/` با اصلاح لینک‌ها و ارجاعات.
- [x] **Task 9.3:** بازنویسی تخصصی `agent.md`، تکمیل `README.md`، ایجاد `CHANGELOG.md`، `docs/ARCHITECTURE.md`، `docs/QA_AUDIT_LOG.md` و `tests/run-all.php`.
- [x] **Task 9.4:** اعتبارسنجی ایستا (ساختار PHP، سینتکس JS با `node --check`، تعادل CSS، انطباق PSR-4 و کنترل ارجاعات) و تولید بسته ZIP نهایی.

---

## مسیر توسعه آتی (Optional Next Roadmap)

- [ ] افزودن فایل‌های کامپایل‌شده ترجمه (`fa_IR.mo` / `en_US.mo`) در `languages/` در صورت نیاز به چندزبانه‌سازی کامل.
- [x] راه‌اندازی CI/CD (در `.github/workflows/release-ci.yml`) برای اجرای خودکار `check:css`، `php -l`، `node --check`، `php tests/run-all.php` و بسته‌بندی ZIP در هر Push/PR.
- [ ] اجرای دوره‌ای آزمون‌های Lighthouse / Core Web Vitals روی محیط Staging پس از هر آپدیت عمده ووکامرس.
