# Task 3.2: ساخت متاباکس‌های اختصاصی محصولات سازگار ۱۰۰٪ با کلیدهای دیتابیس JetEngine

## مشخصات تسک
- **فاز:** Phase 3: معماری داده‌ها، CPTها، تکسونومی‌ها و متاباکس‌های سازگار با دیتابیس زنده
- **شناسه:** task-02
- **فایل‌های هدف:**
  - `inc/Admin/ProductMetaboxes.php`
  - `inc/Core/Theme.php`

## شروط پاس شدن (Pass Conditions)
- [x] **شرط 1:** پشتیبانی از شناسه‌های صنعتی gs1_id, national_code, hs_id, isic_id, cpc_id
- [x] **شرط 2:** پشتیبانی از کلیدهای zireonvan, english_titl, true_sale, product-catalog-file
- [x] **شرط 3:** مدیریت گالری اختصاصی galerry_produ با پشتیبانی از چند تصویر
- [x] **شرط 4:** مدیریت تکرارشونده‌های product-feature, product-feature2_copy (vaule_of_variable), usage_product, faq
- [x] **شرط 5:** عدم تخریب ساختارهای ذخیره‌شده فعلی هنگام ویرایش و ذخیره مجدد

## راهنمای تست اتوماتیک
اسکریپت تست این تسک در `tests/test-task-02.php` قرار دارد و با دستور زیر اجرا می‌شود:
```bash
php temp/phase-03-cpt-and-legacy-meta/tests/test-task-02.php
```
