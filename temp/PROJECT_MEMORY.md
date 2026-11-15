# PROJECT_MEMORY.md: حافظه زنده و وضعیت جاری پروژه (Active State)

> **قانون عملیاتی:** این فایل حافظه فعال هارنس است. قبل از شروع هر تسک خوانده شده و بلافاصله پس از اتمام هر تسک با نتایج تست‌ها و تصمیمات فنی به‌روزرسانی می‌شود.

---

## ۱. وضعیت جاری پروژه (Current Status)

- **مرحله کنونی:** `Phase 3: معماری داده‌ها، CPTها، تکسونومی‌ها و متاباکس‌های سازگار با دیتابیس زنده`
- **آخرین تسک پاس‌شده:** `Task 3.2: ساخت متاباکس‌های اختصاصی محصولات سازگار ۱۰۰٪ با کلیدهای دیتابیس JetEngine` `[PASSED]`
- **تسک جاری بعدی:** `Task 3.3: ساخت متاباکس اختصاصی پروژه‌ها، ترم متای product_cat و متای چندزبانه Hreflang و شمارنده بازدید`
- **وضعیت فاز ۳:** ۲ از ۳ تسک تکمیل شده (۶۶٪)
- **پیشرفت کل پروژه:** ۸ از ۲۴ تسک (۳۳.۳٪)

---

## ۲. خلاصه دستاوردهای فاز ۳ تا این لحظه

- **Task 3.1 `[PASSED]`:**
  - ثبت Native CPT پروژه‌ها (`projects`) با اسلاگ `/projects/`.
  - ثبت تکسونومی‌های `project_type` و `city` با فیلترهای ادمین.
  - فیلتر ری‌رایت دسته‌بندی محصولات روی `/product_cat/.../`.
  - ستون‌های کلید ترجمه `same_key_hrefl` و بازدید `number2-viewc`.
- **Task 3.2 `[PASSED]`:**
  - ساخت ماژول `ProductMetaboxes.php` برای مدیریت ۱۲ کلید متای صنعتی و تجاری و ۴ تکرارشونده اختصاصی.
  - سازگاری کامل با فرمت‌های ذخیره‌سازی JetEngine (سریالایز PHP و آرایه‌های JSON).

---

## ۳. گام بعدی (Next Step)

اجرای چرخه تسک ۳.۳:
- ایجاد `inc/Admin/ProjectMetaboxes.php`:
  - گالری تصاویر ۵ تایی پروژه‌ها با کلیدهای `second-image` تا `six-image` (دقت به املای `foure-image`).
  - تاریخ تحویل پروژه `finish-pro-time`.
  - محصولات مرتبط `mortabet_mahsole_2`.
- ایجاد `inc/Admin/TaxonomyMetaboxes.php`:
  - تصویر شاخص `thumbnail` و سوالات متداول `faq` روی ترم‌های تکسونومی `product_cat`.
- ایجاد متاباکس Hreflang چندزبانه (`hrefmeta_fa`, `hrefmeta_en`, `hrefmeta_ar`, `same_key_hrefl`) و مدیریت شمارنده بازدید `number2-viewc`.
- اجرای تست `test-task-03.php` و سوئیت آزمون پایان فاز ۳ ([`run-03-tests.php`](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/temp/phase-03-cpt-and-legacy-meta/run-03-tests.php)).
