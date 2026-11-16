# راهنمای توسعهٔ قالب سانیرما (برای توسعه‌دهندگان)

این سند برای کسی است که می‌خواهد **کد قالب را تغییر بدهد یا قابلیت جدید اضافه کند**. معماری، قواعد و ابزارهای پروژه اینجا مستند شده‌اند.

---

## نمای کلی معماری

سانیرما یک قالب کلاسیک PHP وردپرس است (نه FSE/Block Theme) با این تصمیم‌های معماری:

| تصمیم | دلیل |
|---|---|
| **بدون وابستگی به افزونه** | ووکامرس «وابستگی نرم» است: `function_exists()` گاردها همه‌جا |
| **بدون درخواست خارجی** | فونت‌ها و تصاویر باندل؛ صفر Google Fonts / CDN |
| **Tailwind (CSS کامپایل‌شده)** | `assets/css/tailwind.css` از قبل کامپایل شده — کلاس‌های utility در قالب‌ها |
| **پنل تنظیمات اختصاصی** | `inc/options-schema.php` → اسکیما-محور؛ رندر خودکار |
| **داده‌ی دمو با JSON** | `assets/demo/demo-content.json` + ایمپورتر idempotent |
| **تست پذیری** | ۴۰۴ تست pytest + اجراکنندهٔ PHP روی سایت واقعی SQLite |

---

## ساختار فایل‌ها

```
sanirma/
├── style.css              ← فقط هدر قالب (استایل‌ها در assets/css)
├── rtl.css                ← اصلاحات ریز RTL
├── functions.php          ← بوت‌استرپ: ثابت‌ها + require همهٔ inc/
├── inc/
│   ├── options-schema.php ← 🧠 تمام تنظیمات: ۱۷ تب، ۴۰۰+ فیلد (اسکیما)
│   ├── options.php        ← لایهٔ ذخیره: sanirma_opt() / sanirma_rows() / کش
│   ├── sales-team.php     ← قابلیت پرسنل فروش (۶.۱.۰)
│   ├── demo-content.php   ← درون‌ریز دمو (idempotent)
│   ├── dynamic-css.php    ← متغیرهای CSS از تنظیمات رنگ
│   ├── template-helpers.php ← sanirma_section_heading(), sanirma_button()…
│   ├── icons.php + icons-data.php ← کتابچهٔ ۵۰+ آیکون SVG inline
│   ├── form-builder.php   ← فرم‌ساز چندمرحله‌ای
│   ├── woocommerce.php    ← سازگارسازی ووکامرس (وابستگی نرم)
│   ├── wc-cart-adapter.php / wc-checkout-ajax.php / cart.php
│   ├── seo.php + seo-metabox.php ← دادهٔ ساخت‌یافته + متاباکس سئو
│   ├── performance.php / analytics.php / fonts.php / enqueue.php
│   ├── post-types.php     ← CPTها: sanirma_package/project/service/faq
│   ├── metaboxes.php / nav-walker.php / setup.php / color.php
│   └── admin/             ← پنل: dashboard.php (رندر+ذخیره) / fields.php (کنترل‌ها)
│                            tools.php (درون‌ریزی/بکاپ) / leads.php / seo-audit.php
├── template-parts/        ← cards/ home/ parts/ (کارت‌ها و سکشن‌های تکرارشونده)
├── templates/             ← قالب‌های برگه: template-home/contact/about/cart/faq
├── woocommerce/           ← override قالب WC (مثل content-product.php)
├── assets/
│   ├── css/               ← tailwind.css (کامپایل) + theme.css + woocommerce.css + admin.css
│   ├── js/                ← theme.js (فرانت) / admin.js (پنل) / woo-cart.js
│   ├── demo/              ← demo-content.json + images/ (۳۶ فایل باندل)
│   └── fonts/             ← وزیرمتن + لاله‌زار (woff2)
├── docs/                  ← همین مستندات
├── development/           ← artifacts توسعه (git bundle — از انتشار واقعی حذف‌شدنی)
└── tests/                 ← python/ (pytest) + php/
```

---

## قواعد کدنویسی

