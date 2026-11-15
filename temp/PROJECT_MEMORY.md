# PROJECT_MEMORY.md: حافظه زنده و وضعیت جاری پروژه (Active State)

> **قانون عملیاتی:** این فایل حافظه فعال هارنس است. قبل از شروع هر تسک خوانده شده و بلافاصله پس از اتمام هر تسک با نتایج تست‌ها و تصمیمات فنی به‌روزرسانی می‌شود.

---

## ۱. وضعیت جاری پروژه (Current Status)

- **فاز تکمیل‌شده:** `Phase 1: زیرساخت هسته قالب، Autoloader و انتقال بی‌نقص Assets استاتیک` `[PASSED - 100%]`
- **فاز جاری در دست اقدام:** `Phase 2: مهندسی فریم‌ورک داشبورد اختصاصی ادمین و Section Builder`
- **تسک جاری بعدی:** `Task 2.1: ساخت پنل تنظیمات قالب در پیشخوان وردپرس با ذخیره AJAX و Nonce`
- **پیشرفت کلی پروژه:** ۳ از ۲۴ تسک (۱۲.۵٪)

---

## ۲. خلاصه دستاوردهای فاز ۱ (Core & Assets)

1. **Task 1.1 `[PASSED]`:**
   - ساخت `style.css` با هدر معتبر و تکست دامین `erfansanat`.
   - راه‌اندازی Autoloader استاندارد PSR-4 در `inc/Core/Autoloader.php`.
   - معماری شیءگرای هسته `Theme.php` با ثوابت مسیرها، پشتیبانی کامل ووکامرس، تگ تایتل، تصاویر شاخص و ثبت ۴ موقعیت منو.
   - فایل‌های ورودی `functions.php` و `index.php`.
2. **Task 1.2 `[PASSED]`:**
   - ساخت ماژول پرفورمنس `DeBloat.php`.
   - حذف کامل استایل‌های مسدودکننده گوتنبرگ (`wp-block-library`، `global-styles`، `wc-blocks-style` و `classic-theme-styles`).
   - پاکسازی ایموجی‌های وردپرس و متاتگ‌های زائد هدر (RSD, WLWManifest, Generator, Shortlink, oEmbed).
3. **Task 1.3 `[PASSED]`:**
   - انتقال کامل ۳۲ فایل دارایی استاتیک به `assets/` (فایل‌های CSS, JS, فونت‌های محلی وزیرمتن و تصاویر).
   - ساخت ماژول `AssetManager.php` مجهز به نسخه `filemtime`، بهینه‌سازی بارگذاری `defer` و تزریق متغیر امنیتی و آدرس‌های ایجکس `erfanSanatData`.
   - پاس شدن موفق سوئیت تست جامع پایان فاز ۱ ([`temp/phase-01-core-and-assets/run-01-tests.php`](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/temp/phase-01-core-and-assets/run-01-tests.php)).

---

## ۳. جزئیات تسک بعدی در فاز ۲

- **تسک:** `Task 2.1: ساخت پنل «داشبورد اختصاصی عرفان صنعت» در پیشخوان وردپرس (inc/Admin/ThemeOptions.php)`
- **هدف:** ایجاد منوی اختصاصی مدرن و RTL در ادمین، ذخیره‌سازی ایجکس با Nonce، ذخیره در کلید آپشن واحد `erfansanat_theme_options` و پیاده‌سازی توابع کمکی `es_option($key, $default)` همراه با کش استاتیک.
