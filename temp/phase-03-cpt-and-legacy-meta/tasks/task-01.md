# Task 3.1: ثبت Native پست‌تایپ projects و تکسونومی‌های project_type و city

## مشخصات تسک
- **فاز:** Phase 3: معماری داده‌ها، CPTها، تکسونومی‌ها و متاباکس‌های سازگار با دیتابیس زنده
- **شناسه:** task-01
- **فایل‌های هدف:**
  - `inc/PostTypes/Projects.php`
  - `inc/Taxonomies/ProjectTaxonomies.php`

## شروط پاس شدن (Pass Conditions)
- [x] **شرط 1:** ثبت CPT projects با اسلاگ /projects/ بدون پیشوند
- [x] **شرط 2:** ثبت تکسونومی‌های project_type و city با قابلیت فیلتر در لیست ادمین
- [x] **شرط 3:** تنظیم ساختار rewrite برای دسته‌بندی محصولات به صورت /product_cat/.../
- [x] **شرط 4:** اضافه شدن ستون کلید ترجمه same_key_hrefl و فیلترهای تکسونومی به جدول ادمین

## راهنمای تست اتوماتیک
اسکریپت تست این تسک در `tests/test-task-01.php` قرار دارد و با دستور زیر اجرا می‌شود:
```bash
php temp/phase-03-cpt-and-legacy-meta/tests/test-task-01.php
```
