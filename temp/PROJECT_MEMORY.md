# PROJECT_MEMORY.md: حافظه زنده و وضعیت جاری پروژه (Active State)

> **قانون عملیاتی:** این فایل حافظه فعال هارنس است. قبل از شروع هر تسک خوانده شده و بلافاصله پس از اتمام هر تسک با نتایج تست‌ها و تصمیمات فنی به‌روزرسانی می‌شود.

---

## ۱. وضعیت جاری پروژه (Current Status)

- **فازهای تکمیل‌شده:** `Phase 1: زیرساخت هسته و دارایی‌ها` `[PASSED - 100%]` و `Phase 2: مهندسی داشبورد اختصاصی و Section Builder` `[PASSED - 100%]`
- **فاز جاری در دست اقدام:** `Phase 3: معماری داده‌ها، CPTها، تکسونومی‌ها و متاباکس‌های سازگار با دیتابیس زنده`
- **تسک جاری بعدی:** `Task 3.1: ثبت Native پست‌تایپ projects و تکسونومی‌های project_type و city`
- **پیشرفت کلی پروژه:** ۶ از ۲۴ تسک (۲۵٪)

---

## ۲. خلاصه دستاوردهای فاز ۲ (Custom Admin Dashboard & Section Builder)

1. **Task 2.1 `[PASSED]`:**
   - پنل داشبورد اختصاصی «عرفان صنعت» در پیشخوان وردپرس با ذخیره سریع ایجکس و اعتبارسنجی Nonce.
   - توابع کمکی `es_option()` و `es_set_option()` و `es_asset()` در `inc/Helpers.php` مجهز به کش استاتیک در حافظه و پشتیبانی از دات-نوتیشن.
2. **Task 2.2 `[PASSED]`:**
   - استقرار ۷ تب مدیریتی سراسری در `inc/Admin/views/tabs/` شامل اطلاعات عمومی، هدر، مگامنو، فوتر، اطلاعات تماس، شبکه‌های اجتماعی و اسکریپت‌های سفارشی با مقادیر فال‌بک استاتیک.
3. **Task 2.3 `[PASSED]`:**
   - پیاده‌سازی موتور `SectionManager.php` برای رندر پویای ۱۵ سکشن مستقل صفحه اصلی بر اساس ترتیب و فعال/غیرفعال‌سازی در پیشخوان ادمین.
   - پاس شدن موفق سوئیت تست جامع پایان فاز ۲ ([`temp/phase-02-custom-admin-dashboard/run-02-tests.php`](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/temp/phase-02-custom-admin-dashboard/run-02-tests.php)).

---

## ۳. جزئیات تسک بعدی در فاز ۳

- **تسک:** `Task 3.1: ثبت Native پست‌تایپ projects و تکسونومی‌های project_type و city (inc/PostTypes/Projects.php, inc/Taxonomies/ProjectTaxonomies.php)`
- **هدف:** ثبت کدهای Native برای CPT پروژه‌ها (`projects`) با اسلاگ `/projects/` بدون پیشوند، تکسونومی‌های `project_type` و `city`، ساختار Rewrite دسته‌های محصول (`product_cat`)، و فیلترهای تکسونومی و ستون کلید ترجمه `same_key_hrefl` در لیست ادمین.
