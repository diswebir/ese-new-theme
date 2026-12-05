# بازطراحی متاباکس «مشخصات تخصصی و اطلاعات تکمیلی محصول» — سند طراحی

- **تاریخ:** ۲۰۲۶-۱۲-۰۲
- **دامنه:** `inc/Admin/ProductMetaboxes.php` + دو دارایی ادمین جدید + دو مهاجرت داده + سه نقطه فراخوانی فرانت
- **وضعیت:** منتظر تأیید

---

## ۱. چرا (Intent)

متاباکس فعلی محصول دو مشکل جدا دارد که همدیگر را تشدید می‌کنند:

**الف) UI:** کلاس‌های `es-metabox-wrapper` / `es-pm-tab` / `es-pm-pane` در هیچ CSS قالب تعریف نشده‌اند (grep در کل قالب = صفر). کل ظاهر با ~۴۰ `style=` درون‌خطی و یک `<script>` داخل بدنه متاباکس ساخته می‌شود. هیچ `label[for]`، هیچ CSS مشترک، هیچ حالت خالی، و دکمه‌های تب با `button-primary` به شکل بلوک‌های آبی نمایش داده می‌شوند. در حالی که قالب خودش یک سیستم ادمین دارد (`assets/css/admin-options.css` با `.es-panel` / `.es-field` / `.es-tab-btn`) و یک الگوی دارایی اسکوپ‌شده (`inc/Navigation/NavMenuMetaBox.php`).

**ب) داده:** چهار نقص که از دیتابیس تأیید شده‌اند:

| # | نقص | شاهد |
|---|-----|------|
| ۱ | `true_sale` بی‌صدا «فعال» فرض می‌شود | `ProductMetaboxes.php:147-149`؛ ۱۲ از ۳۲ محصول ردیف ندارند و در `MetaManager.php:553` و `SchemaManager.php:607` قابل خرید حساب می‌شوند |
| ۲ | گالری تکراری | `galerry_produ` روی ۱۰ محصول، `_product_image_gallery` روی ۳۲؛ در ۱۰ از ۱۰ مورد IDها متفاوت‌اند؛ `gallery.php:15-20` همیشه بومی را اول می‌خواند → ویرایش ادمین بی‌اثر |
| ۳ | تایپ دستی ID | `project-ids` (ID پست) و `usage_countr` (ID ترم `project_type`) فیلد متنی خام; ۳۱ محصول آرایه ترم-ID دارند |
| ۴ | فیلد مرده | `factory_feature` هیچ خواننده‌ای ندارد (۱ ردیف)، در حالی که جایگاهش در `card-product.php:530` با یک رشته هاردکد پر می‌شود |

**هدف:** یک متاباکس که (۱) ظاهرش با سیستم ادمین خودِ قالب یکی باشد، (۲) هر فیلد آن یک مصرف‌کننده واقعی داشته باشد، (۳) شکل داده‌اش صریح و معتبر باشد، و (۴) هیچ محصول موجودی رفتارش عوض نشود.

## ۲. اهداف، غیراهداف، ضداهداف

**اهداف**
- بازنویسی `ProductMetaboxes.php` روی سه رندرر مشترک (`renderField` / `renderRepeater` / `renderPicker`).
- CSS و JS جدا و اسکوپ‌شده، هم‌خوان با توکن‌های `admin-options.css`.
- جایگزینی فیلدهای «ID خام» با انتخاب‌گر واقعی (جست‌وجوی پروژه، چک‌باکس ترم).
- `true_sale` سه‌گزینه‌ای صریح + backfill مقدار مؤثر فعلی.
- حذف `galerry_produ` پس از مهاجرت به گالری بومی ووکامرس.
- اتصال `factory_feature` به جایگاه واقعی‌اش در کارت محصول.

**غیراهداف**
- بازطراحی متاباکس پروژه (`ProjectMetaboxes.php`) یا تاکسونومی‌ها.
- مهاجرت به موتور `FieldRenderer`/`OptionsSchema` (راه C رد شد).
- تغییر کلیدهای متا (سازگاری JetEngine حفظ می‌شود).
- تغییر منطق نمایش محصول در فرانت، به‌جز دو مورد بند ۵.۸.

