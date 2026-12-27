# گزارش نهایی ممیزی و رفع باگ‌ها (`new-bugs.md`)

- **تاریخ:** `2026-12-22` (تکمیل رفع و راستی‌آزمایی: `2026-12-27`)
- **روش بررسی:** ۵ متخصص موازی (هسته/امنیت وردپرس، دیتابیس/ادمین، ووکامرس، جاوااسکریپت/تعامل کاربر، تمپلیت‌ها/RTL CSS) + تست‌های خودکار، بررسی نحوی، ساخت دارایی‌ها و بررسی دود زنده مرورگر.
- **مجموع یافته‌های یکتا و تأییدشده در کد:** **۴۱ باگ** (`2 CRITICAL` | `13 HIGH` | `16 MEDIUM` | `10 LOW`) — **۴۱/۴۱ رفع شد**.
- **نتایج راستی‌آزمایی نهایی:**
  - `php -l` روی فایل‌های PHP ویرایش‌شده و جدید: **۰ خطا**
  - `node --check` روی همه فایل‌های غیرمینفای `assets/js/*.js`: **۰ خطا**
  - `node scripts/build-assets.mjs` و `npm run check:css`: **موفق** (`assets/css/styles.css is up to date.`)
  - `php tests/StorefrontCssSplitTest.php`: **PASS** (`missing: 0, unexpected: 0` پس از همگام‌سازی دلتای انتقال قوانین `NB-15`)
  - `php tests/NewBugsAuditFixesTest.php`: **PASS** (تست‌های رگرسیون `NB-01` تا `NB-41`)
  - `php tests/run-all.php`: **`121 passed, 0 skipped, 0 failed (total 121)`**
  - **بررسی زنده مرورگر (`http://ese-new-theme.test/`):** در دسترس (`HTTP 200`)، **۰ خطای کنسول** و **۰ خطای/هشدار PHP** در صفحات `/`, `/?s=نورپردازی&post_type=projects`, `/shop/`, `/product/ilumina-lighting-element/`, `/projects/` (دسکتاپ `1280×800` و موبایل `390×844`) و `/blog/`. تعویض تب مگامنو و جستجوی inline تایید شد. (در تنظیمات فعلی سایت محلی، دکمه سبد خرید در هدر و حالت ویدیویی هیرو `data-scene-is-video="false"` فعال نبودند.)

---

## CRITICAL — بحرانی (۲/۲ رفع‌شده)

- **`NB-01`** `[امنیت/هسته]` `inc/PostTypes/SiteReports.php` — دسترسی نقش‌های غیرمدیر (`edit_posts`/`edit_post`) به CPT گزارش خطا و افشای PII کاربران. **[رفع شد: `map_meta_cap => false` و محدودیت کامل به `manage_options`]**
- **`NB-02`** `[ووکامرس/نحوی-اجرایی]` `woocommerce/cart/cart.php` — استفاده از متغیر تعریف‌نشده `$productName` به‌جای `$cartItemName` روی آیتم‌های سبد خرید. **[رفع شد]**

---

## HIGH — بالا (۱۳/۱۳ رفع‌شده)

