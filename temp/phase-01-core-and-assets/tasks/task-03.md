# Task 1.3: انتقال دارایی‌های استاتیک و ساخت کلاس AssetManager با Enqueue شرطی و filemtime

## مشخصات تسک
- **فاز:** Phase 1: زیرساخت هسته قالب، Autoloader و انتقال بی‌نقص Assets استاتیک
- **شناسه:** task-03
- **فایل‌های هدف:**
  - `assets/css/styles.css`
  - `assets/js/main.js`
  - `assets/fonts/*`
  - `assets/images/*`
  - `inc/Core/AssetManager.php`

## شروط پاس شدن (Pass Conditions)
- [x] **شرط 1:** انتقال کامل فایل‌های CSS, JS, فونت‌ها و تصاویر به پوشه assets/
- [x] **شرط 2:** Enqueue شرطی اسکریپت‌ها و استایل‌ها با نسخه filemtime
- [x] **شرط 3:** صحت لود فونت‌های وزیرمتن و عدم شکستگی مسیر فونت‌ها در CSS
- [x] **شرط 4:** لود صحیح main.js در فوتر و آماده‌سازی متغیرهای محلی‌سازی شده با wp_localize_script

## راهنمای تست اتوماتیک
اسکریپت تست این تسک در `tests/test-task-03.php` قرار دارد و با دستور زیر اجرا می‌شود:
```bash
php temp/phase-01-core-and-assets/tests/test-task-03.php
```
