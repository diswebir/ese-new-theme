# پلن و گزارش اجرای ارتقای برگه سوالات متداول (`/faq/`) و افزودن تب تنظیمات اختصاصی (`faq_page`)

- **تاریخ:** 2026-11-29
- **وضعیت:** تکمیل‌شده و تاییدشده (پاس کامل تست‌ها و بررسی زنده صفحه)

## خلاصه تغییرات پیاده‌سازی‌شده

1. **مسیریابی خودکار و محافظت غیرتخریبی المنتور:**
   - ایجاد فایل `page-faq.php` در ریشه قالب جهت ارجاع خودکار اسلاگ `/faq/` به `page-templates/page-faq.php` بدون نیاز به تغییر دستی متادیتای دیتابیس.
   - بازنویسی `page-templates/page-faq.php` به شِل ماژولار مبتنی بر `SectionManager::renderAllActive('faq')` و حذف `<script>` اینلاین.
   - افزودن اسلاگ `'faq'` و بررسی وجود فایل قالب در `inc/Integrations/Elementor.php` (`getManagedPageContext()` و `getLegacyDbDiagnostics()`) تا متادیتای قدیمی `_wp_page_template = page-templates/faq.php` و `_elementor_edit_mode = builder` صفحه را بازنویسی نکند.

2. **مجموعه داده‌های واقعی و هلپر متمرکز:**
   - افزودن `OptionsSchema::getDefaultFaqItems()` شامل ۲۰ پرسش و پاسخ واقعی شرکت در ۴ دسته‌بندی استخراج‌شده از دیتابیس زنده صفحه `10195`.
   - افزودن تابع `es_get_faq_page_data()` در `inc/Helpers.php` برای خواندن، نرمال‌سازی و گروه‌بندی پرسش‌ها بر اساس دسته‌بندی.

3. **تب اختصاصی «برگه سوالات متداول» (`faq_page`) در تنظیمات قالب:**
   - انتقال و ارتقای تنظیمات FAQ از تب `pages` به تب مستقل `faq_page` در `inc/Admin/OptionsSchema.php` با ۵ زیرپنل:
     - چیدمان، ترتیب و نمایش ۴ سکشن (`faq_page_sections_order` و تاگل‌های `faq_page_{slug}_enabled`)
     - تنظیمات هیرو و جستجوی زنده (`faq_page_kicker`, `faq_page_title`, `faq_page_title_highlight`, `faq_page_desc`, `faq_page_search_enabled`, `faq_page_hero_stats_enabled`, `faq_page_search_placeholder`, `faq_page_hero_badge_hours`)
     - نوار کارت‌های موضوعی (`faq_page_highlights_mode`, `faq_page_highlights_items`)
     - فهرست پرسش و پاسخ‌ها و فیلترها (`faq_page_layout` با دو حالت `sidebar` و `tabs`، `faq_page_category_filter_enabled`, `faq_page_expand_all_enabled`, `faq_page_first_open`, `faq_page_single_open`, `faq_page_copy_link_enabled`, `faq_page_empty_title`, `faq_page_empty_desc`, `faq_page_items`)
     - باکس فراخوان مشاوره (`faq_page_cta_kicker`, `faq_page_cta_title`, `faq_page_cta_desc`, `faq_page_cta_phone`, `faq_page_cta_primary_text`, `faq_page_cta_secondary_text`, `faq_page_cta_secondary_url`, `faq_page_cta_show_info_cards`)
   - اتصال `faq_page` در `bindSectionPanelDependencies()` جهت مخفی‌سازی خودکار پنل سکشن‌های غیرفعال.

4. **۴ سکشن ماژولار، دارایی‌های شرطی و سئو:**
   - ایجاد `template-parts/faq/section-hero.php`، `section-highlights.php`، `section-accordions.php` و `section-cta.php`.
   - ایجاد `assets/css/faq-page.css` و `assets/js/faq-page.js` و بارگذاری شرطی آن‌ها فقط در `/faq/` و `page-templates/page-faq.php` از طریق `inc/Core/AssetManager.php`.
   - همگام‌سازی `inc/SEO/SchemaManager.php` (`getFaqSchema`) با داده‌های `es_get_faq_page_data()` برای خروجی دقیق `FAQPage` JSON-LD.

5. **تست و راستی‌آزمایی:**
   - افزودن سوئیت تست `tests/FaqPageUpgradeTest.php` (۱۱ گیت پاس‌شده).
   - اجرای کامل `php tests/run-all.php` و بررسی زنده `http://ese-new-theme.test/faq/`.