- **`NB-03`** `[هسته/کش]` `inc/Core/CacheManager.php` — بازنشانی پنجره ۶۰ ثانیه‌ای TTL در fallback ترنزینت `increment()`. **[رفع شد: ساختار پنجره ثابت `['count' => ..., 'exp' => ...]` و `max(1, $exp - $now)`]**
- **`NB-04`** `[دیتابیس/ادمین]` `inc/Admin/ThemeOptions.php` — نشت `mobile_menu_call_custom_url` به مانیفست برگه‌ها. **[رفع شد: فیلتر به کلیدهای `page_url_*` دارای `target_type` یا `target_template`]**
- **`NB-05`** `[تعامل/AJAX]` `assets/js/live-filters.js`, `assets/js/main.js`, `assets/js/single-product.js` — پرتاب خطا روی `!res.ok` پیش از خواندن JSON خطا. **[رفع شد: پارس JSON در پاسخ‌های `!res.ok` هنگام JSON بودن `content-type` و نمایش پیام سرور]**
- **`NB-06`** `[ووکامرس]` `woocommerce/cart/cart.php` — نبود کلاس `.coupon` دور فیلد کد تخفیف. **[رفع شد]**
- **`NB-07`** `[ووکامرس]` `assets/js/main.js` — عدم همگام‌سازی بج/مودال سبد با رویدادهای `updated_wc_div`/`updated_cart_totals`/`wc_cart_emptied` و صفحات `/cart/` و `/checkout/`. **[رفع شد: افزودن لیسنرها، `syncPageAfterModalMutation()` و کنترل race در `scheduleRefreshedFragments()`]**
- **`NB-08`** `[ووکامرس]` `woocommerce/single-product.php`, `template-parts/product/summary.php`, `assets/js/single-product.js` — نبود `#product-ID`/کلاس `product` و لیسنر `found_variation`/`reset_data`. **[رفع شد: همگام‌سازی تصویر، SKU، قیمت، وضعیت موجودی و دکمه استعلام ناموجود متغیر]**
- **`NB-09`** `[ووکامرس/UI]` `woocommerce/myaccount/navigation.php`, `assets/js/main.js` — حذف نشدن کلاس‌های پس‌زمینه غیرفعال هنگام انتخاب تب‌های داشبورد. **[رفع شد: پاک‌سازی `bg-slate-50/70`/`lg:bg-transparent` و استایل بج]**
- **`NB-10`** `[فرانت‌اند/جستجو]` `inc/Ajax/SearchHandler.php`, `assets/js/main.js`, `template-parts/header/site-header.php` — عدم نمایش مقالات وبلاگ شمارش‌شده در نتایج جستجو. **[رفع شد: افزودن بخش مقالات با شرط `$searchScope === 'all'` و مرتب‌سازی `usort($posts, ...)`]**
- **`NB-11`** `[فرانت‌اند/تعامل]` `page-templates/page-recruitment.php`, `template-parts/header/site-header.php`, `assets/js/main.js` — بی‌اثر بودن دکمه «ورود سریع» در صفحه استخدام. **[رفع شد: بارگذاری مودال ورود در صفحه استخدام + fallback به `data-auth-fallback-url`]**
- **`NB-12`** `[فرانت‌اند/موبایل]` `assets/js/main.js` — تداخل کشوی موبایل و مودال سبد خرید و نبود `Escape` برای کشو. **[رفع شد: بستن کشو پیش از بازکردن سبد، مدیریت `Escape` و آزادسازی مشترک اسکرول]**
- **`NB-13`** `[چیدمان/CSS]` `header.php`, `footer.php`, `assets/css/src/custom-theme.css` — محصور شدن مودال‌ها در `z-10` و هم‌پوشانی `#ese-site-report-fab` (`z-index: 9990`). **[رفع شد: حذف `z-10` از wrapper اصلی و کاهش `z-index` دکمه گزارش به `35`]**
- **`NB-14`** `[چیدمان/تمپلیت]` `home.php`, `archive-projects.php`, `page-templates/{page-recruitment,page-warranty,page-services}.php` — نبود فاصله بالایی زیر هدر ثابت در صفحات بدون هیرو یا صفحه‌بندی‌شده. **[رفع شد: اعمال `pt-28 ... lg:pt-36` مشروط و `$hasRenderedFirst`]**
- **`NB-15`** `[CSS/معماری]` `assets/css/theme-components.css`, `assets/css/src/custom-theme.css`, `tests/StorefrontCssSplitTest.php` — محدود بودن قوانین فشرده‌سازی هدر (`1024px–1279px`) و `section#contact` به `theme-components.css`. **[رفع شد: انتقال به `custom-theme.css` و همگام‌سازی دلتای تست split]**

---

## MEDIUM — متوسط (۱۶/۱۶ رفع‌شده)

