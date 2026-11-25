# برنامه معماری و پیاده‌سازی سیستم حرفه‌ای مدیریت فونت و تایپوگرافی (`ese-new-theme`)

- **تاریخ:** 2026-11-25
- **وضعیت:** پیاده‌سازی و تایید شده
- **ماژول‌های کلیدی:**
  - `inc/Core/FontManager.php`
  - `assets/css/fonts.css`
  - `assets/fonts/custom/` (با `.htaccess` و `index.php` محافظ)
  - `inc/Core/AssetManager.php` و `inc/Core/Theme.php`
  - `inc/Admin/OptionsSchema.php`، `inc/Admin/ThemeOptions.php`، `inc/Admin/FieldRenderer.php`
  - `assets/js/admin-options.js` و `assets/css/admin-options.css`
  - `tests/FontManagementSystemTest.php`

## خلاصه معماری
1. تمامی فایل‌های فونت سفارشی در `assets/fonts/custom/{slug}/` ذخیره می‌شوند و در دیتابیس صرفاً مسیر نسبی پوسته (`assets/fonts/...`) نگهداری می‌شود.
2. فایل `assets/css/fonts.css` مسئول بارگذاری `@font-face` فونت پیش‌فرض `Vazirmatn` با مسیر نسبی `../fonts/` است و تنها زمانی که `Vazirmatn` در یکی از بخش‌های سایت فعال باشد enqueue می‌شود.
3. `AssetManager::outputPreloadHints()` به‌صورت هوشمند تنها فایل‌های `.woff2` مربوط به فونت‌های فعال را Preload می‌کند.
4. تب مستقل **«تایپوگرافی و فونت‌ها»** در پنل ادمین امکان آپلود فونت متغیر و چندوزنی، تنظیم فونت مجزا برای ۹ بخش سایت + پیشخوان ادمین، و تعریف فونت برای کلاس‌ها و سلکتورهای خاص CSS را با فیلتر امنیتی ضد تزریق CSS فراهم می‌کند.