**ضداهداف (شکست محسوب می‌شود)**
- هر محصولی پس از اجرا رفتار فروش متفاوتی نشان دهد.
- هر تصویری از گالری محصولات از فرانت حذف شود.
- ذخیره‌سازی آزمایشی، داده موجود را پاک کند.

## ۳. محدودیت‌ها

- PHP 8.2، WordPress فعلی، WooCommerce 11.3.1، قالب RTL.
- کلیدهای متا باید عیناً حفظ شوند (`product-feature2_copy`, `vaule_of_variable`, `add-new-feature`, `add-new-usage`, `name_question`, `answer_question`) — JetEngine/داده موجود به آن‌ها وابسته است.
- شکل ذخیره: repeater = آرایه سریالایز با کلید `item-N`؛ `project-ids` و `usage_countr` = آرایه رشته‌ای از ID.
- `decodeMeta()` عمومی است و در `specs-table.php`, `gallery.php`, `single-product.php` استفاده می‌شود → امضایش نباید بشکند.
- ویرایشگر محصول ووکامرس کلاسیک است؛ JS نباید به `DOMContentLoaded` تکیه کند (متاباکس ممکن است دیرتر رندر شود).

## ۴. راه‌های بررسی‌شده

| راه | مزیت | هزینه | نتیجه |
|-----|------|-------|-------|
| **A** پچ درجا | کمترین ریسک | تکرار چهارباره منطق repeater، شش تب شلوغ باقی می‌ماند | رد |
| **B** بازنویسی درجا + لایه فیلد مشترک | UI یکدست بدون دست‌زدن به بقیه کد؛ باگ‌های داده در همان مسیر رفع می‌شوند | بازنویسی ۶۲۱ خط + دو دارایی جدید | **انتخاب‌شده** |
| **C** بازسازی روی `FieldRenderer` | یکدستی کامل با Theme Options | آن موتور برای `wp_options` نوشته شده؛ لایه اقتباس + درگیرکردن ۳۲۴۵ خط `OptionsSchema` | رد |

**انتخاب کاربر:** B.

## ۵. طراحی

### ۵.۱ چیدمان فایل‌ها

```
inc/Admin/ProductMetaboxes.php      بازنویسی: فقط منطق، بدون style= درون‌خطی
assets/css/admin-product-metabox.css  جدید، اسکوپ‌شده به .es-pmb
assets/js/admin-product-metabox.js    جدید: تب‌ها، repeater، انتخاب‌گرها، تأیید حذف
```

JS/CSS فقط روی `post.php` / `post-new.php` با `post_type === 'product'` صف می‌شوند، با نسخه‌بندی `filemtime` مثل `NavMenuMetaBox.php:38`.

### ۵.۲ شش تب (بازآرایی‌شده)

| تب | محتوا | تغییر نسبت به امروز |
|----|-------|---------------------|
| هویت و فروش | `zireonvan`, `english_titl`, `hero_lead`, `true_sale`, `before-sale-c` | `factory_feature` از اینجا حذف و به تب کاتالوگ منتقل می‌شود |
| شناسه‌های صنعتی | `gs1_id`, `national_code`, `hs_id`, `isic_id`, `cpc_id`, `product_id` | بدون تغییر ساختاری + اعتبارسنجی قالب |
| کاتالوگ و رسانه | `product-catalog-file`, `product-install-guide`, `factory_feature` | انتخاب‌گر فایل به‌جای تایپ آدرس؛ **فیلد گالری حذف** |
| مشخصات فنی | `product-feature2_copy`, `product-feature`, `usage_product` | رندرر مشترک |
| کاربردها و پروژه‌ها | `usage_countr` (چک‌باکس ترم), `project-ids` (جست‌وجوی زنده) | جایگزینی کامل ورودی ID |
| پرسش‌های متداول | `faq` | رندرر مشترک + مرتب‌سازی |

### ۵.۳ سه رندرر مشترک

```php
private function renderField(string $key, array $args): void
// args: label, type (text|textarea|url|select|checkbox|number), desc, placeholder,
//       dir (rtl|ltr), required, options[], maxlength, pattern, default

private function renderRepeater(string $key, array $columns, array $rows, array $args): void
// columns: [{subkey, label, type, placeholder, width}] — یک رندرر برای همه چهار repeater

private function renderPicker(string $key, string $type, mixed $value): void
// type: media_pdf | projects | terms
```