- **استایل:** تورینگ WP (tab، آرایهٔ چندخطی، `space` بعد از کاما). فایل‌ها با PHPCS بررسی می‌شوند.
- **امنیت:** هر خروجی با `esc_html/esc_attr/esc_url/wp_kses` — ورودی‌ها با توابع `sanitize_*` (نمونهٔ زنده: ذخیرهٔ ریپیتر در `inc/admin/dashboard.php::sanirma_handle_save()`).
- **PHP 7.4+:** از سینتکس ۸-اختصاصی (enum، readonly، named args اجباری) استفاده نشده تا روی هاست‌های قدیمی‌تر هم اجرا شود؛ arrow function هم نیست (سازگاری).
- **رشته‌ها فارسی مستقیم** در کد (متن‌های UI بدون gettext wrap) — این پروژه تک‌زبانه است.
- **هر قابلیت جدید باید تست داشته باشد** — بدون تست سبز، ادعای «کار می‌کند» پذیرفته نیست.

---

## سیستم تنظیمات (قلب قالب)

### افزودن یک تنظیم جدید

1. در `inc/options-schema.php` داخل تب/پنل مناسب اضافه کنید:
   ```php
   'my_new_option' => array(
       'type'    => 'text',           // text|textarea|toggle|color|select|range|image|icon|repeater|…
       'label'   => 'برچسب فارسی',
       'default' => 'مقدار پیش‌فرض',
       'width'   => 'half',           // اختیاری
       'desc'    => 'توضیح زیر فیلد', // اختیاری
   ),
   ```
2. تمام. پنل خودش رندر می‌کند، ذخیره/پاک‌سازی خودکار است (`sanirma_handle_save()`) و مقدار با `sanirma_opt('my_new_option')` در قالب خوانده می‌شود.

### افزودن ریپیتر (مثل پرسنل فروش)

الگو را از پنل «پرسنل فروش» کپی کنید: `type => repeater` + `fields` (زیرفیلدها: text/image/icon/select/color) + `title_field` + اختیاری `min_rows/max_rows`. سمت فرانت با `sanirma_rows('key')` بخوانید و `sanirma_row($row,'sub')`.

### لایهٔ کش گزینه‌ها

`sanirma_options()` نتیجهٔ merge (پیش‌فرض + ذخیره) را در static کش می‌کند. **بعد از هر `sanirma_update_options()` کش خودکار invalid می‌شود** (`sanirma_options_flush_cache()` — رفع‌شده در ۶.۱.۰). اگر خارج از این توابع مستقیم `update_option('sanirma_options',…)` زدید، حتماً flush را صدا بزنید.

---

## افزودن قابلیت جدید — چک‌لیست کامل (مثال: پرسنل فروش)

این دقیقاً مراحلی است که برای «پرسنل فروش» رفته شد — الگوی تکرارشوندهٔ پروژه:

1. **اسکیما** — فیلدها در `options-schema.php` (+ مقدار پیش‌فرض معقول).
2. **منطق/رندر** — فایل `inc/inc-<feature>.php` + require در `functions.php`.
3. **قالب** — فراخوانی در `templates/template-*.php` یا `template-parts/`.
4. **آیکون** — اگر آیکون جدید لازم است: `inc/icons-data.php` (فرمت: viewBox + path).
5. **JS پنل** — اگر رفتار ادمین جدید لازم است: `assets/js/admin.js` + i18n در `dashboard.php`.
6. **دمو** — داده در `assets/demo/demo-content.json` + seed در `sanirma_import_seed_options()`.
7. **تست** — `tests/python/test_<feature>.py` (الگو: تست اسکیما + تست پنل + تست فرانت + تست ذخیره + تست ایمنی + تست درون‌ریزی).
8. **مستند** — `docs/<FEATURE>-FA.md` + لینک در README-FA.
9. **نسخه** — `SANIRMA_VERSION` در functions.php + `Version:` در style.css + CHANGELOG.

---

## درون‌ریز دمو — چگونه کار می‌کند

