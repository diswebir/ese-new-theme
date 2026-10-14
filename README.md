# erfansanat-pro

قالب اختصاصی کلاسیک وردپرس برای **عرفان صنعت اصفهان** — [erfansanat.com](https://erfansanat.com)

> قالب کلاسیک PHP (بدون FSE / بدون `theme.json`)، راست‌چین، مبتنی بر Tailwind CSS، جاوااسکریپت خالص ES6+ و Swiper.js.
> جایگزین بومی: Elementor Pro، JetEngine، JetSmartFilters، JetSearch، JetTabs، Variation Swatches، WPC Product Quantity و افزونه hreflang.

قواعد معماری و قرارداد داده (کلیدهای متا، اسلاگ‌ها، ساختار تکرارشونده‌ها) در فایل [`rules.md`](rules.md) به‌صورت الزام‌آور ثبت شده است.

---

## ساختار پروژه

```
functions.php                 نقطه ورود: فقط require و boot
style.css                     هدر قالب (استایل‌ها از build تیلویند می‌آید)
header.php / footer.php       قالب پایه (header عنصر <main id="es-content"> را باز می‌کند)
index.php                     قالب پیش‌فرض وبلاگ/آرشیو/جستجو
inc/
  Bootstrap.php               ثابت‌ها، اتولودر PSR-4، اجرای ماژول‌ها
  Contracts/Bootable.php      اینترفیس ماژول‌ها
  Core/
    Setup.php                 پشتیبانی‌ها، منوها، سایز تصاویر، ووکامرس
    Assets.php                صف‌بندی دارایی‌ها (فرانت + ادمین)
    Optimizer.php             پاک‌سازی head و بهینه‌سازی دارایی‌ها
    HreflangManager.php       چاپ تگ‌های hreflang از متاهای hrefmeta_*
    ViewCounter.php           شمارنده‌های number-viewc / number2-viewc
    Format.php                قالب‌بندی اعداد فارسی
  Meta/
    Keys.php                  رجیستری کلیدهای قفل‌شده (قرارداد داده)
    Sanitizer.php             پاک‌سازی مقدار هر نوع فیلد
    MetaStore.php             خواندن/نوشتن متا با ساختار دقیق قبلی
    FieldRenderer.php         رندر تمام کنترل‌ها
    RepeaterField.php         رندر فیلدهای تکرارشونده (ساختار item-N)
    MetaBox.php               پایه متاباکس‌ها (nonce، سطح دسترسی، ذخیره)
    SharedMetaBoxes.php       باکس مشترک چندزبانه/سئو/بازدید
    AjaxSearch.php            جستجوی AJAX محصول/پروژه/ترم
  CPT/
    ProjectsCPT.php           پست‌تایپ projects + تاکسونومی‌های project_type و city
    ProjectMetaBoxes.php      متاباکس پروژه‌ها
    ProductMetaBoxes.php      متاباکس محصولات
    TermMetaBoxes.php         متافیلدهای تاکسونومی‌ها
assets/
  css/theme.css               خروجی build تیلویند (کامیت می‌شود)
  css/admin.css               رابط کاربری فیلدهای ادمین
  js/theme.js                 رفتار فرانت‌اند (بدون jQuery)
  js/admin.js                 رابط فیلدهای ادمین (بدون jQuery)
  vendor/swiper/              Swiper 11 (نسخه MIT، همراه با مجوز)
src/css/theme.css             منبع تیلویند
tools/lint-php.mjs            لینتر سینتکس PHP (بدون نیاز به باینری PHP)
```

---

## دستورات build

```bash
npm install        # یک‌بار
npm run dev        # حالت watch در توسعه
npm run build      # خروجی مینیفای‌شده برای پروداکشن
npm run lint:php   # بررسی سینتکس همه فایل‌های PHP
npm run check      # lint + build
```

خروجی کامپایل‌شده (`assets/css/theme.css`) در مخزن کامیت می‌شود تا قالب روی سروری بدون Node و بدون مرحله build اجرا شود.

---

## وضعیت فازها

| فاز | محدوده | وضعیت |
|---|---|---|
| ۱ | فایل‌های پایه، Setup، Assets، Optimizer، Hreflang، ViewCounter | ✅ انجام‌شده |
| ۲ | CPT پروژه‌ها + سیستم متاباکس بومی و فیلدهای تکرارشونده | ✅ انجام‌شده |
| ۳ | قالب‌های محتوا (`single-projects.php`، `single-product.php`، آرشیوها، سرچ، مگا منو) | در انتظار |
| ۴ | جایگزین JetSmartFilters (فیلترهای AJAX)، Variation Swatches، Quantity Rules | در انتظار |

---

## سازگاری داده

تمام کلیدهای متا، اسلاگ تاکسونومی‌ها و ساختار آرایه‌های تکرارشونده دقیقاً مطابق داده‌های موجود JetEngine خوانده و نوشته می‌شوند؛ با غیرفعال کردن افزونه‌های قبلی هیچ داده‌ای از دست نمی‌رود. فهرست کامل در [`rules.md`](rules.md) بخش ۲ آمده است.

## مجوز

GPL-2.0-or-later — Swiper با مجوز MIT در `assets/vendor/swiper/LICENSE`.
