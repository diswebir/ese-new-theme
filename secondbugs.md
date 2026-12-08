# گزارش ممیزی کامل باگ‌های قالب `ese-new-theme` (ویرایش دوم — نسخه `2.6.7`)

این سند نتیجه بررسی سرتاسری، کدبه‌کد و راستی‌آزمایی‌شده کل کدبیس قالب **عرفان صنعت (`ese-new-theme`)** در نسخه `2.6.7` (کمیت `39f1c63`) است.  
کلیدهای متای تاریخی عمدی (`english_titl`, `galerry_produ`, `foure-image`, `vaule_of_variable`, `usage_countr`, `mortabet_mahsole_2`, `number2-viewc`, `true_sale`, `before-sale-c`) و اسلاگ `product_cat` مطابق قرارداد پروژه از فهرست خطاها مستثنی شده‌اند. هر باگ دارای شناسه یکتا، شدت، مسیر دقیق فایل و شماره خط، شواهد کدی واقعی، تحلیل ریشه‌ای و راه‌حل مشخص است.

---

## وضعیت پایه ابزارهای خودکار در زمان ممیزی

- **PHPCS (`php vendor/bin/phpcs --report=summary`)**: `101 / 101` فایل بدون خطا (کد خروج `0`).
- **تست‌های خودکار PHP (`php tests/run-all.php`)**: `101 passed, 0 skipped, 0 failed` (پوشش‌داده‌نشده برای باگ‌های جدید کشف‌شده در این گزارش).
- **نحوی جاوااسکریپت (`node --check` روی تمام فایل‌های `assets/js/*.js`)**: تمام فایل‌ها و نسخه‌های `.min.js` بدون خطای نحوی.
- **نحوی CSS (`lightningcss` سخت‌گیرانه بدون `errorRecovery`)**: تمام فایل‌های `assets/css/*.css` و هم‌ترازی بایت‌به‌بایت با `*.min.css` و `*.min.js` برقرار است.

---

## جدول خلاصه باگ‌ها بر اساس حوزه و شدت

| کد بخش | حوزه بررسی | بحرانی (Critical) | بالا (High) | متوسط (Medium) | پایین (Low) | جمع |
|---|---|---:|---:|---:|---:|---:|
| `CORE` | هسته، امنیت، فرم‌ها و AJAX | ۰ | ۶ | ۱۰ | ۶ | **۲۲** |
| `ADM` | پنل مدیریت، متاباکس‌ها، منو و المنتور | ۰ | ۴ | ۸ | ۶ | **۱۸** |
| `WOO` | ووکامرس، سبد خرید و حساب کاربری | ۲ | ۱۰ | ۱۰ | ۳ | **۲۵** |
| `SEO / TPL` | سئو، اسکیما و قالب‌های فرانت‌اند | ۰ | ۶ | ۹ | ۳ | **۱۸** |
| `FE` | جاوااسکریپت فرانت‌اند، CSS و بیلد/انتشار | ۰ | ۳ | ۳ | ۱ | **۷** |
| **مجموع کل** | **کل قالب `ese-new-theme`** | **۲** | **۲۹** | **۴۰** | **۱۹** | **۹۰** |

### وضعیت رفع (به‌روزرسانی نهایی در نسخه `2.6.8`)

| کد بخش | حوزه بررسی | ✅ رفع شد | ⏳ بعداً باید اصلاح شود | ❓ نیاز به تصمیم کاربر | جمع |
|---|---|---:|---:|---:|---:|
| `CORE` | هسته، امنیت، فرم‌ها و AJAX | ۲۲ | ۰ | ۰ | **۲۲** |
| `ADM` | پنل مدیریت، متاباکس‌ها، منو و المنتور | ۱۸ | ۰ | ۰ | **۱۸** |
| `WOO` | ووکامرس، سبد خرید و حساب کاربری | ۲۰ | ۰ | ۵ | **۲۵** |
| `SEO / TPL` | سئو، اسکیما و قالب‌های فرانت‌اند | ۱۸ | ۰ | ۰ | **۱۸** |
| `FE` | جاوااسکریپت فرانت‌اند، CSS و بیلد/انتشار | ۷ | ۰ | ۰ | **۷** |
| **مجموع کل** | **کل قالب `ese-new-theme`** | **۸۵** | **۰** | **۵** | **۹۰** |

> **موارد نیازمند تصمیم کاربر (❓ ۵ مورد):** `WOO-03`، `WOO-10`، `WOO-13`، `WOO-16` و `WOO-18`.
>
> **فایل‌های هسته بدون باگ قابل‌اثبات در این ممیزی:** `inc/Core/Autoloader.php`، `inc/Core/AssetManager.php`، `inc/Core/Theme.php`، `inc/PostTypes/Projects.php` و `inc/Taxonomies/ProjectTaxonomies.php`.

---

## اولویت‌های فوری اصلاح (Critical & Top High)

1. **`WOO-01` & `WOO-02` (Critical)** — خرابی به‌روزرسانی سبد خرید در `/cart/` (نبود `.cart_item` و `.product-remove`) و کرش قطعی روی ووکامرس زیر `11.2` به خاطر `get_item_product_name()` بدون گارد.
2. **`CORE-01` & `CORE-02` (High)** — دور زدن احراز هویت/شهر در فرم استعلام محصول با تغییر `inquiry_source` و دور زدن Rate-Limit از طریق جعل هدر `CF-Connecting-IP` یا `X-Forwarded-For` در `es_get_client_ip()`.
3. **`CORE-03`, `CORE-04`, `CORE-06` (High)** — fail-open بودن چک SHA-256 آپدیتر، خطای `HTTP 415` در `zipball_url` خصوصی و ناسازگاری Multisite در `ThemeUpdater`.
4. **`ADM-01`, `ADM-02`, `ADM-03` (High)** — پاک شدن خودکار آیکون/بج منوها روی ذخیره (`admin-nav-menus.js`)، حذف بی‌صدای پروژه‌های مرتبط فیلترنشده (`admin-product-metabox.js`) و پاک شدن تگ‌های `<span>`/`<strong>` در ۹ فیلد `(HTML مجاز)` تنظیمات قالب.
5. **`WOO-03`, `WOO-04`, `WOO-05`, `WOO-06` (High)** — نمایش دوگانه و ناهمگام جمع سبد خرید، خالی بودن یادداشت سفارش در `view-order.php` (`WP_Comment`)، صفحه سفید کامل در چاپ فاکتور (`@media print`) و امکان خرید آنلاین محصولات استعلامی با `?add-to-cart`.
6. **`FE-01`, `FE-02`, `FE-03` & `TPL-01`..`03` & `SEO-01`..`03` (High)** — تداخل دوگانه کشوی فیلتر موبایل، فراخوانی `closeMobileDrawer` تعریف‌نشده، ربودن کلید `Escape` در کل صفحه توسط سرچ‌مودال، متغیر تعریف‌نشده `$isLoggedIn` در هدر، لینک‌های `tel:` شکسته و خطای قیمت اسکیمای `IRHT`/`IRHR` و لیک `FAQPage`.

---

## ۱. هسته، امنیت، فرم‌ها و AJAX (`CORE-01` تا `CORE-22`)

