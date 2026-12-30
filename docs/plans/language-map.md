# پلن «نقشه زبان‌ها + سوییچر زبان» (ایشو #33، تعریف جدید)

> وضعیت: پلن اجرایی. برنچ `hark-edite-version`. طرح تأییدشده: `lang-map-mockup-v2.html` (تب پنل ادمین = طراحی تأییدشده پنل، سوییچر = **مدل ۲ «قرص پرچم‌ها»**).
> این ویژگی جای راه‌حل «ریدایرکت /en و /ar به فارسی» (SEO-5) را برای وقتی می‌گیرد که سایت‌های انگلیسی و عربی واقعاً بالا هستند.

## ۰. واقعیت‌های پایه

- `/en` و `/ar` **دو وردپرس جدا** هستند با نامک و آدرس خودشان؛ محتوایشان (محصول، پروژه، مقاله، دسته) معادل سایت فارسی است ولی شناسه مشترک ندارند. پس رابطه فقط با «آدرس» برقرار می‌شود.
- دامنه واقعی هنوز قطعی نیست (`erfansanat.com/en` یا `new.erfansanat.com/en`). بنابراین **آدرس پایه هر زبان یک تنظیم قالب است** با پیش‌فرض `home_url('/en/')` و `home_url('/ar/')`، و همه اعتبارسنجی‌ها نسبت به همین پایه‌ها انجام می‌شود.
- هیچ‌وقت لینک ۴۰۴ به کاربر داده نمی‌شود: اگر معادل ثبت نشده یا آخرین بررسی خراب بوده، سوییچر به صفحه اصلی همان زبان می‌رود و برچسب «صفحه اصلی» می‌گیرد.

## ۱. مدل داده (بدون جدول جدید)

| موجودیت | کلید | توضیح |
|---|---|---|
| نوشته، برگه، محصول، پروژه (`projects`)، CPT شغلی (تشخیص خودکار) | `hrefmeta_en`, `hrefmeta_ar` (post meta) | **همان کلیدهای موجود**؛ داده فعلی پروژه‌ها حفظ می‌شود. |
| دسته محصول، برند، نوع پروژه، شهر | `hrefmeta_en`, `hrefmeta_ar` (term meta) | تاکسونومی‌ها: `product_cat`, `product_brand` (یا `pwb-brand`/`yith_product_brand` اگر ثبت شده باشد), `project_type`, `city`؛ فقط آن‌هایی که ثبت شده‌اند. |
| صفحه اصلی، فروشگاه، بلاگ، آرشیو پروژه‌ها | گزینه `es_lang_map_static` (autoload خاموش) | ساختار: `['home' => ['en' => url, 'ar' => url, 'status' => [...], 'history' => [...], 'dismissed' => [...]], 'shop' => ..., 'blog' => ..., 'archive_projects' => ...]` |
| وضعیت آخرین بررسی | `_es_lang_status` (post/term meta، آرایه) | `['en' => ['code' => 200, 'final' => '', 'checked' => ts, 'url' => آدرس بررسی‌شده], 'ar' => ...]`. اگر `url` با مقدار فعلی فرق کند، وضعیت «بررسی‌نشده» حساب می‌شود. |
| کد مسطح برای فیلتر و مرتب‌سازی SQL | `_es_lang_code_en`, `_es_lang_code_ar` | عدد HTTP (۰ = خطای شبکه). نبودن = بررسی‌نشده. |
| تاریخچه | `_es_lang_history` | حداکثر ۱۰ بررسی آخر `[['t' => ts, 'l' => 'en', 'code' => 200], ...]`. |
| پیشنهاد ردشده | `_es_lang_dismissed` | `['en' => [url, ...], 'ar' => [...]]` (حداکثر ۲۰ مورد برای هر زبان). |
| زمان آخرین بررسی کلی | گزینه `es_lang_map_last_check` | timestamp. |

**همگام‌ماندن وضعیت:** هر بار `hrefmeta_en/ar` از هر جایی (پنل نقشه، متاباکس پروژه، REST، ورود CSV) عوض یا حذف شود، هوک‌های `added/updated/deleted_post_meta` و نسخه term آن‌ها وضعیت همان زبان را پاک می‌کنند؛ پس SQL هیچ‌وقت کد کهنه یک آدرس قدیمی را به آدرس جدید نسبت نمی‌دهد.

**پاک کردن = حذف متا** (نه ذخیره رشته خالی)، هم‌سو با قرارداد MBX-04 متاباکس‌ها.

## ۲. کلاس‌ها و فایل‌ها (همه فایل جدید؛ صفر ویرایش در `MetaManager.php` و `SchemaManager.php`)

