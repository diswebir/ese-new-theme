# تاریخچه تغییرات (Changelog) — قالب عرفان صنعت اصفهان

تمامی تغییرات مهم و نسخه‌های منتشرشده قالب اختصاصی `ese-new-theme` در این فایل مستند می‌شوند.

## [Unreleased] (بررسی کامل قالب ۲۰۲۶-۱۲-۲۹ و دور ایشوها، برنچ hark-edite-version)

> **نکته انتشار:** هر ریلیز باید `erfansanat-theme-{version}.zip` و `erfansanat-theme-{version}.zip.sha256` داشته باشد (CI فعلی هر دو را می‌سازد). ریلیز بدون چک‌سام دیگر نصب نمی‌شود.

### بررسی کامل (PR #23)
- **امنیت:** SEC-1 آپدیت قالب فقط با فایل `.sha256` و فقط asset دقیق ریلیز؛ SEC-2 رزومه‌ها با نام تصادفی ذخیره می‌شوند.
- **سئو و اسکیما (SEO-R1 تا SEO-R15):** شمارش محصولات زیردسته برای noindex دسته‌های والد؛ حذف JobPosting از صفحه لیست؛ Product بدون offer/review چاپ نمی‌شود؛ پسوند «صفحه N» در عنوان و توضیحات؛ فقط noindex برای پارامترهای فیلتر (بدون Disallow)؛ انتقال noindex/canonical از Rank Math/Yoast و فیلد متاباکس؛ اسکیمای نظرات فقط با تب نظرات؛ FAQ با decodeMeta؛ دسته اصلی در Product.category؛ گره WebPage/ItemPage؛ بدون SKU و priceValidUntil ساختگی؛ hreflang فارسی برابر canonical؛ نویسنده واقعی مقاله.
- **ووکامرس (WOO-R1 تا WOO-R16):** رفرش nonce مهمان روی صفحات کش LiteSpeed و retry روی ۴۰۳؛ حالت مخفی‌کردن قیمت قابل خرید نیست؛ چک رمز محصول؛ سه override به WC 11.4.0؛ defer امن jQuery؛ پاک شدن transient حداکثر قیمت؛ کوئری‌های محدود؛ rate limiter کم‌نوشت؛ حذف توابع مرده؛ استاب‌های PHPStan.
- **فرانت، دسترس‌پذیری، ترجمه، سرعت (FE-1 تا FE-20):** focus trap در لایت‌باکس‌ها و مودال‌ها؛ کنتراست؛ ستاره‌ها role=img؛ ارقام فارسی یکدست؛ حذف نشان‌های ثابت IP67/ISO؛ reduced-motion؛ کشوی موبایل dialog؛ width/height تصاویر؛ رشته‌های قالب و JS قابل ترجمه و `scripts/make-pot.php`؛ FE-19 جداسازی لایت‌باکس مجوز، تایم‌لاین و صحنه hero از main.js؛ FE-20 CSS منطقی RTL.

### دور ایشوها (hark-edite-version)
- **#14** (تصمیم رضا): شاخه مرده سبد «فقط استعلامی» و توابع `isInquiryOnlyCart`/`checkoutCtaLabel` حذف شد؛ تست‌های SEO-8 و W1-5 با این تصمیم هم‌سو شدند.
- **#24** جداسازی مودال ورود (`auth-modal.js`، فقط جایی که مودال رندر می‌شود) و CSS اسلایدر قیمت (`shop-price-range.css`، فقط فروشگاه و آرشیوها)؛ ویجت گزارش سایت منتظر تصمیم.
- **#25** کنتراست placeholderها و دکمه غیرفعال به حداقل ۴.۵:۱.
- **#26** حدود ۱۷۰۰ رشته فارسی در متغیرها و آرایه‌های PHP قابل ترجمه شد؛ اسکنر `tests/I18nPersianLiteralsTest.php`.
- **#27** رفع ۱۷ هشدار واقعی PHPStan و کوچک شدن baseline؛ تست `PhpstanBaselineHygieneTest`.
- **#28** نام فارسی فایل رزومه در هدر دانلود (`filename*=UTF-8''`).
- **#29** حذف فیلد `hrefmeta_fa`، بدون کد ساختگی `ESE-{ID}` روی صفحه محصول، FAQ قدیمی با decodeMeta، سخت‌گیری ThemeUpdater.
- **#30** کیبورد (Arrow/Home/End) و `aria-controls` برای همه گروه‌های تب.
- **#35** فیلتر `erfansanat_jquery_defer_exclude` برای استثنا کردن اسکریپت‌ها از defer شدن jQuery.
- **#33** نقشه زبان‌ها (به‌جای ریدایرکت /en و /ar): صفحه «عرفان صنعت › نقشه زبان‌ها» با جدول فارسی | English | العربية (صفحه‌بندی سمت سرور، فیلتر، ویرایش درجا، عملیات گروهی، کشوی جزئیات، نوار پوشش)، بررسی لینک سمت سرور با کش ۲۴ ساعته و کرون روزانه، پیشنهاد از سایت‌مپ en/ar، ورود/خروج CSV با پیش‌نمایش تفاوت، سوییچر زبان مدل ۲ «قرص پرچم‌ها» در هدر (صفحه بدون ترجمه یا خراب → صفحه اصلی آن زبان)، و hreflang از روی نقشه. همه پشت گزینه `lang_map_enable` (پیش‌فرض خاموش)؛ با روشن شدن، بلوک hreflang قدیمی header.php و ریدایرکت SEO-5 خاموش می‌شوند. داده‌ها در همان `hrefmeta_en` / `hrefmeta_ar`.
- **#33 دور ۱ ممیزی (A-1 تا A-15، B-1 تا B-24):** آدرس‌ها خام خوانده و یک مسیر percent-encoded واحد ذخیره می‌شود، رد `.`/`..`، خروجی CSV با keyset، بودجه زمانی سایت‌مپ، قفل کرون، ترنزینت ثابت؛ در ادمین: فوکوس و نشانه‌گذاری ویرایش درجا، حالت خطا با تلاش دوباره، کشو و پیش‌نمایش ورود مطابق طرح، toast قابل بازگردانی ۱۰ ثانیه‌ای، فونت Vazirmatn و محافظت در برابر forms.css، اسکلت سمت سرور بدون جابه‌جایی صفحه (B-18)؛ برچسب‌های جمع در فیلتر نوع (B-23)، شناسه‌های sprite با پیشوند `es-lm-` (B-22)، اعداد اندازه صفحه بومی‌شده (B-24)، توضیح مترجم و `_x` برای رشته‌های دارای جای‌خالی و برچسب‌های کوتاه، و `scripts/make-pot.php` اکنون خطوط `#. translators:` را در `.pot` می‌نویسد (B-21). سوییچر: زیر ۵۴۰px سوییچر از نوار هدر به بالای کشوی منوی موبایل می‌رود (هوک تازه `erfansanat_mobile_menu_top`، تمام‌عرض با نام کامل زبان‌ها) تا نام برند فشرده نشود (B-3)؛ دلیل نبودن ترجمه همیشه در متن مخفی برای صفحه‌خوان است، راهنمای دیداری `aria-hidden` و نقطه نارنجی حلقه `#b45309` با کنتراست ≥۳:۱ دارد (B-8)؛ پرچم‌ها هنوز با hover/focus باز می‌شوند ولی در فضای ازپیش‌رزرو‌شده، پس هیچ چیز دیگری در ردیف هدر جابه‌جا نمی‌شود (B-17، تصمیم رضا).
- **#33 دور ۲ ممیزی (A2-1 تا A2-8، B2-1 تا B2-25):** سرور: بودجه سایت‌مپ بین زبان‌ها تقسیم و اجرای ناقص فقط ۵ دقیقه کش می‌شود (A2-1)؛ جستجو `%XX` را نگه می‌دارد و هر شکل encode/decode را پیدا می‌کند (A2-2)؛ hreflang صفحه‌های noindex افزونه سئو (Rank Math، Yoast، SEOPress) را رد می‌کند (A2-3)؛ قفل اتمیک کرون (A2-4)؛ ایندکس مالک یک‌باره در ورود CSV (A2-5)؛ رد فیلدهای آرایه‌ای بدون هشدار PHP (A2-6)؛ ردیف `#truncated` در خروجی بریده‌شده (A2-7)؛ کرون با keyset و بدون سقف ۵۰۰۰ (A2-8). ادمین: ویرایش باز پیش از رفتن به خانه/فیلتر/کشوی دیگر ذخیره یا با خطایش نگه داشته می‌شود (B2-1)؛ فوکوس بعد از خروج ردیف از فیلتر به همان ستون ردیف هم‌جا (B2-2)؛ حلقه فوکوس و کنتراست ۴.۵:۱ متن‌های روی پس‌زمینه وردپرس و حاشیه کنترل‌ها ≥۳:۱ (B2-3، B2-5، B2-24)؛ بازگردانی گروهی و پذیرش/رد هر ردیف تک‌اجرا (B2-4، B2-14)؛ آدرس‌ها در پیام‌های فارسی با `<bdi dir=ltr>` (B2-9)؛ تاریخچه کشو یک‌خطی و «خالی» به‌جای خط‌خوردگی (B2-10، B2-11، B2-21)؛ خطای ذخیره بعد از blur اعلام می‌شود و toast خطا تا بستن می‌ماند (B2-12، B2-16)؛ کپی بدون Clipboard API و ⌘Z در macOS (B2-15، B2-22)؛ دکمه «بررسی لینک‌ها» هم‌زمان با toast «تمام شد» برمی‌گردد و جستجو تا پایان ترکیب IME صبر می‌کند (B2-19، B2-25)؛ بدون جابه‌جایی صفحه: پیش‌بارگذاری زیرمجموعه عربی Vazirmatn فقط روی همین صفحه، `font-display:optional` با فونت جایگزین هم‌متریک (Tahoma/DejaVu Sans)، ارتفاع ثابت نوار پوشش و سرستون‌های زبان سمت سرور؛ CLS با فونت ۸۰۰ms دیرتر: ۰٫۰۰۷ در ۱۴۴۰ و ۰٫۰۰۱ در ۴۲۰ (B2-6)؛ حذف ۸ رشته ترجمه‌ای که JS نمی‌خواند (B2-20). سوییچر: مدل overlay بدون فضای رزرو (B2-7، B2-8)، راهنمای نقطه نارنجی در کشوی موبایل و نمایش با اولین لمس در نوار (B2-17)، نقطه در forced-colors (B2-18)، بدون فاصله اضافه پیش از «،» (B2-23).
- **#33 دور ۳ ممیزی (A3-1 تا A3-4، B3-1 تا B3-7):** سرور: درخواست سایت‌مپی که بودجه زمانش را زیر ۸ ثانیه برده و شکست خورده، اجرا را ناقص حساب می‌کند و نتیجه فقط ۵ دقیقه کش می‌شود (A3-1)؛ hreflang روی سایتی که «موتورهای جستجو را منصرف کن» روشن دارد (`blog_public = 0`)، با noindex سراسری SEOPress (`seopress_titles_noindex`) و روی نوشته رمزدار (از جمله با `noindex_password_protected` در Rank Math) چاپ نمی‌شود (A3-2)؛ جستجو با `%XX` بریده (`%D9`، `%D9%8`، `%FF`) شکل نامعتبر UTF-8 را به SQL نمی‌فرستد (A3-3)؛ تشخیص آدرس تکراری در ذخیره تکی و ورود CSV یک قاعده دارد: دامنه و حروف هگز بدون حساسیت به بزرگی، مسیر حساس به بزرگی، بدون اسلش پایانی، و نوشته زباله‌دان/پیش‌نویس خودکار مالک آدرس نیست (A3-4)؛ nonce آرایه‌ای بدون هشدار PHP رد می‌شود (A2-6). ادمین: بستن toast خطا (دکمه یا Esc) فوکوس را به جای قبلی برمی‌گرداند (B3-2)؛ پیام تکراری toast تازه نمی‌سازد و پشته toastها حداکثر ۴۰٪ ارتفاع صفحه است و اسکرول می‌خورد (B3-3)؛ هر عمل (چک‌باکس ردیف، انتخاب همه، جستجو، نوار گروهی، بررسی، خروجی، ورود، پیشنهادها) اول ویرایش باز را ذخیره یا با خطایش نگه می‌دارد (B3-4)؛ پیام‌های پنجره ورود در دو ناحیه زنده ثابت (`role=status` و `role=alert`) اعلام می‌شوند (B3-6). سوییچر: فقط لمس انگشت روی پرچمِ دارای نقطه اول راهنما را نشان می‌دهد؛ Enter صفحه‌کلید و صفحه‌خوان مستقیم می‌روند (B3-1)؛ کپسول نام پرچم به سمتی باز می‌شود که پرچم دیگری را نپوشاند و از صفحه بیرون نزند، وگرنه زیر پرچم (B3-5). تست مرورگر دیگر در ریشه قالب فایل نمی‌نویسد (B3-7).
- **#33 دور ۴ ممیزی (A4-1، B4-1 تا B4-3):** سرور: ذخیره تکی و ایندکس ورود CSV واقعاً یک مقایسه دارند: مسیر بخش‌به‌بخش با `canonicalPath()` سنجیده می‌شود، پس `%41bc` و `Abc`، `%28%29` و `()`، و مقدار قدیمی نیمه‌decode‌شده یک آدرس‌اند ولی `a%2Fb` و `a/b` دو مسیر جدا؛ کوئری تکراری‌یاب حالا یک `REGEXP` است که هر املای قدیمی غیراستاندارد ذخیره‌شده را هم پیدا می‌کند (بدون مهاجرت داده)، و `setUrl()` و متاباکس پروژه همیشه شکل استاندارد (`UrlValidator::canonicalUrl()`) را ذخیره می‌کنند (A4-1). ادمین: رفتن به کادر جستجو با ویرایش نامعتبرِ باز، فوکوس را به ویرایشگر برنمی‌گرداند؛ خطا نشان داده می‌شود، ویرایش باز می‌ماند و جستجو تا رفع آن انجام نمی‌شود (B4-1)؛ وقتی پشته toastها از ۴۰٪ ارتفاع بیشتر شود، تازه‌ترین toast در دید اسکرول می‌شود (B4-2)؛ سقف سه toast همان تابع بستن را صدا می‌زند (پاک کردن تایمر و وضعیت بازگردانی، برگرداندن فوکوس) و toast تازه یا toastی که فوکوس دارد را حذف نمی‌کند (B4-3). تست: کلاس WP_Post تست `post_modified_gmt` را اعلام می‌کند (بدون هشدار ویژگی پویا در PHP 8.2).
- **#33 دور ۵ ممیزی (A5-1 تا A5-3، B5-1 تا B5-3):** سرور: الگوی REGEXP تکراری‌یاب `%` مسیر را هم لفظی و هم `%25` می‌پذیرد، پس مقدار قدیمی با `%` تنها (`…/100%/`) در ذخیره تکی هم مثل ایندکس CSV پیدا می‌شود (A5-1، روی MariaDB 11.8 و MySQL 8.4 سنجیده شد)؛ `findOwner()` در خطا بسته می‌ماند: آدرسی که مسیر و کوئری decode‌شده‌اش بیش از ۶۰۰ نویسه است، یا کوئری‌ای که `$wpdb->last_error` می‌گذارد (سرریز backtrack در MySQL 8، «regular expression is too large» در MariaDB)، از ایندکس مالک‌ها جستجو می‌شود و دیگر تکراری را نمی‌پذیرد (A5-2)؛ تست متاباکس پروژه حالا خود `saveProjectMeta()` را با `$_POST` غیراستاندارد اجرا می‌کند و مقدار ذخیره‌شده را می‌سنجد، نه متن سورس را (A5-3). ادمین: جستجویی که ویرایش نامعتبر نگهش داشته بود، بعد از ذخیره یا لغو ویرایش انجام می‌شود تا کادر جستجو و جدول یکی باشند (B5-1)؛ پشته toast خودِ toast تازه را در دید اسکرول می‌کند، حتی وقتی toast بازگردانی (ناحیه polite) پیش از خطاها در DOM است (B5-2)؛ پیام ویرایشگر فقط وقتی تغییر کند بازنویسی می‌شود و تا وقتی جستجو منتظر ویرایش است، راهنمای کوتاه «جستجو پس از اصلاح یا لغو ویرایش باز انجام می‌شود.» زیر کادر جستجو دیده و با `aria-describedby` به آن وصل می‌شود (B5-3). سند: مدت toast بازگردانی ۱۰ ثانیه (مطابق کد).