هر رندرر مسئول `label[for]`، `aria-describedby` برای متن راهنما، و `name="es_meta[...]"` / `es_meta_repeater[...]` است.

### ۵.۴ قرارداد داده (بدون تغییر شکل موجود)

| کلید | شکل ذخیره | اعتبارسنجی |
|------|-----------|------------|
| `zireonvan`, `english_titl`, `hero_lead`, `before-sale-c`, `factory_feature` | رشته | `sanitize_text_field` / `sanitize_textarea_field` |
| `true_sale` | `'true'` \| `'false'` \| `''` | allowlist سه‌مقداری |
| شناسه‌های صنعتی | رشته | `sanitize_text_field` + نرمال‌سازی ارقام فارسی→لاتین؛ رشته خالی هیچ ردیفی نمی‌نویسد |
| `product-catalog-file`, `product-install-guide` | URL | `esc_url_raw`، خالی → `delete_post_meta` |
| `project-ids` | آرایه رشته‌ای از ID پست | فقط IDهای موجود با `post_type='projects'` و `post_status='publish'` |
| `usage_countr` | آرایه رشته‌ای از ID ترم | فقط `term_exists()` در `project_type` |
| چهار repeater | آرایه با کلید `item-N` | ردیف فقط وقتی هر دو/همه ستون پرشده باشد |

**تصمیم:** ردیف نیمه‌پر دیگر ذخیره نمی‌شود (رفع باگ `$hasContent` که با پر بودن یک زیرفیلد ردیف را نگه می‌داشت).

### ۵.۵ خط لوله ذخیره

یک متد `saveProductMeta()` که پس از اعتبارسنجی nonce/capability، از یک آرایه توصیف‌گر (`self::FIELDS`) عبور می‌کند:

1. `wp_unslash` یک‌بار در ورودی.
2. برای هر کلید: sanitizer متناسب از توصیف‌گر.
3. مقدار برابر `''` یا آرایه خالی → `delete_post_meta` (نه ذخیره رشته خالی) — تا «خالی» و «تنظیم‌نشده» یکی شوند و `true_sale` دیگر بی‌صدا `true` نشود.
4. نوشتن فقط برای کلیدهایی که در POST حاضرند (`array_key_exists`)، با `es_meta_repeater_present` برای تشخیص «عمداً خالی شد».

هوک: `save_post_product` حفظ می‌شود، **به‌علاوه** یک محافظ `wp_is_post_autosave`/`DOING_AUTOSAVE` که الان هست.

### ۵.۶ مهاجرت ۱ — گالری

اسکریپت یک‌بارمصرف (تابع خصوصی با گارد `es_pmb_gallery_migrated` در `wp_options`):

1. برای هر محصول با `galerry_produ` غیرخالی:
   - IDهای فعلی بومی را بخوان.
   - IDهای `galerry_produ` را به ترتیب اضافه کن، **تکراری‌ها را حذف** و **ID تصویر شاخص را کنار بگذار** (منطق `gallery.php:46-50`).
   - اجتماع را در `_product_image_gallery` بنویس.
2. `delete_post_meta(..., 'galerry_produ')` برای همان محصولات.
3. حذف مسیر خواندن `galerry_produ` از `gallery.php:22-40` و حذف کلید از `ALLOWED_SCALAR_KEYS`.

**بازگشت‌پذیری:** پیش از اجرا، نسخه پشتیبان `galerry_produ` در `wp_options` با کلید `es_pmb_gallery_backup` نوشته می‌شود.

### ۵.۷ مهاجرت ۲ — `true_sale`

1. برای هر محصول `product` که ردیف `true_sale` ندارد و وضعیتش `publish` است: `update_post_meta(..., 'true_sale', 'true')` (مقدار مؤثر فعلی).
2. گارد `es_pmb_true_sale_backfilled` تا دوباره اجرا نشود.

نتیجه: معنای «خالی» از این پس «ارث‌بری از تنظیمات فروشگاه» است و هیچ محصول موجودی تغییر رفتار نمی‌دهد. سه گزینه در UI: «خرید آنلاین فعال» / «فقط استعلام» / «ارث‌بری از تنظیمات فروشگاه (پیش‌فرض جدید)».

### ۵.۸ تغییر سه نقطه فراخوانی فرانت