```
inc/LanguageMap/
  Module.php          // init: همه هوک‌ها را ثبت می‌کند؛ یک خط در Core/Theme.php
  LanguageMap.php     // تنها منبع خواندن/نوشتن: get/set/clear برای post|term|static، resolveCurrent(), targetsFor(), health()
  UrlValidator.php    // اعتبارسنجی آدرس معادل نسبت به پایه زبان + تکراری نبودن
  Settings.php        // خواندن تنظیمات (es_opt) و آدرس پایه زبان‌ها با پیش‌فرض home_url('/en/')
  RowRepository.php   // کوئری جدول ادمین: یک SQL صفحه‌بندی‌شده (UNION پست + ترم)، شمارنده‌ها، پوشش
  AdminPage.php       // زیرمنوی «نقشه زبان‌ها» زیر «عرفان صنعت»، اسکلت HTML صفحه، enqueue فقط روی همین صفحه
  AjaxController.php  // endpointهای AJAX (nonce + capability + sanitize)
  LinkChecker.php     // HEAD سمت سرور، دسته‌ای، کش، کرون
  SitemapSuggester.php// خواندن سایت‌مپ en/ar، کش، تطبیق نامک
  CsvTransfer.php     // خروجی/ورود CSV با پیش‌نمایش تفاوت
  Switcher.php        // رندر سوییچر مدل ۲ در هدر + enqueue
  Hreflang.php        // خروجی hreflang از نقشه در wp_head + خاموش‌کردن مسیر قدیمی
template-parts/header/lang-switcher.php   // markup سوییچر (پرچم‌های SVG درون‌خطی)
assets/css/admin-lang-map.css  assets/js/admin-lang-map.js
assets/css/lang-switcher.css   assets/js/lang-switcher.js
```

تغییرات حداقلی در فایل‌های موجود:
- `inc/Core/Theme.php`: یک خط `\ErfanSanat\Theme\LanguageMap\Module::init();`.
- `template-parts/header/site-header.php`: چهار `do_action` (ابتدای/انتهای اکشن‌های دسکتاپ، کنار دکمه منوی موبایل، و `erfansanat_mobile_menu_top` درست زیر سربرگ کشوی منوی موبایل) تا سوییچر بدون دست بردن در منطق هدر تزریق شود.
- `inc/Admin/OptionsSchema.php`: فیلدهای تنظیمات (بخش ۹).
- `languages/erfansanat.pot`: بازتولید.

## ۳. هوک‌ها

| هوک | کلاس | کار |
|---|---|---|
| `admin_menu` (اولویت ۲۰) | AdminPage | `add_submenu_page('es-options', ..., 'manage_options', 'es-lang-map')` |
| `admin_enqueue_scripts` | AdminPage | فقط وقتی `$hook` با `_page_es-lang-map` تمام شود |
| `wp_ajax_es_lm_*` | AjaxController | فقط کاربر واردشده؛ هیچ `nopriv` |
| `admin_post_es_lm_export` | CsvTransfer | دانلود CSV |
| `added_post_meta`/`updated_post_meta`/`deleted_post_meta` و `*_term_meta` | LanguageMap | پاک کردن وضعیت زبان عوض‌شده |
| `es_lang_map_daily_check` (کرون روزانه) | LinkChecker | بررسی قدیمی‌ترین لینک‌ها با سقف |
| `wp_head` (اولویت ۲) | Hreflang | چاپ hreflang از نقشه |
| فیلتر `erfansanat_enable_hreflang` | Hreflang | وقتی نقشه روشن است `false` (مسیر قدیمی header.php خاموش) |
| فیلتر `erfansanat_has_live_translations` | Hreflang | وقتی نقشه روشن است `true` (تا `filterHreflangTarget` آدرس‌های /en/ و /ar/ را بپذیرد و `availableLanguage` اسکیما درست شود) |
| فیلتر `erfansanat_legacy_language_redirects` | Hreflang | وقتی نقشه روشن است `false`، مگر گزینه «نگه‌داشتن ریدایرکت قدیمی» روشن باشد |
| `erfansanat_header_desktop_actions` / `erfansanat_header_mobile_actions` / `erfansanat_mobile_menu_top` | Switcher | رندر سوییچر (دسکتاپ، نوار موبایل ≥۵۴۰px، کشوی منو <۵۴۰px) |
| `wp_enqueue_scripts` | Switcher | CSS/JS سوییچر فقط وقتی سوییچر روشن است |

## ۴. endpointهای AJAX (همه POST به `admin-ajax.php`)

همه: `check_ajax_referer('es_lang_map', 'nonce')` + `current_user_can('manage_options')` برای ورود به صفحه، و برای هر ردیفِ نوشتنی **دسترسی همان ردیف**: `edit_post` برای پست، `manage_categories` (یا `edit_term` روی همان ترم) برای ترم، `manage_options` برای صفحه‌های ثابت. همه ورودی‌ها `wp_unslash` و سپس sanitize می‌شوند. پاسخ‌ها `wp_send_json_success/error` با کد ۴۰۳/۴۰۰.