## [Unreleased] (رفع ۸ مشکل سئوی قالب از ممیزی ۲۰۲۶-۱۲-۲۸، با تست هدف‌دار)

- **SEO-1 عنوان سئوی دستی (`inc/SEO/SeoOverrides.php`):** عنوان از فیلد جدید قالب، یا `rank_math_title` / `_yoast_wpseo_title` سایت قبلی خوانده می‌شود (متغیرهای `%title%`، `%sep%`، `%sitename%` جایگزین می‌شوند) و جعبه «سئو: عنوان و توضیحات متا» برای نوشته، برگه، محصول و پروژه اضافه شد.
- **SEO-2 توضیحات متای دستی (`inc/SEO/MetaManager.php`):** اگر توضیحات دستی یا `rank_math_description` باشد، به جای جمله اول متن استفاده می‌شود (حداکثر ۱۶۰ کاراکتر).
- **SEO-3 og:image فروشگاه:** تصویر شاخص برگه فروشگاه، وگرنه عکس جدیدترین محصول؛ تصویر عمومی قالب فقط آخرین گزینه.
- **SEO-4 لینک با دامنه تکراری (`es_resolve_url`):** آدرسی که بدون `https://` نوشته شده (`new.erfansanat.com/...`) دیگر پشت `home_url()` نمی‌چسبد.
- **SEO-5 آدرس‌های قدیمی `/en/` و `/ar/` (`inc/SEO/LegacyLanguageRedirects.php`):** ریدایرکت ۳۰۱ به همان مسیر بدون پیشوند زبان و خاموش شدن حدس ۴۰۴ وردپرس برای آن‌ها.
- **SEO-6 دکمه‌های فایل محصول:** وقتی فایلی نیست، «درخواست کاتالوگ فنی» و «درخواست راهنمای نصب» نوشته می‌شود.
- **SEO-7 تایم‌لاین صفحه اصلی:** عنوان هر مرحله فقط یک بار (در `h3`) می‌آید؛ alt عکس اصلی کپشن/سال است و دو عکس کناری تزئینی‌اند.
- **SEO-8 سبد استعلامی (`ShopManager::isInquiryOnlyCart`):** وقتی همه اقلام بدون قیمت‌اند، دکمه سبد «ثبت درخواست استعلام» است.
- **تست:** `tests/SeoTemplateFixesTest.php` (۵۱ مورد، هر بخش با هدف مشخص).
- **موج ۱ ممیزی رضا (`tests/SeoAuditWave1Test.php`):** هشدار مدیریت وقتی افزونه سئو قالب را خاموش می‌کند؛ `es_resolve_url` برای هر دامنه بدون پروتکل و `TEL:`/`MAILTO:` با هر حالت حروف + تعمیر یک‌باره لینک‌های دوبل‌دامنه ذخیره‌شده؛ hreflang برای `/en/` و `/ar/` فقط وقتی ترجمه زنده است؛ سبد استعلامی بدون ردیف «مبلغ قابل پرداخت»؛ متن واحد «افزودن به سبد خرید» (پیش‌فرض قدیمی ذخیره‌شده ارتقا می‌یابد)؛ توضیح کوتاه محصول مقدم بر متن کامل، حذف ادعای IP68 از قالب دسته‌ها، توضیح اختصاصی برای صفحه‌های خالی؛ og:image همه آرشیوها از اولین مورد فهرست با ابعاد.
- **موارد مانده (`tests/SeoAuditWave4Test.php`):** یک منبع بردکرامب (`inc/SEO/BreadcrumbTrail.php`) برای مسیر دیداری و اسکیمای BreadcrumbList با دسته اصلی Rank Math/Yoast یا عمیق‌ترین دسته؛ فیلترهای فروشگاه یک‌بار در HTML و کشوی موبایل همان پنل را قرض می‌گیرد؛ توضیح کوتاه محصول یک‌بار در صفحه محصول و حذف جمله عمومی کارت‌ها.
- **موج ۲ و ۳ (`tests/SeoAuditWave2Test.php`):** حذف سؤالات FAQ هاردکد از اسکیما؛ noindex و حذف از سایت‌مپ برای برندهای تک‌محصولی؛ ریدایرکت ۳۰۱ صفحه‌های پیوست (`inc/SEO/AttachmentRedirects.php`)؛ یک فهرست مشترک پارامترهای فیلتر برای noindex و robots.txt؛ preload تصویر شاخص محصول، نوشته و پروژه؛ تبدیل آپلود JPEG/PNG به WebP؛ لوگوی واقعی و فقط زبان فارسی در اسکیمای Organization؛ `/llms.txt`.

## [Unreleased] (بازطراحی صفحه «بازنشانی، آپدیت و سرور» پیشخوان قالب)

- **چیدمان جدید زیرپنل `panel-reset-maintenance` (`inc/Admin/ThemeOptions.php`):** متد جدا `renderResetMaintenancePanel()` با ترتیب نوار وضعیت (نسخه قالب، وردپرس، PHP، سلامت سرور) ← به‌روزرسانی قالب ← محیط سرور ← منطقه خطر.
- **کارت به‌روزرسانی فشرده‌تر:** دکمه‌ها کنار عنوان و با عرض خودکار، مقایسه بصری «نسخه نصب‌شده ← آخرین نسخه»، نمایش «آخرین بررسی»، تغییرات نسخه به‌صورت بازشو و بخش توکن GitHub داخل `<details>` (خودکار باز وقتی توکن نیست یا خطا هست). همه شناسه‌های JS حفظ شده‌اند.
- **گزارش محیط سرور (`ThemeOptions::collectSystemEnvironment()`):** افزودن memory_limit واقعی PHP (به‌جای N/A)، زمان اجرا، HTTPS، WP_DEBUG، Object Cache، وب‌سرور و پایگاه داده با نشانگر سبز/زرد و راهنما، و دکمه «کپی گزارش سیستم».
- **منطقه خطر امن‌تر:** دکمه بازنشانی کارخانه تا تایپ کلمه «بازنشانی» غیرفعال است و لینک مستقیم به پشتیبان‌گیری قبل از آن آمده.
- **استایل و JS (`assets/css/admin-options.css`, `assets/js/admin-options.js` + نسخه‌های min):** کلاس‌های `es-maint-*`، واکنش‌گرا تا موبایل، احترام به `prefers-reduced-motion`.
- **پرداخت دوم بر اساس ui-skills (frontend-design, better-ui, improve-ui):** حذف کارت‌درکارت (نوار وضعیت و اطلاعات نسخه حالا یک سطح با جداکننده‌اند)، آیکون‌های بدون قاب، برچسب‌های کوتاه‌تر محیط سرور با راهنمای هشدار در title، منطقه خطر به‌صورت فهرست دومرحله‌ای، hover فقط در `@media (hover: hover)`، و breakpointها با container query روی خود پنل.
- **تست:** `tests/MaintenancePanelUiTest.php` (۱۲ مورد).

## [2.13.0] - 2026-12-28 (لوگوی اختصاصی مشتریان، یکسان‌سازی ابعاد تصویر کارت‌ها و کنترل بافت نقطه‌ای هر سکشن صفحه اصلی)

- **لوگو و تصویر اختصاصی برای بخش مشتریان و شهرداری‌ها (`inc/Admin/OptionsSchema.php`, `template-parts/home/section-clients.php`):** افزودن فیلد تصویری `logo` به هر ردیف `clients_items` برای جایگزینی آیکون با لوگوی سازمان/شهرداری (با پشتیبانی از شناسه رسانه وردپرس و لینک مستقیم امن، کادر سفید و `object-contain` و بازگشت به آیکون در صورت خالی بودن).
- **یکسان‌سازی ابعاد تصویر در تمام کارت‌های وبلاگ، پروژه و محصول (`assets/css/cards-blog.css`, `assets/css/theme-components.css`, `assets/css/src/custom-theme.css`, `template-parts/cards/card-post.php`, `template-parts/cards/card-product.php`):** قفل کردن نسبت تصویر در تمام استایل‌های کارت (`ese-card--1/3/6/9/10` با `flex-shrink: 0` و `position: absolute; inset: 0; object-fit: cover; object-position: center`)، کارت‌های ماتریسی و کارت‌های کلاسیک/فروشگاهی (`aspect-[4/3]`) تا تصاویر با ابعاد مختلف همواره ارتفاع و کادر کاملاً یکسان داشته باشند.
- **کنترل مستقل بافت نقطه‌ای پس‌زمینه برای هر سکشن صفحه اصلی (`inc/Admin/OptionsSchema.php`, `inc/Admin/SectionManager.php`, `header.php`, `assets/css/src/custom-theme.css`, `tests/HomepageUiPolishRegressionTest.php`):** افزودن پنل `home-sections-dot-pattern` با ۱۵ کلید مستقل (`home_dot_pattern_*`)، جایگزینی لایه ثابت `.light-dot-grid` در صفحه اصلی با پوشش بدون برش هر سکشن (سازگار با `position: sticky` تایم‌لاین و پنهان‌سازی بافت داخلی شعب/تایم‌لاین هنگام غیرفعال بودن) و افزودن پوشش تست رگرسیون `PASS 22`.

## [2.12.1] - 2026-12-28 (کاهش سرعت حلقه‌های موجی دکمه پخش هیرو و گزینه مخفی‌سازی کامل لوگوی وسط هیرو)

- **آهسته‌تر کردن حلقه‌های موجی دکمه پخش (`assets/css/theme-components.css`, `assets/css/theme-components.min.css`, `template-parts/home/section-hero.php`):** افزایش مدت چرخه `.ese-hero-play-ripple` از `2.6s` به `4.4s` (با تاخیرهای `1.47s` و `2.93s`) برای حرکت آرام‌تر و افزودن `dir="ltr"` به `<svg>`/`<text>` متن چرخان حالت کلاسیک برای رفع نامرئی‌شدن در صفحات RTL.
- **گزینه عدم نمایش لوگو/ESE وسط هیرو (`inc/Admin/OptionsSchema.php`, `inc/Core/AssetManager.php`, `template-parts/home/section-hero.php`, `tests/HeroVisualStyleVariantsTest.php`):** افزودن حالت `none` به فیلد `hero_ese_style` در تنظیمات هیرو با حذف کامل باکس مرکزی و جلوگیری از بارگذاری اسکریپت `hero-logo-led.js` هنگام مخفی‌بودن، به‌همراه پوشش تست رگرسیون `HVS-15`.

## [2.12.0] - 2026-12-27 (لوگوی پیکسلی LED انیمیشنی شرکت در هیرو و بازطراحی مداری خورشیدی بخش تاریخچه)

- **لوگوی پیکسلی LED انیمیشنی شرکت در هیرو (`assets/js/hero-logo-led.js`, `assets/js/hero-logo-led.min.js`, `template-parts/home/section-hero.php`, `inc/Core/AssetManager.php`, `inc/Admin/OptionsSchema.php`, `assets/css/theme-components.css`):** تبدیل لوگوی رسمی `ESE RFAN` به ماتریس پوینت‌لایت پلی‌کربنات `88×28` (`1,084` پیکسل) با اصلاح ظریف خوانایی حرف `S`، بالشتک سایه‌کنتراست پشت متن، هاله نوری سه‌لایه و هسته سفید پرنور، ۵ افکت انیمیشنی منتخب (پرچم ایران متحرک، موج افقی زمردی، دنباله‌دار دوگانه، طیف RGB مورب و زنجیره‌ای) با انتقال فوق‌نرم `1800ms` (`smootherstep` + `premultiplied-alpha`) و SVG پیش‌نمایش آنی بدون نمایش لحظه‌ای `ESE`؛ همراه با حفظ گزینه `led_ese` و بارگذاری شرطی اسکریپت فقط در صفحه اصلی.
- **بازطراحی بخش تاریخچه صفحه اصلی به طرح قطب‌نمای مداری خورشیدی (`template-parts/home/section-timeline.php`, `assets/css/src/custom-theme.css`, `assets/js/main.js`):** پیاده‌سازی دایره مداری چرخان سال‌ها با چرخش معکوس اعداد برای حفظ خوانایی افقی، نشانگر الماسی بالای دایره، تیک مراحل طی‌شده، کمان پیشرفت SVG، هسته مرکزی شیشه‌ای با دکمه‌های قبلی/بعدی و تغییر رنگ خودکار کل پوسته از زمردی به کهربایی خورشیدی در سال ۱۴۰۵ (برند سانیرما) همراه با حذف نوار اضافی بالایی، تناسب کامل ارتفاع در قاب `sticky` دسکتاپ و موبایل، حفظ کامل تنظیمات ادمین و گالری تطبیقی `0/1/2/3` تصویر.
- **پوشش تست و رگرسیون (`tests/HeroVisualStyleVariantsTest.php`, `tests/TimelineScrollUiTest.php`, `tests/PerformancePhase4Test.php`, `tests/HomepageUiPolishRegressionTest.php`, `tests/StorefrontCssSplitTest.php`):** به‌روزرسانی و افزودن چک‌های رگرسیون لوگوی LED (`HVS-12` تا `HVS-14`) و هم‌ترازی تست‌های تایم‌لاین مداری و اسپیلیت CSS.

## [2.11.0] - 2026-12-21 (سبک شیشه مایع هیرو، ماتریس نقطه‌ای LED نه‌حالته کلمه ESE و مخفی‌سازی خودکار اجزای خالی نوتچ)

- **انتخابگر سبک هیرو و پس‌زمینه خوانای زیرعنوان نوتچ (`inc/Admin/OptionsSchema.php`, `template-parts/home/section-hero.php`, `assets/css/theme-components.css`, `assets/js/main.js`):** افزودن دو فیلد انتخابی `hero_style` (`classic` / `liquid_glass`) و `hero_ese_style` (`led_matrix` / `classic`) در تنظیمات هیرو؛ افزودن طرح شیشه مایع با دنباله‌دار نور همگام روی لبه S-Curve، دکمه پخش موجی و پس‌زمینه کپسولی تیره و خوانا (`rgba(2, 6, 23, 0.48)`) برای نوار زیرعنوان (`ese-hero-glass-pill`) همراه با بازسازی فایل‌های مینیفای‌شده.
- **نمایشگر ماتریس نقطه‌ای LED واقعی کلمه `ESE` با ۹ سبک انیمیشنی ترتیبی (`template-parts/home/section-hero.php`, `assets/css/theme-components.css`, `assets/js/main.js`):** پیاده‌سازی موتور `<canvas>` شامل ۱۹۸ پیکسل پوینت‌لایت پلی‌کربنات (۶۶ پیکسل برای هر حرف) با قاب‌های خاموش و هاله نوری واقعی، ۹ افکت انیمیشنی پیوسته (اسکن موجی افقی، دنباله‌دار دوگانه روی مسیر سیم‌کشی، روشن‌شدن مرحله‌ای و استروب، طیف فول‌کالر RGB مورب، باران شهابی دیجیتال، حلقه‌های موج شوک، اکولایزر ستونی، درخشش ستاره‌ای و پرشدن زنجیره‌ای/تنفس زمردی-طلایی)، مدیریت توقف خودکار خارج از دید/ویدیوی تمام‌صفحه/`prefers-reduced-motion` و رفع فریم خالی هنگام تغییر اندازه ویوپورت.
- **مخفی‌سازی خودکار اجزای خالی نوتچ هیرو و حفظ سئو (`template-parts/home/section-hero.php`, `assets/css/theme-components.css`, `tests/HeroVisualStyleVariantsTest.php`, `tests/StorefrontCssSplitTest.php`):** حذف خودکار `hero_kicker`، `hero_title_l1` و `hero_title_l2` هنگام خالی یا فاصله بودن مقدارشان و مخفی‌سازی کامل نوتچ S-Curve وقتی هر سه خالی باشند همراه با افزودن `<h1 class="sr-only">` جایگزین سئو و پوشش کامل تست‌های رگرسیون (`HVS-01` تا `HVS-11` و همگام‌سازی `StorefrontCssSplitTest.php`).

## [2.10.1] - 2026-12-21 (رفع باگ گوشه سفید کادر شیشه‌ای هیرو و پخش کلیک‌محور ویدیوی تیزر با بازگشت نرم کاور)

