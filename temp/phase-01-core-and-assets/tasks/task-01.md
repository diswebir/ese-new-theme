# Task 1.1: ساخت اسکلت پایه قالب و معماری OOP با نیم‌اسپیس ErfanSanat\Theme

## مشخصات تسک
- **فاز:** Phase 1: زیرساخت هسته قالب، Autoloader و انتقال بی‌نقص Assets استاتیک
- **شناسه:** task-01
- **فایل‌های هدف:**
  - `style.css`
  - `functions.php`
  - `index.php`
  - `inc/Core/Theme.php`
  - `inc/Core/Autoloader.php`

## شروط پاس شدن (Pass Conditions)
- [x] **شرط 1:** فایل style.css شامل هدر معتبر قالب با نام erfansanat است
- [x] **شرط 2:** لود خودکار کلاس‌های OOP با Autoloader استاندارد PSR-4 کار می‌کند
- [x] **شرط 3:** پاس شدن خطای نحو (php -l) برای تمام فایل‌های ایجادشده
- [x] **شرط 4:** ثبت صحیح theme supportها برای title-tag, post-thumbnails, woocommerce, html5

## راهنمای تست اتوماتیک
اسکریپت تست این تسک در `tests/test-task-01.php` قرار دارد و با دستور زیر اجرا می‌شود:
```bash
php temp/phase-01-core-and-assets/tests/test-task-01.php
```