| action | ورودی | خروجی |
|---|---|---|
| `es_lm_list` | `type, status, q, sort, dir, page, per (10/25/50), sug (0/1)` | `rows[]`, `total`, `typeCounts`, `statusCounts`, `coverage`, `suggestions{rowKey:{en,ar}}` |
| `es_lm_save` | `kind (post/term/static), id, lang (en/ar), url` | ردیف به‌روزشده یا خطای اعتبارسنجی (`code`, `message`) |
| `es_lm_bulk` | `op (clear/accept), items[] (rowKey), lang?` | تعداد موفق، رد شده‌ها با دلیل |
| `es_lm_check_queue` | فیلترهای فعلی یا `items[]` | فهرست فشرده `[rowKey, lang]` برای بررسی |
| `es_lm_check` | `jobs[]` (حداکثر ۲۰) | نتیجه هر job |
| `es_lm_dismiss` | `rowKey, lang, url` | ok |
| `es_lm_row` | `rowKey` | جزئیات کشو: تصویر شاخص، لینک ویرایش، تاریخچه، پیش‌نمایش hreflang |
| `es_lm_import_preview` | فایل CSV (`$_FILES`، حداکثر ۲ مگابایت) | جدول تفاوت + `token` |
| `es_lm_import_apply` | `token` | تعداد اعمال‌شده/ردشده |

`rowKey` = `p:123` | `t:45` | `s:home`.

## ۵. قوانین اعتبارسنجی (سرور = مرجع؛ مرورگر فقط پیش‌نمایش همان قوانین)

1. خالی = حذف لینک.
2. `esc_url_raw` + `wp_parse_url`؛ فقط آدرس مطلق.
3. scheme باید با scheme آدرس پایه آن زبان یکی باشد (در تولید https؛ در محیط محلی http هم اگر پایه http باشد).
4. host باید دقیقاً host پایه آن زبان باشد (بدون حساسیت به حروف) → جلوی SSRF و لینک به دامنه بیگانه را می‌گیرد.
5. مسیر باید با مسیر پایه آن زبان شروع شود (`/en/` یا `/ar/` در پیش‌فرض)؛ خانه انگلیسی آدرس عربی نمی‌پذیرد.
6. بدون user/pass، بدون fragment؛ query مجاز ولی هشدار نه.
7. تکراری نبودن: همان آدرس برای همان زبان نباید روی ردیف دیگری ثبت باشد (یک کوئری `IN` روی همه شکل‌های نوشتاری در post/term meta + بررسی static). مقایسه در ذخیره تکی (`findOwner`) و ایندکس ورود CSV یکی است (دور ۳، A3-4): scheme و دامنه و حروف هگز `%xx` بدون حساسیت به بزرگی، مسیر حساس به بزرگی (`/en/Alpha` و `/en/alpha` دو صفحه‌اند)، بدون اسلش پایانی؛ نوشته زباله‌دان و `auto-draft` مالک هیچ آدرسی نیستند؛ هر نتیجه کوئری دوباره با مقدار ذخیره‌شده‌اش سنجیده می‌شود تا collation بدون حساسیت MySQL تطابق را گشادتر نکند.
8. کدهای خطا: `invalid_url`, `scheme`, `host`, `prefix`, `duplicate` با پیام فارسی قابل ترجمه.

## ۶. بررسی لینک‌ها (LinkChecker)

- سمت سرور با `wp_safe_remote_head($url, ['timeout' => 5, 'redirection' => 0, 'user-agent' => 'ErfanSanat-LangMap/1'])`؛ اگر ۴۰۵/۵۰۱ برگشت، یک `wp_safe_remote_get` با `limit_response_size => 2048`.
- `redirection => 0` تا ۳۰۱/۳۰۲ و آدرس `Location` (به‌عنوان `final`) ثبت شود.
- کش: ترنزینت `es_lm_chk_{md5(url)}` به مدت ۲۴ ساعت؛ دکمه «بررسی لینک‌ها» با `force=1` کش را دور می‌زند.
- دسته‌ها: هر درخواست AJAX حداکثر ۲۰ job؛ JS دسته‌ها را پشت سر هم می‌فرستد، نوار پیشرفت و دکمه توقف دارد. هیچ درخواستی بی‌نهایت نیست: سقف ۲۰ × ۵ ثانیه.
- کرون روزانه `es_lang_map_daily_check`: حداکثر ۶۰ لینک که قدیمی‌ترین بررسی را دارند، با قفل ترنزینت ۱۰ دقیقه‌ای (اجرای هم‌زمان ندارد) و سقف زمانی ۴۵ ثانیه. فقط وقتی نقشه روشن است زمان‌بندی می‌شود و با خاموش‌شدن پاک می‌شود.
- فقط آدرس‌هایی بررسی می‌شوند که از `UrlValidator` رد شده‌اند (host = پایه زبان)، پس سرور هیچ‌وقت به آدرس دلخواه درخواست نمی‌زند.
- دسته‌بندی سلامت: `2xx` = سالم، `3xx` = ریدایرکت، `4xx/5xx` = خراب، `0` = خطای شبکه (خراب حساب می‌شود)، نبود وضعیت = بررسی‌نشده.

