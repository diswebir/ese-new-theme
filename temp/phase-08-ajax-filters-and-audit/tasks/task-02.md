# Task 8.2: سیستم مدیریت فرم‌های اختصاصی در ادمین (تماس، استعلام، استخدام چندمرحله‌ای)

## مشخصات تسک
- **فاز:** Phase 8: جایگزینی Native برای JetSearch، JetSmartFilters، فرم‌ها و ممیزی نهایی
- **شناسه:** task-02
- **فایل‌های هدف:**
  - `inc/Forms/FormHandler.php`
  - `inc/Admin/SubmissionsManager.php`
  - `page-templates/page-contact.php`
  - `page-templates/page-recruitment.php`
  - `assets/js/live-filters.js`

## شروط پاس شدن (Pass Conditions)
- [x] **شرط 1:** ثبت امن فرم تماس، فرم استعلام سریع و فرم استخدام چندمرحله‌ای همراه با آپلود امن فایل
- [x] **شرط 2:** محافظت با توکن امنیتی Nonce و فیلد مخفی ضداسپم Honeypot
- [x] **شرط 3:** منوی اختصاصی در پیشخوان ادمین برای مشاهده، مدیریت و دانلود رزومه‌ها
- [x] **شرط 4:** ارسال ایمیل اطلاع‌رسانی به مدیر سایت پس از ثبت فرم

## راهنمای تست اتوماتیک
اسکریپت تست این تسک در `tests/test-task-02.php` قرار دارد و با دستور زیر اجرا می‌شود:
```bash
php temp/phase-08-ajax-filters-and-audit/tests/test-task-02.php
```

## نتیجه آزمون
- **وضعیت:** PASSED (سبز ۱۰۰٪)
- **تاریخ تایید:** 2026-11-15