- داده: `assets/demo/demo-content.json` (بسته‌بندی از محتوای زندهٔ دمو).
- جریان `sanirma_import_demo_content($with_images, $reset)`:
  1. **seed تنظیمات اول!** (`sanirma_import_seed_options()` — رنگ‌ها/متن‌ها/پرسنل قبل از هر چیز اعمال می‌شوند)
  2. پست‌ها (packages/projects/services/faq/articles) — idempotent بر اساس slug
  3. محصولات ووکامرس — با WC CRUD (قیمت/SKU/موجودی)
  4. تصاویر — همه محلی: `sanirma_sideload_image()` فایل را از `assets/demo/images/` به رسانه کپی می‌کند (نگاشت `sanirma_media_map`)
  5. برگه‌ها + برگه‌های WC گم‌شده + منو + flush rewrite
- **قاعده:** درون‌ریزی هرگز نباید به اینترنت وابسته باشد — تصویر جدید لازم؟ داخل `assets/demo/images/` بگذار و در JSON با مسیر `/assets/demo/images/x.jpg` ارجاع بده.

---

## ووکامرس — الگوی «وابستگی نرم»

```php
if ( function_exists( 'sanirma_wc_active' ) && sanirma_wc_active() ) { /* کد WC */ }
```

- قالب بدون WC بالا می‌آید؛ لینک‌های فروشگاه از منو/فوتر فیلتر می‌شوند (`sanirma_nav_strip_wc_pages_when_off`).
- همهٔ دیتای محصول از API رسمی (`wc_get_product`, CRUD) — نه SQL مستقیم، تا با HPOS سازگار بماند.

---

## بسته‌بندی و انتشار

هرگز دستی zip نسازید. اسکریپت بسته‌بندی رسمی:

```bash
bash /home/z/my-project/scripts/build-final-package.sh
```

این اسکریپت:
1. پوشهٔ `sanirma/` را stage می‌کند (بدون .git/node_modules/__pycache__)
2. مستندات + git bundle را داخل همان پوشهٔ `sanirma/` قرار می‌دهد
3. zip می‌سازد که **ریشه‌اش دقیقاً پوشهٔ sanirma است** (نصب‌پذیر در WP)
4. **اعتبارسنجی خودکار:** zip را باز می‌کند، شبیه‌سازی منطق `Theme_Upgrader::check_package()` وردپرس را اجرا می‌کند (پوشهٔ تک + style.css در سطح اول + هدر معتبر). اگر ساختار غلط باشد، build با خطا متوقف می‌شود.

> **درس آموختهٔ مهم (باگ v6.0.0):** بستهٔ قبلی zip ریشهٔ `sanirma-v6.0.0-woo/` داشت (پوشهٔ قالب یک سطح عمیق‌تر + فایل‌های اضافی در ریشه) → وردپرس خطای «style.css کم دارد» می‌داد. قاعدهٔ طلایی: **هیچ‌وقت چیزی خارج از پوشهٔ sanirma در ریشهٔ zip نگذارید** — و همیشه اعتبارسنجی نصب را اجرا کنید.

---

## تست‌ها

راهنمای کامل در [TESTING-FA.md](TESTING-FA.md). خلاصه:

```bash
cd tests/python && python3 -m pytest -q          # ۴۰۴ تست
bash /home/z/my-project/scripts/run-all-tests.sh # سوئیت کامل + اعتبارسنجی بسته
```

---

## سؤالات متداول توسعه

**قالب FSE نمی‌شود؟** رابط کاربری کامل با پنل اختصاصی بهتر از Block Editor برای این مورد استفاده (کاربر غیرتکنیکال) پاسخ می‌دهد؛ تبدیل به FSE مهاجرت بزرگ است و در نقشهٔ راه نیست.

**می‌توانم Tailwind را دوباره کامپایل کنم؟** بله — `assets/css/src` سورس هست؛ خروجی باید در `assets/css/tailwind.css` بشیند و حجمش (~۲۰۰KB) قابل قبول بماند. کلاس‌های سفارشی (bg-night-900 و…) تعریفشان در سورس است.

**چرا SQLite برای تست؟** بستر CI سبک و بدون سرویس MySQL — سایت تست واقعی با PHP built-in server اجرا می‌شود (روتر: `sandbox/router.php`).