- **رفع هلال سفید گوشه بالا-راست کادر شیشه‌ای هیرو (`assets/css/theme-components.css`, `assets/css/theme-components.min.css`, `tests/CornerNotchGeometryTest.php`, `tests/StorefrontCssSplitTest.php`):** جایگزینی `border-top-right-radius` اضافه روی لایه پس‌زمینه و اتمسفر هیرو (`calc(2.25rem + 5px)` و `3.75rem`) با `border-top-right-radius: 0 !important` تا برش گوشه دقیقاً توسط `clip-path` اصلی انجام شود، بازسازی CSS فشرده و افزودن تست رگرسیون `CNG-06`.
- **پخش کلیک‌محور ویدیوی هیرو و بازگشت نرم کاور (`template-parts/home/section-hero.php`, `assets/js/main.js`, `assets/js/main.min.js`, `tests/HeroSceneVideoVisibilityTest.php`):** حذف پخش خودکار ویدیو در بارگذاری اولیه و جابه‌جایی تب‌ها، پیش‌بارگذاری سبک متادیتا و بافر سریع روی هاور/فوکوس دکمه پخش برای شروع فوری پس از کلیک، همگام‌سازی انیمیشن محو شدن `duration-700` با حفظ `z-10` در طول فید‌اوت و بازگشت نرم تصویر کاور (با پشتیبانی از کلید `Escape` و `prefers-reduced-motion`).

## [2.10.0] - 2026-12-21 (بهینه‌سازی جامع سرعت ۵ فازی، سیستم انیمیشن سبک GPU و یکپارچه‌سازی cPanel / LiteSpeed / Redis & Memcached)

- **فاز ۱ — سرعت پنل ادمین و ذخیره تنظیمات (`inc/Core/ThemeUpdater.php`, `inc/Helpers.php`, `inc/Admin/ThemeOptions.php`, `tests/PerformancePhase1Test.php`):** حذف درخواست‌های همزمان GitHub در بارگذاری صفحات ادمین، بهینه‌سازی مسیر ذخیره تنظیمات و جداسازی کامل فایل ۴۵۰ کیلوبایتی `OptionsSchema.php` از بارگذاری فرانت‌اند با کش ترنزینت پیش‌فرض‌ها.
- **فاز ۲ — حذف کوئری‌های N+1 و بهینه‌سازی SQL (`inc/Helpers.php`, `template-parts/home/section-projects-grid.php`, `inc/Navigation/MenuRegistry.php`, `tests/PerformancePhase2Test.php`):** حذف ۳۴۰ کوئری N+1 صفحه اصلی با کش شمارش پروژه‌ها، کش نگاشت URL برگه‌ها و تصاویر دسته‌بندی‌ها و کاهش کوئری‌های ووکامرس و منو.
- **فاز ۳ — بهینه‌سازی فونت، LCP، دارایی‌ها و نقشه کلیک‌محور (`inc/Core/AssetManager.php`, `inc/Core/FontManager.php`, `inc/Core/DeBloat.php`, `template-parts/`, `assets/js/main.js`, `tests/PerformancePhase3Test.php`):** اینلاین‌کردن `@font-face` وزیرمتن و fallback متریک در `<head>`، جلوگیری از نشت CSS المنتور و ووکامرس، حذف `jquery-migrate`، فعال‌سازی Speculation Rules بومی وردپرس ۶.۸+، بهینه‌سازی `hero-1280w.webp` و لیزی‌لود اسلایدها و جایگزینی iframeهای سنگین نقشه گوگل با Facade تعاملی کلیک‌محور.
- **سیستم انیمیشن سبک GPU-Only (`assets/js/main.js`, `assets/js/live-filters.js`, `assets/css/src/custom-theme.css`, `tests/LightweightMotionTest.php`):** پیاده‌سازی موتور اسکرول‌ریویل سبک مبتنی بر `transform` و `opacity` با ریزتعامل‌های لمسی و هاور (بدون تداخل specificity و مستثنی‌سازی صفحات تراکنشی ووکامرس).
- **فاز ۴ — ترد اصلی JS، esbuild، SVG Sprite و کلیدهای کنترلی GPU (`scripts/build-assets.mjs`, `assets/js/`, `template-parts/header/site-header.php`, `template-parts/footer/site-footer.php`, `inc/Admin/OptionsSchema.php`, `inc/Core/Theme.php`, `tests/PerformancePhase4Test.php`):** حذف `MutationObserver` سراسری، هیدراته تنبل منوی موبایل با `DocumentFragment`، گیت `IntersectionObserver` + `scaleX()` تایم‌لاین، مهاجرت مینیفایر به `esbuild` (`-267 KB` صرفه‌جویی JS و تولید `admin-options.min.js`)، ادغام ۷۲ آیکون تکراری هدر در `<symbol>` sprite و افزودن ۳ کلید روشن/خاموش مستقل GPU-1/GPU-2/GPU-3 در تنظیمات قالب.
- **فاز ۵ — بهینه‌سازی اختصاصی cPanel + LiteSpeed + Redis/Memcached (`inc/Core/CacheManager.php`, `inc/Core/AssetManager.php`, `inc/Helpers.php`, `inc/Admin/ThemeOptions.php`, `inc/Admin/FieldRenderer.php`, `inc/Ajax/SearchHandler.php`, `inc/Ajax/FilterHandler.php`, `template-parts/header/site-header.php`, `assets/js/main.js`, `tests/PerformancePhase5Test.php`):** ارسال هدرهای HTTP `Link:` Early Hints برای LiteSpeed 103، تگ‌گذاری و پاکسازی هدفمند لایت‌اسپید (`es_home`/`es_shop`/`es_projects`/`es_blog`)، کش مگامنو (`112.8ms -> 1.48ms`، `0 SQL`) و جستجوی زنده (`31.1ms -> 0.08ms`، `0 SQL`) با نسخه‌بندی O(1) و Rate Limiter اتمیک بدون قفل MySQL، جداسازی `autoload` گزینه `ese_theme_options` (`119.7 KB -> 31.1 KB`، `-74%`)، سینک سبد خرید با کوکی `woocommerce_items_in_cart=1` در صفحات کش‌شده لایت‌اسپید و حذف ۸ فایل `.jpg` تکراری (`-2.90 MB`) با حفظ تمام `.webp`ها.

## [2.9.11] - 2026-12-21 (اصلاح فونت Vazirmatn و بازطراحی چیدمان UI متاباکس محصول)

- **فونت تیترها و کنترل‌های متاباکس محصول (`inc/Core/FontManager.php`, `assets/css/admin-product-metabox.css`, `assets/css/admin-product-metabox.min.css`):** بازنویسی قاعده `.rtl h1..h6` هسته وردپرس در حالت `all_admin` و محدود به `#erfansanat_product_details` در حالت `theme_only`/`none`، اعمال صریح `var(--es-admin-font, 'Vazirmatn')` روی `#erfansanat_product_details-title`، هدینگ‌های `h1..h6` ریپیترها و تمام فرم‌کنترل‌ها همراه با محافظت کامل از `.dashicons`.
- **بهبود چیدمان UI تب‌های متاباکس محصول (`inc/Admin/ProductMetaboxes.php`, `assets/css/admin-product-metabox.css`, `assets/css/admin-product-metabox.min.css`):** اصلاح هدر `<fieldset>` و حذف شکستگی خط بالایی، قرار دادن `zireonvan` و `english_titl` کنار هم (۵۰/۵۰) و انتقال شمارنده کاراکتر به پیل داخل ردیف لیبل، تمام‌عرض کردن `before-sale-c` (`rows=2`) و `factory_feature`، تبدیل `true_sale` به شبکه ۳ستونه تک‌ردیفه با دکمه رادیویی زمردی، بازطراحی نوار ابزار و دکمه‌های کپسولی تب روابط و پروژه‌ها و کارت‌های چک‌باکس ۳ستونه، حذف کادر تو‌در‌تو با `es-pmb-repeater--solo` در تب سوالات متداول، جایگزینی توضیح تکراری FAQ و افزودن `.es-pmb-repeater__head` همراه با پیل شمارنده ردیف.

## [2.9.10] - 2026-12-21 (تنظیمات کامل استانداردها، مشتریان و محصولات ویژه، گالری تطبیقی تایم‌لاین و دو دور دیباگ جامع)

- **تنظیمات کامل بخش استانداردها و فرآیند اجرا (`inc/Admin/OptionsSchema.php`, `template-parts/home/section-standards.php`):** افزودن ریپیتر `standards_cards` و فیلدهای `standards_process_enable`، `standards_process_subtitle`، `standards_process_title`، `standards_process_highlight` و `standards_process_steps` با آیکون‌های Lucide، چیدمان تطبیقی و پشتیبانی از حالت خالی تمیز.
- **تنظیمات کامل بخش مشتریان و کارفرمایان (`inc/Admin/OptionsSchema.php`, `template-parts/home/section-clients.php`):** افزودن `clients_cols_desktop` و ریپیتر `clients_items` (با شماره‌گذاری خودکار، آیکون و لینک اختیاری ایمن، حفظ `<h3>` و حالت خالی بدون بازگشت پیش‌فرض).
- **کنترل کامل ویترین محصولات پرچمدار (`inc/Admin/OptionsSchema.php`, `inc/Admin/ThemeOptions.php`, `template-parts/home/section-products-featured.php`):** افزودن `featured_source` (`latest`/`featured`/`on_sale`/`category`/`manual`)، `featured_limit`، `featured_orderby`، `featured_cat_id` (پویا از دسته‌بندی‌های ووکامرس)، `featured_exclude_cats` و `featured_product_ids` همراه با سنجاق‌کردن شناسه‌های دستی و پشتیبانی از ارقام و کامای فارسی در `es_parse_csv_project_ids()`.
- **چیدمان تطبیقی گالری تایم‌لاین (`template-parts/home/section-timeline.php`, `inc/Admin/OptionsSchema.php`):** پشتیبانی خودکار از ۰، ۱، ۲ و ۳ تصویر (`data-tl-gallery-count`) بدون بازگشت تصاویر پیش‌فرض هنگام حذف.
- **رفع باگ پس‌زمینه هدر، لپ‌تاپ کوچک و `.es-select` (`template-parts/home/section-hero.php`, `template-parts/header/site-header.php`, `assets/js/main.js`, `assets/css/theme-components.css`, `assets/css/admin-options.css`):** حذف پس‌زمینه مات `bg-[#f6f8f7]` از `#home` برای یکپارچگی هدر شفاف و هیرو، افزودن گارد `data-header-is-home` تا صفحات داخلی سفید نیمه‌شفاف بمانند، جمع‌کردن عرض `[data-inline-search-form="true"]` در بازه `1024px–1279px` برای جلوگیری از برش دکمه سمت چپ و تنظیم `line-height: 40px !important` به‌همراه `.es-select::picker-icon` در پنل ادمین.
- **دو دور ممیزی و مقاوم‌سازی جامع (`inc/Admin/ThemeOptions.php`, `inc/Admin/FieldRenderer.php`, `inc/Admin/SubmissionsManager.php`, `inc/Core/FontManager.php`, `inc/Helpers.php`, `template-parts/`, `woocommerce/`, `page-templates/`, `assets/js/`, `assets/css/src/custom-theme.css`):** رفع `getManagedThemePagesManifest()` در `isAllowedPageTemplate()`، ایمن‌سازی `is_scalar()` در برابر هشدارهای PHP 8.4، سخت‌گیری `is_uploaded_file()`، رفع `$branchesExplicit` تعریف‌نشده، فعال‌سازی مجدد focus trap و تایمر مودال جستجو، اصلاح `esc_url_raw()` و `_wp_http_referer`، حذف utilityهای تکراری تیل‌ویند v4 از `custom-theme.css`، افزودن هوک‌های فرم افزودن به سبد خرید و گارد `WC_Product` در `summary.php`، حفظ اندپوینت‌های افزونه‌ها در ناوبری حساب کاربری، پاک‌سازی کلیدهای قدیمی با مایگریشن خودکار، ایمن‌سازی `localStorage` و `res.ok` در JS و استفاده از `light-tree.webp`.

## [2.9.9] - 2026-12-20 (یک‌تصویری کردن و تنظیم ابعاد متعادل بخش ویژگی‌های صفحه اصلی)

- **تصویر شاخص تکی در بخش ویژگی‌ها (`template-parts/home/section-features.php`, `inc/Admin/OptionsSchema.php`, `assets/css/styles.css`, `assets/css/styles.min.css`, `tests/HomepageUiPolishRegressionTest.php`):** کاهش پیش‌فرض `features_gallery_cards` به ۱ تصویر، افزودن `array_slice(..., 0, 1)` برای اعمال فوری حتی با ۲ ردیف ذخیره‌شده در دیتابیس، جایگزینی چیدمان دوتایی با یک کارت وسط‌چین متعادل (`max-w-md`، `h-52 sm:h-64 lg:h-[290px]`) و ارتقای سایز تصویر به `large`، همراه با به‌روزرسانی تست رگرسیون `PASS 13`.

## [2.9.8] - 2026-12-20 (فاصله‌گذاری ۱۵ سکشن صفحه اصلی، تب‌های تک‌لاینه موبایل و اسکرول خودکار RTL)

- **فاصله‌گذاری بالا و پایین ۱۵ سکشن صفحه اصلی (`inc/Admin/SectionManager.php`, `inc/Admin/OptionsSchema.php`, `inc/Admin/ThemeOptions.php`, `tests/AdminSidebarAccordionSubmenuTest.php`):** افزودن کلیدهای صریح `home_spacing_{slug}_top` / `home_spacing_{slug}_bottom` (۳۰ فیلد دو‌ستونه در پنل `home-sections-spacing` با برچسب سایدبار «فاصله‌گذاری سکشن‌ها» و جمع ۱۷ زیرمجموعه در منوی ادغام‌شده `صفحه اصلی`) با بازه `-120` تا `240` پیکسل؛ استفاده از `padding` با `background:transparent` برای اعداد مثبت، `margin` منفی برای نزدیک‌کردن سکشن‌ها و حذف کامل wrapper در مقدار `0` بدون `overflow: hidden` یا اختلال در رفتار `sticky` تایم‌لاین.
- **تب‌های تک‌لاینه نمونه‌کارها در موبایل و دیباگ کامل (`template-parts/home/section-projects-grid.php`, `assets/js/main.js`, `assets/js/main.min.js`, `assets/css/styles.css`, `assets/css/styles.min.css`, `tests/HomepageUiPolishRegressionTest.php`):** تک‌خطی نگه داشتن `[role="tablist"]` در موبایل با `scroll-px-1.5` و `after:content-[''] after:block after:w-0 after:shrink-0 sm:after:hidden` برای حفظ حاشیه انتهایی RTL بدون تغییر در دسکتاپ، افزودن اسکرول خودکار RTL (`revealUrbanTabInList`) بدون پرش عمودی صفحه، قفل محور عمودی `dragAxisLockedY` روی درگ اسلایدر، یکسان‌سازی `array_values($configuredTabs)` در شاخه fallback و به‌روزرسانی تست `PASS 18` و `ACC-05`.

## [2.9.7] - 2026-12-20 (حذف دکمه پایینی آرشیو پروژه‌ها و پاک‌سازی تنظیمات مرتبط)

- **چیدمان مینیمال گالری پروژه‌های صفحه اصلی (`template-parts/home/section-projects-grid.php`, `inc/Admin/OptionsSchema.php`, `tests/HomepageUiPolishRegressionTest.php`):** حذف کامل دکمه پایینی «مشاهده آرشیو کامل پروژه‌ها» و پاک‌سازی فیلدهای بلااستفاده `urban_cta_text` و `urban_cta_url` از اسکیما و متغیرهای قالب، همراه با به‌روزرسانی تست رگرسیون `PASS 11` (تایید `618` کلید متصل در `TCA-05`).

## [2.9.6] - 2026-12-19 (ترتیب اختصاصی هر تب، اسلایدرهای مدل ۶ و ۹ با Loop/Autoplay و شمارش خودکار پروژه‌های صفحه اصلی)

