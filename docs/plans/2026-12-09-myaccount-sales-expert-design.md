# طراحی سیستم مدیریت و تخصیص کارشناسان فروش در پنل کاربری

**تاریخ:** 2026-12-09  
**مسیر اجرایی تاییدشده:** رویکرد ۱ — سرویس مرکزی `SalesExpertManager`  
**محدوده:** تنظیمات قالب (`OptionsSchema` / `ThemeOptions`)، پروفایل و جدول کاربران وردپرس، سایدبار حساب کاربری و کارت تب استعلام‌ها (`?tab=inquiries`).

---

## ۱. اهداف و نیازمندی‌ها

1. **قابلیت ویرایش کامل کارت کارشناس در تب استعلام‌ها (`?tab=inquiries`):**
   - برچسب و مقدار تمام ۳ بخش کارت («کارشناس فروش مسئول»، «تلفن مستقیم کارخانه»، «زمان پاسخگویی و صدور پیش‌فاکتور») از طریق **تنظیمات قالب ← صفحات داخلی ← تنظیمات برگه حساب کاربری** قابل ویرایش باشد.
2. **منبع یکپارچه کارشناسان فروش:**
   - کارشناسان تعریف‌شده در بخش **«تماس با ما ← کارشناسان و تیم مهندسی فروش»** (`contact_sales_team`) به‌صورت خودکار به همراه شماره تماس مستقیمشان در لیست انتخابگرهای پنل کاربری ظاهر شوند.
   - مدیر سایت بتواند در تنظیمات **حساب کاربری**، فهرست کارشناسان اختصاصی پنل (`myaccount_sales_experts`) را با نام، سمت، شماره تماس اختصاصی و زمان پاسخگویی اختصاصی ایجاد یا ویرایش کند.
3. **کارشناس پیش‌فرض و تخصیص اختصاصی به هر مشتری:**
   - انتخاب **کارشناس پیش‌فرض پنل کاربری** در تنظیمات قالب (`myaccount_default_sales_expert`).
   - تخصیص یک کارشناس مشخص (به همراه امکان ثبت شماره تماس و زمان پاسخگویی جایگزین مختص همان مشتری) در صفحه **ویرایش کاربر وردپرس** (`کاربران ← ویرایش کاربر`) با نمایش وضعیت در ستون جدول کاربران.
4. **همگام‌سازی کامل در فرانت‌اند:**
   - کارشناس مؤثر کاربر به‌صورت هم‌زمان در **کارت سایدبار پنل کاربری** (`woocommerce/myaccount/my-account.php`) و **کارت تب استعلام‌ها** (`woocommerce/myaccount/dashboard.php`) اعمال شود.

---

## ۲. معماری و کامپوننت‌ها

### ۲.۱. کلاس سرویس مرکزی: `inc/Admin/SalesExpertManager.php`

Namespace: `\ErfanSanat\Theme\Admin\SalesExpertManager`

- **ثابت‌ها:**
  - `USER_META_EXPERT = '_es_assigned_sales_expert'`
  - `USER_META_PHONE = '_es_assigned_sales_phone'`
  - `USER_META_RESPONSE = '_es_assigned_response_time'`
  - `NONCE_ACTION = 'es_save_user_sales_expert'`
  - `NONCE_NAME = 'es_sales_expert_nonce'`

- **متدهای کلیدی و امضاها:**
  - `public static function init(): void`: اتصال هوک‌های `show_user_profile`، `edit_user_profile`، `personal_options_update`، `edit_user_profile_update`، `manage_users_columns`، `manage_users_custom_column`.
  - `public static function getAllExperts(?array $options = null): array`: ادغام ردیف‌های معتبر از `contact_sales_team` و `myaccount_sales_experts`. هر آیتم شامل:
    - `id` (`string`, پیشوند `contact:` یا `custom:`)
    - `name` (`string`)
    - `role` (`string`)
    - `phone` (`string`)
    - `response_time` (`string`)
    - `source` (`'contact'|'custom'`)
    - `source_label` (`string`: `'تماس با ما'` یا `'اختصاصی پنل'`)
  - `public static function getSelectChoices(bool $includeInheritOption = false, string $inheritLabel = '', ?array $options = null): array`: بازگرداندن آرایه کلید ← برچسب برای کشوهای انتخابگر در تنظیمات قالب و پروفایل کاربر.
  - `public static function findExpertById(string $expertId, ?array $options = null): ?array`
  - `public static function resolveForUser(int $userId = 0, ?array $options = null): array`: بازگرداندن اطلاعات نهایی کارشناس کاربر شامل:
    - `id`, `name`, `role`, `phone`, `phone_clean`, `response_time`, `expert_label`, `phone_label`, `response_label`, `source`
  - `public static function renderUserProfileSection(\WP_User $user): void`
  - `public static function saveUserProfileFields(int $userId): void`: بررسی `current_user_can('edit_users')`، بررسی `wp_verify_nonce` و ذخیره/حذف امن متای کاربر.
  - `public static function filterUsersColumns(array $columns): array`
  - `public static function renderUsersColumn(string $output, string $columnName, int $userId): string`

