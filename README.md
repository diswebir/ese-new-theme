# عرفان صنعت اصفهان — Erfan Sanat Pro

قالب **کلاسیک** وردپرس برای «عرفان صنعت اصفهان» (erfansanat.com) — تولیدکننده و مجری نورپردازی شهری و المان‌های نوری اختصاصی.

۱۰۰٪ PHP کلاسیک (بدون بلاک‌تم / FSE — بدون `theme.json` و `templates/*.html`) با کلاس‌های OOP و PSR-4 در `inc/`. تمام قابلیت‌هایی که قبلاً با Elementor Pro، JetEngine، JetSmartFilters، JetSearch، JetTabs، Variation Swatches، WPC Product Quantity و افزونه‌های hreflang ساخته شده بودند، به‌صورت بومی در خود قالب پیاده‌سازی شده‌اند — **بدون هیچ افزونهٔ اضافی**.

## سازگاری با دیتابیس فعلی

همهٔ ساختارهای موجود دقیقاً حفظ شده‌اند (از جمله املای اصلی کلیدها):

- CPT ‏`projects`‏ (rewrite ‏`projects`) و تاکسونومی‌های `project_type` و `city`
- متای پروژه: `second-image`، `three-image`، `foure-image`، `five-image`، `six-image`، `finish-pro-time`، `mortabet_mahsole_2`
- متای محصول: `gs1_id`، `national_code`، `hs_id`، `isic_id`، `cpc_id`، `product_id`، `zireonvan`، `english_titl`، `before-sale-c`، `true_sale`، `product-catalog-file`، `galerry_produ`، `project-ids`، `usage_countr`
- ریپیترهای فرمت JetEngine (`item-0`…) برای فیچرها، کاربردها و FAQ
- شمارندهٔ بازدید دوگانه (`number-viewc` + آینهٔ `number2-viewc`) و متای hreflang مشترک (`hrefmeta_en/ar/fa`)

## نصب

```bash
# روش ۱ — zip آماده
node tools/package.mjs        # → erfansanat-pro.zip
# سپس در پیشخوان: نمایش → قالب‌ها → افزودن قالب → بارگذاری

# روش ۲ — مستقیم در پوشهٔ قالب‌ها
git clone <repo> wp-content/themes/erfansanat-pro
```

نیازمندی‌ها: WordPress ≥ 6.5 (تست‌شده تا 7.1)، PHP ≥ 8.1، ووکامرس (اختیاری — قالب بدون آن هم کار می‌کند).

اسет‌های بیلدشده (`assets/css/*.css`، `assets/js/*.min.js`، فونت‌ها) کامیت شده‌اند — سرور تولید نیازی به Node ندارد.

## توسعه

```bash
npm install
npm run build        # بیلد کامل اسет‌ها (فونت + CSS + JS)
npm run lint:php     # لینت نحوی همهٔ فایل‌های PHP با PHP 8.4 واقعی (php-wasm)
npm run check        # لینت + بیلد
npm run preview      # پیش‌نمایش استاتیک طراحی (preview-dist — در zip نیست)
npm run zip          # ساخت erfansanat-pro.zip
```

## معماری

| لایه | مسیر | مسئولیت |
|---|---|---|
| هسته | `inc/Core/` | بوت‌استرپ تم، کانتینر سرویس، لودر قالب، اسет‌ها، template tags |
| راه‌اندازی | `inc/Setup/` | theme supports، منوها، سایز تصاویر، سایدبارها، پاک‌سازی |
| داده | `inc/Data/` | CPT/تاکسونومی، اسکیمای متا، ریپیتر، شمارندهٔ بازدید، ابزار یکپارچگی |
| محتوا | `inc/Content/` | صفحه اصلی، آرشیو/تکی پروژه، فیلترهای ایجکس، جستجوی زنده، فرم‌های لید |
| فروشگاه | `inc/Commerce/` | یکپارچه‌سازی ووکامرس، بج‌ها، شمارش معکوس فروش، سواچ، تب‌ها، مینی‌کارت |
| مدیریت | `inc/Admin/` | داشبورد + متاباکس‌های پروژه/محصول/ترم با ریپیتر تب‌دار |
| سئو | `inc/Seo/` | متا، اسکیمای JSON-LD، hreflang |
| کارایی | `inc/Performance/` | بهینه‌سازی اسет‌ها، حذف jQuery Migrate |

قالب‌ها در ریشه (`header.php`، `front-page.php`، `single-projects.php`، `woocommerce/…`) و پارش‌ها در `templates/parts/` قرار دارند. فرانت‌اند: RTL فارسی، Tailwind CSS v4، جاوااسکریپت Vanilla ES6+ (صفر jQuery در اسکریپت‌های اختصاصی)، Swiper.

## مجوز

Proprietary — © عرفان صنعت اصفهان