- **ترتیب نمایش اختصاصی هر تب (`inc/Admin/OptionsSchema.php`, `template-parts/home/section-projects-grid.php`, `assets/js/main.js`):** افزودن فیلد `orderby` به ریپیتر `urban_tabs` (با گزینه `inherit` از `urban_orderby` و حفظ ترتیب `post__in` برای شناسه‌های دستی در حالت پیش‌فرض/دستی) به‌همراه ذخیره نقشه `data-home2-port-order` و مرتب‌سازی زنده کارت‌ها هنگام تعویض تب.
- **اسلایدرهای مدل ۶ (`glass_dock`) و مدل ۹ (`matrix_2row`) با حلقه و پخش خودکار (`inc/Admin/OptionsSchema.php`, `template-parts/home/section-projects-grid.php`, `assets/css/src/custom-theme.css`, `assets/js/main.js`):** فعال‌سازی خودکار اسلایدر زمانی که تعداد پروژه‌های هر تب بیشتر از ۵ عدد باشد، افزودن تنظیمات `urban_slider_style`، `urban_slider_loop`، `urban_slider_autoplay` و `urban_slider_interval`، دکمه توقف/پخش و مکث هوشمند روی هاور/فوکوس/درگ، رفع باگ دیده شدن همزمان کنترلرها (`.hidden` در تیل‌ویند v4 با `:not(.hidden)`)، عرض ۱۰۰٪ اسلاید در موبایل، تک‌خطی نگه داشتن تب‌ها و کنترلر در عرض‌های `768px` تا `1440px`، برش یک‌خطی بج استان در کارت‌های فشرده و پیش‌بارگذاری پنجره‌ای تصاویر.
- **شمارش خودکار یکتا از دسته‌بندی + اسلاگ + شناسه‌های دستی (`inc/Helpers.php`, `inc/Admin/FieldRenderer.php`, `inc/Admin/ThemeOptions.php`, `assets/css/admin-options.css`, `assets/js/admin-options.js`, `template-parts/home/section-projects-grid.php`, `tests/HomepageUiPolishRegressionTest.php`):** ایجاد توابع مشترک `es_resolve_urban_tab_project_ids()` و `es_compute_urban_projects_counts()`، تبدیل فیلدهای `urban_projects_limit` و `urban_tabs[*]['limit']` به شمارنده خودکار خواندنی با اکشن AJAX `wp_ajax_es_count_urban_projects` و حذف کوئری‌های اضافی تکراری در قالب، همراه با تست‌های رگرسیون `PASS 16` و `PASS 17`.

## [2.9.5] - 2026-12-19 (سفارشی‌سازی کامل بخش‌های ویژگی‌ها، معرفی شرکت و تایم‌لاین تاریخچه + دیباگ حالت‌های لبه)

- **بخش ویژگی‌ها و مزایای رقابتی (`inc/Admin/OptionsSchema.php`, `inc/Helpers.php`, `template-parts/home/section-features.php`, `tests/SeoRemainingBugsTest.php`):** اضافه شدن کنترل کامل کپسول برند (`features_brand_code`, `features_brand_note`)، تصویر پس‌زمینه کارخانه (`features_bg_image` با هلپرهای `es_resolve_repeater_rows()` و `es_render_theme_image()`)، ریپیتر `features_specs` (همراه با آیکون و بج وضعیت)، ریپیتر `features_gallery_cards` (با گسترش ستون متنی به `lg:col-span-12` در صورت خالی بودن گالری و چیدمان تطبیقی) و متن/لینک دکمه‌های CTA دسکتاپ و موبایل.
- **بخش معرفی شرکت و آمار (`inc/Admin/OptionsSchema.php`, `template-parts/home/section-about-intro.php`):** داینامیک‌سازی ریپیتر نکات کلیدی (`story_highlights`)، دکمه و نشان اعتماد کنار دکمه، متادیتا و تصویر بخش (`story_image`, `story_image_alt`, `story_image_tag`, `story_image_kicker`, `story_image_title`) و ریپیتر آمار (`story_stats`) همراه با فیلتر ردیف‌های خالی و جلوگیری از تبدیل مقادیر غیرصحیح (مانند `۹۹.۵` یا `۲۴/۷`) به هدف شمارنده اشتباه.
- **تایم‌لاین تاریخچه و دیباگ جامع (`inc/Admin/OptionsSchema.php`, `template-parts/home/section-timeline.php`, `assets/css/src/custom-theme.css`, `assets/js/main.js`, `tests/HomepageUiPolishRegressionTest.php`):** داینامیک‌سازی کامل سرتیتر ناوبری، دکمه‌های قبلی/بعدی، متن اسکرول و ریپیتر `timeline_milestones` (تم رنگی `emerald`/`solar`، آیکون، KPIها و ۳ تصویر هر سال)، بهینه‌سازی حالت تک‌مرحله‌ای (`es-tl-runway--single`) و حالت خالی (`[]`) در CSS/JS و افزودن تست‌های رگرسیون (`PASS 12` تا `PASS 15`).

## [2.9.4] - 2026-12-16 (فاصله هیروی موبایل، حالت خالی اسلایدهای هیرو و تنظیمات کامل گالری پروژه‌های صفحه اصلی)

- **فاصله بالای هیروی موبایل (`template-parts/home/section-hero.php`, `assets/css/theme-components.css`, `assets/css/src/custom-theme.css`, `assets/css/styles.css`, `tests/StorefrontCssSplitTest.php`):** جایگزینی `pt-28` با `pt-18` در `section#home` جهت رندر تمیز `padding-top: calc(var(--spacing) * 18)` در موبایل بدون دست‌کاری سایر صفحات، حذف قواعد `!important` روی `section#home` از `theme-components.css` و افزودن قاعده `.pt-18` برای `body.es-static-header-active`.
- **عدم بازگشت اسلایدهای پیش‌فرض هیرو در حالت خالی (`template-parts/home/section-hero.php`, `tests/HeroAdminOptionsSyncTest.php`):** تشخیص ذخیره صریح `hero_scenes = []` توسط `array_key_exists` و پنهان‌سازی کادر `role="tablist"` سوئیچر صحنه هنگام حذف تمام ردیف‌ها، با حفظ کامل لینک معرفی شرکت و ویدیوی تیزر.
- **کنترل کامل ویترین و گالری پروژه‌های صفحه اصلی (`inc/Admin/OptionsSchema.php`, `inc/Admin/ThemeOptions.php`, `template-parts/home/section-projects-filter.php`, `template-parts/home/section-projects-grid.php`, `assets/js/main.js`, `tests/HomepageUiPolishRegressionTest.php`):** افزودن ریپیتر `projects_filter_cards` با چیدمان تطبیقی برای کارت‌های `#projects` و افزودن ریپیتر `urban_tabs` (انتخاب `term_id` از `project_type`، اسلاگ دسته‌های تکمیلی، شناسه‌های دستی `project_ids`، سقف تعداد و پنهان‌سازی تب خالی) همراه با `urban_show_all_tab`، `urban_all_tab_label`، `urban_projects_limit`، `urban_orderby`، `urban_cta_text` و `urban_cta_url`، رفع مشکل اسلاگ‌های فارسی URL-Encode شده و به‌روزرسانی فیلترینگ `main.js`.

## [2.9.3] - 2026-12-16 (اصلاح کامل ستون‌ها و افکت‌های مگامنو، نشانگرهای فهرست، تب‌های هیرو و عرض لوگوی موبایل)

- **نشانگر اختصاصی فهرست، تعداد ستون پیش‌فرض و انیمیشن‌های مگامنو (`OptionsSchema.php`, `MenuRegistry.php`, `NavMenuMetaBox.php`, `MenuSeeder.php`, `MegaMenuWalker.php`, `site-header.php`, `custom-theme.css`, `main.js`):** حذف گزینه غیرفعال `nav_badge_text` از تنظیمات قالب جهت تنظیم نشان روی هر آیتم در فهرست‌های وردپرس، اضافه کردن گزینه وراثت `default` برای `grid_cols` در متاباکس فهرست و اعمال واقعی `mega_default_cols` و `mega_animation` (`slide_fade`, `scale_fade`, `instant`) در واکر مگامنو و حالت Fallback به‌همراه انتقال انیمیشن‌های مجزای GPU به `custom-theme.css` و حفظ آن در `setDesktopMegaMenu`.
- **تک‌خطی ماندن تب «معرفی شرکت» در هیرو (`assets/js/main.js`):** حفظ کلاس‌های `shrink-0`، `whitespace-nowrap` و `no-underline` در تابع `activateH1` هنگام انتخاب تب‌های استانی (البرز، اصفهان و...) در نمای دسکتاپ و موبایل.
- **اعمال دقیق عرض لوگوی موبایل (`assets/css/src/custom-theme.css`, `template-parts/header/site-header.php`, `assets/js/admin-options.js`):** تنظیم `width: min(var(--es-logo-w-mobile, 56px), 62vw)` و حذف سقف ارتفاع `44px` در مدیاکوئری موبایل/تبلت به‌همراه حذف `w-auto` از `<img>` لوگو تا تمام بازه ۲۸ تا ۲۲۰ پیکسل اسلایدر دقیقاً اعمال شود و تکمیل تست‌های `HeaderOptionsFullE2ETest.php`، `NavMenuMetaBoxPerformanceTest.php` و `TopbarAndThemeCapabilitiesAuditTest.php`.

## [2.9.2] - 2026-12-16 (مدیریت مستقل آیکون‌های هدر موبایل و سفارشی‌سازی کامل المان‌های منوی کشویی موبایل)

- **آیکون‌ها و دکمه‌های مستقل هدر موبایل (`inc/Admin/OptionsSchema.php`, `inc/Admin/FieldRenderer.php`, `template-parts/header/site-header.php`):** افزودن کنترل `header_mobile_actions_order` به‌همراه کلیدهای اختصاصی `header_mobile_show_search`، `header_mobile_show_account`، `header_mobile_show_cart`، `header_mobile_show_cta` و `header_mobile_show_phone` (با پشتیبانی از `toggle_defaults` در فیلدهای سورتیبل) و تفکیک رندر ظرف‌های دسکتاپ و موبایل در `site-header.php` جهت حذف یا بازچینی آیکون‌ها در موبایل به‌صورت کاملاً مجزا از دسکتاپ.
- **سفارشی‌سازی کامل دکمه‌ها و المان‌های سایدبار موبایل (`inc/Admin/OptionsSchema.php`, `template-parts/header/site-header.php`):** امکان ویرایش عنوان حالت فشرده (`mobile_drawer_compact_title`)، متن راهنمای کادر جستجو (`mobile_menu_search_placeholder`)، فعال/غیرفعال‌سازی و تغییر عنوان دکمه‌های سبد خرید و پنل کاربری در فوتر کشوی موبایل (`mobile_menu_show_cart_btn`, `mobile_menu_cart_btn_text`, `mobile_menu_show_account_btn`, `mobile_menu_account_btn_text`)، تنظیم منبع و متن/لینک دکمه اصلی فوتر (`mobile_menu_call_source`, `mobile_menu_call_label`, `mobile_menu_call_custom_url`) و افزودن ریپیتر `mobile_menu_custom_buttons` با استایل‌های متنوع و به‌روزرسانی کامل تست‌های رگرسیون (`HeaderOptionsFullE2ETest.php` و `SecondBugsSeoTplTest.php`).

## [2.9.1] - 2026-12-16 (بهبود جامع هدر، مگامنو و منوی کشویی موبایل، رفع باگ جستجوی خطی و ریسپانسیو هیروی فروشگاه)

- **هدر، برندینگ موبایل و تنظیمات پویا (`template-parts/header/site-header.php`, `inc/Admin/OptionsSchema.php`, `inc/Admin/FieldRenderer.php`, `assets/js/admin-options.js`):** حفظ نمایش عنوان و زیرعنوان برند کنار لوگوی تصویری با تاگل `logo_show_text`، افزودن تنظیمات عرض و جایگاه لوگو در موبایل (`logo_width_mobile`, `logo_align_mobile`)، اصلاح جهت فلش `#es-breadcrumb-sep` به سمت چپ، پشتیبانی از `depends_on_values` (`data-depends-values`) جهت پنهان‌سازی خودکار لینک‌های دستی نوار بالایی هنگام انتخاب فهرست وردپرس، و تکمیل رندر `Grid Glow` و `Ambient Glow Blobs` در پس‌زمینه صفحات.
- **یکسان‌سازی فاصله هدر ثابت (`static`) و جستجوی خطی (`inline`) (`inc/Core/Theme.php`, `site-header.php`, `assets/css/src/custom-theme.css`, `assets/css/woocommerce-custom.css`, `assets/js/main.js`):** جبران ارتفاع نوار ناوبری (`--es-nav-height`) روی `body.es-static-header-active` برای یکسانی کامل فاصله بالایی صفحات با حالت‌های `fixed` و `smart_hide`، و رندر فرم جستجوی خطی استاندارد (`<form method="get">`) در حالت `header_search_mode = inline` با حذف کامل مودال تمام‌صفحه و مسدودسازی ایجکس جستجو.
- **تاگل‌های مگامنوی وردپرس، ساختار زیرمنوهای موبایل و ریسپانسیو هیروی فروشگاه (`MenuRegistry.php`, `MegaMenuWalker.php`, `MobileMenuWalker.php`, `assets/js/main.js`, `assets/css/theme-components.css`):** اعمال `mega_products_enable` و `mega_projects_enable` روی آیتم‌های `tabbed_mega` فهرست وردپرس از طریق `MenuRegistry::resolveMegaToggleCategory()`، بازسازی ساختاریافته زیرمنوهای موبایل (تب‌های سگمنت دوتایی، تب‌های چندستونه دسته‌بندی، چیپ‌های گرید دو ستونه و کارت‌های آیکون‌دار)، رفع مشکل مشکی‌شدن متن تب فعال موبایل هنگام هاور (`hover:text-white`) و شکست خودکار خط دکمه استعلام قیمت هیروی فروشگاه (`.es-shop-hero__btn-secondary`) در موبایل بدون سرریز از کادر.

## [2.9.0] - 2026-12-15 (بازطراحی سایدبار آکاردئونی پنل تنظیمات قالب، بهینه‌سازی جلوه‌های هاور/بازشدن و حذف هدر و جستجوی بالا)

- **ساختار ناوبری آکاردئونی و گروه‌بندی‌شده سایدبار (`inc/Admin/ThemeOptions.php`, `assets/js/admin-options.js`):** بازطراحی پنل تنظیمات قالب از تب‌های افقی `.es-segmented-bar` به سایدبار آکاردئونی گروه‌بندی‌شده در ۱۳ بخش اصلی (شامل ۸۳ زیرپنل قابل دسترسی مستقیم) با متدهای `getNavigationStructure()` و `formatSidebarPanelLabel()`، پشتیبانی از آدرس‌دهی عمیق `?subpanel=` در کنار لینک‌های قدیمی `?tab=`/`#hash`، افزودن مسیر راهنمای فشرده `.es-panel-breadcrumb` و منوی کشویی ریسپانسیو موبایل، و به‌روزرسانی همگام شمارنده زیرپنل‌های فعال (`syncSectionDependencyVisibility()` و `updateNavCounts()`).
- **بهینه‌سازی کامل UI/UX سایدبار و رفع باگ‌های هاور و فوکوس (`assets/css/admin-options.css`, `assets/css/admin-options.min.css`, `assets/js/admin-options.js`):** افزودن انیمیشن روان آکاردئون با CSS Grid، برچسب‌های تک‌خطی خوانا، نشانگرهای شماره‌ای و آیکن‌ها، هم‌ترازی سایدبار استیکی بالای `.es-save-bar` (`max-height: calc(100vh - 130px)`)، یکپارچه‌سازی رنگ کادر هاور و حالت فعال (`#a7f3d0`)، انتقال کادر و سایه کارت روی `li.es-options-nav-item` جهت حذف بریدگی گوشه‌ها هنگام کلیک و حذف فوکوس مزاحم وردپرس، و انتقال افکت `translateX(-2px)` به متن زیرمنو برای جلوگیری از بریدگی سمت چپ.
- **حذف بنر بالای پنل و بخش جستجوی تنظیمات (`inc/Admin/ThemeOptions.php`, `inc/Admin/FieldRenderer.php`, `assets/css/admin-options.css`, `assets/js/admin-options.js`, `tests/*`):** حذف کامل `.es-options-header`، `#es-search-results-bar` و تولید صفت `data-search` در `FieldRenderer::renderField()` همراه با افزودن تست رگرسیون `tests/AdminSidebarAccordionSubmenuTest.php` و به‌روزرسانی تست‌های مرتبط پنل مدیریت.

## [2.8.1] - 2026-12-13 (رفع خط کنار کادر شیشه‌ای هیرو در نمایشگرهای بزرگ و موبایل و نرم‌سازی S-Curve تب پایینی)