## ۷. پیشنهاد خودکار از سایت‌مپ (SitemapSuggester)

- خواندن `{base}sitemap_index.xml` (Rank Math/Yoast) و در صورت نبود `{base}wp-sitemap.xml`؛ زیرسایت‌مپ‌ها تا حداکثر ۳۰ فایل و ۱۰٬۰۰۰ آدرس؛ هر درخواست `timeout => 8` و `limit_response_size => 5MB`؛ XML با `simplexml_load_string(..., LIBXML_NONET)`.
- کش ترنزینت `es_lm_sitemap_{lang}` یک روز (خطا: ۱ ساعت تا دوباره تلاش نکند).
- نوع هر آدرس از نام زیرسایت‌مپ حدس زده می‌شود (`product-sitemap` → product، `product_cat-sitemap` → product_cat، `projects-sitemap` → projects ...) و فقط با ردیف هم‌نوع مقایسه می‌شود.
- کلیدهای ردیف: نامک (urldecode)، `english_titl` پروژه‌ها (اگر هست)، و آوانویسی ساده نامک فارسی.
- امتیاز = بیشینه (شباهت توکن‌ها Jaccard، ۱ − فاصله ویرایشی نرمال‌شده) روی آخرین بخش مسیر. فقط ≥ ۰٫۷۰ نشان داده می‌شود؛ «پذیرش بالای ۹۰٪» فقط ≥ ۰٫۹۰. پیشنهاد **هیچ‌وقت خودکار ذخیره نمی‌شود**؛ پذیرش همان مسیر `save` با همه اعتبارسنجی‌هاست.
- محاسبه فقط برای خانه‌های خالی ردیف‌های همان صفحه جدول (حداکثر ۵۰ ردیف) انجام می‌شود تا هزینه محدود بماند؛ شمارنده کارت پوشش «پیشنهاد در این صفحه» است.
- پیشنهاد ردشده در `_es_lang_dismissed` می‌ماند و دوباره نمی‌آید.

## ۸. CSV

- **خروجی** (`admin-post.php?action=es_lm_export` + nonce + `manage_options`): UTF-8 با BOM برای اکسل؛ ستون‌ها `key,type,title,fa_url,en_url,ar_url,en_status,ar_status`. با فیلترهای فعلی یا فقط ردیف‌های انتخاب‌شده. خانه‌هایی که با `= + - @` شروع شوند با `'` پیشوند می‌گیرند (جلوگیری از CSV injection).
- **ورود** دو مرحله‌ای: (۱) آپلود → سرور فایل را می‌خواند (حداکثر ۲MB و ۵۰۰۰ ردیف)، ستون‌ها را با نام پیدا می‌کند (`key` اختیاری، `fa_url` لازم، `en_url`، `ar_url`)، هر ردیف را به post/term/static وصل می‌کند (`key` مقدم است؛ وگرنه `url_to_postid` / تطبیق لینک ترم / آدرس صفحه‌های ثابت) و برای هر خانه وضعیت **جدید / تغییر / نامعتبر / بدون تغییر** می‌سازد؛ نتیجه در ترنزینت ۱۵ دقیقه‌ای مخصوص همان کاربر با `token` تصادفی. (۲) تأیید → فقط ردیف‌های معتبر و فقط آن‌هایی که کاربر دسترسی ویرایششان را دارد اعمال می‌شوند.
- خانه خالی در CSV یعنی «دست نزن»؛ برای حذف از پنل یا عملیات گروهی «پاک کردن» استفاده شود.

## ۹. تنظیمات (OptionsSchema، پیش‌فرض همه خاموش)

تب سئو › «متادیتا، شبکه‌های اجتماعی و زبان‌ها»:
- `lang_map_enable` (پرچم ویژگی؛ پیش‌فرض ۰): روشن = hreflang از نقشه، خاموش‌شدن hreflang قدیمی، خاموش‌شدن ریدایرکت SEO-5، کرون روزانه، سوییچر (اگر خودش روشن باشد).
- `lang_map_base_en`، `lang_map_base_ar`: آدرس پایه (خالی = `home_url('/en/')`/`home_url('/ar/')`).
- `lang_map_keep_legacy_redirects` (پیش‌فرض ۰): نگه‌داشتن ریدایرکت قدیمی SEO-5 حتی با نقشه روشن.