- **`NB-16`** `[هسته/کش]` `inc/Core/Theme.php`, `inc/Core/CacheManager.php`, `inc/Ajax/FilterHandler.php`, `inc/PostTypes/SiteReports.php` — اتکا به `get_post_type($postId)` در `deleted_post`. **[رفع شد: پذیرش ۲ آرگومان و اولویت با `$post->post_type`]**
- **`NB-17`** `[هسته/PHP8]` `inc/Core/FontManager.php` — تبدیل `(string) false` به `''` در پرچم‌های قوانین فونت. **[رفع شد: افزودن `isTruthyFlag()`]**
- **`NB-18`** `[امنیت/PHP8]` `inc/Forms/FormHandler.php` — احتمال `TypeError` روی ارسال آرایه‌ای `$_FILES['resume']`. **[رفع شد: اعتبارسنجی `is_string`/`is_scalar` و بازگرداندن 400 JSON]**
- **`NB-19`** `[سئو]` `inc/SEO/SchemaManager.php`, `inc/SEO/MetaManager.php` — آدرس تکراری `/page/N/page/N/` در اسکیما و canonical. **[رفع شد: حذف `/page/\d+` انتهایی پیش از الحاق صفحه]**
- **`NB-20`** `[سئو]` `inc/SEO/SchemaManager.php` — خروجی پیش‌فرض `JobPosting` هنگام غیرفعال/خالی بودن `recruit_jobs`. **[رفع شد: رعایت `recruit_jobs_enabled` و `es_resolve_repeater_rows`]**
- **`NB-21`** `[ادمین/فونت]` `inc/Core/FontManager.php` — بارگذاری نشدن `@font-face` فونت‌های داخلی در `all_admin`. **[رفع شد: الحاق `buildBuiltinFontsCss($options)` در `buildAdminTypographyCss()`]**
- **`NB-22`** `[دیتابیس/تنظیمات]` `inc/Helpers.php` — ارسال `[]` به‌جای `null` در `es_rows()`. **[رفع شد: تغییر امضا به `?array $default = null`]**
- **`NB-23`** `[دیتابیس/متاباکس]` `inc/Admin/TaxonomyMetaboxes.php` — برگرداندن تصویر قدیمی هنگام حذف در دکمه بومی ووکامرس. **[رفع شد: ثبت `es_tax_meta_wc_thumb_initial` و حذف متا در شاخه `elseif`]**
- **`NB-24`** `[ووکامرس/فیلتر]` `woocommerce/archive-product.php`, `inc/Ajax/FilterHandler.php`, `inc/WooCommerce/ShopManager.php`, `assets/js/live-filters.js` — حذف دامنه تکسونومی `product_tag` و `pa_*` در فیلتر ایجکس. **[رفع شد: پشتیبانی `taxonomy`/`term` با اعتبارسنجی `isAllowedProductTaxonomy()`]**
- **`NB-25`** `[ووکامرس/کش]` `template-parts/header/site-header.php`, `inc/Ajax/CartHandler.php`, `assets/js/main.js`, `tests/HeaderOptionsFullE2ETest.php` — عدم نمایش دکمه سبد پس از افزودن محصول در صفحات کش‌شده با `header_cart_hide_empty`. **[رفع شد: رندر دائمی دکمه با `data-hide-when-empty="true"` (پس از `aria-label` برای سازگاری تست بج)، `hidden`/`inline-flex` و `syncHeaderCartVisibility()`]**
- **`NB-26`** `[موبایل/UX]` `archive-projects.php` — نبود `data-archive-fab="true"` روی دکمه شناور فیلتر موبایل پروژه‌ها. **[رفع شد]**
- **`NB-27`** `[فرانت‌اند/تاریخچه]` `assets/js/live-filters.js` — رفرش ناخواسته در `popstate` برای تغییرات هش. **[رفع شد: ردیابی `lastLocationKey` و همگام‌سازی regex صفحه‌بندی]**
- **`NB-28`** `[فرانت‌اند/مگامنو]` `template-parts/header/site-header.php`, `assets/js/main.js` — ماندن استایل فعال تب ۰ و چرخش فلش در هاور. **[رفع شد: کنترل JS با `data-desktop-mega-chevron` و `data-mega-tab-icon`]**
- **`NB-29`** `[فرانت‌اند/هیرو]` `template-parts/home/section-hero.php`, `assets/js/main.js` — نبود بازخورد `aria-pressed`/آیکون در دکمه قطع صدا و race روی `play()`. **[رفع شد: دو آیکون، `syncH1MuteUI()` و guard روی `.then()`]**
- **`NB-30`** `[فرانت‌اند/دیدگاه]` `assets/js/main.js` — پیش‌فرض اشتباه `|| 5` در پیش‌نمایش ستاره‌های دیدگاه. **[رفع شد: پیش‌فرض `0`]**
- **`NB-31`** `[RTL/تایپوگرافی]` `inc/Helpers.php`, `template-parts/header/site-header.php`, `template-parts/footer/site-footer.php` — نمایش معکوس شماره‌های دارای خط تیره فاصله‌دار در RTL و نبود guard برای `tel:` خالی. **[رفع شد: حذف بخش داخل پرانتز در `es_clean_phone()`، اعمال `dir="ltr"` / `<bdi dir="ltr">` و guard لینک خالی]**