- **حذف خط تیره‌ی کنار و گوشه‌ی کادر شیشه‌ای هیرو در نمایشگرهای فوق‌عریض و موبایل (`assets/css/theme-components.css`, `assets/js/main.js`):** همسان‌سازی شعاع بالا-راست پس‌زمینه‌ی هیرو با قاب موبایل (`calc(2.25rem + 5px)`)، محدودسازی سایه‌ی `.ese-hero-glass-notch` به سمت چپ و پایین (`drop-shadow(-14px 14px 12px rgba(2, 6, 23, 0.18))`) جهت جلوگیری از برش سایه در لبه‌ی بیرونی، و امتداد ۲ پیکسلی لبه‌ی بالا و راست `.ese-hero-glass-notch__bg` همراه با به‌روزرسانی `initHeroGlassNotchClip` برای برش یکپارچه‌ی تک‌مرحله‌ای توسط قاب هیرو.
- **نرم‌سازی منحنی S-curve تب پایینی هیرو در موبایل (`assets/css/theme-components.css`, `assets/js/main.js`):** افزایش عرض باله‌های تب «محصولات نورپردازی شهری» از ۴۴px به ۶۰px برای قوس ملایم‌تر و یکدست‌تر در نمایشگرهای کوچک.

## [2.8.0] - 2026-12-13 (بهینه‌سازی پیکسلی S-Curve، حذف پرش سفید هنگام لود، متن بج محصولات در پنل و بهبود نقشه‌ی اصفهان)

- **هندسه برداری دقیق و حذف درز/پرش در منحنی‌های S-curve (`section-hero.php`, `section-features.php`, `section-warranty-support.php`, `card-3-bottom-tab.php`, `gallery.php`, `archive-product.php`, `archive-projects.php`, `cards-blog.css`, `theme-components.css`, `main.js`):** جایگزینی برش‌های ترکیبی CSS/SVG با `clip-path: path(...)` و SVG یکپارچه‌ی بدون درز در نمایشگرهای فوق‌عریض، حذف خطوط حاشیه‌ی تیره، اصلاح هم‌پوشانی لبه‌ی بالای S-curve روی متن بج‌های کارت، افزودن ماسک CSS پیش‌برش در لحظه‌ی `0ms` برای جلوگیری از سفیدشدن ناگهانی گوشه‌ها پیش از اجرای جاوااسکریپت و انتقال `initHomeHeroVariants()` به ابتدای `initAll()`.
- **مدیریت متن بج وضعیت کارت محصولات از پنل ادمین (`inc/Admin/OptionsSchema.php`, `template-parts/cards/card-product.php`):** افزودن فیلدهای قابل ویرایش برای متن نشان وضعیت موجود، استعلام پروژه و ناموجود روی کارت‌های محصول در تنظیمات قالب.
- **بهبود خوانایی برچسب اصفهان در نقشه‌ی ایران (`assets/images/iran-map-ese.svg`):** حذف `<rect>` تیره و اعمال مستقیم `fill="#ffffff"` با موقعیت‌یابی دقیق داخل پهنه‌ی سبز استان اصفهان برای نمایش عبارت `اصفهان (ESE)` با کنتراست بالا.

## [2.7.9] - 2026-12-13 (بازطراحی حرفه‌ای صفحه سوالات متداول و رفع مشکل تعویض تصویر اسلایدر تک‌پروژه)

- **بازطراحی کامل رابط کاربری صفحه `/faq/` (`template-parts/faq/section-{hero,highlights,accordions,cta}.php`, `assets/css/faq-page.css`, `assets/js/faq-page.js`):** بازطراحی کامل سکشن‌های صفحه سوالات متداول شامل هیروی مدرن با جستجوی زنده، کارت‌های نکات کلیدی، ناوبری دسته‌بندی‌ها، آکاردئون‌های روان با دسترس‌پذیری کامل و باکس اقدام پایانی متناسب با هویت بصری عرفان صنعت.
- **رفع باگ ثابت‌ماندن تصویر اسلایدر گالری تک‌پروژه (`assets/js/single-project.js`, `assets/js/single-project.min.js`, `tests/SingleProjectTemplateTest.php`):** پاک‌سازی `srcset` و `sizes` از `#es-proj-main-img` و `#ese-lightbox-img` پیش از جایگزینی `src`، همگام‌سازی `alt` و پیش‌بارگذاری تصویر بعدی با مدیریت توکن انیمیشن در کلیک‌های سریع پیاپی، به‌همراه افزودن تست رگرسیون `BUG-SPROJ-09`.

## [2.7.8] - 2026-12-12 (رفع خطای لینک آپدیت خودکار قالب، پاک‌سازی خودکار کش وبلاگ، اصلاح چیدمان‌های ماسونری/مجله‌ای و کاور رسمی)

- **تکمیل هندسه S-curve در تب پایینی کارت سبک ۳ (`template-parts/cards/card-3-bottom-tab.php`, `card-post.php`, `card-project.php`, `card-product.php`, `cards-blog.css`, `theme-components.css`):** استخراج پارشال مشترک S-curve و افزودن باله‌های منحنی Cubic Bezier به کارت‌های مقالات و پروژه‌ها در سبک ۳ (هم‌تراز با کارت محصولات)، حذف تاری زیرپیکسلی ناشی از `translateX(-50%)`، و اعمال محدودیت عرض امن (`max-width: calc(100% - 88px)`) تا باله‌های S-curve روی موبایل با لبه‌های گرد کارت تداخل نکنند.
- **پاک‌سازی خودکار کش و رفع باگ چیدمان و سبک کارت وبلاگ (`inc/Admin/ThemeOptions.php`, `inc/Admin/OptionsSchema.php`, `index.php`, `assets/css/cards-blog.css`, `assets/css/theme-components.css`):** افزودن `purgeExternalPageCaches()` هنگام ذخیره، بازنشانی و درون‌ریزی تنظیمات قالب برای پاک‌سازی خودکار کش WP Rocket (`rocket_clean_domain`)، LiteSpeed و Object Cache؛ تکمیل استایل چیدمان‌های `masonry` و `magazine` برای تمامی ۷ سبک کارت مقاله (`classic`، `card-1`، `card-2`، `card-3`، `card-6`، `card-9`، `card-10`) در حالت‌های ۲، ۳ و ۴ ستونه؛ اتصال `index.php` به `blog_archive_layout` و `blog_archive_columns`؛ و شفاف‌سازی اولویت `blog_archive_card_style` نسبت به `post_card_style`.
- **رفع خطای `&amp;` و ترنزینت در آپدیتر خودکار قالب (`inc/Core/ThemeUpdater.php`, `assets/js/admin-options.js`):** رمزگشایی موجودیت‌های HTML خروجی `wp_nonce_url()` در `upgrade_url` جهت جلوگیری از ارسال پارامترهای `&amp;theme=` و `&amp;_wpnonce=` به `wp-admin/update.php`، افزودن فیلتر خواندن `site_transient_update_themes` و همگام‌سازی مستقیم ترنزینت بدون مسدود شدن روی `api.wordpress.org`، به‌همراه پاک‌سازی خودکار PHP OPcache بلافاصله پس از اتمام به‌روزرسانی قالب.
- **منبع واحد نسخه پویا و کاور رسمی (`inc/Helpers.php`, `inc/Core/Theme.php`, `inc/Admin/ThemeOptions.php`, `screenshot.png`):** افزودن توابع `es_read_style_css_version()` و `es_theme_version()` برای خواندن مستقیم و بدون کش OPcache نسخه از `style.css` در تمامی بخش‌های هدر پنل مدیریت، کارت اطلاعات سیستم و دارایی‌ها، به‌همراه جایگزینی `screenshot.png` با تصویر واقعی و مدرن صفحه اصلی عرفان صنعت اصفهان.

## [2.7.7] - 2026-12-12 (ویجت شناور گزارش خطا/بهبود سایت و پست تایپ اختصاصی مدیریت گزارش‌ها در پنل ادمین)

- **دکمه شناور و مودال گزارش خطا/بهبود (`template-parts/global/site-report-widget.php`, `footer.php`, `custom-theme.css`, `main.js`):** افزودن آیکن شناور قرمز علامت خطر در پایین سمت چپ تمامی صفحات سایت با مودال ایزوله و ریسپانسیو (شیت پایین‌صفحه در موبایل بدون اسکرول افقی)، ارسال ایجکس بدون نیاز به رفرش و ثبت خودکار آدرس صفحه، عنوان صفحه، ابعاد نمایشگر و مشخصات مرورگر در پس‌زمینه.
- **پست تایپ اختصاصی گزارش‌های سایت (`inc/PostTypes/SiteReports.php`, `inc/Core/Theme.php`):** ثبت پست تایپ `es_site_report` («گزارش‌های سایت») در پیشخوان وردپرس با شمارنده گزارش‌های باز روی منو، تغییر لحظه‌ای وضعیت رسیدگی با AJAX (جدید، نیاز به بررسی، در حال رفع، حل شده، رد شده)، فیلتر وضعیت/نوع، عملیات دسته‌جمعی و متاباکس یادداشت داخلی مدیر و اطلاعات فنی گزارش.

## [2.7.6] - 2026-12-12 (باگ فیکسر هوشمند در تنظیمات بیشتر و اصلاح کامل لینک‌ها و دسته‌بندی‌های تکراری پروژه‌ها، شهرها و محصولات)

- **باگ فیکسر هوشمند (`inc/Admin/SiteBugFixer.php`, `ThemeOptions.php`, `OptionsSchema.php`, `admin-options.js`):** افزودن زیرپنل و دکمه «باگ فیکسر» در تب «تنظیمات بیشتر» برای اسکن و رفع یک‌کلیک دسته‌بندی‌های تکراری خالی در `project_type`، `city` و `product_cat`، اصلاح لینک‌های شکسته یا مسطح منوهای وردپرس، به‌روزرسانی قالب‌های قدیمی برگه‌ها، همگام‌سازی تنظیمات `page_url_*` و بازسازی کش و پیوندهای یکتا.
- **لینک‌های پویا و بدون ۴۰۴ (`Helpers.php`, `MenuSeeder.php`, `site-header.php`, `site-footer.php`, `section-projects-grid.php`, `OptionsSchema.php`):** افزودن تابع `es_get_term_url()` برای اتصال خودکار لینک‌های هدر، فوتر، منوساز و فیلتر پروژه‌ها به ترم‌های واقعی دارای محتوا به جای اسلاگ‌های انگلیسی تکراری خالی.

## [2.7.5] - 2026-12-12 (ایزوله‌سازی کامل استایل مودال ورود `#ese-auth-modal` در صفحات ووکامرس و محصول)

- **مودال ورود هدر (`assets/css/src/custom-theme.css`, `styles.css/.min.css`):** ایزوله‌سازی کامل استایل داخلی مودال ورود (ابعاد لوگو، فیلدهای ورودی، پوشش `.password-input` و دکمه نمایش رمز ووکامرس، دکمه ثبت ورود و دکمه بستن) با سلکتورهای اختصاصی `#ese-auth-modal` برای جلوگیری از تداخل CSS ووکامرس و المنتور در صفحات محصول و فروشگاه.

## [2.7.4] - 2026-12-12 (بازطراحی صفحه مجوزها و افتخارات با باکس گواهی شاخص، کارت‌های قاب‌دار و مودال جزئیات کامل)

- **برگه مجوزها و افتخارات (`template-parts/licenses/section-grid.php`, `OptionsSchema.php`, `main.js`):** پیاده‌سازی باکس ویژه «گواهی شاخص کارخانه» (قابل انتخاب از پنل ادمین) در بالای لیست همراه با گرید ۳ ستونه کارت‌های قاب‌دار تصویر مجوز، فیلدهای کامل ادمین (تصویر مجوز، توضیحات کوتاه و تکمیلی، وضعیت اعتبار و لینک دانلود PDF) و پنجره مودال بازطراحی‌شده برای بزرگ‌نمایی و مشاهده جزئیات.
- **پاکسازی چیدمان صفحه مجوزها (`SectionManager.php`, `OptionsSchema.php`, `section-tenders.php`):** حذف نوار فیلتر/عنوان اضافه بالای کارت‌ها و حذف سکشن CTA پایانی برای تمرکز صفحه بر مجوزها و باکس سامانه ستاد.

## [2.7.3] - 2026-12-12 (تکمیل صفحه شرایط گارانتی، اسکنر و سازنده خودکار برگه‌های قالب و همگام‌سازی لینک‌های برگه)

- **برگه شرایط گارانتی و خدمات پس از فروش (`page-templates/page-warranty.php`, `page-warranty.php`, `page-refund_returns.php`, `OptionsSchema.php`):** بازطراحی کامل صفحه گارانتی در ۷ سکشن قابل مدیریت و جابه‌جایی از پنل ادمین (هیرو و آمار، کارت‌های تعهدات، ضوابط و جدول پوشش محصولات، موارد مشمول/خارج از شمول، مراحل ۴گانه ثبت درخواست و مدارک، سوالات متداول و باکس تماس واحد گارانتی).
- **ابزار بررسی و ساخت خودکار برگه‌های قالب (`ThemeOptions.php`, `OptionsSchema.php`, `admin-options.js`, `admin-options.css`):** افزودن زیرپنل جدید در تب «تنظیمات بیشتر» برای اسکن خودکار تمام برگه‌های تعریف‌شده قالب، ساخت برگه‌های مفقود، بازیابی از سطل زباله، اتصال قالب اختصاصی و درون‌ریزی تنظیمات پیش‌فرض به‌صورت گروهی یا تکی.
- **پیشگیری از خطای ۴۰۴ در لینک برگه‌ها (`Helpers.php`, `OptionsSchema.php`, `MenuSeeder.php`, `MetaManager.php`, `dashboard.php`):** همگام‌سازی آدرس پیش‌فرض گارانتی به `/refund_returns/` و مجوزها به `/licenses-and-honors/` و بررسی خودکار وجود برگه منتشرشده در `es_get_page_url()`.

## [2.7.2] - 2026-12-12 (رفع باگ امنیتی نشت اسنپ‌شات حساب کاربری/تسویه‌حساب، سخت‌سازی برگه‌های تراکنشی و بهبود هدر موبایل)

- **امنیت برگه‌های تراکنشی ووکامرس (`TransactionalPageGuard.php`, `Theme.php`, `page.php`, `index.php`, `MetaManager.php`):** مسدودسازی کامل نشت خروجی HTML منجمدشده المنتور (شامل نام، مشخصات صورت‌حساب و nonceهای خروج) در `/my-account/`، `/checkout/` و `/cart/` در `the_content`، REST API (`wp/v2/pages` و `elementor_library`)، چکیده، oEmbed، نتایج جست‌وجو و `<meta name="description">`، همراه با اعمال هدرهای ضدکش `no-store` / `X-LiteSpeed-Cache-Control: no-cache` و پاک‌سازی ایدمپوتنت خودکار دیتابیس.
- **تمپلیت‌های حساب کاربری و اصلاحگر المنتور (`myaccount`, `Elementor.php`, `ElementorDiagnosticsFixer.php`):** افزودن گارد صریح `is_user_logged_in()` در `my-account.php`، `dashboard.php` و `navigation.php` و شناسایی/تعمیر خودکار برگه‌های فاسد ووکامرس در تشخیص‌گر المنتور بدون ذخیره اطلاعات حساس در بکاپ undo، به همراه تست رگرسیون `tests/TransactionalPageSecurityTest.php`.
- **رابط کاربری منوی موبایل و صفحه محصول (`site-header.php`, `custom-theme.css`, `woocommerce-custom.css`):** محدودسازی ابعاد لوگو در هدر کشوی موبایل و تنظیم فاصله استیکی ستون بنتوی صفحه محصول با هدر ثابت.

## [2.7.1] - 2026-12-09 (بازطراحی سکشن نقشه کارخانه با گوگل مپ زنده و تنظیم فاصله کارت‌های دسته‌بندی صفحه اصلی)

- **سکشن موقعیت کارخانه و شعب (`section-branches-info.php`):** پیاده‌سازی چیدمان دوپنجره‌ای بنتو همراه با خواندن خودکار آی‌فریم زنده Google Maps (`contact_map_iframe` یا مختصات `schema_factory_latitude`/`longitude`)، استخراج خودکار لینک مسیریابی گوگل مپ و نمایش یکپارچه نشانی کارخانه، تلفن، کدپستی، ساعات کاری و لیست شعب از تنظیمات پنل مدیریت.
- **کارت‌های دسته‌بندی صفحه اصلی (`section-hero.php`, `styles.css/.min.css`):** افزایش فاصله بالایی گرید دسته‌بندی‌های ویژه (`#home1-categories`) به `pt-7` برای تفکیک بصری بهتر از بخش بالایی.