تب هدر › «چیدمان و دکمه‌های اکشن هدر»:
- `lang_switcher_enable` (پیش‌فرض ۰)، `lang_switcher_position` (`actions_end`/`actions_start`)، `lang_switcher_mobile` (پیش‌فرض ۱، کنار دکمه منو)، `lang_switcher_flag_fa` (`ir`/`none`)، `lang_switcher_flag_en` (`gb`/`us`/`globe`/`none`)، `lang_switcher_flag_ar` (`sa`/`ae`/`globe`/`none`).

## ۱۰. پنل ادمین (مطابق تب «پنل ادمین» طرح v2)

- مسیر: «عرفان صنعت › نقشه زبان‌ها» (`admin.php?page=es-lang-map`). CSS و JS فقط روی همین صفحه.
- سرتیتر + دکمه‌های «ورود از CSV»، «خروجی CSV»، «بررسی لینک‌ها».
- نوار پوشش: حلقه درصد کل (لینک سالم از کل خانه‌های en/ar)، نوار هر زبان (سالم/بررسی‌نشده/خراب/خالی)، تعداد خراب با «نمایش»، تعداد پیشنهاد صفحه فعلی با «پذیرش بالای ۹۰٪»، زمان آخرین بررسی (با `Intl` و تقویم فارسی).
- جدول: سگمنت نوع با شمارنده، جستجو (`/`)، چیپ وضعیت (همه/کامل/ناقص/خراب/بررسی‌نشده)، کلید «پیشنهاد خودکار»، ستون‌های قابل مرتب‌سازی با `aria-sort`، صفحه‌بندی سمت سرور ۱۰/۲۵/۵۰، وضعیت فیلترها در query string صفحه (`history.replaceState`).
- ویرایش درجا (Enter ذخیره، Esc لغو، blur ذخیره اگر معتبر؛ هر عمل دیگر صفحه، از چک‌باکس ردیف تا جستجو و نوار گروهی، اول ویرایش باز را ذخیره می‌کند یا اگر نامعتبر است با خطایش نگه می‌دارد و عمل انجام نمی‌شود، دور ۳ B3-4)، اعتبارسنجی زنده، چیپ «ذخیره شد» و toast با «بازگردانی» ۶ ثانیه‌ای (بازگردانی = save با مقدار قبلی).
- عملیات گروهی: بررسی لینک‌ها، پذیرش پیشنهادها، خروجی CSV انتخاب‌شده، پاک کردن لینک‌ها (با بازگردانی).
- کشوی جزئیات (`<dialog>`): تصویر شاخص، نوع، سه آدرس با وضعیت، پیش‌نمایش hreflang، تاریخچه، «باز کردن در سایت»، «ویرایش در وردپرس».
- مودال ورود CSV دو مرحله‌ای با جدول تفاوت.
- دسترس‌پذیری: جدول واقعی با caption، چک‌باکس‌های برچسب‌دار، جابه‌جایی با فلش‌ها بین خانه‌ها (RTL)، `aria-live` برای پیشرفت و toast (پیام تکراری toast تازه نمی‌سازد، پشته حداکثر ۴۰٪ ارتفاع صفحه و قابل اسکرول، بستن toast فوکوس را به جای قبلی برمی‌گرداند: دور ۳ B3-2، B3-3؛ پیام‌های پنجره ورود در دو ناحیه ثابت `role=status`/`role=alert` که از ابتدا در صفحه‌اند، B3-6)، فوکوس به‌دام‌افتاده در dialog و برگشت فوکوس، `prefers-reduced-motion`.
- واکنش‌گرا با container query روی خود پنل (زیر ۷۰۰px هر ردیف بلوکی می‌شود).
- CSS کاملاً scope‌شده زیر `.es-lm` تا با CSS ادمین وردپرس و افزونه‌ها تداخل نکند.
- بدون جابه‌جایی در بارگذاری (B-18، B2-6، هدف CLS < ۰٫۰۵ در ۱۴۴۰ و ۴۲۰): فقط روی همین صفحه `vazirmatn-arabic.woff2` با `<link rel=preload as=font crossorigin>` در `admin_head` پیش‌بارگذاری می‌شود؛ هر دو `@font-face` صفحه `font-display:optional` دارند (فونتی که تا نقاشی اول نرسیده برای این بازدید کنار گذاشته می‌شود، نه این‌که بعداً جا عوض کند) روی فونت جایگزین هم‌متریک (`Vazirmatn Fallback` از Tahoma و `Vazirmatn Fallback DV` از DejaVu Sans با `size-adjust` و `ascent/descent/line-gap-override` برابر Vazirmatn)؛ نوار پوشش، راهنمای رنگ‌ها، ردیف‌های اسکلت جدول و سرستون‌های English/العربية (پرچم، نام، دامنه) سمت سرور رندر می‌شوند و نوار پوشش حداقل ارتفاع ثابت دارد.

## ۱۱. سوییچر (مدل ۲ «قرص پرچم‌ها»)

