# Task 2.1: ساخت پنل تنظیمات قالب در پیشخوان وردپرس با ذخیره AJAX و Nonce

## مشخصات تسک
- **فاز:** Phase 2: مهندسی فریم‌ورک داشبورد اختصاصی ادمین و Section Builder
- **شناسه:** task-01
- **فایل‌های هدف:**
  - `inc/Admin/ThemeOptions.php`
  - `inc/Admin/views/options-page.php`
  - `inc/Helpers.php`

## شروط پاس شدن (Pass Conditions)
- [x] **شرط 1:** ایجاد منوی اختصاصی «عرفان صنعت» در سایدبار پیشخوان وردپرس
- [x] **شرط 2:** بررسی سطح دسترسی manage_options و اعتبارسنجی توکن امنیتی Nonce
- [x] **شرط 3:** ذخیره‌سازی سریع و امن از طریق AJAX در آپشن واحد erfansanat_theme_options
- [x] **شرط 4:** تابع کمکی es_option($key, $default) با کش استاتیک در حافظه

## راهنمای تست اتوماتیک
اسکریپت تست این تسک در `tests/test-task-01.php` قرار دارد و با دستور زیر اجرا می‌شود:
```bash
php temp/phase-02-custom-admin-dashboard/tests/test-task-01.php
```
