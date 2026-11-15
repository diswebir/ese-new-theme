# PROJECT_MEMORY.md: حافظه زنده و وضعیت جاری پروژه (Active State)

> **قانون عملیاتی:** این فایل حافظه فعال هارنس است. قبل از شروع هر تسک خوانده شده و بلافاصله پس از اتمام هر تسک با نتایج تست‌ها و تصمیمات فنی به‌روزرسانی می‌شود.

---

## ۱. وضعیت جاری پروژه (Current Status)

- **مرحله کنونی:** `Phase 4: تبدیل هدر، مگامنو، منوی موبایل و فوتر استاتیک`
- **آخرین تسک پاس‌شده:** `Task 3.3: ساخت متاباکس اختصاصی پروژه‌ها، ترم متای product_cat و متای چندزبانه Hreflang و شمارنده بازدید` `[PASSED]`
- **وضعیت فاز ۳:** ۳ از ۳ تسک تکمیل شد (۱۰۰٪) `[PASSED]`
- **پیشرفت کل پروژه:** ۹ از ۲۴ تسک (۳۷.۵٪)

---

## ۲. خلاصه دستاوردهای فاز ۳ (معماری داده‌ها، CPTها و متاباکس‌های زنده)

- **Task 3.1 `[PASSED]`:**
  - ثبت Native CPT پروژه‌ها (`projects`) با اسلاگ `/projects/`.
  - ثبت تکسونومی‌های `project_type` و `city` با فیلترهای ادمین.
  - فیلتر ری‌رایت دسته‌بندی محصولات روی `/product_cat/.../`.
  - ستون‌های کلید ترجمه `same_key_hrefl` و بازدید `number2-viewc`.
- **Task 3.2 `[PASSED]`:**
  - ساخت ماژول `ProductMetaboxes.php` برای مدیریت ۱۲ کلید متای صنعتی و تجاری و ۴ تکرارشونده اختصاصی.
  - سازگاری کامل با فرمت‌های ذخیره‌سازی JetEngine (سریالایز PHP و آرایه‌های JSON).
- **Task 3.3 `[PASSED]`:**
  - ساخت ماژول `ProjectMetaboxes.php` با گالری ۵ تایی (`second-image` تا `six-image` با کلید تاریخی `foure-image`)، تاریخ تحویل `finish-pro-time` و محصولات مرتبط `mortabet_mahsole_2`.
  - ثبت متای چندزبانه Hreflang (`hrefmeta_fa`, `hrefmeta_en`, `hrefmeta_ar`, `same_key_hrefl`) و شمارنده بازدید `number2-viewc`.
  - ساخت ماژول `TaxonomyMetaboxes.php` برای فیلدهای سفارشی `thumbnail` و تکرارشونده `faq` (با زیرفیلدهای `name_question` و `answer_question`) روی دسته‌بندی محصولات `product_cat`.
  - پاس شدن ۱۰۰٪ تست‌های آزمون جامع پایان فاز ۳ (`run-03-tests.php`).

---

## ۳. ورود به Phase 4: تبدیل هدر، مگامنو، منوی موبایل و فوتر استاتیک

### تسک‌های فاز ۴:
1. **Task 4.1:** برش هدر دسکتاپ، هدر موبایل و فوتر استاتیک از `index.html` و تبدیل به `header.php`, `footer.php`, `template-parts/header/site-header.php`, `template-parts/footer/site-footer.php`. اتصال به `es_option()`, تزریق خودکار متای سئو و تگ‌های Hreflang.
2. **Task 4.2:** پیاده‌سازی Custom Nav Walkers در `inc/Navigation/` (`MegaMenuWalker.php`, `MobileMenuWalker.php`) با حفظ ۱۰۰٪ ساختار DOM، اتریبیوت‌های تیل‌ویند و منوی کشویی موبایل.
3. **تست جامع فاز ۴:** اجرای `temp/phase-04-header-footer-navigation/run-04-tests.php`.