- markup: `<nav class="es-lsw" aria-label="زبان سایت">` با سه `<a>`: فارسی (`aria-current="page"`، باز با نامش)، English، العربية. هر لینک `hreflang`، `lang` و `dir` درست دارد؛ نام هر زبان به خط خودش.
- پرچم‌ها SVG درون‌خطی گرد (IR / UK / SA از طرح؛ US / AE / کره زمین قابل انتخاب؛ «بدون پرچم» = کد زبان FA/EN/AR).
- لینک: اگر لینک سالم (یا بررسی‌نشده/ریدایرکت) ثبت شده → همان؛ اگر ثبت نشده یا آخرین بررسی خراب → صفحه اصلی آن زبان + نقطه نارنجی (حلقه سفید + `#b45309`، کنتراست ≥۳:۱) + دلیل. دلیل («ترجمه این صفحه موجود نیست» / «لینک ثبت‌شده خراب است» / «نامعتبر است») همیشه در یک `span` مخفی برای صفحه‌خوان جزو نام لینک است (`، {دلیل}؛ صفحه اصلی`)؛ راهنمای دیداری «{دلیل}؛ صفحه اصلی» با hover/focus دیده می‌شود و `aria-hidden` است (دور ۱، B-8).
- بقیه پرچم‌ها با hover (فقط `(hover:hover)`) یا `:focus-visible` باز می‌شوند. JS کوچک: فلش‌های چپ/راست (با در نظر گرفتن RTL)، Home/End بین سه لینک.
- بدون جابه‌جایی و بدون فضای رزرو (مدل overlay، دور ۲: B2-7، B2-8؛ جایگزین slot/sizer دور ۱ در B-17): در حالت عادی جای قرص دقیقاً اندازه قرص بسته است و فضای خالی کنارش نمی‌ماند. نام زبانِ پرچم غیرفعال با hover/focus در یک کپسول `position:absolute` (پس‌زمینه یکدست، سایه، `z-index` بالاتر) باز می‌شود، به سمت دور از لبه کانتینر، و روی دکمه همسایه می‌نشیند به‌جای هل دادن آن؛ پس x هیچ دکمه دیگری در هدر عوض نمی‌شود. همین در دسکتاپ (`actions_end` و `actions_start`) و نوار ۵۴۰ تا ۱۰۲۳px. بهای آن: همسایه بیرون از قرص برای لحظه‌ای زیر کپسول می‌رود. ولی پرچم دیگری از همان قرص هرگز پوشیده نمی‌شود (دور ۳، B3-5): `lang-switcher.js` در hover/focus/لمس اندازه می‌گیرد و اگر سمت پیش‌فرض پرچمی را بپوشاند یا از صفحه بیرون بزند، کپسول به سمت دیگر (`data-grow=from-start|from-end`، لبه‌ای از آیتم که کپسول به آن تکیه دارد، با خصوصیات منطقی) و اگر هیچ سمت جا نداشت زیر پرچم (`below-from-start|below-from-end`، راهنمای نقطه هم پایین‌تر می‌رود) باز می‌شود.
- معنی نقطه نارنجی روی صفحه لمسی (B2-17): در کشوی منوی موبایل زیر قرص یک خط راهنما («العربية: لینک ثبت‌شده خراب است؛ صفحه اصلی») با `aria-hidden="true"` می‌آید، چون نام لینک همین را برای صفحه‌خوان دارد. در نوار ۵۴۰ تا ۱۰۲۳px اولین لمس روی پرچمِ دارای نقطه فقط راهنما را نشان می‌دهد (tap-to-reveal) و لمس دوم لینک را باز می‌کند؛ فقط کلیکی که با `pointerdown` از نوع touch شروع شده متوقف می‌شود و Enter صفحه‌کلید و فعال‌سازی صفحه‌خوان مستقیم می‌روند، چون دلیل در نام لینک هست (دور ۳، B3-1)؛ پرچم بدون نقطه با همان لمس اول می‌رود. در forced-colors نقطه با `forced-color-adjust:none` و رنگ `Mark` دیده می‌ماند (B2-18).
- `prefers-reduced-motion: reduce` → بدون transition.
- موبایل: از ۵۴۰px تا ۱۰۲۳px نسخه کوچک (`--sm`) کنار دکمه منو؛ زیر ۵۴۰px نوار هدر جای آن را ندارد (برند، جستجو، حساب، سبد)، پس سوییچر در بالای کشوی منوی موبایل (`erfansanat_mobile_menu_top`، نسخه `drawer`: تمام‌عرض، نام کامل هر سه زبان) نمایش داده می‌شود و نام برند در ۳۶۰/۳۹۰/۴۲۰ کامل می‌ماند (دور ۱، B-3).
- محل دسکتاپ: انتهای/ابتدای اکشن‌های هدر. CSS/JS فقط وقتی سوییچر روشن است بارگذاری می‌شود؛ markup سمت سرور است پس با کش صفحه کامل سازگار است.

## ۱۲. hreflang و SEO-5