## [2.7.0] - 2026-12-09 (مدیریت یکپارچه کارشناسان فروش، وابستگی سوییچرهای پنل ادمین و بهبودهای حساب کاربری و صفحه ۴۰۴)

- **پنل تنظیمات قالب (`FieldRenderer.php`, `ThemeOptions.php`, `OptionsSchema.php`, `admin-options.js`, `admin-options.css`):** افزودن سامانه وابستگی فیلدها (`depends_on`) در تمام بخش‌های تنظیمات قالب تا با خاموش شدن هر سوییچر، تنظیمات زیرمجموعه آن به‌صورت زنده و بدون پرش ظاهری مخفی شوند و هنگام ذخیره مقادیرشان حفظ بماند.
- **مدیریت کارشناسان فروش و تخصیص به مشتریان:** افزودن بخش یکپارچه مدیریت کارشناسان فروش در تنظیمات قالب با قابلیت انتخاب از کارشناسان تماس با ما، تعریف شماره تماس اختصاصی، تعیین کارشناس پیش‌فرض و تخصیص کارشناس اختصاصی به هر مشتری در پروفایل کاربر.
- **حساب کاربری (`myaccount`):** بازگرداندن استایل‌دهی کامل و ریسپانسیو بخش‌های حساب کاربری، سفارش‌ها و مشخصات، بازطراحی کارت‌های نشانی در جزئیات سفارش و کوتاه‌سازی عناوین منو و دکمه‌های دسترسی سریع.
- **صفحه ۴۰۴ و ترازبندی هدر ثابت:** محاسبه پویای ارتفاع هدر ثابت و نوار اعلان بالای سایت برای جلوگیری از هم‌پوشانی محتوای صفحات داخلی و ۴۰۴، بازطراحی قاب بیرونی بخش گرافیک ۴۰۴، دایره‌ای کردن آیکون مرکزی و محدود کردن انیمیشن به آیکون قطع وای‌فای.

## [2.6.10] - 2026-12-08 (بهبود UI جستجوی دسته‌بندی/شهر پروژه‌ها به حالت کارت درون‌ستونی و حذف Sticky سایدبار)

- **سایدبار آرشیو پروژه‌ها (`archive-projects.php`, `theme-components.css`, `woocommerce-custom.css`):** حذف کامل حالت `sticky` و اسکرول محدودشده از سایدبار دسکتاپ فیلتر پروژه‌ها (`<aside aria-label="فیلتر و دسته‌بندی پروژه‌ها">`)؛ بازطراحی بخش‌های «دسته‌بندی موضوعی» و «شهر و استان اجرا» در دسکتاپ و کشوی موبایل به قالب **کارت درون‌ستونی جستجوپذیر (حالت B)** با فیلد جستجوی استاندارد RTL، دکمه پاک‌کردن سریع، پیام عدم وجود نتیجه و اسکرولبار نرم.
- **انتقال استایل مشترک و جاوااسکریپت (`theme-components.css`, `archive-ui.js`, `.min.*`):** انتقال و بازطراحی قوانین CSS فیلتر پروژه‌ها به `theme-components.css` (در دسترس روی تمام آرشیوهای پروژه)، پشتیبانی از نرمال‌سازی حروف عربی/فارسی (`ي/ك`) و دکمه پاک‌کردن در `archive-ui.js` همراه با افزودن تست `tests/ProjectsFilterUiTest.php` و همگام‌سازی `StorefrontCssSplitTest.php`.

## [2.6.9] - 2026-12-08 (تکمیل صددرصدی ممیزی ۹۰ باگ و رفع نهایی موارد باقی‌مانده ووکامرس)

### ۱. تکمیل باگ‌های ووکامرس (`WOO-03`, `WOO-10`, `WOO-13`, `WOO-16`, `WOO-18`)
- **سبد خرید (`cart.php`, `cart-totals.php`, `proceed-to-checkout-button.php`):** انتقال بلوک استاندارد `.cart_totals` به ستون کناری `.es-cart-sidebar` خارج از `<form>` و حذف رندر تکراری `woocommerce_cart_totals` در بخش پایانی `woocommerce_cart_collaterals` (`WOO-03`).
- **دیدگاه‌های محصول (`reviews.php`, `single-product.js`):** هم‌راستاسازی برچسب و اعتبارسنجی امتیاز ستاره‌ای با `wc_review_ratings_enabled()` و `wc_review_ratings_required()` و اعمال شروط `comment_registration` و `woocommerce_review_rating_verification_required` (`WOO-10`).
- **دانلودهای حساب کاربری (`downloads.php`):** حذف موقت `woocommerce_order_downloads_table` برای نمایش انحصاری کارت‌های اختصاصی قالب و متقارن‌سازی هوک `woocommerce_after_available_downloads` درون شرط وجود دانلود (`WOO-13`).
- **خلاصه محصول و موجودی (`summary.php`, `woocommerce-custom.css`):** افزودن حالت صریح ناموجود (`.ese-pdp-status-pill--oos`)، دکمه استعلام موجودی `#ese-prod-inquiry-btn`، اتصال `for` لیبل به `input_id` اختصاصی و مخفی‌سازی ردیف تعداد در `sold_individually` (`WOO-16`).
- **کارت‌های محصول و حافظه طراحی (`card-product.php`, `docs/DESIGN_PATTERNS.md`, `agent.md`):** رفع نشت متن پنهان `.screen-reader-text` قیمت در `$prodPriceText` از طریق `ShopManager::formatCompactProductPrice()` همراه با پاک‌سازی صریح تگ‌های اسکرین‌ریدر، و مستندسازی رسمی طراحی عمداً مینیمال `style-1` و `style-2` (`WOO-18`).

### ۲. مستندسازی ممیزی، سازگاری CI و پوشش تست رگرسیون (`secondbugs.md`, `SecondBugsWooTest.php`, `bootstrap.php`)
- به‌روزرسانی جدول و وضعیت تمام **۹۰ مورد** در `secondbugs.md` به **۹۰/۹۰ رفع‌شده (`0 ⏳`, `0 ❓`)** و پاک‌سازی خطوط وضعیت تکراری قدیمی؛ تکمیل تست‌های رگرسیون `WOO-03`، `WOO-10`، `WOO-13`، `WOO-16` و `WOO-18` در `tests/SecondBugsWooTest.php` و همگام‌سازی استایل‌های `styles.css/.min.css` و `woocommerce-custom.css/.min.css`.
- پشتیبانی از ورودی `array|object` در سازنده stubهای `WP_Post` و `WP_Term` درون `tests/bootstrap.php` برای هم‌ترازی کامل با هسته وردپرس در تست‌های آفلاین GitHub CI.

## [2.6.8] - 2026-12-08 (رفع ۸۵ باگ ممیزی ویرایش دوم در بخش‌های هسته، ادمین، ووکامرس، سئو، قالب‌ها و فرانت‌اند)

### ۱. امنیت هسته، آپدیتر، فونت‌ها و AJAX (`CORE-01` تا `CORE-22`)
- **امنیت فرم‌ها و شبکه (`FormHandler`, `Helpers`, `SearchHandler`, `FilterHandler`, `CartHandler`):** الزامی‌شدن ورود و شهر در استعلام محصول مستقل از `inquiry_source` (`CORE-01`)، fail-closed در نبود `REMOTE_ADDR` معتبر + خواندن راست‌به‌چپ `X-Forwarded-For` + opt-in صریح `es_trust_cloudflare_header` (`CORE-02`)، گارد `is_string()` برای جلوگیری از `TypeError` در PHP 8.2+ (`CORE-07`)، حذف `$_GET['nonce']` از جستجوی زنده (`CORE-16`)، رفع افشای قیمت مخفی محصولات استعلامی در مرتب‌سازی قیمت (`CORE-14`)، ابطال کامل کش فیلتر و اصلاح `paginate_links` و دسته‌بندی variation (`CORE-15`, `CORE-20`..`22`).
- **آپدیتر، DeBloat و مدیریت فونت (`ThemeUpdater`, `DeBloat`, `FontManager`):** اعتبارسنجی Fail-Closed چک‌سام SHA-256، پشتیبانی Multisite، رفع خطای HTTP 415 `zipball_url`، گارد `null`/`WP_Error` و اولویت درست نسخه در آپدیتر (`CORE-03`, `04`, `06`, `08`, `17`)؛ اصلاح `hasElementorThemeBuilderParts()`، پیمایش صف واقعی Dashicons و `disableEmojisDnsPrefetch()` در DeBloat (`CORE-05`, `09`, `19`)؛ نگه‌داری `unicode_range`، شامل‌کردن کلید `font_family` هنگام حذف و مرحله‌بندی `.tmp` برای محافظت فایل‌های فونت زنده (`CORE-10`, `11`, `12`, `18`)؛ رفع اختلاف زمانی +۳:۳۰ `es_persian_date('now')` (`CORE-13`).

### ۲. پنل مدیریت، متاباکس‌ها، ناوبری و المنتور (`ADM-01` تا `ADM-18`)
- **منوها و متاباکس‌ها (`NavMenuMetaBox`, `MegaMenuWalker`, `MobileMenuWalker`, `ProductMetaboxes`, `ProjectMetaboxes`, `TaxonomyMetaboxes`):** جلوگیری از پاک‌شدن آیکون و بج منو هنگام ذخیره (`ADM-01`)، جلوگیری از حذف پروژه‌های مرتبط خارج از فیلتر (`ADM-02`)، fallback لینک در پنل خالی مگامنو و موبایل (`ADM-12`, `17`)، پاک‌کردن متاهای قدیمی پروژه، همگام‌سازی حذف تصویر دسته‌بندی محصول و رفع باگ‌های دسترس‌پذیری/UI ردیف‌های ریپیتر و پیکرها (`ADM-08`, `09`, `13`, `14`, `16`, `18`).
- **تنظیمات قالب و المنتور (`ThemeOptions`, `OptionsSchema`, `Elementor`, `ElementorDiagnosticsFixer`):** حفظ تگ‌های مجاز در ۹ فیلد `(HTML مجاز)` (`ADM-03`)، نگه‌داشتن کلاس‌های محافظتی هدر ثابت و استایل روی برگه‌های مدیریت‌شده (`ADM-04`)، مسیردهی `media` به `sanitizeMediaValue()` (`ADM-05`)، `wp_slash()` و چک خطا در اصلاحگر المنتور (`ADM-06`)، منطقه زمانی `_es_responded_at` در پیام‌ها (`ADM-07`)، بررسی کش CSS پیش از محاسبه و تفکیک از وضعیت المنتور (`ADM-10`)، یکتاسازی شناسه‌های پنل و رفع پیش‌نمایش نسبی (`ADM-11`, `15`).

### ۳. ووکامرس، سئو، قالب‌ها، فرانت‌اند و پایپ‌لاین ساخت (`WOO`, `SEO`, `TPL`, `FE`)
- **سبد خرید، فروشگاه و حساب کاربری (`cart.php`, `orders.php`, `view-order.php`, `dashboard.php`, `ShopManager`, `archive-product.php`, `woocommerce-custom.css`, `account-auth.js`, `single-product.js`):** بازگرداندن کلاس‌های استاندارد آپدیت و حذف سبد خرید و گارد `get_item_product_name()` (`WOO-01`, `02`)، اصلاح یادداشت‌های سفارش (`WP_Comment`)، محدودسازی `@media print` به `.es-view-order`، مسدودسازی خرید آنلاین محصولات استعلامی با `?add-to-cart`، اصلاح لینک‌های `tel:` فارسی، فعال‌سازی تاگل رمز بازنشانی، تفکیک `product_cat` از تکسونومی‌ها، گارد تاریخ `null` و اکشن‌های موبایل سفارش، اصلاح ناوبری Flex حساب کاربری و رفع خطاهای قالب دانلود/نشانی/گالری/مودال‌ها/استپر استعلام (`WOO-04`..`09`, `11`, `12`, `14`, `15`, `17`, `19`..`25`).
- **سئو، قالب‌ها و جاوااسکریپت/CSS (`MetaManager`, `SchemaManager`, `home.php`, `archive-projects.php`, `site-header.php`, `site-footer.php`, `main.js`, `archive-ui.js`, `live-filters.js`, `release-ci.yml`):** نرمال‌سازی ارز `IRHT`/`IRHR` در اسکیما، جلوگیری از آلودگی canonical با `?lang=`، محدودسازی `FAQPage` به صفحات `page`، هماهنگی `noindex` و آمار دیدگاه/لوگو (`SEO-01`..`07`)، مقداردهی `$isLoggedIn` و رفع لینک‌های `tel:` فوتر و آرشیو پروژه و تاریخ کارت‌ها (`TPL-01`..`11`)، یکپارچه‌سازی کشوی موبایل و `closeMobileDrawer`، اصلاح تله فوکوس جستجو، هندل خطاهای `fetch`، رعایت `prefers-reduced-motion` و سخت‌سازی اسکریپت‌های بیلد/CI (`FE-01`..`07`).

## [2.6.7] - 2026-12-08 (سیستم به‌روزرسانی خودکار قالب از GitHub Releases با پشتیبانی مخزن خصوصی و اعتبارسنجی SHA-256)

### ۱. موتور به‌روزرسانی خودکار قالب (`ThemeUpdater`)
- افزودن کلاس `ErfanSanat\Theme\Core\ThemeUpdater` (`inc/Core/ThemeUpdater.php`) و اتصال بومی به سیستم به‌روزرسانی وردپرس (`pre_set_site_transient_update_themes`، `upgrader_pre_download`، `upgrader_source_selection` و `upgrader_process_complete`) بدون هیچ سربار در فرانت‌اند.
- پشتیبانی کامل از دانلود بسته‌های ZIP مخزن خصوصی گیت‌هاب از طریق API Asset و دریافت لینک امضاشده (جلوگیری از خطای احراز هویت AWS S3) همراه با **تأیید خودکار یکپارچگی SHA-256** از فایل `.sha256` هر Release پیش از نصب.
- مدیریت امن GitHub Personal Access Token با اولویت ثابت `ES_GITHUB_UPDATE_TOKEN` در `wp-config.php` یا ذخیره ایزوله در گزینه غیربارگذاری‌شونده `es_github_update_token` (جدا از `ese_theme_options` برای جلوگیری از افشا در Export).

### ۲. پنل مدیریت به‌روزرسانی داخل پیشخوان قالب و تست‌ها
- افزودن کارت `#es-theme-updater` در تب **تنظیمات بیشتر ← بازنشانی و نگهداری سیستم** (`ThemeOptions.php`) با نمایش تاریخچه تغییرات، دکمه «بررسی هم‌اکنون»، دکمه «به‌روزرسانی خودکار» متصل به `Theme_Upgrader` رسمی وردپرس، نشانگر نسخه جدید در هدر پیشخوان و بخش مدیریت امن توکن (`admin-options.js` و `admin-options.css/.min.css`).
- افزودن سوئیت تست `tests/ThemeUpdaterTest.php` (`32 assertions`) و پاس کامل **۱۰۱ از ۱۰۱ سوئیت تست PHP** (`0 skipped, 0 failed`) همراه با **۰ خطای PHPStan**.

## [2.6.6] - 2026-12-08 (اصلاح خودکار تک‌به‌تک تداخل‌های المنتور با قابلیت بازگردانی و زیرتب اختصاصی)

### ۱. موتور اصلاح خودکار تک‌به‌تک و بازگردانی (`ElementorDiagnosticsFixer`)
- افزودن کلاس `ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer` (`inc/Admin/ElementorDiagnosticsFixer.php`) برای اصلاح ایمن و غیرتخریبی آیتم‌های تشخیصی المنتور به‌صورت تکی با ثبت نسخه پشتیبان در `es_elementor_diag_backups` و حفظ `_elementor_data`.
- پشتیبانی از انتقال قالب‌های `elementor_library`، `elementor-hf` و `jet-theme-core` از Theme Builder به پیش‌نویس، اصلاح برگه‌های اختصاصی قالب (`managed_page`)، استخراج توضیحات محصول (`product`) و تبدیل محتوای JSON برگه‌ها/نوشته‌ها/پروژه‌ها به HTML تمیز وردپرس (`content_post`).