---

## LOW — کم (۱۰/۱۰ رفع‌شده)

- **`NB-32`** `[هسته/المنتور]` `inc/Integrations/Elementor.php`, `inc/Core/Theme.php` — ناهماهنگی `filterHeaderBodyClasses()` با صفحات محافظت‌شده و هدر Elementor. **[رفع شد: `isProtectedManagedPage()` و `!$hasElementorHeader`]**
- **`NB-33`** `[فرم‌ها]` `inc/Forms/FormHandler.php` — ارسال نشدن ایمیل متقاضی استخدام در ایمیل HR. **[رفع شد]**
- **`NB-34`** `[عملکرد]` `inc/Core/DeBloat.php` — هاردکد بودن استثناهای Speculation Rules به اسلاگ انگلیسی. **[رفع شد: الحاق مسیرهای پویای `wc_get_cart_url()`، `wc_get_checkout_url()` و `myaccount`]**
- **`NB-35`** `[سئو]` `inc/SEO/SchemaManager.php` — سقف ۲۰ نظر روی `AggregateRating.reviewCount`. **[رفع شد: کوئری دقیق `SELECT COUNT(comment_ID)` هنگام رسیدن به سقف ۲۰ نظر]**
- **`NB-36`** `[ادمین/JS]` `assets/js/admin-options.js` — پیشوند `/assets/` برای پیش‌نمایش تصاویر نسبی. **[رفع شد]**
- **`NB-37`** `[ادمین/JS]` `assets/js/admin-options.js` — تداخل کلید `"url"` در debounce فیلدهای `page_url` داخل ریپیتر. **[رفع شد: کلید اختصاصی `esPageUrlSlot` روی هر گره DOM]**
- **`NB-38`** `[ووکامرس]` `assets/js/main.js` — خالی شدن داشبورد با پارامترهای قدیمی `?tab=orders|downloads|profile`. **[رفع شد: پذیرش فقط تب‌های معتبر با `URLSearchParams`]**
- **`NB-39`** `[فرانت‌اند/مودال]` `assets/js/main.js` — پاک کردن بدون شرط `body.style.overflow` هنگام بستن مودال گزارش خطا. **[رفع شد: استفاده از `unlockBodyScrollIfNoneOpen()` و focus trap]**
- **`NB-40`** `[فرانت‌اند/گالری]` `single-projects.php`, `assets/js/single-project.js` — نمایش فلش‌ها در تک‌تصویر، شمارنده انگلیسی، رینگ ثابت تامبنیل ۰ و focus trap لایت‌باکس. **[رفع شد]**
- **`NB-41`** `[تمپلیت]` `single-projects.php` — رندر لینک `#gallery` در هیرو هنگام خاموش بودن گالری. **[رفع شد: `$showProjectGallery`]**