- وقتی `lang_map_enable` روشن است و افزونه چندزبانه (WPML/Polylang/TranslatePress) فعال نیست و `hreflang_enable` روشن است:
  - مسیر قدیمی در `header.php` با فیلتر `erfansanat_enable_hreflang → false` خاموش می‌شود (بدون تکرار تگ).
  - `Hreflang` در `wp_head` این‌ها را چاپ می‌کند: `fa` و `x-default` = آدرس فعلی (canonical؛ اگر canonical دستی SEO-R6/R14 هست همان)، و `en`/`ar` **فقط اگر ثبت‌شده، معتبر و سالم یا بررسی‌نشده** باشند. ریدایرکت، خراب و خطای شبکه چاپ نمی‌شوند. اگر هیچ زبانی نماند، هیچ تگی چاپ نمی‌شود.
  - صفحه‌های noindex (۴۰۴، جستجو، سبد، تسویه، حساب کاربری، هر چه `MetaManager::isNoindexRequest()` بگوید) و صفحه ۲ به بعد آرشیوها hreflang ندارند (معادل صفحه‌بندی‌شده در سایت دیگر معلوم نیست). همچنین (دور ۳، A3-2): سایت با `blog_public = 0`، noindex سراسری SEOPress (`seopress_titles_option_name` → `seopress_titles_noindex`) و نوشته رمزدار (`post_password_required()`، که `noindex_password_protected` در Rank Math را هم پوشش می‌دهد).
  - آدرس‌ها همچنان از `MetaManager::filterHreflangTarget()` رد می‌شوند (با فیلتر `erfansanat_has_live_translations → true`).
  - با افزونه سئوی بیرونی (Rank Math/Yoast) هم چاپ می‌شود، چون آن‌ها بدون WPML/Polylang برای نصب‌های جدا hreflang نمی‌سازند. فیلتر `erfansanat_lang_map_hreflang` برای خاموش کردن.
- **دوطرفه بودن:** گوگل hreflang را فقط وقتی معتبر می‌داند که صفحه en/ar هم به فارسی برگردد. خروجی CSV (و در گام بعد یک endpoint فقط‌خواندنی JSON) برای وارد کردن در سایت‌های en/ar فراهم است؛ تا آن انجام نشده، تگ‌های این سمت بی‌ضرر ولی ناقص‌اند.
- **SEO-5 (ریدایرکت /en و /ar به فارسی):** این ریدایرکت فقط وقتی اجرا می‌شود که درخواست /en/... به وردپرس فارسی برسد و ۴۰۴ شود. با نصب درست دو وردپرس جدا، این درخواست‌ها اصلاً به این وردپرس نمی‌رسند. اگر برسند یعنی نصب en/ar خراب است، و ریدایرکت آن را پنهان می‌کند و hreflang را به آدرسی که به فارسی ۳۰۱ می‌شود می‌فرستد (سیگنال متناقض). **تصمیم:** با روشن شدن نقشه، ریدایرکت SEO-5 با فیلتر `erfansanat_legacy_language_redirects → false` خاموش می‌شود؛ گزینه `lang_map_keep_legacy_redirects` برای دوره گذار آن را نگه می‌دارد. بررسی لینک‌ها هر ۳۰۱ به فارسی را «ریدایرکت» نشان می‌دهد.

## ۱۳. کارایی

- جدول: **یک** کوئری SQL صفحه‌بندی‌شده (`UNION ALL` پست‌ها و ترم‌ها با `LEFT JOIN` متاهای en/ar/code) + یک کوئری `COUNT`؛ بدون N+1. ردیف‌های ثابت (حداکثر ۴) در PHP جلوتر قرار می‌گیرند.
- شمارنده‌های نوع/وضعیت و پوشش: یک کوئری تجمعی، کش در object cache/ترنزینت با کلید نسخه (`es_lm_ver`) که با هر ذخیره بالا می‌رود.
- frontend: `LanguageMap::resolveCurrent()` در هر درخواست یک بار محاسبه و memoize می‌شود؛ `get_post_meta` از کش متای وردپرس می‌آید (کوئری اضافه ندارد). گزینه static با autoload خاموش فقط روی صفحه‌های ثابت خوانده می‌شود.
- سایت‌مپ و بررسی لینک فقط در ادمین/کرون؛ هیچ درخواست HTTP در frontend.

## ۱۴. امنیت (STRIDE کوتاه)