### ۲. ارتقای اسکنر تشخیصی، زیرتب ادمین و رابط ایجکس
- گسترش `Elementor::getLegacyDbDiagnostics()` برای تشخیص برگه‌ها، نوشته‌ها و پروژه‌های المنتوری (`stale_content_posts`)، صفحات ماژولار روی `elementor_canvas`/`elementor_header_footer` و قالب‌های `elementor-hf`/`jet-theme-core`.
- افزودن زیرتب اختصاصی `panel-elementor-compat` در تب «تنظیمات بیشتر» (`OptionsSchema`) و اکشن‌های ایجکس `es_fix_elementor_diag_item` و `es_undo_elementor_diag_item` همراه با دکمه‌های «اصلاح خودکار» و «بازگردانی» و به‌روزرسانی زنده شمارنده‌ها در `ThemeOptions.php`، `admin-options.js` و `admin-options.css`.
- افزودن سوئیت‌های تست `ElementorDiagnosticsFixerTest.php` و `MoreSettingsElementorSubpanelTest.php` و پاس کامل **۱۰۰ از ۱۰۰ سوئیت تست PHP** (`0 skipped, 0 failed`) و **۰ خطای PHPStan**.

## [2.6.5] - 2026-12-07 (حذف کامل ویرایشگر بصری آزمایشی و رفع ۱۹ باگ ووکامرس، سئو، فرم‌ها و جاوااسکریپت)

### ۱. حذف کامل بخش آزمایشی ویرایشگر بصری (Visual Site Studio)
- حذف فایل‌ها و کلاس‌های `VisualSiteStudio`، `VisualCanvasMap`، `admin-visual-studio.js/.css` (و `.min`)، تست `VisualSiteStudioTest` و پاک‌سازی کامل منوها و وایرینگ‌های مرتبط در `ThemeOptions` و `styles.css`.

### ۲. رفع باگ‌های ووکامرس، فرم‌ها، جاوااسکریپت و قالب برگه‌ها
- **سبد خرید و محصول (`cart.php`, `quantity-input.php`, `single-product.js`, `CartHandler`):** فعال‌سازی استپر `+`/`-` در صفحه سبد خرید، پنهان‌سازی دکمه‌ها در ورودی `hidden` (`sold_individually`)، بررسی خطای موجودی در `CartHandler::handleUpdateCartQuantity()` و انتخاب خودکار اولین تب فعال در `single-product.php`.
- **حساب کاربری و پنل پیام‌ها (`dashboard.php`, `SubmissionsManager`):** حذف فرم نمایشی ثبت سریال گارانتی، اصلاح لینک‌های `tel:` با ارقام فارسی/خالی و حفظ فیلتر `inq_status` در اکشن‌ها و خروجی CSV.
- **قالب‌ها و جاوااسکریپت (`page-landing-arya.php`, `page-recruitment.php`, `page-services.php`, `page-warranty.php`, `main.js`, `live-filters.js`):** پشتیبانی از ترتیب سکشن‌ها (`*_sections_order`)، پشتیبانی ID رسانه در `arya_image` و `section-hero.php`، اصلاح شرط نمایش ویدیو در سوییچر صحنه‌های هیرو، بستن تمیز منوی موبایل هنگام باز کردن جستجو/ورود و همگام‌سازی دکمه پاکسازی با مرتب‌سازی.

### ۳. سئو، فیلترهای جستجو، ابعاد تصاویر و تست‌ها
- **جستجوی زنده و قیمت‌ها (`SearchHandler`, `FilterHandler`, `ShopManager`, `archive-product.php`):** رعایت `shop_hide_prices`، `shop_catalog_mode`، `true_sale` و `shop_hide_out_of_stock`؛ ابطال کش امتیاز با تغییرات دیدگاه؛ گارد پارامترهای خالی GET در `ShopManager`.
- **متا، اسکیما و ابعاد تصاویر (`MetaManager`, `SchemaManager`, `Helpers`, `Theme`, `AssetManager`, `FontManager`):** جلوگیری از حذف `<h1>` در `/my-account/` و صفحات المنتور، اصلاح `robots.txt` و `noindex` + `rel=prev/next`، اعتبارسنجی GTIN، همگامی اسکیما/بردکرامب، اصلاح Preload کلید `section_hero_enabled` و ابعاد تصاویر `es-square-cache`.
- **تضمین کیفیت:** پاس کامل **۹۸ از ۹۸ سوئیت تست PHP** (`0 skipped, 0 failed`) و **۰ خطای PHPStan و PHPCS**.

## [2.6.4] - 2026-12-06 (تکمیل ممیزی ۱۳۶ موردی UI/ادمین/سئو، رفع کامل خطاهای PHPStan و ۸۸ سوئیت تست زنده)

### ۱. سئو، عملکرد، تصاویر چندسایزه و فیلترهای قابل‌خزش
- **تصاویر هیرو و Preload هماهنگ (`AssetManager`, `section-hero.php`, `contact.php`, `about/section-hero.php`):** تولید نسخه‌های WebP چندسایزه (`hero-640w.webp`، `hero.webp`، `hero-1280w.webp`) و هم‌ترازی کامل `srcset`/`sizes` با `imagesrcset`/`imagesizes` پیش‌بارگذاری؛ اتصال تصاویر هیروی برگه تماس و درباره ما به `es_render_image()` با `fetchpriority="high"` و ابعاد ذاتی.
- **تفکیک CSS و بهینه‌سازی بارگذاری (`theme-components.min.css`, `DeBloat`):** جداسازی اجزای مشترک از `woocommerce-custom.css`، افزودن فیلتر GET قابل‌خزش برای فروشگاه و دسته محصولات (`ShopCrawlableFiltersTest`)، افزودن فرم جستجوی GET به صفحه ۴۰۴ و تعویق ایمن `jquery-core`/`jquery-migrate` در صفحات فروشگاه بدون تداخل با سبد و تسویه.
- **اسکیما و سیاست ایندکس (`MetaManager`, `SchemaManager`):** اعتبارسنجی دقیق `hreflang`، نرمال‌سازی ارقام کد پستی و GTIN به ASCII، افزودن مختصات و ساعت کاری در اسکیمای سازمان، محدودسازی مسیر REST کاربران برای مهمانان و هم‌راستایی کامل وضعیت محصولات استعلامی.

### ۲. پنل ادمین، ویژوال استودیو، متاباکس‌ها و همسان‌سازی وایرینگ
- **دسترس‌پذیری و UX پنل و استودیو (`FieldRenderer`, `admin-visual-studio.js`, `ThemeOptions`):** افزودن `aria-labelledby` به تمام کنترل‌های گروهی (سوییچ، رنگ، اسلایدر، تصویر و ویدیو)، پیاده‌سازی چرخه کامل فوکوس (Focus Trap) و همگامی `aria-hidden` در شیت‌ها و مودال‌های استودیو، اسکوپ دقیق CSS پنل تنظیمات و تکمیل i18n پنل مدیریت (`AdminI18nTest`).
- **متاباکس پروژه‌ها و محصولات (`ProjectMetaboxes`, `ProductMetaboxes`):** انتقال کامل استایل‌های inline متاباکس پروژه به فایل اسکوپ‌شده `assets/css/admin-project-metabox.css` (و `.min.css`)، نرمال‌سازی ارقام کدهای صنعتی و همسان‌سازی کامل fallbackهای `phone_sales` و `phone_support` با `OptionsSchema` در تمامی قالب‌ها.

### ۳. تحلیل استاتیک، تست‌های زنده و بسته‌بندی انتشار
- **رفع ۱۳ خطای `PHPStan`:** پاک‌سازی مقایسه‌های زائد و کد غیرقابل‌دسترس در `inc/Ajax/FilterHandler.php` و تکمیل استاب‌های `WP_Term` و `is_product_taxonomy()` در `tests/bootstrap.php` (نتیجه: `30/30 [OK] No errors`).
- **سخت‌سازی انتشار و پوشش تست (`build-release-zip.py`, `88` سوئیت):** افزودن گزینه `--clean-old` برای پاک‌سازی امن ZIPهای قدیمی در `dist/`، افزودن `.zcode/` به `.distignore` و گیت بسته‌بندی، و پاس کامل **۸۸ از ۸۸ سوئیت تست PHP** روی دیتابیس زنده (`0 skipped, 0 failed`).

## [2.6.3] - 2026-12-05 (ممیزی جامع سئو و Core Web Vitals، پایپ‌لاین مینیفای دارایی‌ها، ارتقای UI/ادمین و اصلاح CI انتشار)

### ۱. ممیزی ۵ موجی سئو، داده‌های ساختاریافته و Core Web Vitals (`MetaManager`, `SchemaManager`, تمپلیت‌ها)
- **اسکیمای استاندارد JSON-LD (`SchemaManager`):** تبدیل خودکار واحد پول تومان (`IRT`) به ریال استاندارد ISO-4217 (`IRR` با ضریب `×10`) در `Offer` و `AggregateOffer`، پیاده‌سازی `@id` پایدار مبتنی بر مبدا سایت، تکمیل زنجیره `BreadcrumbList` برای سلسله‌مراتب دسته‌بندی‌ها و شهرها، اصلاح اسکیمای نظرات/امتیاز محصولات و همگام‌سازی کامل با برگه‌های اختصاصی.
- **مدیریت متا، کنونیکال، ایندکسینگ و سایت‌مپ (`MetaManager`):** مدیریت دقیق `canonical` و `robots` (`noindex, follow` برای صفحات جستجو، فیلترهای پارامتریک، حساب کاربری، سبد خرید و ۴۰۴)، پشتیبانی از فیلترهای سایت‌مپ هسته وردپرس (`wp-sitemap.xml`)، حذف متاتگ‌های تکراری در حضور افزونه‌های سئو (`SEOPress` / `Rank Math` / `Yoast`) و افزودن پیوندهای صفحه‌بندی `rel="prev"` / `rel="next"`.
- **ساختار معنایی HTML و لینک‌های قابل‌خزش:** تبدیل سلسله‌مراتب هدینگ کارت‌ها به تگ قابل‌تنظیم (`h3` پیش‌فرض)، اصلاح هدینگ‌های هیرو/مشتریان/سوالات متداول، جایگزینی جداول مشخصات با `<table>`/`<th scope="row">` استاندارد، تبدیل دکمه‌های جابه‌جایی صحنه هیرو به لینک‌های واقعی `<a>` قابل‌خزش، حذف متن‌های فال‌بک ساختگی از تمپلیت‌های محصول/پروژه و حذف تکرار پست‌ها در صفحه‌بندی وبلاگ (`home.php`).
- **خارج‌سازی کامل کدهای درون‌خطی و بهینه‌سازی دارایی‌های تصویری:** حذف ۱۰۰٪ تگ‌های `<style>` و `<script>` درون‌خطی از تمام تمپلیت‌های فرانت‌اند، استخراج نقشه ۳۲ کیلوبایتی ایران به `assets/images/iran-map-ese.svg` با بارگذاری تنبل (`loading="lazy"`)، تبدیل و فشرده‌سازی تصاویر سنگین به فرمت `WebP` زیر ۹۰ کیلوبایت و اتصال کامل به `es_render_image()`.

### ۲. پایپ‌لاین مینیفای دارایی‌ها و نسخه‌گذاری هش محتوا (`AssetManager`, `Helpers`, `build-assets.mjs`)
- افزودن اسکریپت `scripts/build-assets.mjs` (`npm run build:assets`) برای کامپایل Tailwind CSS v4 و تولید نسخه‌های فشرده `*.min.css` (با `lightningcss`) و `*.min.js` برای تمام فایل‌های استایل و جاوااسکریپت فرانت‌اند و ادمین، همراه با پاکسازی کدهای مرده از `assets/js/main.js` و `assets/js/live-filters.js` و حذف سلکتورهای تکراری از `woocommerce-custom.css`.
- جداسازی استایل‌های اختصاصی صفحه ۴۰۴ (`assets/css/page-404.min.css`) و کارت‌ها/وبلاگ (`assets/css/cards-blog.min.css`)، یکپارچه‌سازی اسکریپت‌های آرشیو و تک‌پروژه (`archive-ui.min.js`, `single-project.min.js`) و محدودسازی بارگذاری `woocommerce-custom.min.css` صرفاً به صفحات مرتبط فروشگاهی.
- پیاده‌سازی تابع `es_asset_version()` در `inc/Helpers.php` بر پایه هش محتوا (`md5_file` ده کاراکتری با کش در حافظه) و اتصال آن به `es_asset()`، `AssetManager`، `FontManager` و `Elementor` برای کشینگ قطعی مرورگر و CDN.

### ۳. بهبودهای رابط کاربری موبایل، هیروی فروشگاه و پنل تنظیمات ادمین
- **هیرو و تولبار موبایل آرشیو محصولات (`woocommerce/archive-product.php`):** افزودن سوییچر مدیریتی نمایش وضعیت موجودی هیرو (`shop_hero_show_status`، به‌صورت پیش‌فرض خاموش)، چیدمان تک‌خطی دکمه‌های CTA هیرو در موبایل و قرارگیری کنترل «مرتب‌سازی» و دکمه «فیلترها» در یک ردیف افقی فشرده موبایل.
- **پنل تنظیمات و متاباکس‌ها (`OptionsSchema`, `ProductMetaboxes`, `site-footer.php`):** افزودن کنترل کامل تمام بخش‌های فوتر از پنل ادمین (برندینگ، نشان‌های استاندارد، ستون‌های لینک، اطلاعات تماس و دکمه بازگشت به بالا) و بازطراحی رابط کاربری متاباکس محصولات (`admin-product-metabox.css/.js`) با حفظ ۱۰۰٪ کلیدهای متای تاریخی دیتابیس.

### ۴. اصلاح گردش‌کار GitHub Actions CI/CD و گسترش پوشش تست‌ها (`82` سوئیت)
- بازمهندسی `.github/workflows/release-ci.yml` برای اجرای تضمین‌شده گیت‌های کیفیت (`npm run check:css`، بررسی همگام‌سازی نسخه، `php -l`، `node --check` و اجرای تمام سوئیت‌های تست روی PHP 8.4 و Node 22) در هر Push/PR و تولید و انتشار خودکار بسته قابل نصب `erfansanat-theme-2.6.3.zip` + فایل `SHA256` در GitHub Releases.
- ارتقای پرتابل بودن `tests/bootstrap.php` در محیط لینوکس CI و گسترش مجموعه تست‌های خودکار از ۶۹ به **۸۲ سوئیت تست PHP** (شامل ۵ سوئیت جامع ممیزی سئو و تست‌های رگرسیون UI/ادمین).

## [2.6.2] - 2026-12-01 (تثبیت خط تولید Tailwind v4، هم‌ترازی تمپلیت‌های ووکامرس، سخت‌سازی امنیتی و بهینه‌سازی فیلتر)

### خط تولید CSS (Tailwind v4) و بهینه‌سازی تصاویر
- بازیابی سورس قابل بازتولید Tailwind CSS v4 در `assets/css/src/input.css` و `assets/css/src/custom-theme.css` به همراه `package.json`، `scripts/build-css.mjs` و گیت CI (`npm run check:css`) برای تضمین کامپایل شدن تمامی کلاس‌های ابزاری (`max-h-[85vh]`، `max-h-[72vh]`، `aspect-[16/11]` و `xs:text-[84px]`).
- پیاده‌سازی تابع `es_render_image()` در `inc/Helpers.php` و اتصال آن به کارت‌های محصول/پروژه/بلاگ، گالری تک‌محصول، بخش معرفی درباره ما، گرید مجوزها و پوستر/صحنه‌های هیرو با `wp_get_attachment_image()` (`srcset`/`sizes` و کنترل `loading`/`fetchpriority`).

### هم‌ترازی تمپلیت‌های WooCommerce و بهینه‌سازی `FilterHandler`
- هم‌ترازی تمپلیت‌های `woocommerce/cart/cart.php` (`@version 11.3.0`) و `woocommerce/myaccount/form-edit-account.php` (`@version 11.0.0`) با هسته WooCommerce 11.3 و افزودن تست خودکار `tests/WooCommerceTemplateDriftTest.php`.
- افزودن مسیر سریع SQL-paginated در `inc/Ajax/FilterHandler.php` برای فیلترهای بدون ویژگی/مرتب‌سازی ویژه و افزودن هوک‌های ابطال کش موجودی ووکامرس (`woocommerce_product_set_stock`، `woocommerce_variation_set_stock`، `woocommerce_product_set_stock_status`، `woocommerce_variation_set_stock_status`).