### CORE-01 — دور زدن الزام ورود و فیلد شهر در استعلام محصول از طریق `inquiry_source`
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `b66e5f1` — الزام ورود و فیلد `city` برای هر درخواست استعلام با `$productId > 0 || $inquirySource === 'product_modal'` اجباری شد.
- **وضعیت:** ❓ نیاز به سوال از کاربر — آیا اکشن es_submit_inquiry کلاً فقط برای کاربران واردشده محدود شود یا صرفاً برای product_id > 0 / product_modal اجباری گردد؟
- **مسیر:** [FormHandler.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Forms/FormHandler.php#L64-L65) و [lines 452-489](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Forms/FormHandler.php#L452-L489)
- **شواهد:**
  ```php
  add_action('wp_ajax_nopriv_es_submit_inquiry', [$this, 'handleInquirySubmit']);
  ...
  $inquirySource = isset($_POST['inquiry_source']) ? sanitize_key(wp_unslash($_POST['inquiry_source'])) : '';
  if ($inquirySource === 'product_modal' && !is_user_logged_in()) {
      wp_send_json_error(['message' => __('برای ثبت استعلام رسمی محصول ابتدا وارد حساب کاربری خود شوید.', 'erfansanat')], 401);
      return;
  }
  ...
  if ($inquirySource === 'product_modal' && empty($city)) {
  ```
- **علت و اثر:** اکشن `es_submit_inquiry` برای کاربران لاگین‌نشده (`wp_ajax_nopriv_es_submit_inquiry`) باز است، اما شرط احراز هویت و الزامی بودن `city` فقط وقتی اعمال می‌شود که پارامتر سمت کلاینت `inquiry_source` دقیقاً برابر `'product_modal'` باشد. مهاجم بدون لاگین با حذف یا تغییر `inquiry_source` می‌تواند بدون حساب کاربری استعلام رسمی با `product_id` ثبت و ایمیل اعلان ادمین را فعال کند.
- **راه‌حل:** شرط `!is_user_logged_in()` و الزام `city` را هر زمان `$productId > 0 || $inquirySource === 'product_modal'` باشد (یا اگر استعلام کلاً برای کاربران واردشده است، بدون قید) اجباری کنید.

---

### CORE-02 — دور زدن Rate-Limit و جعل IP در `es_get_client_ip()`
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `cda6d40` — در نبود `REMOTE_ADDR` معتبر fail-closed عمل شد، `X-Forwarded-For` راست‌به‌چپ خوانده و اعتماد به `HTTP_CF_CONNECTING_IP` به `ES_TRUST_PROXY_HEADERS` یا فیلتر `es_trust_cloudflare_header` محدود گردید.
- **وضعیت:** ❓ نیاز به سوال از کاربر — آیا سرور پروداکشن واقعاً پشت Cloudflare است؟ (در تست AuditHardeningTest اعتماد به CF-Connecting-IP پشت پروکسی محلی تست شده؛ بدون Cloudflare ریسک جعل IP دارد)
- **مسیر:** [Helpers.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Helpers.php#L1955-L1983)
- **شواهد:**
  ```php
  $isPrivProx = ($remoteIp === '')
      || (filter_var($remoteIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);

  $defaultTrust = $isPrivProx || (defined('ES_TRUST_PROXY_HEADERS') && ES_TRUST_PROXY_HEADERS);
  if ($trustProxy) {
      foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR'] as $header) {
          ...
          $parts = explode(',', $rawVal);
          foreach ($parts as $candidate) { ... return $candidate; }
      }
  }
  ```
- **علت و اثر:**
  1. پشت هر پروکسی داخلی (`127.0.0.1`، Docker یا شبکه خصوصی) هدر `HTTP_CF_CONNECTING_IP` در اولویت اول بدون اعتبارسنجی این‌که درخواست واقعاً از Cloudflare آمده اعتماد می‌شود و کلاینت می‌تواند هر IP جعلی بفرستد.
  2. در `HTTP_X_FORWARDED_FOR` پیمایش از **چپ به راست** است (اولین مقدار جعلی کلاینت به جای آخرین هاپ اضافه شده توسط پروکسی برمی‌گردد).
  3. اگر `REMOTE_ADDR` خالی باشد، `$isPrivProx` مقدار `true` شده و حالت fail-open فعال می‌شود. تمام Rate-Limitهای `FormHandler`، `FilterHandler` و `SearchHandler` (از جمله آپلود رزومه ۵ مگابایتی مهمان) با چرخش این هدرها قابل دور زدن است.
- **راه‌حل:** در صورت خالی بودن `$remoteIp` fail-closed عمل کنید، اعتماد به `HTTP_CF_CONNECTING_IP` را مشروط به تنظیم صریح پروکسی معتبر/Cloudflare کنید و `X-Forwarded-For` را از **راست به چپ** با ردکردن رنج پروکسی‌های مورد اعتماد بخوانید.

---

### CORE-03 — اعتبارسنجی Fail-Open چک‌سام SHA-256 و عدم تطابق نسخه در `ThemeUpdater`
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `6394ad7` — تطابق `$expectedPackage === $package` بررسی و اعتبارسنجی SHA-256 به‌صورت Fail-Closed (حذف فایل موقت و `WP_Error`) اعمال شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [ThemeUpdater.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L540-L558)
- **شواهد:**
  ```php
  $check     = self::getLatestRelease(false);
  $sha256Url = ($check['ok'] && !empty($check['release']['sha256_url']))
      ? (string) $check['release']['sha256_url']
      : '';

  if ($sha256Url !== '' && self::isManagedPackageUrl($sha256Url)) {
      $shaText = self::fetchManagedAssetText($sha256Url);
      if ($shaText !== '') {
          $expectedHash = self::parseSha256Text($shaText);
          if ($expectedHash !== '' && !self::verifyFileChecksum($tmpFile, $expectedHash)) {
              @unlink($tmpFile);
              return new \WP_Error('es_checksum_mismatch', ...);
          }
      }
  }
  ```
- **علت و اثر:**
  1. اگر `fetchManagedAssetText($sha256Url)` خطا بدهد یا رشته خالی برگرداند (خطای شبکه/Timeout/429) یا `parseSha256Text()` خالی باشد، بررسی SHA-256 بدون خطا رها شده و بسته ZIP اکسترکت می‌شود.
  2. تطابق `$check['release']['package'] === $package` بررسی نمی‌شود؛ اگر کش ریلیز منقضی و دوباره دریافت شده باشد، یا خطای موقت کش رخ دهد، چک‌سام یا رد می‌شود یا با هش نسخه دیگری مقایسه می‌گردد.
- **راه‌حل:** تطابق `$package` با ریلیز تاییدشده را چک کنید و whenever `$sha256Url !== ''` بود، خالی‌بودن `$shaText` یا `$expectedHash` را به صورت **Fail-Closed** با حذف `$tmpFile` و برگرداندن `\WP_Error` متوقف کنید.

---

### CORE-04 — شکست آپدیت خودکار در شبکه وردپرس (Multisite) در `ThemeUpdater`
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `e14a23b` — هلپرهای آگاه از Multisite (`*_site_option`، `*_site_transient` و `network_admin_url()`) در `ThemeUpdater` اضافه شدند.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [ThemeUpdater.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L75-L118)، [138-142](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L138-L142)، [301-303](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L301-L303)، [659-662](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L659-L662)، [893-897](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L893-L897)
- **شواهد:** ذخیره توکن و کش ریلیز با `get_option` / `update_option` / `get_transient` / `set_transient` تک‌سایته و ساخت لینک ارتقا با `self_admin_url('update.php?action=upgrade-theme...')`.
- **علت و اثر:** در وردپرس Multisite بروزرسانی پوسته فقط در سطح شبکه (`Network Admin` و `site_transient_update_themes`) انجام می‌شود. توکن ذخیره‌شده در زیرسایت توسط Network Admin دیده نمی‌شود، کش بین سایت‌ها ناهماهنگ می‌ماند و لینک `self_admin_url` در زیرسایت قادر به ارتقای تم نیست.
- **راه‌حل:** استفاده از `get_site_option`/`update_site_option` و `*_site_transient` برای `is_multisite()` و استفاده از `network_admin_url()` برای لینک ارتقا با بررسی سطح دسترسی `update_themes`.

---

### CORE-05 — فراخوانی متد ناموجود در `DeBloat::hasElementorThemeBuilderParts()` و حذف استایل‌های Elementor Pro
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `c734461` — فراخوانی ناموجود `get_documents_for_location()` با تابع `es_elementor_has_location()` جایگزین شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [DeBloat.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/DeBloat.php#L204-L225) و [lines 271-278](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/DeBloat.php#L271-L278)
- **شواهد:**
  ```php
  if (!method_exists($plugin->documents, 'get_documents_for_location')) {
      return false;
  }
  $documents = $plugin->documents->get_documents_for_location($location);
  ```
- **علت و اثر:** کلاس `\Elementor\Core\Documents_Manager` (`$plugin->documents`) متدی با نام `get_documents_for_location()` ندارد (این قابلیت در Theme Builder المنتور پرو است و در قالب با هلپر `es_elementor_has_location()` پیاده‌سازی شده است). بنابراین `hasElementorThemeBuilderParts()` همیشه `false` برمی‌گرداند و روی برگه‌های غیرالمنتوری یا آرشیوهایی که هدر/فوتر/آرشیو Elementor Pro دارند، `elementor-frontend` و `elementor-icons` در خطوط `275-278` اشتباهاً dequeue می‌شوند.
- **راه‌حل:** از تابع موجود `es_elementor_has_location($location)` برای `['header', 'footer', 'single', 'archive']` استفاده کنید.

---

### CORE-06 — خطای HTTP 415 در Fallback Zipball مخزن خصوصی، ریدایرکت اعتبارسنجی‌نشده و `file_put_contents` بدون چک
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `a7bf2a1` — هدر `Accept` برای `/zipball/` اصلاح، اعتبارسنجی ریدایرکت با `wp_http_validate_url()`/`wp_safe_remote_get()` و کنترل خروجی `file_put_contents()` اضافه شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [ThemeUpdater.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L783-L815) و [835-859](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L835-L859)
- **شواهد:**
  ```php
  $res = wp_remote_get($assetUrl, [
      'timeout'     => 30,
      'redirection' => 0,
      'headers'     => self::buildApiHeaders($token, 'application/octet-stream'),
  ]);
  ...
  $location = (string) wp_remote_retrieve_header($res, 'location');
  if ($location !== '' && function_exists('download_url')) {
      return download_url($location, 300);
  }
  ...
  file_put_contents($tmp, (string) wp_remote_retrieve_body($res));
  ```
- **علت و اثر:**
  1. ارسال هدر `Accept: application/octet-stream` به مسیر fallback گیت‌هاب (`/zipball/...`) باعث خطای `HTTP 415 Unsupported Media Type` می‌شود (فقط `/releases/assets/{id}` این هدر را می‌پذیرد).
  2. اگر پاسخ شامل چند هدر `location` باشد، `wp_remote_retrieve_header()` آرایه برمی‌گرداند و کست به `(string)` اخطار PHP و رشته `'Array'` می‌سازد؛ همچنین `$location` قبل از پاس به `download_url()`/`wp_remote_get()` از نظر پروتکل HTTPS و SSRF (`wp_safe_remote_get`) چک نمی‌شود.
  3. مقدار برگشتی `file_put_contents()` بررسی نمی‌شود؛ هنگام پر بودن دیسک فایل ۰ بایتی بدون خطا تحویل سیستم می‌شود.
- **راه‌حل:** هدر `Accept` را برای `/zipball/` روی `application/vnd.github+json` تنظیم کنید، آرایه هدر `location` را نرمال و به `https://` محدود کنید، در `fetchManagedAssetText()` از `wp_safe_remote_get()` استفاده کرده و خروجی `!== false` بودن `file_put_contents()` را چک کنید.

---

### CORE-07 — خطای Fatal `TypeError` در PHP 8.2+ با ارسال آرایه به `$_POST['email']` در `FormHandler`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `f169985` — گارد `is_string()` برای تمام ورودی‌های `$_POST` در `FormHandler` (از جمله ایمیل، URL و نانس) اضافه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [FormHandler.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Forms/FormHandler.php#L264)، [332](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Forms/FormHandler.php#L332)، [477](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Forms/FormHandler.php#L477)
- **شواهد:** `$email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';` و کست مستقیم `(string) wp_unslash($_POST['page_url'])`.
- **علت و اثر:** تابع `sanitize_email()` وردپرس مستقیماً `strlen($email)` را صدا می‌زند. ارسال `email[]=a@b.com` باعث `Fatal Error: Uncaught TypeError: strlen(): Argument #1 must be of type string, array given` (کد 500) در فرم‌های تماس و استخدام می‌شود و ارسال `page_url[]=...` warning تولید و مقدار `'http://Array'` ذخیره می‌کند.
- **راه‌حل:** پیش از خواندن تمام فیلدهای `$_POST` شرط `is_string(...)` را اعمال کنید.

---

### CORE-08 — خطای Fatal `TypeError` در فیلترهای `ThemeUpdater` هنگام دریافت `null` یا `WP_Error`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `c68cdde` — تایپ‌های `mixed $package` و `string|\WP_Error $source` همراه با گاردهای ابتدایی در `ThemeUpdater` اصلاح شدند.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [ThemeUpdater.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L527) و [572](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L572)
- **شواهد:** `handlePrivatePackageDownload(mixed $reply, string $package, object $upgrader)` و `normalizeSourceDirectory(string $source, ...)`.
- **علت و اثر:** وردپرس فیلتر `upgrader_pre_download` را ممکن است با `$package = null` (مثلاً افزونه‌های تجاری بدون لایسنس) و فیلتر `upgrader_source_selection` را در صورت شکست فیلتر قبلی با `\WP_Error` به جای `string` صدا بزند. در PHP 8.2+ این تایپ‌هینت‌های سخت باعث کرش کل فرآیند بروزرسانی هر افزونه/تمی در سایت می‌شوند.
- **راه‌حل:** تایپ پارامترها را به `mixed $package` و `string|\WP_Error $source` باز کنید و در ابتدای متد `is_wp_error($source)` / `!is_string($package)` را برگردانید.

---

### CORE-09 — بررسی `$styles->registered` به جای صف فعال در `DeBloat::dashiconsInUse()`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `ce5dcd6` — بررسی از `$registered` به پیمایش صف فعال (`queue`) و وابستگی‌های بازگشتی آن‌ها منتقل شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [DeBloat.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/DeBloat.php#L172-L198) و [266-268](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/DeBloat.php#L266-L268)
- **شواهد:** پیمایش روی `$styles->registered` و `$scripts->registered` و بررسی وابستگی `'dashicons'`.
- **علت و اثر:** هسته وردپرس استایل‌هایی مثل `admin-bar`، `editor-buttons` و `thickbox` را همیشه با وابستگی `dashicons` در `registered` ثبت می‌کند (حتی وقتی در فرانت‌اند در صف نیستند). بنابراین `dashiconsInUse()` همیشه `true` برمی‌گرداند و `wp_dequeue_style('dashicons')` در خط `267` عملاً کد مرده است.
- **راه‌حل:** فقط هندل‌های موجود در `$styles->queue` و `$scripts->queue` (و زنجیره وابستگی‌های بازگشتی آن‌ها) را بررسی کنید.

---

### CORE-10 — حذف `unicode_range` فونت‌های سفارشی در `FontManager`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `53b3b0f` — خواندن، پاک‌سازی و نگه‌داری `unicode_range` در `handleFontUpload()` و `sanitizeCustomFonts()` اضافه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [FontManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/FontManager.php#L478-L497)، [761-767](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/FontManager.php#L761-L767)، [849](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/FontManager.php#L849)، [895-898](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/FontManager.php#L895-L898)
- **شواهد:** `buildCustomFontFacesCss()` فیلد `unicode_range` را از خروجی `getCustomFonts()` می‌خواند، ولی `sanitizeCustomFonts()` (خط `761-767`) و `handleFontUpload()` (خط `478-497`) کلید `unicode_range` را ذخیره و برنمی‌گردانند.
- **علت و اثر:** قابلیت subsetting فونت (`unicode-range`) در `@font-face` سفارشی هیچ‌گاه اعمال نمی‌شود.
- **راه‌حل:** در `handleFontUpload()` مقدار را از `$_POST['unicode_range']` دریافت و ذخیره کنید و در `sanitizeCustomFonts()` با `self::sanitizeUnicodeRange()` نگه دارید.

---

### CORE-11 — جاافتادن کلید فونت اصلی بدنه (`font_family`) در `FontManager::resetDeletedFontReferences()`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `72640fb` — کلید ریشه‌ای `font_family` نیز به `resetDeletedFontReferences()` اضافه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [FontManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/FontManager.php#L671-L683)
- **شواهد:** شرط `if (!str_ends_with((string) $key, '_font_family')) { continue; }`.
- **علت و اثر:** کلید اصلی فونت سایت `font_family` است و با `_font_family` تمام نمی‌شود. پس از حذف یک فونت سفارشی انتخاب‌شده برای بدنه، تنظیمات سایت همچنان به فونت حذف‌شده اشاره می‌کند.
- **راه‌حل:** شرط `$key !== 'font_family' && !str_ends_with(...)` را اضافه کنید.

---

### CORE-12 — پاک شدن فایل فونت زنده روی دیسک هنگام شکست آپلود وزن جدید در `FontManager`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `f3a4a17` — فایل‌های آپلودی ابتدا در فایل‌های `.tmp` مرحله‌بندی و پس از تایید همه وزن‌ها `rename()` می‌شوند.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [FontManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/FontManager.php#L415-L451) و [564-576](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/FontManager.php#L564-L576)
- **شواهد:** `processUploadedWeightGroup()` فایل جدید را مستقیماً روی `{slug}-{weight}.{ext}` جایگزین می‌کند و اگر وزن بعدی خطای اعتبارسنجی بدهد، بلاک `if (!empty($errors))` خطوط `430-445` فایل ذخیره شده را `@unlink()` می‌کند.
- **علت و اثر:** هنگام آپدیت وزن‌های یک فونت موجود، شکست در یکی از فایل‌ها باعث پاک شدن فایل فونت زنده قبلی از سرور و خطای 404 در سایت می‌شود.
- **راه‌حل:** تمام فایل‌ها را قبل از انتقال نهایی اعتبارسنجی کنید یا ابتدا در نام‌های موقت با پسوند `.tmp` بنویسید و تنها پس از موفقیت کامل جایگزین کنید.

---

### CORE-13 — خطای اختلاف زمانی +۳:۳۰ دوگانه در `es_persian_date('now')`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `d044c35` — از `current_time('timestamp', true)` (UTC) برای تغذیه `wp_date()` استفاده شد تا افست دوگانه اعمال نشود.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [Helpers.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Helpers.php#L580-L597)
- **شواهد:**
  ```php
  if ($timestamp === 'now' || $timestamp === '') {
      $ts = function_exists('current_time') ? (int) current_time('timestamp') : time();
  }
  ...
  $gy = (int) wp_date('Y', $ts);
  ```
- **علت و اثر:** `current_time('timestamp')` افست منطقه زمانی تهران (`+03:30`) را روی تایم‌استمپ اعمال می‌کند و `wp_date()` هم دوباره افست را اضافه می‌نماید (`+07:00`). هر شب بین ساعت `20:30` تا `23:59` به وقت ایران، `es_persian_date('now')` تاریخ فردا را برمی‌گرداند.
- **راه‌حل:** به جای `current_time('timestamp')` از `time()` یا `current_time('timestamp', true)` (UTC واقعی) برای تغذیه `wp_date()` استفاده کنید.

---

### CORE-14 — افشای قیمت مخفی محصولات استعلامی در مرتب‌سازی `price-asc` و `price-desc`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `1b89d73` — محصولات غیرقابل‌خرید آنلاین از مرتب‌سازی قیمت در `FilterHandler` کنار گذاشته و به انتهای لیست منتقل شدند.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [FilterHandler.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Ajax/FilterHandler.php#L154-L162) و [547-556](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Ajax/FilterHandler.php#L547-L556)
- **شواهد:** در خط `549-555` مرتب‌سازی مستقیماً روی `$a['price']` و `$b['price']` انجام می‌شود بدون چک `$a['purchasable']`.
- **علت و اثر:** محصولات استعلامی یا ناموجود که در دیتابیس مقدار `_price` دارند با وجود پنهان بودن قیمت در ظاهر، براساس قیمت داخلی مرتب شده و حتی در صدر لیست «گران‌ترین‌ها» قرار می‌گیرند.
- **راه‌حل:** قیمت موثر مرتب‌سازی را فقط برای `!empty($item['purchasable'])` لحاظ کنید و بقیه را در انتهای لیست قرار دهید.

---

### CORE-15 — شکاف در پاک‌سازی کش شاخص فیلتر محصولات (`es_prod_flt_idx_v1`, TTL 12h)
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `b430f6b` — هوک `invalidateProductIndex` به تغییر متغیرها، فروش ثبت‌شده، حذف/ویرایش ترم‌ها و `set_object_terms` متصل شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [FilterHandler.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Ajax/FilterHandler.php#L24-L40)، [128-181](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Ajax/FilterHandler.php#L128-L181)، [234](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Ajax/FilterHandler.php#L234)
- **شواهد:** کش ۱۲ ساعته فقط روی `save_post_product`، `woocommerce_update_product` و `edited_product_cat` پاک می‌شود.
- **علت و اثر:** ذخیره/حذف متغیرها (`woocommerce_save_product_variation`/`woocommerce_delete_product_variation`)، ویرایش سریع دسته‌ها (`set_object_terms`)، حذف `product_cat` (`delete_product_cat`)، تغییر نام ترم‌های `pa_ip`/`pa_ip-rating`/`pa_voltage` و آپدیت آمار فروش (`woocommerce_recorded_sales`) تا ۱۲ ساعت فیلترهای ایجکسی را با داده‌های کهنه نگه می‌دارند.
- **راه‌حل:** هوک `invalidateProductIndex` را به تمام رویدادهای فوق نیز متصل کنید.

---

### CORE-16 — پذیرش nonce مشترک از طریق `$_GET['nonce']` در `SearchHandler::handleLiveSearch()`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `a3bc3ea` — پشتیبانی از `$_GET['nonce']` در جستجوی زنده حذف و به `$_POST['nonce']` / هدر HTTP محدود شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [SearchHandler.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Ajax/SearchHandler.php#L169-L175)
- **شواهد:** خواندن `$_GET['nonce']` در نبود `$_POST['nonce']` برای نانس مشترک `erfansanat_nonce` / `es_ajax_nonce`.
- **علت و اثر:** با اینکه کلاینت (`main.js`) جستجو را با `POST` می‌فرستد، پشتیبانی از نانس در Query String باعث نشت توکن امنیتی مشترک (که در تغییر سبد خرید و فرم‌ها هم کاربرد دارد) در لاگ‌های سرور و تاریخچه مرورگر می‌شود.
- **راه‌حل:** فقط `$_POST['nonce']` یا هدر HTTP را بپذیرید و شاخه `$_GET['nonce']` را حذف کنید.

---

### CORE-17 — اولویت ثابت فریز شده `ERFAN_SANAT_VERSION` و حذف اسلاگ در `ThemeUpdater::getCurrentThemeVersion()`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `7e42a0b` — اولویت خواندن نسخه به `$checkedMap[$slug]`، سپس `wp_get_theme($slug)` و در نهایت ثابت تغییر یافت.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [ThemeUpdater.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/ThemeUpdater.php#L917-L934)
- **شواهد:** ثابت `ERFAN_SANAT_VERSION` پیش از `$checkedMap[$slug]` بررسی می‌شود و `wp_get_theme()` بدون آرگومان `$slug` فراخوانی می‌گردد.
- **علت و اثر:** بلافاصله در همان درخواست PHP که آپدیت تم کامل می‌شود، مقایسه transient هنوز با ثابت نسخه قبلی انجام می‌شود؛ در نبود ثابت و وجود Child Theme نیز نسخه تم فرزند خوانده می‌شود.
- **راه‌حل:** اول `$checkedMap[$slug]`، سپس `wp_get_theme($slug)->get('Version')` و در انتها `ERFAN_SANAT_VERSION` را بررسی کنید.

---

### CORE-18 — ناتوانی `FontManager::isVazirmatnUsed()` در خواندن قوانین JSON و قوانین غیرفعال
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `ae56ea3` — دیکد قوانین JSON و بررسی پرچم `enabled` در `isVazirmatnUsed()` اضافه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [FontManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/FontManager.php#L1198-L1205)
- **شواهد:** اگر `custom_font_rules` رشته JSON باشد بررسی نمی‌شود و فلگ `enabled` قوانین نادیده گرفته می‌شود.
- **راه‌حل:** منطق دیکد JSON و چک `enabled` را هم‌تراز `buildFrontendTypographyCss()` اعمال کنید.

---

### CORE-19 — اخطار PHP 8.2+ در `DeBloat::disableEmojisDnsPrefetch()` روی سرنخ‌های آرایه‌ای و URL قدیمی ایموجی
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `ab5dd73` — پیمایش ایمن با `array_filter()` برای رشته/آرایه و تطبیق مسیر `s.w.org/images/core/emoji/` جایگزین `array_diff()` شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [DeBloat.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/DeBloat.php#L406-L412)
- **شواهد:** `array_diff($urls, [$emojiSvgUrl])` و URL قدیمی `.../emoji/2/svg/`.
- **علت و اثر:** اگر افزونه‌ای آیتم آرایه‌ای (`['href' => '...']`) به `wp_resource_hints` بدهد، `array_diff` هشدار `Array to string conversion` تولید می‌کند.
- **راه‌حل:** استفاده از `array_filter()` ایمن برای بررسی رشته یا کلید `'href'` و تطبیق مسیر `s.w.org/images/core/emoji/`.

---

### CORE-20 — استفاده از `esc_url()` به جای `esc_url_raw()` در پارامتر `base` مربوط به `paginate_links()`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `18f6094` — مقدار `base` در `FilterHandler::buildThemePaginationHtml()` به `esc_url_raw()` تغییر یافت.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [FilterHandler.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Ajax/FilterHandler.php#L290-L291)
- **شواهد:** `'base' => esc_url(add_query_arg('paged', '%#%', $targetBase))`.
- **علت و اثر:** کاراکتر `&` پیش از پارس توسط `paginate_links()` به `&#038;` تبدیل شده و در URLهای دارای چند پارامتر Query String خراب می‌شود.
- **راه‌حل:** تبدیل به `esc_url_raw(...)`.

---

### CORE-21 — پنهان شدن محصولات «فقط در نتایج جستجو» در جستجوی زنده `SearchHandler`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `c5bd0d3` — فیلتر `exclude-from-catalog` از جستجوی زنده حذف شد تا محصولات مخصوص جستجو نمایش داده شوند.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [SearchHandler.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Ajax/SearchHandler.php#L120-L134)
- **شواهد:** حذف هم‌زمان `exclude-from-search` و `exclude-from-catalog` از نتایج جستجو.
- **علت و اثر:** محصولات با وضعیت «فقط در نتایج جستجو» فقط ترم `exclude-from-catalog` دارند و در جستجوی زنده ایجکسی دیده نمی‌شوند.
- **راه‌حل:** در جستجوی زنده تنها `exclude-from-search` فیلتر شود.

---

### CORE-22 — نمایش نیافتن نام دسته‌بندی برای محصولات متغیر در رندر ایجکسی سبد خرید
- **شدت:** Low (هم‌خانواده با بخش اول `WOO-25` در `cart-modal.php:70`)
- **وضعیت:** ✅ رفع شد — کامیت `6f001d4` — شناسه والد محصول متغیر برای خواندن `product_cat` در `CartHandler::renderCartItemsList()` استفاده شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [CartHandler.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Ajax/CartHandler.php#L122-L123)
- **شواهد:** `$cats = get_the_terms($_product->get_id(), 'product_cat');` روی آیتم `WC_Product_Variation`.
- **علت و اثر:** شناسه‌ی variation ترم دسته‌بندی ندارد (ترم‌ها روی والد هستند)، بنابراین زیرعنوان دسته‌بندی برای محصولات متغیر بعد از آپدیت سبد خرید غیب می‌شود.
- **راه‌حل:** استفاده از `$_product->is_type('variation') ? $_product->get_parent_id() : $_product->get_id()`.

---

## ۲. پنل مدیریت، متاباکس‌ها، منو و المنتور (`ADM-01` تا `ADM-18`)

### ADM-01 — پاک شدن خودکار آیکون و بج آیتم‌های منو هنگام ذخیره در `nav-menus.php`
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `9166cd3` — کلاس `es-menu-shared-fields` به کانتینر مشترک اضافه و در `admin-nav-menus.js` هنگام لمس‌شدن باکس فعال شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [admin-nav-menus.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/admin-nav-menus.js#L4-L47) و [NavMenuMetaBox.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Navigation/NavMenuMetaBox.php#L214-L235) ([lines 348-385](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Navigation/NavMenuMetaBox.php#L348-L385))
- **شواهد:** `admin-nav-menus.js` ابتدا تمام `:input`های داخل `.es-menu-meta-body` را غیرفعال (`disabled`) می‌کند، اما `syncDepthVisibility()` فقط ورودی‌های داخل `.es-menu-depth-0` و `.es-menu-depth-1` را مجدداً فعال می‌سازد؛ در حالی که سه فیلد مشترک `_es_menu_icon`، `_es_menu_badge` و `_es_menu_badge_color` در `<div class="es-menu-grid">` بیرون از این دو کانتینر هستند.
- **علت و اثر:** با باز کردن باکس تنظیمات مگامنو روی هر آیتم، سه فیلد آیکون و بج همچنان `disabled` باقی می‌مانند؛ پس از ذخیره منو، چون ورودی‌های `disabled` در فرم POST نمی‌شوند، `saveFields()` مقادیر غایب را با `'none'` / `''` / `'emerald'` جایگزین و متادیتای آیکون/بج قبلی (حتی موارد seedشده مثل بج «ویژه») را **بی‌صدا حذف می‌کند**.
- **راه‌حل:** افزودن کلاس مشخص مثل `es-menu-shared-fields` به `<div class="es-menu-grid">` و فعال‌سازی آن در `syncDepthVisibility()` وقتی `$box` لمس شده (`touched`) است.

---

### ADM-02 — حذف بی‌صدای پروژه‌های مرتبط و خطای حذف چیپ هنگام فیلتر در متاباکس محصول
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `9e3e184` — گزینه‌های جداشده پیش از submit به DOM بازگردانده و حذف چیپ‌ها با رفرنس مستقیم option انجام شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [admin-product-metabox.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/admin-product-metabox.js#L434-L463) و [lines 827-885](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/admin-product-metabox.js#L827-L885)
- **شواهد:**
  ```js
  if (item.node.tagName === 'OPTION') {
      if (hit) { ... } else if (item.node.parentNode) {
          item.node.parentNode.removeChild(item.node);
      }
  }
  ...
  x.addEventListener('click', function () {
      list.options[i].selected = false;
  });
  ```
- **علت و اثر:**
  1. فیلتر کردن لیست پروژه‌های مرتبط، `<option>`های نامنطبق را از DOM جدا (`removeChild`) می‌کند و هنگام ارسال فرم (`#post` submit) دوباره برنمی‌گرداند؛ ذخیره محصول در حالت فیلترشده تمام پروژه‌های انتخاب‌شده قبلی خارج از فیلتر را پاک می‌کند.
  2. چون آرایه `list.options` کوتاه و اندیس‌ها جابه‌جا می‌شوند، کلیک روی `×` در `initChips()` یا خطای `TypeError` می‌اندازد یا پروژه اشتباه را از انتخاب خارج می‌کند؛ دکمه `Clear` هم فقط گزینه‌های قابل‌مشاهده را پاک می‌کند.
- **راه‌حل:** نگه‌داشتن آرایه مرجع `items` روی پیکر، بازگردانی کامل گزینه‌ها پیش از `submit` فرم و تغییر مستقیم `option.selected = false` روی رفرنس خود نود `<option>` به جای اندیس `list.options[i]`.

---

### ADM-03 — حذف تگ‌های `<span>` و `<strong>` از ۹ فیلد «(HTML مجاز)» در هر بار ذخیره تنظیمات قالب
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `49adf67` — کلید `'allow_html' => true` به ۹ فیلد اضافه و با `wp_kses()` برای تگ‌های خطی مجاز پاک‌سازی شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [ThemeOptions.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ThemeOptions.php#L656-L660) و [lines 723-731](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ThemeOptions.php#L723-L731)؛ [OptionsSchema.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/OptionsSchema.php#L2542)
- **شواهد:** ۹ فیلد دارای برچسب `(HTML مجاز)` و پیش‌فرض‌های حاوی `<span class="text-emerald-700">` / `<strong class="text-slate-900">` (`arya_title`, `services_page_title`, `about_overview_title`, `about_overview_p1`, `about_iso_title`, `about_principles_title`, `about_cta_title`, `licenses_hero_title`, `licenses_cta_title`) با نوع `'text'` یا `'textarea'` تعریف شده‌اند و در `sanitizeFieldBySchema()` به `sanitize_text_field()` / `sanitize_textarea_field()` می‌روند.
- **علت و اثر:** با زدن دکمه ذخیره در **هر** تب تنظیمات قالب، تگ‌های هایلایت HTML از همه ۹ فیلد سراسر برگه‌های درباره ما، افتخارات، خدمات و آریا حذف می‌شوند.
- **راه‌حل:** افزودن ویژگی `'allow_html' => true` (یا نوع اختصاصی) به این ۹ فیلد و پاک‌سازی آن‌ها با `wp_kses_post()` یا لیست مجاز `span`/`strong`/`em`/`br`.

---

### ADM-04 — حذف کلاس‌های محافظتی `es-has-fixed-header` و `es-preserve-theme-styles` روی برگه‌های مدیریت‌شده با متای Canvas
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `61e0a3a` — در صورت محافظت از برگه مدیریت‌شده (`elementor_protect_managed_pages`) مقدار `$isCanvas` در `filterBodyClasses()` برابر `false` لحاظ شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [Elementor.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Integrations/Elementor.php#L122-L156) و [lines 829-861](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Integrations/Elementor.php#L829-L861)
- **شواهد:** `restoreManagedPageTemplate()` قالب اختصاصی تم را بدون دست‌زدن به متای دیتابیس `_wp_page_template = 'elementor_canvas'` برمی‌گرداند، اما `filterBodyClasses()` در خط `123` مستقیماً `is_page_template('elementor_canvas')` را ملاک قرار می‌دهد.
- **علت و اثر:** برگه‌های اختصاصی که قبلاً روی Canvas بوده و با محافظت غیرتخریبی قالب رندر می‌شوند، کلاس‌های `es-has-fixed-header` و `es-preserve-theme-styles` را از دست می‌دهند (افتادن هدر ثابت روی محتوا و غیرفعال‌شدن ایزولیشن Kit المنتور).
- **راه‌حل:** اگر محافظت برگه‌های مدیریت‌شده (`elementor_protect_managed_pages` و `getManagedPageContext()['managed']`) فعال است، `$isCanvas` را در `filterBodyClasses()` برابر `false` در نظر بگیرید.

---

### ADM-05 — جاافتادن نوع `'media'` از `sanitizeMediaValue()` در `ThemeOptions`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `f4ea894` — شاخه `case 'media':` به `sanitizeMediaValue()` هدایت شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [ThemeOptions.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ThemeOptions.php#L662-L664) و [OptionsSchema.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/OptionsSchema.php#L2671)
- **شواهد:** سه فیلد (`about_hero_image`, `about_overview_image`, `licenses_items[*]['image']`) از نوع `'media'` هستند در حالی که `sanitizeFieldBySchema()` فقط `case 'image': case 'video':` را به `sanitizeMediaValue()` می‌فرستد.
- **راه‌حل:** افزودن `case 'media':` در خط `662`.

---

### ADM-06 — ارسال رشته unslashed به `wp_update_post()` و چک‌نکردن نتیجه خطا در `ElementorDiagnosticsFixer`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `ffe7d04` — محتوای `post_content` با `wp_slash()` اسلش‌گذاری و خروجی `wp_update_post` پیش از تغییر وضعیت و حذف متا بررسی شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [ElementorDiagnosticsFixer.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ElementorDiagnosticsFixer.php#L147-L152)، [311-317](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ElementorDiagnosticsFixer.php#L311-L317)، [360-366](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ElementorDiagnosticsFixer.php#L360-L366)
- **شواهد:** `wp_update_post(['ID' => $postId, 'post_content' => $extracted])` بدون `wp_slash()` و بدون بررسی `is_wp_error()`.
- **علت و اثر:** هسته وردپرس داخل `wp_insert_post()` عملیات `wp_unslash()` انجام می‌دهد؛ در نتیجه بکش‌اسلش‌های JSON بلاک‌های گوتنبرگ یا متون ذخیره‌شده هنگام تبدیل یا بازگردانی (Undo) خراب می‌شوند و در صورت خطای دیتابیس، پرچم `$contentChanged` همچنان `true` ثبت و متای المنتور پاک می‌شود.
- **راه‌حل:** استفاده از `wp_slash()` برای `post_content` و بررسی `!is_wp_error($res) && $res > 0` با پاس دادن `true` به آرگومان دوم `wp_update_post`.

---

### ADM-07 — خطای دوگانه منطقه زمانی (+۳:۳۰) و چاپ تاریخ میلادی خام پس از ذخیره استعلام در `SubmissionsManager`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `1da8c0b` — متد `parseLocalMysqlTimestamp()` با `wp_timezone()` اضافه و پاسخ AJAX با تاریخ شمسی فرمت‌شده برگردانده شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [SubmissionsManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/SubmissionsManager.php#L450)، [499](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/SubmissionsManager.php#L499)، [831-833](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/SubmissionsManager.php#L831-L833)، [1292-1296](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/SubmissionsManager.php#L1292-L1296)
- **شواهد:** `_es_responded_at` با `current_time('mysql')` (ساعت محلی تهران) ذخیره می‌شود اما هنگام خواندن با `strtotime($respondedAtRaw)` (در PHP UTC) به `formatPersianDateTime()` داده می‌شود و افست دوباره اعمال می‌گردد؛ همچنین پاسخ AJAX ذخیره، تاریخ میلادی خام می‌فرستد.
- **راه‌حل:** پارس تاریخ با `wp_timezone()` و برگرداندن رشته شمسی فرمت‌شده در پاسخ AJAX.

---

### ADM-08 — برگشت خودکار مقادیر قدیمی ویدیو، کارفرما و مدت اجرا هنگام خالی‌کردن در `ProjectMetaboxes`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `39c5222` — کلیدهای متای قدیمی `video_embed`، `client` و `duration` هنگام ذخیره در `ProjectMetaboxes` حذف شدند.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [ProjectMetaboxes.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ProjectMetaboxes.php#L112-L123) و [312-321](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ProjectMetaboxes.php#L312-L321)
- **شواهد:** نمایش از کلیدهای قدیمی `video_embed`، `client` و `duration` به‌عنوان fallback استفاده می‌کند، ولی `saveProjectMeta()` هنگام خالی شدن فیلدهای جدید، کلیدهای قدیمی را پاک نمی‌کند.
- **راه‌حل:** همگام‌سازی/حذف کلیدهای قدیمی متناظر هنگام ذخیره یا پاک‌سازی فیلدهای جدید.

---

### ADM-09 — ناتوانی دکمه «حذف تصویر» دسته‌بندی محصول در `TaxonomyMetaboxes`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `b75fe1c` — ورودی `#product_cat_thumbnail_id` در JS همگام‌سازی و `thumbnail_id` هنگام `$isDirty && $thumbnailId === 0` حذف شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [TaxonomyMetaboxes.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/TaxonomyMetaboxes.php#L124-L127)، [297-302](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/TaxonomyMetaboxes.php#L297-L302)، [368-380](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/TaxonomyMetaboxes.php#L368-L380)
- **شواهد:** دکمه `.es-tax-remove-btn` فقط `#term_thumbnail` را خالی می‌کند اما ورودی بومی ووکامرس (`product_cat_thumbnail_id`) پر می‌ماند و شرط `empty($_POST['product_cat_thumbnail_id'])` مانع حذف `thumbnail_id` می‌شود.
- **راه‌حل:** همگام‌سازی `#product_cat_thumbnail_id` در هندلر JS و حذف `thumbnail_id` در سرور هنگام `$isDirty && $thumbnailId === 0`.

---

### ADM-10 — باگ ترتیب کش ترانزیت CSS در `ThemeOptions::outputFrontendThemeVars()`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کمیت‌های `1ec20c3` و `8f6976b` — ترانزیت کش با تفکیک وضعیت المنتور (`_el0`/`_el1`) در ابتدای متد بررسی و در `ThemeOptions` و `es_clear_options_cache()` پاک‌سازی شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [ThemeOptions.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ThemeOptions.php#L303-L456)
- **شواهد:** خطوط `304-443` کل CSS و `@font-face`ها را ساخته و مینی‌فای می‌کنند و فقط در خطوط `445-453` ترانزیت `es_theme_tokens_css_v2` خوانده و نتیجه جایگزین می‌شود؛ کلید کش هم وضعیت المنتور (خط `421`) را لحاظ نمی‌کند.
- **علت و اثر:** کار پردازشی سنگین در هر لود صفحه انجام و سپس دور ریخته می‌شود؛ همچنین فعال/غیرفعال‌سازی المنتور تا ۲۴ ساعت CSS کهنه می‌سازد.
- **راه‌حل:** چک `get_transient` را به ابتدای متد ببرید و کلید کش را بر اساس فعال‌بودن المنتور تفکیک کنید.

---

### ADM-11 — ۳۳ شناسه DOM تکراری پنل و نبود `role="tabpanel"` در تب `more_settings`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `fecc84a` — شناسه‌های ساب‌پنل با پیشوند `$tabKey` یکتاسازی و `id` و `role="tabpanel"` برای بخش‌های `more_settings` تنظیم شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [ThemeOptions.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ThemeOptions.php#L1639-L1694)، [1769](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ThemeOptions.php#L1769)، [1829](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ThemeOptions.php#L1829)، [1988](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ThemeOptions.php#L1988)؛ [OptionsSchema.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/OptionsSchema.php#L3264-L3283)
- **شواهد:** ساخت شناسه با الگوی `panel-{$pId}` بدون نام تب (`panel-panel-0`، `panel-hero`، `panel-cta` تکراری) و نبود `role="tabpanel"` و `id` منطبق با `aria-controls` در سه ساب‌پنل `renderMoreSettingsTab()`.
- **راه‌حل:** افزودن `$tabKey` به پیشوند شناسه‌ها (`panel-{$tabKey}-{$pId}`) و همسان‌سازی `id` و `role="tabpanel"` در `renderMoreSettingsTab()`.

---

### ADM-12 — دکمه مرده مگامنو و آکاردئون خالی موبایل هنگام نبود گروه‌های دسته‌بندی
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `d67f987` — در صورت خالی بودن خروجی پنل، چیدمان مگامنو و منوی موبایل به لینک استاندارد `<a>` برگردانده شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [MegaMenuWalker.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Navigation/MegaMenuWalker.php#L271-L286) و [MobileMenuWalker.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Navigation/MobileMenuWalker.php#L186-L198)
- **شواهد:** وقتی چیدمان روی `taxonomy_products` یا `taxonomy_projects` باشد اما `getTaxonomyGroups()` آرایه خالی برگرداند، همچنان `<button type="button">` به جای `<a>` رندر می‌شود.
- **راه‌حل:** ابتدا محتوای پنل/گروه‌ها را بررسی کرده و در صورت خالی‌بودن به رندر لینک استاندارد `<a>` برگردید.

---

### ADM-13 — به‌روزرسانی‌نشدن شماره ردیف و وضعیت دکمه‌های جابه‌جایی پس از حذف ردیف Repeater
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `0638dbe` — در `MutationObserver` هنگام وجود `removedNodes` نیز `refreshRows(host)` فراخوانی شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [admin-product-metabox.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/admin-product-metabox.js#L254-L258) و [750-797](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/admin-product-metabox.js#L750-L797)
- **شواهد:** `MutationObserver` در `initRows()` فقط `record.addedNodes` را گوش می‌دهد و `record.removedNodes` را نادیده می‌گیرد.
- **راه‌حل:** هنگام وجود `record.removedNodes.length > 0` هم `refreshRows(host)` را فراخوانی کنید.

---

### ADM-14 — فعال‌نشدن علامت تغییرات ذخیره‌نشده پس از انتخاب یا پاک‌کردن فایل کاتالوگ/راهنما
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `cb10825` — رویداد `input` حباب‌دار هنگام انتخاب و پاک‌کردن رسانه ارسال شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [admin-product-metabox.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/admin-product-metabox.js#L357-L385)
- **شواهد:** مقدار `input.value` در انتخاب رسانه و پاک‌کردن بدون dispatch کردن رویداد `input` تغییر می‌کند.
- **راه‌حل:** فراخوانی `input.dispatchEvent(new Event('input', { bubbles: true }))` در هر دو حالت.

---

### ADM-15 — پیش‌نمایش ۴۰۴ تصویر و ویدیو در `blur` فیلدهای مسیر نسبی در `admin-options.js`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `edcd42c` — متغیر `esAdminOptionsData.themeUri` لوکالایز و از بازرندر مسیرهای بدون تغییر در `blur` جلوگیری شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [admin-options.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/admin-options.js#L538-L541) و [584-587](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/admin-options.js#L584-L587)
- **شواهد:** رویداد `blur` مسیرهای نسبی قالب (مثل `images/hero.jpg`) را بدون پیشوند URI تم مستقیماً در `<img src>` قرار می‌دهد و در `/wp-admin/` خطای 404 می‌دهد.
- **راه‌حل:** حل مسیر نسبی با URI پایه تم در JS و رد کردن رندر مجدد در `blur` اگر مقدار تغییر نکرده است.

---

### ADM-16 — نبود دکمه‌های کیبوردی جابه‌جایی برای آیتم `phone` در `header_actions_order`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `4c38542` — دکمه‌های کیبوردی `↑`/`↓` بیرون از شرط `if ($toggleKey)` برای تمام آیتم‌های sortable رندر شدند.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [FieldRenderer.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/FieldRenderer.php#L417-L430) و [OptionsSchema.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/OptionsSchema.php#L763-L781)
- **شواهد:** دکمه‌های `↑`/`↓` درون شرط `if ($toggleKey)` رندر می‌شوند و کلید `phone` تاگل هم‌نام ندارد.
- **راه‌حل:** رندر دکمه‌های جابه‌جایی بیرون از شرط `if ($toggleKey)` برای تمام آیتم‌های sortable.

---

### ADM-17 — نمایش آیکون پیش‌فرض در مگامنو `featured_cards` با وجود غیرفعال بودن `show_icons`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `3aec691` — کل کانتینر آیکون در `renderFeaturedCardsPanel()` هنگام غیرفعال بودن `$opts['show_icons']` حذف شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [MegaMenuWalker.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Navigation/MegaMenuWalker.php#L489-L500)
- **شواهد:** عملگر سه‌گانه در خط `489` با `false` بودن `$opts['show_icons']` وارد شاخه `:` شده و همچنان آیکون `file-check-2` را چاپ می‌کند.
- **راه‌حل:** قراردادن کل جعبه آیکون در شرط `if ($opts['show_icons'])`.

---

### ADM-18 — لیبل یتیم (`<label for="es-pmb-usage_countr">`) روی fieldset چک‌باکس‌ها در `ProductMetaboxes`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `0ac47a1` — برچسب `picker-terms` به `<span id="...-label">` با اتصال `aria-labelledby` روی `<fieldset>` تغییر یافت.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [ProductMetaboxes.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ProductMetaboxes.php#L959-L963) و [1126-1140](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Admin/ProductMetaboxes.php#L1126-L1140)
- **شواهد:** نوع `picker-terms` در `renderField()` مثل `segmented` مستثنی نشده و به شناسه ناموجود اشاره می‌کند.
- **راه‌حل:** جایگزینی با `<span id="es-pmb-usage_countr-label">` و اتصال آن از طریق `aria-labelledby` به `<fieldset>`.

---

## ۳. ووکامرس، سبد خرید و حساب کاربری (`WOO-01` تا `WOO-25`)

### WOO-01 — ازکارافتادن دکمه «بروزرسانی سبد خرید» و حذف ایجکسی آیتم در `/cart/`
- **شدت:** Critical
- **وضعیت:** ✅ رفع شد — کامیت `4f9b10b` — کلاس‌های استاندارد `woocommerce-cart-form__contents`، `woocommerce-cart-form__cart-item` + فیلتر `woocommerce_cart_item_class` و رپر `.product-remove` به `cart.php` اضافه شدند.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [cart.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/cart/cart.php#L65-L149) و [line 170](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/cart/cart.php#L170)
- **شواهد:**
  - خط `65`: `<div class="space-y-4">` فاقد کلاس `woocommerce-cart-form__contents`
  - خط `80`: ردیف آیتم فاقد کلاس `woocommerce-cart-form__cart-item cart_item` و فیلتر `woocommerce_cart_item_class`
  - خط `141`: لینک حذف بیرون از کانتینر `.product-remove`
- **علت و اثر:** اسکریپت رسمی ووکامرس (`cart.js`) دکمه `update_cart` را هنگام لود صفحه غیرفعال می‌کند و فقط با تغییر ورودی داخل `.woocommerce-cart-form .cart_item :input` فعال می‌سازد؛ در نتیجه مشتری در صفحه سبد خرید با تغییر تعداد (یا کلیک روی `+`/`-`) هرگز نمی‌تواند سبد خرید را آپدیت کند و حذف ایجکسی/کیبوردی `.product-remove` هم کار نمی‌کند.
- **راه‌حل:** افزودن `woocommerce-cart-form__contents` به کانتینر لیست، افزودن `woocommerce-cart-form__cart-item` و `woocommerce_cart_item_class` (`cart_item`) به کارت هر آیتم، و پیچیدن دکمه حذف در `<div class="product-remove">...</div>`.

---

### WOO-02 — خطای Fatal روی ووکامرس زیر ۱۱.۲ به علت فراخوانی بدون گارد `get_item_product_name()`
- **شدت:** Critical
- **وضعیت:** ✅ رفع شد — کامیت `08e0450` — فراخوانی `WC()->cart->get_item_product_name()` با `method_exists()` و fallback به `$_product->get_name()` محافظت شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [cart.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/cart/cart.php#L75)
- **شواهد:** `$cartItemName = WC()->cart->get_item_product_name($cartItem, $_product);` بدون بررسی `method_exists()`.
- **علت و اثر:** متد `WC_Cart::get_item_product_name()` تازه از نسخه **WooCommerce 11.2.0** معرفی شده است. روی نسخه‌های قدیمی‌تر (8.x تا 11.1) با غیرخالی بودن سبد خرید صفحه `/cart/` دچار **Fatal Error** می‌شود.
- **راه‌حل:** استفاده از `method_exists(WC()->cart, 'get_item_product_name') ? WC()->cart->get_item_product_name($cartItem, $_product) : $_product->get_name()`.

---

### WOO-03 — رندر دوگانه و ناهمگام‌شدن خلاصه صورت‌حساب در `/cart/`
- **شدت:** High
- **وضعیت:** ❓ نیاز به تصمیم کاربر — کارت خلاصه سفارشی کناری حفظ شود (و بلوک استاندارد `.cart_totals` حذف/جایگزین شود) یا بلوک استاندارد ووکامرس جایگزین کارت سفارشی شود؟
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [cart.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/cart/cart.php#L182-L234)
- **شواهد:** خطوط `182-216` کارت خلاصه سفارشی (بدون حمل‌ونقل، مالیات و کارمزد) را چاپ می‌کنند و خط `232` دوباره `do_action('woocommerce_cart_collaterals')` (شامل `.cart_totals`) را صدا می‌زند.
- **علت و اثر:** نمایش دو بلاک مجموع/تسویه مختلف در صفحه سبد خرید؛ ضمن اینکه پس از اعمال/حذف کد تخفیف یا تغییر حمل‌ونقل با AJAX، ووکامرس فقط `div.cart_totals` را آپدیت می‌کند و کارت ستون کناری با اعداد کهنه باقی می‌ماند.
- **راه‌حل:** جایگزین‌کردن کارت سفارشی کناری با override استاندارد `woocommerce/cart/cart-totals.php` (دارای کلاس `.cart_totals`) و برداشتن رندر تکراری یا unhook کردن `woocommerce_cart_totals` از `woocommerce_cart_collaterals`.

---

### WOO-04 — نمایش‌نیافتن یادداشت‌های مشتری و تاریخ آن‌ها در جزئیات سفارش (`view-order.php`)
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `575c176` — خواندن ویژگی‌های `WP_Comment` (`comment_content` و `comment_date` با فرمت `date_i18n`) اصلاح شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [view-order.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/view-order.php#L41) و [lines 182-191](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/view-order.php#L182-L191)
- **شواهد:** دسترسی به `$note->content` و `$note->date_created` روی خروجی `$order->get_customer_order_notes()`.
- **علت و اثر:** خروجی `get_customer_order_notes()` آرایه‌ای از آبجکت‌های `WP_Comment` است که فیلدهایشان `$note->comment_content` و `$note->comment_date` می‌باشد. دسترسی به فیلدهای ناموجود باعث اخطار PHP 8+ و خالی نمایش داده‌شدن تمام پیام‌ها و تاریخ‌ها به مشتری می‌شود.
- **راه‌حل:** خواندن `$note->comment_content` و فرمت کردن `strtotime($note->comment_date)` با `date_i18n()`.

---

### WOO-05 — صفحه سفید کامل هنگام چاپ فاکتور یا هر صفحه ووکامرس (`@media print`)
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `b6def04` — قوانین `@media print` به `body.woocommerce-view-order` و کانتینر `.es-view-order` محدود و اصلاح شدند.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [woocommerce-custom.css](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/css/woocommerce-custom.css#L505-L524) و [view-order.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/view-order.php#L57) ([line 92](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/view-order.php#L92))
- **شواهد:** در `woocommerce-custom.css:506-507` `body * { visibility: hidden; }` و فقط `.es-view-order-card, .es-view-order-card *` مرئی شده، در حالی که کلاس واقعی کانتینر در `view-order.php:57` برابر `.es-view-order` است و هیچ `.es-view-order-card`ی در قالب وجود ندارد.
- **علت و اثر:** با زدن دکمه «چاپ فاکتور» (و در چاپ هر صفحه دیگر فروشگاه که `woocommerce-custom.css` لود شده باشد)، خروجی پرینت کاملاً سفید و خالی می‌شود.
- **راه‌حل:** محدودکردن قاعده به `body.woocommerce-view-order` و هدف قرار دادن `.es-view-order, .es-view-order *`.

---

### WOO-06 — امکان افزودن مستقیم محصولات استعلامی به سبد خرید با `?add-to-cart`
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `551aaa1` — محصولات استعلامی (`ProductMetaboxes::saleMode($productId) === 'false'`) در `ShopManager::filterIsPurchasable()` مسدود شدند.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [ShopManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/WooCommerce/ShopManager.php#L277-L282)
- **شواهد:** `filterIsPurchasable()` فقط `shop_catalog_mode` سراسری را چک می‌کند و وضعیت `true_sale = 'false'` محصول را بررسی نمی‌کند.
- **علت و اثر:** هر محصول استعلامی که در دیتابیس فیلد قیمت داشته باشد همچنان از طریق URL مستقیم `/?add-to-cart=ID` یا Store API قابل خرید آنلاین است.
- **راه‌حل:** در `filterIsPurchasable()` در صورت `ProductMetaboxes::saleMode($parentOrProductId) === 'false'` مقدار `false` برگردانید (بدون فراخوانی بازگشتی `isSaleEnabled()`).

---

### WOO-07 — پاک شدن کل ارقام فارسی شماره کارخانه در لینک‌های `tel:` آرشیو محصولات
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `8b16a0f` — شماره کارخانه پیش از ساخت لینک `tel:` با `es_clean_phone()` نرمال‌سازی شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [archive-product.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L117-L118)، [501](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L501)، [867](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L867)، [1433](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L1433)، [1454](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L1454)
- **شواهد:** `$contactPhoneClean = preg_replace('/[^0-9+]/', '', $contactPhone);` روی مقدار پیش‌فرض فارسی `'۰۳۱-۹۱۰۹۱۰۱۱'`.
- **علت و اثر:** ارقام فارسی پیش از تبدیل حذف می‌شوند و `$contactPhoneClean` رشته خالی می‌شود؛ هر چهار دکمه تماس صفحه `href="tel:"` خراب تولید می‌کنند.
- **راه‌حل:** استفاده از `es_clean_phone((string) $contactPhone)`.

---

### WOO-08 — کار نکردن دکمه‌های نمایش/مخفی رمز عبور در صفحه بازنشانی رمز (`account-auth.js`)
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `3e98b1e` — رویداد `[data-es-toggle-password]` روی `.ese-auth-card` بیرون از شرط `#customer_login` متصل شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [account-auth.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/account-auth.js#L62-L66) و [form-reset-password.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/form-reset-password.php#L82) ([lines 116-158](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/form-reset-password.php#L116-L158))
- **شواهد:** `initAuthInteractions()` با نبود `#customer_login` در ابتدای تابع `return` می‌کند؛ در فرم reset password المان `#customer_login` وجود ندارد و آیکون بومی ووکامرس هم با CSS پنهان شده است.
- **راه‌حل:** بایند `[data-es-toggle-password]` را بیرون از شرط `if (!card) return;` و روی `.ese-auth-card` اجرا کنید.

---

### WOO-09 — خرابی فیلتر و اسلایدر هیرو در آرشیو برچسب و ویژگی‌های محصول (`product_tag` / `pa_*`)
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `41eda00` — `$isProductCat` از سایر تکسونومی‌ها تفکیک و از `$currentTerm->taxonomy` در کوئری اسلایدر استفاده شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [archive-product.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L32-L34)، [105-111](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L105-L111)، [299-304](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L299-L304)، [662](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L662)، [828](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L828)
- **شواهد:** متغیر `$isTaxCategory` هم برای `product_tag` و `is_product_taxonomy()` فعال شده و اسلاگ آن‌ها به عنوان `data-archive-category` (فیلتر `product_cat`) به AJAX و کوئری‌های `product_cat` پاس داده می‌شود.
- **علت و اثر:** هر فیلتر یا مرتب‌سازی در صفحه برچسب یا ویژگی محصول به `0` نتیجه برمی‌خورد و اسلایدر هیرو/هایلایت دسته اشتباه کار می‌کند.
- **راه‌حل:** تفکیک `$isProductCat = is_tax('product_cat')` از سایر تکسونومی‌ها و استفاده از `$currentTerm->taxonomy` در کوئری اسلایدر و پارامتر تکسونومی فیلتر.

---

### WOO-10 — تضاد برچسب «اختیاری» امتیاز با `wp_die()` ووکامرس و نبود گارد ورود/خریدار تاییدشده
- **شدت:** High
- **وضعیت:** ❓ نیاز به تصمیم کاربر — آیا فرم دیدگاه محصول باید از تنظیم «الزامی بودن امتیاز» در ووکامرس پیروی کند یا ثبت دیدگاه متنی بدون ستاره همیشه مجاز باشد؟
- **وضعیت:** ❓ نیاز به سوال از کاربر — آیا فرم دیدگاه محصول باید از تنظیم «الزامی بودن امتیاز» در ووکامرس پیروی کند یا ثبت دیدگاه متنی بدون ستاره همیشه مجاز باشد؟
- **مسیر:** [reviews.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/product/reviews.php#L161-L184) و [lines 207-216](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/product/reviews.php#L207-L216)
- **شواهد:** برچسب `اختیاری (انتخاب ستاره)` و ورودی خالی `name="rating" value=""` در حالی که تنظیم پیش‌فرض ووکامرس (`woocommerce_review_rating_required`) امتیاز را اجباری می‌داند؛ همچنین گزینه‌های `comment_registration` و `woocommerce_review_rating_verification_required` چک نمی‌شوند.
- **علت و اثر:** کاربر فرم را پر و بدون ستاره ارسال می‌کند و به صفحه خطای خام وردپرس (`wp_die`) پرتاب شده و متن نظرش از بین می‌رود.
- **راه‌حل:** بررسی `wc_review_ratings_enabled()` / `wc_review_ratings_required()` و شروط ورود/خریدار پیش از رندر فرم، و اعتبارسنجی کلاینتی ستاره در صورت اجباری بودن.

---

### WOO-11 — خطای Fatal روی تاریخ `null` سفارش و نبود دکمه‌های پرداخت/لغو در موبایل در لیست سفارش‌ها
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `99048cd` — گارد تاریخ `null` سفارش اضافه و دکمه‌های `wc_get_account_orders_actions($order)` در کارت‌های موبایل رندر شدند.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [orders.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/orders.php#L98-L99) و [lines 167-230](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/orders.php#L167-L230)
- **شواهد:** فراخوانی مستقیم `$order->get_date_created()->date('c')` (خط `98`) و `->date_i18n(...)` (خط `99, 214`) بدون گارد `null`، و نبود حلقه `wc_get_account_orders_actions($order)` در کارت‌های موبایل (`sm:hidden`).
- **علت و اثر:** یک سفارش با تاریخ `null` باعث Fatal Error کل صفحه `/my-account/orders/` می‌شود و در موبایل مشتریان سفارش‌های در انتظار پرداخت دکمه «پرداخت» یا «لغو» ندارند.
- **راه‌حل:** گارد `$dateCreated = $order->get_date_created()` و رندر اکشن‌های `wc_get_account_orders_actions($order)` در کارت موبایل.

---

### WOO-12 — تخریب چیدمان Flex ناوبری حساب کاربری و Padding اجباری کانتینر در `woocommerce-custom.css`
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `8e57532` — قوانین `display: block !important` و `padding: ... !important` از ناوبری و محتوای حساب کاربری حذف شدند.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [woocommerce-custom.css](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/css/woocommerce-custom.css#L422-L432) ([462-478](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/css/woocommerce-custom.css#L462-L478)) و [navigation.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/navigation.php#L111)
- **شواهد:** `display: block !important;` روی `.woocommerce-MyAccount-navigation` کلاس‌های Tailwind (`flex gap-2 overflow-x-auto lg:flex-col lg:gap-1.5`) را باطل می‌کند و `.woocommerce-MyAccount-content` دارای `padding: ... !important;` است.
- **راه‌حل:** حذف `display: block !important;` و پدینگ‌های اجباری `!important` در CSS سفارشی.

---

### WOO-13 — رندر دوبرابر لیست دانلودها و هوک نامتقارن در `downloads.php`
- **شدت:** Medium
- **وضعیت:** ❓ نیاز به تصمیم کاربر — در صفحه دانلودها جدول پیش‌فرض ووکامرس حذف شود تا فقط کارت‌های اختصاصی قالب نمایش داده شوند؟
- **وضعیت:** ❓ نیاز به سوال از کاربر — در صفحه دانلودها جدول پیش‌فرض ووکامرس حذف شود تا فقط کارت‌های اختصاصی قالب نمایش داده شوند؟
- **مسیر:** [downloads.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/downloads.php#L40-L84) و [line 104](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/downloads.php#L104)
- **شواهد:** هم `do_action('woocommerce_available_downloads', $downloads)` (که جدول پیش‌فرض ووکامرس را چاپ می‌کند) و هم حلقه کارت سفارشی رندر می‌شوند و `woocommerce_after_available_downloads` بیرون از `if ($has_downloads)` قرار دارد.
- **راه‌حل:** حذف یکی از دو رندر (یا unhook جدول پیش‌فرض) و انتقال اکشن `after` به داخل شرط `$has_downloads`.

---

### WOO-14 — نمایش هدر «ویرایش نشانی» در نمای کلی آدرس‌ها (`form-edit-address.php`)
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `293916f` — هدر و دکمه بازگشت ویرایش نشانی به داخل شاخه `else` منتقل شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [form-edit-address.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/form-edit-address.php#L14) و [lines 22-36](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/form-edit-address.php#L22-L36)
- **شواهد:** بلوک هدر و دکمه بازگشت قبل از `<?php if (!$load_address) : ?>` رندر می‌شود.
- **راه‌حل:** انتقال بلوک هدر ویرایش به داخل شاخه `else`.

---

### WOO-15 — فراخوانی توابع ناموجود `es_wc_shop_url()` و `es_persian_digits()` در فایل‌های My Account
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `a539084` — توابع ناموجود با `wc_get_page_permalink('shop')` و `es_fa_num()` / `es_to_persian_digits()` جایگزین شدند.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [my-account.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/my-account.php#L29)، [dashboard.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/dashboard.php#L21) ([line 314](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/dashboard.php#L314))، [navigation.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/navigation.php#L32)، [form-login.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/form-login.php#L18)
- **شواهد:** هر دو تابع تعریف نشده‌اند (نام واقعی در تم `es_to_persian_digits()` / `es_fa_num()` و `wc_get_page_permalink('shop')` است).
- **راه‌حل:** جایگزینی با توابع واقعی قالب و ووکامرس تا لینک‌های فروشگاه (در اسلاگ سفارشی) ۴۰۴ نشوند و ارقام فارسی شوند.

---

### WOO-16 — برچسب نادرست برای کالای ناموجود، لیبل یتیم `for="quantity"` و باکس خالی در `sold_individually`
- **شدت:** Medium
- **وضعیت:** ❓ نیاز به تصمیم کاربر — برای کالای تمام‌شده (`!is_in_stock()`) فقط وضعیت «ناموجود» نمایش داده شود یا دکمه «استعلام موجودی» هم جایگزین گردد؟
- **وضعیت:** ❓ نیاز به سوال از کاربر — برای کالای تمام‌شده (!is_in_stock()) فقط وضعیت «ناموجود» نمایش داده شود یا دکمه «استعلام موجودی» هم جایگزین گردد؟
- **مسیر:** [summary.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/product/summary.php#L47)، [61](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/product/summary.php#L61)، [82](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/product/summary.php#L82)، [137-147](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/product/summary.php#L137-L147)، [160](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/product/summary.php#L160)
- **شواهد:**
  1. `$isOnlinePurchasable` موجودی (`is_in_stock()`) را چک نمی‌کند؛ کالای ساده ناموجود همچنان بج «آماده تحویل و خرید» و قیمت را نشان می‌دهد اما در خط `160` دکمه استعلام ندارد.
  2. `<label for="quantity">` بدون پاس دادن `'input_id' => 'quantity'` به `woocommerce_quantity_input()` به شناسه یکتای تولیدشده متصل نمی‌شود و با `is_sold_individually()` سطر خالی «تعداد سفارش» باقی می‌ماند.
- **راه‌حل:** لحاظ کردن وضعیت موجودی، پاس دادن `input_id` همسان و مخفی‌کردن `.ese-pdp-qty-row` در حالت `sold_individually`.

---

### WOO-17 — باگ کلید Enter در مرحله اول مودال استعلام (`single-product.js`) و الگوی نادرست `role="tablist"`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `cb0df36` — ردیابی `currentStep` برای انتقال مرحله روی Enter بدون پاک‌شدن خطاها اضافه و `role="tablist"` با `<ol>` و `role="group"` اصلاح شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [single-product.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/single-product.js#L610-L627) ([695-700](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/single-product.js#L695-L700)) و [inquiry-modal.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/product/inquiry-modal.php#L74-L84)
- **شواهد:**
  ```js
  if (!validateStep1()) {
      setStep(1); // setStep() بلافاصله clearError() را اجرا و پیام خطا را پاک می‌کند!
      return;
  }
  ```
  و زدن `Enter` در مرحله ۱ اگر معتبر باشد بدون نمایش مرحله ۲ مستقیماً فرم را AJAX ارسال می‌کند؛ همچنین `role="tablist"` روی استپر غیراینتراکتیو بدون `role="tab"` گذاشته شده (هم‌چنین `dashboard.php:393`).
- **راه‌حل:** ردیابی `currentStep` و انتقال به مرحله ۲ روی Enter در مرحله ۱، فراخوانی `setStep(1)` پیش از `validateStep1()`، و جایگزینی `role="tablist"` با `<ol>`.

---

### WOO-18 — چاپ متن اسکرین‌ریدر قیمت حراج و نادیده‌گرفتن تنظیمات قیمت/موجودی/تخفیف در کارت پیش‌فرض (`card-product.php`)
- **شدت:** Medium
- **وضعیت:** ❓ نیاز به تصمیم کاربر — آیا نبود بج ناموجود/تخفیف و متن مخفی قیمت در کارت‌های `style-1` و `style-2` (`card-product.php`) باید هم‌تراز بقیه استایل‌ها تکمیل شود یا طراحی عمدی مینیمال بوده است؟
- **وضعیت:** ❓ نیاز به سوال از کاربر — آیا نبود بج ناموجود/تخفیف و متن مخفی قیمت در کارت‌های style-1 و style-2 (card-product.php) باید هم‌تراز بقیه استایل‌ها تکمیل شود یا طراحی عمدی مینیمال بوده است؟
- **مسیر:** [card-product.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/cards/card-product.php#L98-L108)، [168-176](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/cards/card-product.php#L168-L176)، [473-550](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/cards/card-product.php#L473-L550)
- **شواهد:** در محصولات متغیر `wp_strip_all_tags($priceHtml)` متن پنهان `Original price was: ... Current price is: ...` ووکامرس را به صورت متن قابل‌مشاهده در کارت چاپ می‌کند و حالت‌های `style-1` و `style-2` از `$hidePriceText`، `$isOutOfStock` و `$discountPct` پشتیبانی نمی‌کنند.
- **راه‌حل:** استفاده از `ShopManager::formatCompactProductPrice()` و پشتیبانی کامل `style-1` و `style-2` از فلگ‌های نمایش قیمت، ناموجودی و درصد تخفیف.

---

### WOO-19 — خالی ماندن لیست دسته‌بندی‌های کشوی موبایل فروشگاه با مخفی‌سازی سایدبار (`shop_sidebar_mode = hidden`)
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `25a7c9f` — لیست دسته‌بندی‌ها در حالت `$shopSidebarMode === 'hidden'` مستقیماً در کشوی موبایل رندر شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [archive-product.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L723)، [816](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L816)، [1375-1386](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L1375-L1386)
- **شواهد:** کشوی موبایل برای لیست دسته‌ها روی Mirroring از `data-es-mirror-source="shop-cats"` تکیه دارد که با `shop_sidebar_mode === 'hidden'` اصلاً رندر نمی‌شود.
- **راه‌حل:** رندر مستقیم لیست دسته‌ها در کشوی موبایل هنگام مخفی بودن سایدبار دسکتاپ.

---

### WOO-20 — نادیده‌گرفتن محصولات مخفی کاتالوگ و شرط مخفی‌سازی ناموجودها در محصولات مرتبط
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `98818c1` — فیلتر `exclude-from-catalog` و `outofstock` (در صورت فعال‌بودن مخفی‌سازی ناموجودها) به کوئری محصولات مرتبط اضافه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [single-product.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/single-product.php#L667-L684)
- **شواهد:** `$relArgs` فاقد `tax_query` مربوط به `exclude-from-catalog` و `shop_hide_out_of_stock` است.
- **راه‌حل:** اعمال فیلترهای دید ووکامرس و `shop_hide_out_of_stock` مشابه `archive-product.php`.

---

### WOO-21 — نمایش وضعیت نادرست «تایید مالی و در حال تست آب‌بندی» برای سفارش‌های لغو/ناموفق/مسترد در داشبورد
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `24264e7` — برای سفارش‌های `cancelled`، `failed` و `refunded` مقدار `$activeStep = -1` تنظیم و گرید ۴ مرحله‌ای مخفی شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [dashboard.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/myaccount/dashboard.php#L59-L68)
- **شواهد:** مقدار پیش‌فرض `$activeStep = 2;` بدون شاخه‌ای برای وضعیت‌های `cancelled`، `failed` و `refunded` باقی می‌ماند.
- **راه‌حل:** مخفی‌سازی نوار ۴ مرحله‌ای پیشرفت تولید و نمایش وضعیت واقعی سفارش برای وضعیت‌های لغوشده/ناموفق (مشابه `view-order.php:52-54`).

---

### WOO-22 — جابه‌جایی اندیس تامبنیل‌های گالری محصول با وجود تصویر حذف‌شده یا تکراری در گالری
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `b6c75a9` — لیست واحد `$galleryItems` ساخته شد تا اندیس `data-index` تامبنیل‌ها دقیقاً با `$allProductImgs` منطبق بماند.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [gallery.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/product/gallery.php#L34-L40) و [156-163](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/product/gallery.php#L156-L163)
- **شواهد:** `$allProductImgs` تکراری‌ها/ناموجودها را رد می‌کند ولی دکمه‌های تامبنیل بر اساس آرایه خام `$galleryIds` صفت `data-index` را یکی بیشتر می‌گیرند.
- **راه‌حل:** ساخت یک لیست واحد `$galleryItems` و استفاده از شمارنده متوالی یکسان برای آرایه JS و تامبنیل‌ها.

---

### WOO-23 — نبود برچسب دسترس‌پذیری (`for`/`aria-label`) روی اسلایدر قیمت و فیلترهای IP/ولتاژ فروشگاه
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `929d07c` — شناسه یکتا و صفت‌های `for`/`aria-label` به اسلایدر قیمت و فیلترهای IP و ولتاژ اضافه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [archive-product.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L778-L806) و [1344-1372](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/archive-product.php#L1344-L1372)
- **شواهد:** ورودی `range` بدون برچسب/شناسه و تگ‌های `<label>` فاقد صفت `for` متصل به `<select>`ها.
- **راه‌حل:** افزودن `id` یکتا و `for`/`aria-label` متناظر برای دسکتاپ و مودال موبایل.

---

### WOO-24 — ویژگی‌های نامعتبر HTML5 و دکمه‌های `+`/`-` فعال در `quantity-input.php` برای حالت `readonly`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `763efef` — حذف `size="4"` روی `type="number"` و `max=""` خالی، و مخفی‌کردن دکمه‌های `+`/`-` در حالت `$readonly`.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [quantity-input.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/woocommerce/global/quantity-input.php#L54-L77)
- **شواهد:** چاپ `size="4"` روی `type="number"`، چاپ `max=""` خالی و فعال‌ماندن دکمه‌های `+`/`-` در حالت `$readonly === true`.
- **راه‌حل:** هم‌ترازسازی با الگوی WooCommerce 10.1+ و غیرفعال/مخفی‌کردن دکمه‌ها هنگام `$readonly`.

---

### WOO-25 — نبود نام دسته روی variation در `cart-modal.php`، و `novalidate` / نبود هوک ورود ووکامرس در `auth-modal.php`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `e80145e` — خواندن دسته‌بندی از محصول والد در `cart-modal.php` و حذف `novalidate` + افزودن `do_action('woocommerce_login_form')` در `auth-modal.php`.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [cart-modal.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/header/cart-modal.php#L70) و [auth-modal.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/header/auth-modal.php#L69) ([lines 120-130](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/header/auth-modal.php#L120-L130))
- **شواهد:** در `cart-modal.php:70` شناسه variation به `get_the_terms()` داده می‌شود (مرتبط با `CORE-22`)؛ در `auth-modal.php` صفت `novalidate` بدون اعتبارسنجی JS مانع چک فیلدهای خالی شده و `do_action('woocommerce_login_form')` فراخوانی نمی‌شود (حذف فیلدهای کپچا/احراز هویت افزونه‌ها).
- **راه‌حل:** خواندن والد در `cart-modal.php`، حذف `novalidate` و افزودن هوک `woocommerce_login_form` در `auth-modal.php`.

---

## ۴. سئو، اسکیما و قالب‌های فرانت‌اند (`SEO-01` تا `SEO-07` و `TPL-01` تا `TPL-11`)

### SEO-01 — خطای ضریب قیمت `IRHT`/`IRHR` و برچسب‌گذاری غلط ارز خارجی به عنوان `IRR` در اسکیمای محصول
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `a6475c4` — نرمال‌سازی `IRT`/`IRHT`/`IRHR` و حفظ ارزهای خارجی از طریق `MetaManager::normalizeProductOgPrice()` انجام شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [SchemaManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/SchemaManager.php#L552-L556) و [lines 679-714](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/SchemaManager.php#L679-L714)
- **شواهد:**
  ```php
  $wcCurrency = function_exists('get_woocommerce_currency') ? strtoupper((string) get_woocommerce_currency()) : 'IRT';
  $normalized = ($wcCurrency === 'IRT') ? ($rawPrice * 10) : $rawPrice;
  ...
  $currency = 'IRR';
  ```
- **علت و اثر:** برخلاف `MetaManager::normalizeProductOgPrice()`، اسکیمای `Product` فقط `IRT` را در ۱۰ ضرب می‌کند و نرخ‌های `IRHT` (هزار تومان: `*10000`) و `IRHR` (هزار ریال: `*1000`) را تبدیل نمی‌کند، همچنین قیمت‌های `USD`/`EUR` را به اشتباه با `'priceCurrency' => 'IRR'` منتشر می‌سازد (خطای Google Rich Results / Merchant Center).
- **راه‌حل:** استفاده از تابع مشترک نرمال‌سازی ارز همراه با بازگرداندن هم‌زمان مبلغ و کد ارز.

---

### SEO-02 — آلودگی Canonical با پارامتر `?lang=` بدون وجود افزونه چندزبانه
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `c06a41f` — متد `MetaManager::isMultilingualActive()` اضافه شد تا `?lang=` فقط هنگام فعال‌بودن افزونه چندزبانه حفظ شود.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [MetaManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/MetaManager.php#L425-L448)
- **شواهد:** `getCanonicalUrl()` پارامتر `$_GET['lang']` (`fa`/`en`/`ar`) را بدون چک کردن فعال‌بودن افزونه چندزبانه در URL کانونیکال و `og:url` حفظ می‌کند.
- **علت و اثر:** با افزودن `?lang=en` یا `?lang=fa` به هر آدرس فارسی، صفحات تکراری با canonical خودارجاعی ایندکس‌پذیر ایجاد می‌شوند.
- **راه‌حل:** محدودکردن حفظ `?lang=` به وجود افزونه چندزبانه فعال (مثل WPML/Polylang) و حذف آن در غیر این صورت.

---

### SEO-03 — نشت اسکیمای `FAQPage` روی نوشته‌ها، محصولات و دسته‌بندی‌ها با اسلاگ `faq`
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `41867d3` — تشخیص برگه FAQ به `post_type === 'page'` (و `is_page()` در نبود `$post` صریح) محدود شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [SchemaManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/SchemaManager.php#L946-L962) و [lines 999-1010](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/SchemaManager.php#L999-L1010)
- **شواهد:**
  ```php
  if ($tpl === 'page-templates/page-faq.php' || $slug === 'faq' || ...) {
      $isFaqPage = true;
  }
  ```
  بدون بررسی `is_page()` یا `$post->post_type === 'page'`.
- **علت و اثر:** اگر نوشته، محصول یا اولین آیتم یک آرشیو اسلاگ `faq` داشته باشد، اسکیمای سراسری `FAQPage` بدون وجود آکاردئون مرئی منتشر می‌شود و حتی در صفحه ۲ آرشیو `product_cat` از گارد `is_paged()` خط `1001` عبور می‌کند.
- **راه‌حل:** شرط `$post->post_type === 'page' && is_page()` را پیش از بررسی اسلاگ و قالب برگه الزامی کنید.

---

### SEO-04 — انتشار JSON-LD روی برگه‌های مشخص‌شده به‌عنوان `noindex`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `4a1364a` — گارد `MetaManager::isNoindexRequest()` به ابتدای `outputJsonLdSchemas()` اضافه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [SchemaManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/SchemaManager.php#L56-L63) (در مقایسه با [MetaManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/MetaManager.php#L88-L157))
- **شواهد:** `outputJsonLdSchemas()` فقط `404`، جستجو، سبد، تسویه و حساب کاربری را رد می‌کند و `MetaManager::isNoindexRequest()` (شامل فیلترهای پارامتری، نویسنده، پیوست و ترم‌های خالی) را چک نمی‌کند.
- **راه‌حل:** افزودن `|| MetaManager::isNoindexRequest()` به شرط خروج زودهنگام `outputJsonLdSchemas()`.

---

### SEO-05 — شمارش پاسخ‌های ادمین به عنوان `Review` مستقل و برش شمارنده دیدگاه در عدد ۱۰
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `1469d4b` — فیلترهای `'parent' => 0` و `'type' => 'review'` به `get_comments()` اضافه و شمارش `reviewCount` از سقف ۱۰ نود جدا شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [SchemaManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/SchemaManager.php#L718-L769) و [lines 789-791](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/SchemaManager.php#L789-L791)
- **شواهد:** `get_comments()` بدون `'parent' => 0` و `'type' => 'review'` فراخوانی می‌شود و با رسیدن `count($reviewNodes)` به `10`، `break` حلقه باعث توقف شمارش و قفل شدن `aggregateRating.reviewCount` روی سقف `10` می‌شود.
- **راه‌حل:** افزودن `'parent' => 0` و `'type' => 'review'` و جداسازی سقف خروجی نودها (`10`) از شمارش کل دیدگاه‌ها.

---

### SEO-06 — ساخت لینک 404 برای `og:image` و `Organization.logo` با مسیرهای نسبی تم یا ID عددی لوگو
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `37ee26c` — استفاده از `es_resolve_url()` برای مسیرهای نسبی و تبدیل شناسه‌های عددی `logo_image` در `getOrganizationSchema()` اعمال شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [MetaManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/MetaManager.php#L491-L519) و [SchemaManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/SEO/SchemaManager.php#L207-L236)
- **شواهد:** مسیرهای نسبی (مثل `images/hero.jpg`) به جای `es_resolve_url()` مستقیماً با `home_url('/')` چسبانده می‌شوند و `SchemaManager` ID عددی `logo_image` را هم به آدرس پیوست تبدیل نمی‌کند.
- **راه‌حل:** استفاده از `es_resolve_url()` در هر دو متد و تبدیل شناسه عددی در `getOrganizationSchema()`.

---

### SEO-07 — نبود هیچ تگ `<h1>` روی آرشیو پروژه‌ها هنگام غیرفعال بودن `arc_prj_hero_enabled`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `a09a1a0` — تگ `<h1>` جایگزین هنگام غیرفعال بودن هیروی آرشیو پروژه‌ها رندر شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [archive-projects.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L63)، [191](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L191)، [599](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L599)
- **شواهد:** تنها `<h1>` داخل بلوک هیرو است و خط `599` در `#archive` به صورت ثابت `<h2>` چاپ می‌کند.
- **راه‌حل:** رندر `<h1>` جایگزین در نبود هیرو (مشابه `home.php:220`).

---

### TPL-01 — متغیر تعریف‌نشده `$isLoggedIn` در `site-header.php` با غیرفعال‌سازی دکمه حساب کاربری
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `a5413a4` — متغیر `$isLoggedIn = is_user_logged_in();` به‌صورت بی‌شرط در ابتدای `site-header.php` مقداردهی شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [site-header.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/header/site-header.php#L292-L304)، [line 464](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/header/site-header.php#L464)، [line 500](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/header/site-header.php#L500)
- **شواهد:** `$isLoggedIn = is_user_logged_in();` فقط درون شرط `$actionKey === 'account' && $showAccount` تعریف می‌شود؛ با غیرفعال بودن این دکمه، خطوط `464` و `500` اخطار `Undefined variable $isLoggedIn` می‌دهند و لینک پنل موبایل حتی برای کاربران واردشده مودال لاگین باز می‌کند.
- **راه‌حل:** مقداردهی `$isLoggedIn = is_user_logged_in();` در ابتدای `site-header.php`.

---

### TPL-02 — ناپدیدشدن دکمه تماس تلفنی کارخانه در آرشیو پروژه‌ها با ارقام فارسی
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `a1af089` — شماره تماس `$prjContactPhone` پس از حذف پرانتزها با `es_clean_phone()` نرمال‌سازی شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [archive-projects.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L65-L66) و [lines 220-226](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L220-L226)
- **شواهد:** `$prjPhoneClean = preg_replace('/[^0-9+]/', '', $prjContactPhone);` روی پیش‌فرض ارقام فارسی باعث خالی شدن `$prjPhoneClean` و رد شدن شرط `if (!empty($prjPhoneClean))` خط `220` می‌شود.
- **راه‌حل:** استفاده از `es_clean_phone((string) $prjContactPhone)` مشابه `WOO-07`.

---

### TPL-03 — شماره تلفن ۱۳ رقمی خراب (`tel:0319109101110`) در فوتر به علت «(۱۰ خط ویژه)»
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `fba9c83` — یادداشت‌های داخل پرانتز از `$phoneFactory` و `$phoneSales` پیش از `es_clean_phone()` حذف شدند.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [site-footer.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/footer/site-footer.php#L75) و [line 232](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/footer/site-footer.php#L232)
- **شواهد:**
  ```php
  $phoneFactory = $optWithFallback('footer_phone_factory', 'phone_factory', '۰۳۱ - ۹۱۰۹۱۰۱۱ (۱۰ خط ویژه)');
  ...
  <a href="tel:<?php echo esc_attr(function_exists('es_clean_phone') ? es_clean_phone($phoneFactory) : ...); ?>">
  ```
- **علت و اثر:** `es_clean_phone()` عدد `۱۰` داخل پرانتز را به `10` تبدیل و به انتهای شماره می‌چسباند (`0319109101110`).
- **راه‌حل:** حذف متن داخل پرانتز با `preg_replace('/\([^)]*\)/u', '', $phoneFactory)` پیش از فراخوانی `es_clean_phone()`.

---

### TPL-04 — اسکیپ دوگانه عبارت جستجو با `get_search_query()`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `a48a844` — در `search.php`، `home.php` و `archive-projects.php` پیش از `esc_html`/`esc_attr` از `get_search_query(false)` استفاده شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [search.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/search.php#L14)؛ [home.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/home.php#L107)؛ [archive-projects.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L569) ([line 825](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L825))
- **شواهد:** `get_search_query()` بدون پارامتر `false` خروجی را از `esc_attr()` عبور می‌دهد و پاس دادن آن به `esc_html()` یا `esc_attr()` موجودیت‌هایی مثل `&quot;` را به شکل متنی چاپ می‌کند.
- **راه‌حل:** استفاده از `get_search_query(false)` پیش از اسکیپ مجدد.

---

### TPL-05 — نمایش کنترل‌ها و کشوی خالی فیلتر موبایل در آرشیو پروژه‌ها با وجود خاموش‌بودن `arc_prj_filters_enabled`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `7c6b22e` — نوار فیلتر موبایل، FAB و کشوی موبایل نیز به شرط `$filtersEnabled` محدود شدند.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [archive-projects.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L382-L578)، [583-595](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L583-L595)، [778-932](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L778-L932)
- **شواهد:** شرط `arc_prj_filters_enabled` فقط روی `<aside>` دسکتاپ اعمال شده و نوار موبایل، FAB و کشوی موبایل بدون گارد رندر می‌شوند (در حالی که سورس‌های Mirror داخل `<aside>` حذف شده‌اند).
- **راه‌حل:** تعریف `$filtersEnabled = !function_exists('es_is_on') || es_is_on('arc_prj_filters_enabled', true);` و قرار دادن نوار موبایل، دکمه شناور و کشوی فیلتر داخل شرط `if ($filtersEnabled)`.

---

### TPL-06 — نادیده‌گرفتن تنظیم `blog_archive_cats_enabled` در بخش هیروی وبلاگ
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `cdcc136` — بررسی `es_is_on('blog_archive_cats_enabled', true)` به دسته‌بندی‌های بخش هیرو نیز اضافه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [home.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/home.php#L110-L122) و [line 227](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/home.php#L227)
- **شواهد:** شرط `es_is_on('blog_archive_cats_enabled', true)` فقط در شاخه `!$showBlogHero` (خط `227`) آمده و در هیروی پیش‌فرض (خط `111`) بررسی نمی‌شود.
- **راه‌حل:** افزودن همین شرط به خط `111`.

---

### TPL-07 — فوکوس‌پذیر ماندن لینک اسلایدهای پنهان در اسلایدر هیروی وبلاگ (`aria-hidden="true"` بدون `tabindex="-1"`)
- **شدت:** Medium (هم‌خانواده با `FE-05`)
- **وضعیت:** ✅ رفع شد — کامیت `7b48962` — صفت `tabindex="-1"` برای اسلایدهای غیرفعال در `home.php` اضافه شد (همگام‌سازی JS در `8320202` انجام شده است).
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [home.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/home.php#L162-L165)
- **شواهد:** لینک‌های `<a>` اسلایدهای غیرفعال با `opacity-0 pointer-events-none` و `aria-hidden="true"` همچنان در چرخه Tab کیبورد باقی می‌مانند (برخلاف `archive-projects.php:299`).
- **راه‌حل:** افزودن `tabindex="-1"` روی اسلایدهای غیرفعال در PHP و به‌روزرسانی آن در JS (`main.js:3845-3862`).

---

### TPL-08 — تاریخ اشتباه سراسری و عدم تطابق `datetime` در کارت مقاله و کارت پروژه
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کمیت‌های `d221a23` و `c810869` — ارسال `$postId` به `get_the_date('c', $postId)` در کارت مقاله و استخراج ISO `datetime` از `finish-pro-time` در کارت پروژه با حفظ `<time datetime=>` انجام شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [card-post.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/cards/card-post.php#L320) و [card-project.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/cards/card-project.php#L205)
- **شواهد:** هر دو کارت `get_the_date('c')` را بدون پاس دادن `$postId` / `$projectId` صدا می‌زنند (در آیتم‌های خارج از لوپ یا fallback تاریخ صفحه اصلی چاپ می‌شود) و در کارت پروژه `datetime` تاریخ انتشار پست است در حالی که متن متای `finish-pro-time` است.
- **راه‌حل:** ارسال شناسه به `get_the_date('c', $postId)` و استخراج ISO از `$finishTimeRaw` برای کارت پروژه.

---

### TPL-09 — پردازش نادرست آدرس‌های نسبی و لینک‌های `tel:`/`mailto:` در بخش‌های داخلی و About/FAQ/Licenses
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `e595fcc` — تمام بررسی‌های `FILTER_VALIDATE_URL` و `home_url()` در ۶ تمپلیت‌پارت به `es_resolve_url()` تبدیل شدند.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [section-about-intro.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/home/section-about-intro.php#L10)؛ [section-principles.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/about/section-principles.php#L27-L29)؛ [about/section-cta.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/about/section-cta.php#L24-L26)؛ [faq/section-cta.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/faq/section-cta.php#L25-L27)؛ [section-tenders.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/licenses/section-tenders.php#L21-L23)؛ [licenses/section-cta.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/licenses/section-cta.php#L24-L26)
- **شواهد:** در `section-about-intro.php` تابع `FILTER_VALIDATE_URL` مسیرهای نسبی `images/...` را رد می‌کند و در ۵ بخش CTA دیگر هر لینک غیر-`http`/`#` (مثل `tel:` یا `mailto:`) به `home_url()` پاس داده شده و آدرس خراب `https://site.com/tel:...` می‌سازد.
- **راه‌حل:** یکسان‌سازی تمام موارد با `es_resolve_url()`.

---

### TPL-10 — کوئری اضافی پروژه‌های مشابه در حالت غیرفعال و مغایرت تعداد محصولات استفاده‌شده در `single-projects.php`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `cf6188b` — کوئری `$otherProjsQuery` به `spr_related_enabled` مشروط، پارامترهای `no_found_rows`/`post_status` اضافه و شمارش از `$usedProdsQuery->post_count` خوانده شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [single-projects.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/single-projects.php#L628-L645)، [729-737](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/single-projects.php#L729-L737)، [836-843](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/single-projects.php#L836-L843)
- **شواهد:** `$otherProjsQuery` حتی وقتی `spr_related_enabled` خاموش است بدون `no_found_rows` اجرا می‌شود و `$usedProdsQuery` به جای `post_count` واقعی منتشرشده‌ها، تعداد خام شناسه‌های متای `mortabet_mahsole_2` (شامل پیش‌نویس/حذف‌شده‌ها) را چاپ می‌کند.
- **راه‌حل:** چک تنظیم `spr_related_enabled` پیش از کوئری، افزودن `'post_status' => 'publish'` و `'no_found_rows' => true` و استفاده از `$usedProdsQuery->post_count`.

---

### TPL-11 — گرید خالی در صفحه اول وبلاگ با `posts_per_page <= 3` و ستون خالی در صفحات دوم به بعد
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `2300002` — هیروی وبلاگ در صفحات `is_paged()` پنهان و شرط `$skipSliderInGrid` با تعداد پست‌های صفحه جاری (`count($wp_query->posts)`) مقایسه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [home.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/home.php#L27-L47) و [lines 264-277](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/home.php#L264-L277)
- **شواهد:** شرط `(!is_paged() || is_main_query())` روی کوئری اصلی همیشه `true` است (چاپ ستون چپ خالی اسلایدر در `/page/2/`+)، و `$skipSliderInGrid` از `$totalPosts` (`found_posts`) استفاده می‌کند نه تعداد پست‌های صفحه جاری (`count($wp_query->posts)`) که با `posts_per_page <= 3` کل مقالات صفحه ۱ را رد می‌کند.
- **راه‌حل:** چک کردن `!is_paged()` برای نمایش اسلایدر هیرو و مقایسه با `count($wp_query->posts)` در `$skipSliderInGrid`.

---

## ۵. جاوااسکریپت فرانت‌اند، CSS و ابزارهای ساخت/انتشار (`FE-01` تا `FE-07`)

### FE-01 — تداخل و دوباره‌بایندشدن کشوی فیلتر موبایل بین `main.js` و `archive-ui.js`
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `5a99106` — گارد `data-drawer-ready !== 'true'` به `archive-ui.js` اضافه شد و قفل اسکرول با `document.body.style.overflow` یکپارچه گردید.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [main.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L598-L666) ([783-787](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L783-L787))، [archive-ui.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/archive-ui.js#L295-L357)، [archive-projects.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L379) ([line 790](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L790))، [AssetManager.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/inc/Core/AssetManager.php#L317)
- **شواهد:**
  ```js
  // main.js:601-602
  if (drawer.getAttribute("data-drawer-ready") === "true") return;
  drawer.setAttribute("data-drawer-ready", "true");

  // archive-ui.js:301-303 (بدون بررسی مقدار قبلی!)
  if (drawer) {
      drawer.setAttribute('data-drawer-ready', 'true');
  }
  ```
- **علت و اثر:** `archive-ui.js` بعد از `main.js` لود می‌شود و بدون چک `data-drawer-ready === 'true'` دوباره رویدادهای باز/بستن کشو، `backdrop` و `Escape` را ثبت می‌کند؛ علاوه بر اجرای مضاعف انیمیشن و وضعیت `isClosing` مستقل، `main.js` با `document.body.style.overflow` و `archive-ui.js` با کلاس `overflow-hidden` با زمان‌بندی ناهماهنگ کار می‌کنند.
- **راه‌حل:** افزودن گارد `if (drawer.getAttribute('data-drawer-ready') === 'true') return;` در `archive-ui.js` و یکپارچه‌سازی قفل اسکرول.

---

### FE-02 — فراخوانی تابع تعریف‌نشده `closeMobileDrawer()` و به‌هم‌خوردن state منوی موبایل
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `c3f2c5a` — تابع `closeMobileDrawer` از طریق `setMenuOpen(false)` در `initNavbar()` تعریف و پیش از بازشدن مودال‌های جستجو و احراز هویت فراخوانی شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [main.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L2130-L2141) و [lines 2723-2731](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L2723-L2731)
- **شواهد:**
  ```js
  // خط 2726:
  if (typeof closeMobileDrawer === "function") {
    closeMobileDrawer();
  }
  openAuthModal();
  ```
- **علت و اثر:** تابع `closeMobileDrawer` تعریف نشده (`setMenuOpen` محلی درون `initNavbar` است)؛ بنابراین کلیک روی ورود از داخل منوی موبایل کشوی منو را نمی‌بندد (`z-[90]` روی/پشت `authModal` باقی می‌ماند). در خط `2130-2136` هم با زدن جستجو داخل سایدبار موبایل فقط کلاس `hidden` اضافه می‌شود و متغیر `isOpen`، وضعیت `aria-expanded` و `disableModalFocusTrap` ریست نمی‌گردد؛ کلیک بعدی همبرگر به اشتباه فکر می‌کند منو هنوز باز است.
- **راه‌حل:** ارسال رویداد سراسری بستن منو یا ذخیره رفرنس بسته کردن `setMenuOpen(false)` در اسکوپ `initTheme()` و فراخوانی آن پیش از بازشدن مودال‌های احراز هویت و جستجو.

---

### FE-03 — سلکتور ناموجود در Focus-Trap مودال جستجو و شنونده بی‌شرط کلید `Escape`
- **شدت:** High
- **وضعیت:** ✅ رفع شد — کامیت `29dffbd` — سلکتور فوکوس به `[data-global-search-input="true"]` اصلاح و شنونده `Escape` به باز بودن مودال جستجو مقید شد.
- **وضعیت:** 🔄 در صف رفع فوری (موج فعلی)
- **مسیر:** [main.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L2096-L2101) و [lines 2167-2169](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L2167-L2169)؛ [site-header.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/template-parts/header/site-header.php#L338)
- **شواهد:**
  ```js
  // main.js:2101 (صفت واقعی در site-header.php:338 برابر data-global-search-input="true" است)
  enableModalFocusTrap(searchModal, { initialFocus: '[data-search-input="true"]' });
  ...
  // main.js:2167-2169
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") closeSearchModal();
  });
  ```
- **علت و اثر:** سلکتور `[data-search-input="true"]` پیدا نمی‌شود و پس از ۵۰ms فوکوس به دکمه بستن پرش می‌کند؛ همچنین با زدن `Escape` در **هر کجای سایت** (حتی هنگام باز بودن مودال سبد خرید یا ورود)، `closeSearchModal()` بدون بررسی باز بودن سرچ‌مودال اجرا و تله فوکوس مودال فعال را مختل می‌کند.
- **راه‌حل:** تغییر سلکتور به `'[data-global-search-input="true"]'` و افزودن `!searchModal.classList.contains("hidden")` در شنونده `Escape`.

---

### FE-04 — نادیده‌گرفتن خطا در `removeCartItem()`، نبود چک `res.ok` و نقص `applyCartFragments()`
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `0e91648` — هلپر `parseJsonResponse` (بررسی `res.ok` و نوع JSON)، نمایش خطا در `removeCartItem` و جایگزینی کامل نودهای فرگمنت با `DocumentFragment` اضافه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [main.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L2527-L2543) ([2577-2650](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L2577-L2650)) و [live-filters.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/live-filters.js#L202-L252) ([406-445](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/live-filters.js#L406-L445))
- **شواهد:**
  1. تابع `removeCartItem()` (خطوط `2621-2628`) برخلاف `updateCartItemQuantity()` هیچ شاخه `else` برای `data && !data.success` ندارد و پیام خطا (`setCartModalError`) را نمایش نمی‌دهد.
  2. فراخوانی‌های `fetch` مستقیماً `.then(res => res.json())` را بدون چک `res.ok` یا `content-type` صدا می‌زنند و پاسخ‌های خطای HTML سرور/WAF به خطای پارس JSON تبدیل می‌شوند.
  3. `applyCartFragments()` خط `2537` فقط `temp.firstElementChild` را جایگزین می‌کند و نودهای خواهر احتمالی داخل فرگمنت را رها می‌سازد.
- **راه‌حل:** افزودن گارد `if (!res.ok)` پیش از `.json()`، هندل `!data.success` در `removeCartItem()` و جایگزینی امن کل فرزندان یا validation صریح فرگمنت.

---

### FE-05 — نادیده‌گرفتن `prefers-reduced-motion: reduce` در تایمرهای اسلایدر JS و دو انیمیشن بی‌نهایت CSS
- **شدت:** Medium (هم‌خانواده با `TPL-07`)
- **وضعیت:** ✅ رفع شد (کامل: JS و `theme-components.css` + `woocommerce-custom.css`) — کمیت‌های `8320202` و `589f25e` — رعایت `prefers-reduced-motion` و `visibilitychange` در اسلایدرها، همگام‌سازی `tabindex` در `bGoTo()` و توقف انیمیشن‌های `.ese-hero-glass-title` و `es-timeline-pulse`.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [main.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L2947-L3014) ([3728-3759](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L3728-L3759)، [3835-3885](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L3835-L3885))؛ [theme-components.css](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/css/theme-components.css#L846-L879)؛ [woocommerce-custom.css](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/css/woocommerce-custom.css#L362-L375)
- **شواهد:**
  - `initHeroSection()` (`:3010`)، `initBlogCarousels()` (`:3752`) و `blogSlider` در `initStandaloneUiHandlers()` (`:3871`) بدون بررسی `prefers-reduced-motion: reduce` و `document.hidden` تایمر پخش خودکار `setInterval` را اجرا می‌کنند؛ ضمن اینکه `bGoTo` در `:3854` فقط `aria-hidden` را تغییر می‌دهد و `tabindex="-1"` اسلایدها را آپدیت نمی‌کند.
  - انیمیشن بی‌نهایت `.ese-hero-glass-title` (`eseHeroShimmer 3.5s linear infinite`) و `.es-order-timeline-step.active .relative > span.relative` (`es-timeline-pulse 2s infinite`) هیچ قاعده `@media (prefers-reduced-motion: reduce)` ندارند.
- **راه‌حل:** توقف پخش خودکار اسلایدرها در حالت `reduceMotion` و تب غیرفعال (`visibilitychange`)، همگام‌سازی `tabindex` در `bGoTo` و غیرفعال‌کردن هر دو انیمیشن CSS در `@media (prefers-reduced-motion: reduce)`.

---

### FE-06 — اجرای ناخواسته `initProjectsArchive()` روی `archive-projects.php` رغم نبود ساختار گرید قدیمی
- **شدت:** Medium
- **وضعیت:** ✅ رفع شد — کامیت `2e51287` — اجرای `initProjectsArchive()` به وجود `[data-project-grid="true"]` پیش از بایند کشو مشروط شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [main.js](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/js/main.js#L783-L860) و [archive-projects.php](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L379) ([598-610](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/archive-projects.php#L598-L610))
- **شواهد:** بخش `<section id="archive" ... data-projects-archive="true">` باعث اجرای `initProjectsArchive()` در `main.js` می‌شود؛ با وجود رندر سرورمحور کارت‌ها (نبود `data-project-grid` / `data-project-item`), این تابع همچنان `initArchiveDrawer(archive)` را صدا زده و باعث ایجاد برخورد با `archive-ui.js` (`FE-01`) می‌شود و در هر قالبی بدون فیلتر سروری به پیش‌فرض‌های قدیمی کلاینتی سقوط می‌کند.
- **راه‌حل:** افزودن گارد صریح (`data-filters-server="true"` یا هماهنگ با `archive-ui.js`) برای جلوگیری از اجرای `initArchiveDrawer` تکراری.

---

### FE-07 — `errorRecovery: true` در مینی‌فای CSS، نبود چک sync فایل‌های `.min.*` در CI و جاافتادن `*bugs*.md` در `verify_zip()`
- **شدت:** Low
- **وضعیت:** ✅ رفع شد — کامیت `0d5906d` — گزینه `errorRecovery: false` تنظیم، گام هم‌ترازی `.min.*` به `release-ci.yml` و بررسی `*bugs*.md` به `verify_zip()` اضافه شد.
- **وضعیت:** ⏳ بعداً اصلاح شود
- **مسیر:** [build-assets.mjs](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/scripts/build-assets.mjs#L233-L239)، [release-ci.yml](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/.github/workflows/release-ci.yml#L130-L156) و [build-release-zip.py](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/scripts/build-release-zip.py#L62-L63) ([281-298](file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/scripts/build-release-zip.py#L281-L298))
- **شواهد:**
  1. `build-assets.mjs:237` با `errorRecovery: true` خطاهای نحوی CSS غیر-Tailwind را در زمان ساخت پنهان می‌کند.
  2. `release-ci.yml:133` فقط `styles.css` (`npm run check:css`) را چک می‌کند و مطابقت سایر فایل‌های `.min.css`/`.min.js` با سورس را بررسی نمی‌نماید.
  3. `build-release-zip.py:281-298` در تابع `verify_zip()` فقط دو نام `seobug-antigravity.md` و `seobugs.md` را بررسی می‌کند و الگوی `*bugs*.md` (شامل `uibugs.md` و `secondbugs.md`) را در مرحله تست نهایی ZIP چک نمی‌کند (هرچند در `HARD_EXCLUDED_GLOBS` خط `63` مستثنی شده‌اند).
- **راه‌حل:** تنظیم `errorRecovery: false` در `build-assets.mjs`، افزودن گام بررسی تفاوت بایت‌های `.min.*` در CI، و اضافه کردن چک `fnmatch("*bugs*.md")` در `verify_zip()`.