- **جعل/ارتقای دسترسی:** nonce مستقل `es_lang_map` + `manage_options` برای صفحه + دسترسی هر ردیف. فقط `wp_ajax_` (بدون nopriv).
- **دستکاری:** همه ورودی‌ها `wp_unslash` + sanitize؛ `kind` و `lang` و `sort` فقط از allowlist؛ SQL فقط با `$wpdb->prepare` و `esc_like`.
- **SSRF:** فقط آدرس‌های هم‌host با پایه زبان بررسی می‌شوند، با `wp_safe_remote_*`، `redirection => 0`، timeout کوتاه.
- **XSS:** همه خروجی‌ها escape (PHP) و JS فقط `textContent`/تابع `esc` برای هر داده سرور.
- **XXE:** `LIBXML_NONET`، بدون entity loader.
- **CSV injection:** پیشوند `'` برای خانه‌های خطرناک در خروجی.
- **DoS:** سقف اندازه فایل، تعداد ردیف، تعداد job، تعداد سایت‌مپ و زمان کرون.

## ۱۵. تست‌ها (هر برش: اول تست شکست‌خورنده، بعد پیاده‌سازی)

1. `LanguageMapServiceTest`: خواندن/نوشتن/حذف برای post/term/static، پاک‌شدن وضعیت با تغییر آدرس، health، اعتبارسنجی (scheme/host/prefix/duplicate/پایه سفارشی)، resolveCurrent برای singular/term/home/shop/archive.
2. `LanguageMapAjaxTest`: nonce غلط ۴۰۳، بدون دسترسی ۴۰۳، `edit_post` به ازای پست، `manage_categories` برای ترم، `manage_options` برای static، آدرس نامعتبر ۴۰۰، ذخیره و حذف، عملیات گروهی با رد ردیف‌های بی‌دسترسی.
3. `LanguageMapAdminPageTest`: زیرمنو زیر `es-options`، enqueue فقط روی این صفحه، markup (جدول با caption، aria-sort، چک‌باکس برچسب‌دار، aria-live)، کوئری صفحه‌بندی‌شده با prepare و LIMIT، بدون N+1، CSS scope‌شده با container query.
4. `LanguageMapLinkCheckerTest`: دسته‌بندی کدها، ثبت 301 با final، کش ۲۴ساعته و force، سقف ۲۰، رد آدرس بیگانه، تاریخچه ≤ ۱۰، قفل کرون.
5. `LanguageMapSuggesterTest`: پارس sitemap index و urlset، کش، timeout، تطبیق نامک، آستانه ۷۰٪/۹۰٪، هم‌نوع بودن، ردشده‌ها.
6. `LanguageMapCsvTest`: BOM، ستون‌ها، CSV injection، پیش‌نمایش (جدید/تغییر/نامعتبر/بدون تغییر)، token مخصوص کاربر، اعمال فقط معتبرها.
7. `LanguageSwitcherTest`: مدل ۲ markup (nav، aria-current، hreflang/lang/dir، نقطه نارنجی و «صفحه اصلی» برای ناقص/خراب، هیچ لینک ۴۰۴)، پرچم‌های قابل تنظیم و «بدون پرچم»، تنظیم محل و موبایل، enqueue شرطی، reduced-motion و RTL در CSS، کیبورد در JS.
8. `LanguageMapHreflangTest`: فقط لینک‌های سالم/بررسی‌نشده، x-default = فارسی، خاموش‌شدن مسیر قدیمی، noindex و صفحه ۲ بدون تگ، فیلتر live translations، ریدایرکت SEO-5 خاموش و گزینه نگه‌داشتن.
9. i18n: همه رشته‌های فارسی با `__()`/`esc_html__()` و دامنه `erfansanat`؛ `make-pot --check`؛ اسکنر موجود `I18nPersianLiteralsTest`.

## ۱۶. ترتیب اجرا و rollout

1. پلن (همین فایل).
2. LanguageMap + UrlValidator + Settings (+ فیلدهای OptionsSchema).
3. AJAX ذخیره/حذف/گروهی.
4. صفحه ادمین + RowRepository + CSS/JS.
5. LinkChecker + کرون.
6. SitemapSuggester.
7. CSV.
8. سوییچر.
9. hreflang + SEO-5.
10. POT، CHANGELOG، گیت کامل.

**rollout:** همه چیز پشت `lang_map_enable` (پیش‌فرض خاموش). ترتیب پیشنهادی روی سایت زنده: (۱) تنظیم آدرس پایه‌ها، (۲) پر کردن جدول (CSV یا پیشنهادها)، (۳) «بررسی لینک‌ها»، (۴) روشن کردن `lang_map_enable` (hreflang جدید + خاموشی SEO-5)، (۵) روشن کردن سوییچر، (۶) گذاشتن لینک برگشت روی سایت‌های en/ar. بازگشت = خاموش کردن همان پرچم؛ داده‌ها می‌مانند.

## ۱۷. خارج از این مرحله

- endpoint فقط‌خواندنی `/wp-json/erfansanat/v1/lang-map` برای سایت‌های en/ar (اختیاری؛ CSV فعلاً کافی است).
- خانه نقشه زبان در متاباکس خود محصول/پروژه (پروژه‌ها از قبل فیلد دارند).
- مدل‌های ۱، ۳ و ۴ سوییچر ساخته نمی‌شوند.