### سخت‌سازی امنیتی، دسترس‌پذیری و ابزار QA
- افزودن `es_get_client_ip()` در `inc/Helpers.php` برای مقاومت نرخ‌محدودیت در برابر جعل هدر `X-Forwarded-For` در اتصالات مستقیم و پشتیبانی ایمن از پروکسی‌ها/Cloudflare با `ES_TRUST_PROXY_HEADERS` و فیلتر `es_trust_proxy_headers`.
- حذف `extract($args)` در `inc/Admin/SectionManager.php` و جایگزینی با کلوژر ایزوله.
- افزودن لینک پرش `.es-skip-link` در `header.php` و لندمارک `<main id="main-content">` در `front-page.php` و `page-templates/contact.php` همراه با ارتقای `tests/AuditHardeningTest.php` به تست‌های رفتاری رندر واقعی.
- افزودن پکیج `dealerdirect/phpcodesniffer-composer-installer` به `composer.json`، تنظیم `phpstan-bootstrap.php` / `phpstan-baseline.neon` و `phpcs.xml.dist` و پاس کامل `composer run analyse` و `composer run lint:php`.

### بازطراحی کامل سکشن خدمات صفحه اصلی به اسلایدر تعاملی «لایت پریمیوم» با کنترل کامل از پنل ادمین (`section-services`)
- بازنویسی `template-parts/home/section-services.php` از ساختار آکاردئونی قبلی به اسلایدر تعاملی تم روشن (طرح برگزیده از مکاگ ۳گانه): لیست تب‌های خدمات با نشانگر لبه، توضیح بسط‌شونده، نوار پیشرفت اسلاید خودکار، پیش‌نمایش تصویری با کراس‌فید و زوم نرم، کپشن شیشه‌ای، شمارنده فارسی، نقطه‌های همگام و توقف اسلاید خودکار با هاور؛ سازگار با `prefers-reduced-motion` (اسلاید خودکار غیرفعال می‌شود).
- افزودن فایل اختصاصی `assets/css/home-services.css` (اسکوپ‌شده زیر `.es-svc`) با enqueue شرطی در `inc/Core/AssetManager.php` فقط برای صفحه اصلی و جایگزینی منطق آکاردئون با کنترلر اسلایدر (`initHomeServices`) در `assets/js/main.js`؛ سکشن بدون قاب کارت و با پس‌زمینه شفاف روی پس‌زمینه اصلی صفحه نشسته است.
- افزودن کنترل‌های پنل ادمین در `inc/Admin/OptionsSchema.php` (پنل «۹. محتوای خدمات»): فیلد تکرارشونده `services_items` (عنوان، آیکون از ۷ آیکون SVG، توضیحات، تصویر اسلاید) با مقادیر پیش‌فرض ۵ خدمت فعلی، به‌همراه کلید `services_autoplay` و اسلایدر `services_autoplay_speed` (۳۰۰۰ تا ۱۲۰۰۰ میلی‌ثانیه)؛ سرتیترها همان کلیدهای قبلی `services_kicker/services_title/services_desc` باقی مانده‌اند تا نگاشت Visual Site Studio دست‌نخورده بماند.
- سوئیت تست کامل (۶۶/۶۶) و `node --check` پاس؛ مکاگ موقت انتخاب طرح حذف شد.

### ارتقای ماژولار برگه سوالات متداول (`/faq/`) و افزودن تب اختصاصی در تنظیمات قالب (`faq_page`)
- ایجاد تمپلیت خودکار `page-faq.php` در ریشه قالب و بازنویسی `page-templates/page-faq.php` به ساختار ماژولار ۴ سکشنه در `SectionManager::getDefaultSections('faq')` (`hero`, `highlights`, `accordions`, `cta`) به همراه ۴ قطعه ماژولار در `template-parts/faq/section-*.php`.
- افزودن تب اختصاصی `faq_page` («برگه سوالات متداول») در `inc/Admin/OptionsSchema.php` با ۵ زیرپنل، همگام‌سازی خودکار نمایش پنل‌ها در `bindSectionPanelDependencies()` و مقداردهی پیش‌فرض با ۲۰ پرسش و پاسخ واقعی در ۴ دسته‌بندی (`OptionsSchema::getDefaultFaqItems()`, `es_get_faq_page_data()`).
- افزودن فایل‌های شرطی `assets/css/faq-page.css` و `assets/js/faq-page.js` در `inc/Core/AssetManager.php` (جستجوی زنده با نرمال‌سازی حروف فارسی/عربی، فیلتر دسته‌بندی سایدبار چسبان/تب، کارت‌های پرش موضوعی، باز/بستن همه، کپی لینک مستقیم و اسکرول با هش `#faq-q-*`).
- افزودن محافظت غیرتخریبی برای اسلاگ `faq` در `inc/Integrations/Elementor.php` و همگام‌سازی اسکیمای `FAQPage` JSON-LD در `inc/SEO/SchemaManager.php` با تنظیمات قالب و افزودن تست `tests/FaqPageUpgradeTest.php`.

### بازطراحی کارت CTA «طراحی و ساخت المان اختصاصی» صفحه اصلی (`section-products-featured`)
- پیاده‌سازی طرح «ادیتوریال روشن» برای کارت CTA سفارشی‌سازی (`.ese-custom-cta` در `assets/css/woocommerce-custom.css`) بر اساس مکاگ UI انتخابی از سه طرح ارائه‌شده: بنتوی نامتقارن (کاشی شاخص بلند + سه کاشی پشته‌ای)، هایلایت ماژیکی سبز زیر خط دوم عنوان، دکمهٔ مشکی کپسولی با چیپ آیکون دایره‌ای سبز و لینک متنی زیرخط‌دار مشاوره. هماهنگ با اسکیل فونت و بریک‌پوینت‌های قالب (640/1200)، بدون تغییر ساختار HTML و با حفظ پاس کامل تست رگرسیون `HomepageUiPolishRegressionTest`.

## [2.6.1] - 2026-11-29 (تثبیت پایپلاین انتشار خودکار CI و بسته‌بندی cPanel)

- افزودن پایپلاین خودکار GitHub Actions (`.github/workflows/release-ci.yml`) برای اجرای کامل تست‌ها و تولید خودکار بسته نصبی `erfansanat-theme-<VERSION>.zip` هنگام ارتقای نسخه.
- افزودن اسکریپت بسته‌بندی و راستی‌آزمایی `scripts/build-release-zip.py` همراه با چک همگام‌سازی نسخه، تعادل CSS و ساخت فایل SHA-256.

## [2.6.0] - 2026-11-28 (تطبیق کامل با المنتور، اتصال ۱۰۰٪ تنظیمات ادمین و ارتقای سوئیت تست)

### ارتقای تجربه کاربری و انیمیشن تایم‌لاین تاریخچه صفحه اصلی (`section-timeline`)
- بازطراحی کامل مکانیزم اسکرول تایم‌لاین (`template-parts/home/section-timeline.php`, `assets/css/styles.css`, `assets/js/main.js`) از قفل `wheel` به ساختار استاندارد **Sticky Scroll-Driven Scrollytelling** با مسیر حرکت ۳۴۰vh در دسکتاپ و همگام‌سازی روان `requestAnimationFrame`.
- افزودن افکت ورود پلکانی (Entrance Reveal) با `IntersectionObserver` در ابتدای ورود سکشن به دید کاربر، نوار خط پیشرفت متصل (Connected Rail)، تیک مراحل عبورکرده، واترمارک تایپوگرافی سال‌ها، تم ویژه خورشیدی برای ایستگاه ۱۴۰۵ (برند سانیرما)، انیمیشن جهت‌دار کارت‌ها، ناوبری صفحه‌کلید RTL و سوایپ لمسی موبایل، به‌همراه پشتیبانی کامل از `prefers-reduced-motion` و افزودن تست `tests/TimelineScrollUiTest.php`.

### تطبیق کامل با المنتور (Elementor Compatibility) و Theme Builder
- افزودن پشتیبانی کامل از `es_elementor_do_location('header' | 'footer' | 'single' | 'archive')` و `es_is_built_with_elementor()` در تمامی قالب‌های اصلی و ووکامرس (`header.php`, `footer.php`, `page.php`, `single.php`, `single-projects.php`, `404.php`, `archive.php`, `home.php`, `category.php`, `search.php`, `archive-projects.php`, `index.php`, `woocommerce/single-product.php`, `woocommerce/archive-product.php`).
- ایزوله‌سازی CSS المنتور (`assets/css/elementor-compat.css`, `styles.css`, `woocommerce-custom.css`)، محافظت از `elementor_canvas` و افزودن محافظ شمارنده بازدید در حالت ویرایش/پیش‌نمایش المنتور.

### اتصال ۱۰۰٪ تنظیمات پنل ادمین و کنترل کامل سکشن‌های همه صفحات
- رفع کامل فیلدهای متصل‌نشده در `OptionsSchema` و `ThemeOptions` (`grid_overlay`, `ambient_blobs`, `back_to_top`, `sales_manager_name`, `address_office`, `urban_desc`, `story_desc_p2`, `story_image`, `featured_btn_*`, `catalog_file_url`, `warranty_*`, `consult_*`, `branches_desc`, `contact_*`, `myaccount_*`).
- افزودن کنترل کامل ترتیب و فعال/غیرفعال‌سازی سکشن‌ها و آیتم‌ها از پنل ادمین برای تمامی برگه‌ها و صفحات: `contact.php`, `page-services.php`, `page-faq.php`, `page-warranty.php`, `page-recruitment.php`, `page-landing-arya.php`, `404.php`, `home.php`, `single.php`, `single-projects.php`, `archive-projects.php`, `woocommerce/single-product.php`, `woocommerce/archive-product.php` و `site-footer.php`.

### سخت‌سازی اجراکننده تست‌ها و افزودن تست‌های جامع
- رفع باگ False-Pass در `tests/run-all.php` و ایجاد `tests/bootstrap.php` مقاوم در برابر آفلاین بودن دیتابیس (پشتیبانی از اجرای واقعی تست‌ها حتی بدون اتصال MySQL).
- افزودن سوئیت‌های `tests/AdminOptionsFullWiringTest.php`، `tests/PageSectionsAdminControlTest.php` و گسترش `tests/ElementorCompatibilityTest.php`.

## [2.5.1] - 2026-11-25 (سیستم حرفه‌ای و قابل‌حمل مدیریت فونت و تایپوگرافی)

### هسته مدیریت فونت (`FontManager`) و قابل‌حمل بودن مسیرها
- ایجاد ماژول متمرکز `inc/Core/FontManager.php` و فایل استایل مستقل `assets/css/fonts.css` برای بارگذاری استاندارد و نسبی فونت `Vazirmatn` بدون هیچ‌گونه آدرس هاردکد دامنه یا `file:///`.
- حذف قواعد `@font-face` تکراری از `assets/css/styles.css` و اتصال متغیرهای تایپوگرافی بخش‌های سایت (`--es-font-body`, `--es-font-heading`, `--es-font-nav`, `--es-font-button`, `--es-font-shop`, `--es-font-price`, `--es-font-prose`, `--es-font-footer`, `--es-font-mono`) در `styles.css` و `woocommerce-custom.css`.
- افزودن لایه ترمیم خودکار آدرس‌های قدیمی فونت در `custom_css` و میگریشن گزینه‌ها (`normalizeLegacyFontUrlsInCss`) و بهینه‌سازی `outputPreloadHints()` در `AssetManager` برای Preload هوشمند فقط فونت‌های فعال.

### پنل حرفه‌ای «تایپوگرافی و فونت‌ها» در پیشخوان ادمین
- افزودن تب مستقل `typography` («تایپوگرافی و فونت‌ها») با ۴ زیرپنل: کتابخانه و آپلود فونت، فونت بخش‌های مختلف سایت، فونت کلاس‌ها و سلکتورهای خاص CSS (Repeater ایمن)، و تنظیمات بهینه‌سازی (`font-display`، `tabular-nums` و Preload زیرمجموعه لاتین).
- پشتیبانی از آپلود فونت متغیر (Variable) و چندوزنی مجزا (`woff2`, `woff`, `ttf`) با بررسی امضای باینری فایل (Magic Bytes) و ذخیره‌سازی مستقیم در `assets/fonts/custom/` با مسیرهای نسبی قابل‌حمل.
- افزودن همگام‌سازی خودکار و لحظه‌ای وضعیت فعال/غیرفعال بودن سکشن‌ها بین تب «چیدمان سکشن‌ها» و «محتوای سکشن‌های خانه» (و همچنین سکشن‌های «برگه درباره ما» و «مجوزها و افتخارات») به‌طوری‌که با خاموش کردن هر سکشن، تنظیمات آن نیز پنهان شده و اطلاعات قبلی آن در دیتابیس محفوظ می‌ماند.
- افزودن سوئیت تست خودکار `tests/FontManagementSystemTest.php` و `tests/SectionContentVisibilitySyncTest.php` و به‌روزرسانی `tests/GeneralTabSubpanelsTest.php`.

## [2.5.0] - 2026-11-24 (پاکسازی مخزن، به‌روزرسانی مستندات و آماده‌سازی انتشار)

### پاکسازی و سازمان‌دهی ساختار
- حذف کامل پوشه‌ها و فایل‌های اضافی و غیرعملیاتی (`static-mirror/`، `ref-temp/`، `scratch/`، `temp/`، `preview-project-filters.html` و `bugs.md` قدیمی) با کاهش بیش از ۵۳ مگابایت از حجم مخزن.
- پاکسازی کامنت‌های منسوخ مرتبط با `static-mirror` در `home.php`، `template-parts/cards/card-post.php` و `template-parts/product/reviews.php`.
- انتقال و یکپارچه‌سازی پلن‌های اجرایی در `docs/plans/` و اصلاح تمام لینک‌ها و ارجاعات داخلی.
- افزودن اسکریپت اجرای یکپارچه تست‌ها (`tests/run-all.php`) برای اجرای خودکار ۴۵ سوئیت تست.
- بازنویسی و اصلاح `.gitignore` (برای ردیابی مستندات و تست‌ها در Git) و `.distignore` (برای خروجی تمیز پروداکشن).

### مستندسازی و دستورالعمل‌های مهندسی
- بازنویسی کامل `agent.md` منطبق با معماری واقعی قالب، قوانین حفظ دیتای دیتابیس، استانداردهای امنیتی و مسیر گام‌به‌گام توسعه و انتشار.
- تکمیل و بازنویسی `README.md`، `docs/MASTER_PLAN.md`، `docs/ARCHITECTURE.md` و `docs/QA_AUDIT_LOG.md`.

### ویژگی‌ها و اصلاحات هسته نسخه 2.5.0
- افزوده شدن ماژول جامع `DeBloat` و بهینه‌سازی بارگذاری استایل‌های بلوک و ووکامرس در صفحات غیرمرتبط.
- افزودن سیستم پیش‌بارگذاری فونت‌های WOFF2 (`Vazirmatn`) و تصویر شاخص LCP صفحه اصلی در `AssetManager`.
- پیاده‌سازی سیستم جامع `SchemaManager` (JSON-LD `@graph`) و `MetaManager` با گارد عدم تداخل با افزونه‌های سئو.
- بازطراحی کامل صفحه تک‌محصول (`woocommerce/single-product.php`)، گالری لایت‌باکس، دیدگاه‌ها و حفظ کامل هوک‌های استاندارد ووکامرس.
- پیاده‌سازی پنل حساب کاربری مدرن مشتریان (`woocommerce/myaccount/`) شامل پیشخوان آماری، سفارشات، تایم‌لاین تولید، دانلودها، آدرس‌ها و فرم ورود/ثبت‌نام.
- ارتقای پنل تنظیمات ادمین به ۱۳ تب و ۴۰۲ فیلد داینامیک، نوار تب‌های چسبان (Sticky Segmented Pills)، جستجوی زنده تنظیمات و کلید میانبر `Ctrl+S`.
- رفع کامل ۵۴+ باگ فنی، امنیتی و رابط کاربری (`BUG-SEC-01` تا `BUG-ACC-10`) و پوشش با ۴۵ سوئیت تست خودکار.

## [2.0.0] - 2026-11-15
- بازنویسی پنل تنظیمات پوسته بر پایه `OptionsSchema`، `FieldRenderer` و `SectionManager`.
- افزودن پست‌تایپ پروژه‌ها (`projects`)، تکسونومی‌های `project_type` و `city` و متاباکس‌های سازگار با کلیدهای قدیمی JetEngine.
- پیاده‌سازی جستجوی زنده ایجکس (`SearchHandler`)، فیلتر هوشمند (`FilterHandler`)، سبد خرید ایجکس (`CartHandler`) و موتور فرم‌ها (`FormHandler`).

## [1.0.0] - 2026-11-14
- انتشار نسخه اولیه پوسته بومی عرفان صنعت اصفهان با معماری PSR-4 (`ErfanSanat\Theme\`).
