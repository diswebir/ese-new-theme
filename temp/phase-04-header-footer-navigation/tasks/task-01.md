# Task 4.1: پیاده‌سازی header.php و footer.php با حفظ ۱۰۰٪ ساختار DOM استاتیک

## مشخصات تسک
- **فاز:** Phase 4: تبدیل هدر، مگامنو، منوی موبایل و فوتر استاتیک
- **شناسه:** task-01
- **فایل‌های هدف:**
  - `header.php`
  - `footer.php`
  - `template-parts/header/site-header.php`
  - `template-parts/footer/site-footer.php`

## شروط پاس شدن (Pass Conditions)
- [ ] **شرط 1:** حفظ تمامی کلاس‌های CSS، شناسه‌ها و اتریبیوت‌های تگ header و footer استاتیک
- [ ] **شرط 2:** فراخوانی استاندارد wp_head(), body_class(), wp_body_open(), wp_footer()
- [ ] **شرط 3:** اتصال لوگو، اطلاعات تماس، لینک شبکه‌های اجتماعی و کپی‌رایت به تنظیمات داشبورد
- [ ] **شرط 4:** تزریق متاتگ‌های Hreflang داینامیک در تگ head برای سه زبان

## راهنمای تست اتوماتیک
اسکریپت تست این تسک در `tests/test-task-01.php` قرار دارد و با دستور زیر اجرا می‌شود:
```bash
php temp/phase-04-header-footer-navigation/tests/test-task-01.php
```