### ۲.۲. الگوریتم اولویت و fallback (`resolveForUser`)

1. خواندن برچسب‌های کارت از تنظیمات قالب:
   - `myaccount_inq_expert_label` (پیش‌فرض: `'کارشناس فروش مسئول'`)
   - `myaccount_inq_phone_label` (پیش‌فرض: `'تلفن مستقیم کارخانه'`)
   - `myaccount_inq_response_label` (پیش‌فرض: `'زمان پاسخگویی و صدور پیش‌فاکتور'`)
   - `myaccount_inq_response_value` (پیش‌فرض: `'حداکثر ۳۰ دقیقه کاری'`)
2. تعیین کارشناس پایه:
   - اگر `$userId > 0` دارای `_es_assigned_sales_expert` معتبر در `getAllExperts()` باشد، همان کارشناس انتخاب می‌شود.
   - در غیر این صورت، اگر `myaccount_default_sales_expert` تنظیم و در `getAllExperts()` موجود باشد، کارشناس پیش‌فرض انتخاب می‌شود.
   - در غیر این صورت (یا در صورت انتخاب حالت `legacy_default` / حذف کارشناس)، بازگشت امن به:
     - نام: `sales_manager_name` (پیش‌فرض: `'آقای محمدعلی قربانی'`)
     - تلفن: `myaccount_support_phone` یا `phone_factory` (پیش‌فرض: `'۰۳۱-۹۱۰۹۱۰۱۱'`)
3. اعمال بازنویسی‌های اختیاری:
   - اگر خود کارشناس در `myaccount_sales_experts` فیلد `response_time` پر داشته باشد، جایگزین `myaccount_inq_response_value` می‌شود.
   - اگر در متای کاربر `_es_assigned_sales_phone` غیرخالی ثبت شده باشد، جایگزین `phone` می‌شود.
   - اگر در متای کاربر `_es_assigned_response_time` غیرخالی ثبت شده باشد، جایگزین `response_time` می‌شود.
4. ساخت `phone_clean` با `es_clean_phone()` برای لینک `tel:`.

### ۲.۳. تغییرات تنظیمات ادمین (`OptionsSchema.php` و `ThemeOptions.php`)

- اضافه شدن فیلدهای زیر به پنل `تنظیمات برگه حساب کاربری (My Account)` در `inc/Admin/OptionsSchema.php`:
  - `myaccount_default_sales_expert` (`select` با گزینه‌های پویا از `SalesExpertManager::getSelectChoices`)
  - `myaccount_sales_experts` (`repeater` با زیرفیلدهای `expert_id`، `name`، `role`، `phone`، `response_time`)
  - `myaccount_inq_expert_label` (`text`)
  - `myaccount_inq_phone_label` (`text`)
  - `myaccount_inq_response_label` (`text`)
  - `myaccount_inq_response_value` (`text`)
- در `inc/Admin/ThemeOptions.php`:
  - پشتیبانی `sanitizeFieldBySchema` از اعتبارسنجی پویا برای `myaccount_default_sales_expert`.
  - تولید/حفظ خودکار `expert_id` هنگام سَنیتایز رپیتر `myaccount_sales_experts` در صورت خالی بودن.
- در `inc/Core/Theme.php`:
  - مقداردهی اولیه `SalesExpertManager::init()` در بخش `is_admin()`.

### ۲.۴. اتصال فرانت‌اند

- `woocommerce/myaccount/my-account.php`: دریافت `$resolvedExpert = SalesExpertManager::resolveForUser($currentUserId)` و نمایش نام، سمت (اختیاری) و تلفن اختصاصی در کارت «کارشناس فروش اختصاصی شما».
- `woocommerce/myaccount/dashboard.php`: نمایش عناوین قابل ویرایش هر ۳ ستون و مقادیر `$resolvedExpert` (همراه لینک `tel:` روی تلفن تماس).

---

## ۳. امنیت و کنترل خطا

- ویرایش و ذخیره متای کارشناس روی پروفایل کاربر صرفاً با بررسی `current_user_can('edit_users')` و `wp_verify_nonce()` انجام می‌شود تا کاربر نهایی نتواند با ارسال POST در پروفایل خود، کارشناسش را تغییر دهد.
- تمام مقادیر قبل از ذخیره با `sanitize_text_field` پاک‌سازی و هنگام رندر با `esc_html` و `esc_attr` خروجی گرفته می‌شوند.
- در `tests/bootstrap.php` stub تابع `delete_user_meta` برای اجرای تست‌های آفلاین تکمیل می‌شود.