| فایل | تغییر |
|------|-------|
| `template-parts/product/gallery.php:22-40` | حذف مسیر fallback `galerry_produ` |
| `template-parts/cards/card-product.php:530` | `factory_feature` پیش از رشته هاردکد به‌عنوان fallback خوانده شود |
| `woocommerce/single-product.php:32`, `template-parts/product/summary.php:16-22` | انتشار معنای جدید `''` = ارث‌بری، از یک هلپر مشترک `ProductMetaboxes::isSaleEnabled(int $id): bool` تا سه جا از هم جدا نشوند |

`MetaManager.php:553` و `SchemaManager.php:607` هم به همان هلپر منتقل می‌شوند (سه پیاده‌سازی موازی امروز).

### ۵.۹ امنیت و دسترس‌پذیری

- nonce موجود حفظ می‌شود؛ `current_user_can('edit_post', $id)` حفظ می‌شود.
- همه خروجی‌ها `esc_attr` / `esc_textarea` / `esc_html`؛ ورودی‌ها per-field sanitizer.
- JS بدون رشته HTML خام: ساخت ردیف‌ها با `createElement` (الگوی فعلی درست است، حفظ می‌شود).
- هر ورودی `id` + `label[for]`؛ تب‌ها با `role="tab"` / `aria-selected` / ناوبری کلید جهت‌دار.
- حذف ردیف با تأیید (`confirm`) تا حذف تصادفی مشخصات رخ ندهد.

## ۶. تصمیم‌های من (قابل بازبینی)

1. **`factory_feature` به فرانت وصل می‌شود، نه حذف.** شاهد: `card-product.php:530` همان جایگاه را با رشته هاردکد پر می‌کند؛ یعنی فیلد مرده نبوده، وصل نشده بوده. اگر نمی‌خواهید، فقط بند ۵.۸ سطر دوم حذف می‌شود.
2. **ذخیره رشته خالی = `delete_post_meta`.** ریسک: اگر جایی به وجود ردیف تکیه کرده باشد. بررسی شد؛ همه خواننده‌ها با `empty()` کار می‌کنند.
3. **`national_code='0'` روی ۲ محصول پاک نمی‌شود**؛ فقط در UI به‌عنوان مقدار نامعتبر هشدار داده می‌شود. تصمیم حذف داده با شماست.
4. **تب‌ها به‌صورت کلید-مقدار در `localStorage` یادشان می‌ماند** تا ویرایشگر بعد از ذخیره در همان تب بماند.

## ۷. آنچه به سازنده واگذار می‌شود

- نام دقیق کلاس‌های CSS و مقدار فاصله‌ها (باید با توکن‌های `admin-options.css` هم‌خوان باشد).
- متن دقیق پیام‌های خطا/راهنما در فارسی.
- انتخاب بین `wp_ajax` و پرکردن سرور-ساید برای انتخاب‌گر پروژه‌ها (اگر تعداد پروژه‌ها > ۲۰۰ شد، ajax؛ وگرنه `<select multiple>` با جست‌وجوی سبک).

## ۸. معیارهای پذیرش

1. `grep -c 'style="' inc/Admin/ProductMetaboxes.php` = ۰ (به‌جز موارد موجه مستندشده).
2. هیچ فیلدی در متاباکس بدون مصرف‌کننده فرانت نمانده (چک‌لیست ۶ تب × کلید).
3. پس از مهاجرت: تعداد `galerry_produ` = ۰؛ اجتماع گالری هر ۱۰ محصول شامل همه IDهای قبلی بومی؛ تعداد تصاویر هر محصول کاهش نیافته.
4. پس از مهاجرت: `true_sale` روی هر ۳۲ محصول مقدار دارد؛ خروجی HTML سه محصول نمونه دقیقاً مثل قبل (diff = صفر).
5. ذخیره یک محصول بدون لمس فیلدها هیچ تغییری در متای آن ایجاد نمی‌کند (تست با snapshot پیش/پس).
6. تب‌ها، repeater (افزودن/حذف/مرتب‌سازی) و انتخاب‌گر فایل در ویرایشگر کلاسیک محصول کار می‌کنند؛ کنسول بدون خطا.
7. `php -l` روی فایل‌های تغییر‌یافته پاک.
8. ذخیره با کاربر بدون `edit_post` هیچ نوشتنی انجام نمی‌دهد.
