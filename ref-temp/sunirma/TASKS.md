# TASKS.md — Sanirma Theme

Tracker for meaningful work. States: `[ ]` pending · `[~]` in progress · `[x]` done (verified) · `[!]` blocked.

> Never mark a task complete without evidence (actual `php -l` pass, code review, or running the relevant QA script).

---

### T-121 — برگهٔ «دریافت وام نیروگاه خورشیدی خانگی» (تسهیلات) — DONE 2026-10-20
- درخواست کارفرما: صفحه‌ای جدا برای دریافت وام نیروگاه خورشیدی خانگی لازم است؛ پس از اخذ مجوز، شخص بتواند **غیرحضوری** مراحل را از سایت پیش ببرد و اطلاعات اولیه را در فرمی وارد کند که برای ما ارسال شود. برگه باید **پیش‌فرض داخل منوها** باشد (هدر موبایل و دسکتاپ) و در سایت‌هایی که قالب را آپدیت می‌کنند **خودکار** ساخته شود.
- محتوای صفحه از «راهنمای دریافت وام نیروگاه‌های خانگی.pdf» (۲ صفحه) استخراج و به ۶ بخش تبدیل شد: شرایط تسهیلات (سقف ۴۰۰ میلیون تومان، سود ۱۴٪، ۶۰ ماهه، تنفس ۲ ماهه)، ۶ مرحلهٔ دریافت وام، ۸ خدمت سانیرما، فرم غیرحضوری، ۵ پرسش متداول.
- `templates/template-loan.php` — قالب برگهٔ «دریافت وام نیروگاه خورشیدی»: هیرو، ۴ کارت شرایط، ۶ مرحله، ۸ خدمت، فرم AJAX با فیلدهای نام/تلفن/ایمیل/شهر/نوع اتصال/توان/توضیحات، آکاردئون پرسش‌ها، CTA پایانی.
- تب پیشخوان جدید **«برگه تسهیلات (وام)»** با ۶ پنل (سربرگ، شرایط، مراحل، خدمات، فرم، پرسش‌ها) — همهٔ متن‌ها/ارقام/خدمات/پرسش‌ها قابل ویرایش‌اند. مسیر `/loan` با `page_loan` در تب «برگه‌ها و مسیرها».
- **منوها:** لینک در منوی پیش‌فرض درون‌ریزی دمو + منوی جایگزین `sanirma_menu_fallback()` (که هدر دسکتاپ و کشوی موبایل از آن استفاده می‌کنند) + لینک‌های پیش‌فرض فوتر.
- **ساخت خودکار در نصب‌های موجود:** مهاجرت نسخه (`sanirma_version_migrate()`) برگه را می‌سازد و `sanirma_add_loan_to_menu()` لینک را به منوی اصلی اضافه می‌کند — بدون حذف/جابه‌جایی آیتم‌های موجود و به‌صورت idempotent. دکمهٔ دستی «ساخت برگهٔ تسهیلات و افزودن به منو» هم در «ابزارها و دمو» اضافه شد.
- نوع لید جدید «درخواست تسهیلات (وام نیروگاه)» در صندوق ورودی + تشخیص خودکار از روی «وام»/«تسهیلات».
- تأیید: `php -l` روی هر ۸۷ فایل PHP قالب **سبز** (PHP 8.4.25 از Laragon)؛ `tests/python/test_loan_page.py` (۲۱ تست) **سبز**؛ گیت lint تست‌ها با پیدا کردن PHP قابل استفاده **دوباره فعال شد** (پیش از این به مسیر لینوکس بازنشسته گره بود و بی‌صدا رد می‌شد).
- بامپ نسخه ۶٫۲٫۰ → ۶٫۳٫۰ در `style.css` + `functions.php` + ۴ فایل تست.

### T-120 — بازطراحی حرفه‌ای نوار پایین موبایل (سبک 21st.dev) — DONE 2026-09-18
- درخواست کاربر: استایل نوار پایین حرفه‌ای شود و دکمه‌ها (حتی ۲ عدد) کل عرض پایین صفحه را بگیرند.
- باگ واقعی پیدا شد: `--snr-bar-cols` از `count($rows)` ساخته می‌شد ولی CSS از آن استفاده نمی‌کرد (auto-fit با `!important`)، و دکمهٔ سبد در حالت WC-off حذف می‌شد → شمارش ۴ ولی رندر ۳. حالا دکمهها **اول** ساخته و شمرده می‌شوند و `--snr-bar-cols` + `data-cols` از تعداد واقعی ست می‌شود؛ CSS با `repeat(var(--snr-bar-cols), minmax(0,1fr))` می‌چیند → ۲ دکمه دقیقاً دو نصف عرض.
- بازطراحی بصری (theme.css غالب + src همگام، بدون بیلد): دک شیشه‌ای تیره‌تر (blur 22px + saturate 1.5)، خط نوری گرادیانی بالای نوار، دکمههای تمام‌عرض (`width:100%`, min-height 58px)، هاور با لیفت آیکون + فوکوس‌رینگ، دکمهٔ شاخص با گرادیان gold→solar→deep و هایلایت داخلی، حالت ۲ دکمه‌ای به‌صورت pill کامل، نشان سبد با هالهٔ تیره، `env(safe-area-inset-bottom)`.
- تنظیم جدید `mbar_label_mode` در «هدر و منو»: «همه دکمهها متن» / «فقط دکمه برجسته متن» (سبک رفرنس) — در حالت دوم متن دکمه‌های کناری برای screen-reader با clip نگه داشته می‌شود و دکمهٔ اصلی pill متن‌دار می‌شود. پیش‌فرض `all` تا سایت‌های فعلی تغییر ناخواسته نبینند.
- اسکریپت: `initBar()` دکمهٔ منطبق با صفحهٔ جاری را `is-active` + `aria-current` می‌کند (زیرخط کوتاه).
- تأیید در 390px: ۳ دکمه ۱۱۶px×۳ کل عرض، ۲ دکمهٔ موقت ۱۷۷+۱۷۷+۶gap=۳۶۰=عرض کامل (با نوشتن و بازگردانی DB)، pill radius 999px در حالت ۲ دکمه، اسکرول افقی صفر؛ فیلد جدید در تب «هدر» رندر میشود؛ ۲۵ تست آفلاین + JS lint سبز.

### T-119 — اسکرول افقی فقط در فایرفاکس (برگه smart) — DONE 2026-09-18
- ریشه: دو لایهٔ تزئینی absolute (هالهٔ ۶۰۰px فوتر + sunburst بخش CTA) از نظر کرومیوم داخل `overflow-hidden` اجداد clip می‌شوند ولی فایرفاکس آن‌ها را overflow اسکرول‌شونده حساب می‌کند → فقط در فایرفاکس صفحه عریض می‌شد.
- اصلاح (هر دو فایل CSS، بدون بیلد): `overflow-x: clip` مستقیم روی `footer, .sanirma-smart, .sanirma-smart-page` (+ fallback به `hidden` برای موتورهای بدون clip).
- تأیید: کروم 390px → باکس فوتر کاملاً داخل viewport (left:0/right:380)، doc=380؛ ۲۵ تست آفلاین سبز. تست مستقیم فایرفاکس ممکن نشد (headless روی این هاست قفل می‌کند) — روی فایرفاکس واقعی گوشی/دسکتاپ چک شود.

### T-118 — منوی موبایل باز نمی‌شد + اسکرول افقی — DONE 2026-09-18
- ریشه: وقتی تب مرورگر پس‌زمینه بود، `requestAnimationFrame` اجرا نمی‌شد → کلاس `is-open` هیچ‌وقت اضافه نمی‌شد، ولی `hidden` برداشته شده بود → منوی نامرئیِ تمام‌صفحه روی دکمه می‌نشست و ضربه‌ها را می‌بلعید (هم «باز نمی‌شود»، هم حس «اسکرول افقی/گیرکردن»).
- اصلاح JS: fallback زمانی (۶۰ms) + تلاش چندفریمه برای `is-open`؛ اصلاح CSS (هر دو فایل، بدون نیاز به بیلد چون theme.css لایه‌نشده غالب است): منوی بسته `visibility:hidden + pointer-events:none` تا هرگز ضربه را نبلعد.
- تست در viewport واقعی 390px: ضربه روی دکمه → پنل ۳۲۰px از راست، ضربه روی بستن → بسته + `hidden`؛ scrollWidth=380 < 390 یعنی **بدون اسکرول افقی**. lint و ۲۵ تست آفلاین سبز.

### T-117 — تصویر داشبورد مدیریتی برای «پایش سلامت» — DONE 2026-09-18
- تصویر جدید `assets/demo/images/monitor-dashboard.jpg` (۱۲۰۰×۹۰۰، خودکفا/آفلاین): داشبورد تیره هم‌خانواده پالت قالب با نمودار تولید، ردیف‌های وضعیت دستگاه‌ها و جدول لاگ رویدادها (متن‌ها به‌صورت نوار خنثی تا نیاز به فونت فارسی نباشد).
- پیش‌فرض ردیف «پایش سلامت و بررسی خطاها» از عکس اینورتر به این داشبورد تغییر کرد (+ alt جدید). از پنل (ردیف‌های spage_features) قابل تعویض است.
- تأیید: lint، ۲۵ تست آفلاین سبز، هر ۵ تصویر برگه در مرورگر لود شدند (داشبورد ۱۲۰۰×۹۰۰).

### T-116 — پاکسازی فایل‌های اضافی (حفظ md و تست‌ها) — DONE 2026-09-18
- حذف: `node_modules/` (~۲۰MB) + `package-lock.json` — هر دو با `npm install` بازسازی می‌شوند (package.json ماند). همهٔ `.md`ها، `tests/`، `development/git/*.bundle`، `plans/` و `assets/demo` untouched.
- تأیید پس از حذف: `php -l`، نسخهٔ پوسته 6.2.0، missing-pages خالی، ۲۵ تست آفلاین سبز، برگهٔ `/smart/` در مرورگر واقعی سالم (h1 صحیح، بدون 404).

### T-115 — بامپ نسخه به 6.2.0 — DONE 2026-09-18
- `style.css` (Version) + `functions.php` (`SANIRMA_VERSION`) → 6.2.0؛ پین‌های نسخه در ۴ فایل تست (۱۰ مورد 6.1.7→6.2.0)؛ CHANGELOG از «آمادهٔ انتشار» به تاریخ‌دار.
- تأیید: ثابت و هدر پوسته هر دو 6.2.0؛ آفلاین‌تست‌ها سبز (۲۵ pytest + هر دو آزمون PHP ذخیره‌سازی).

### T-114 — مهاجرت خودکار برگه‌های نسخهٔ جدید در نصب‌های قدیمی — DONE 2026-09-18
- مشکل کاربر: قالب روی سایتی با نسخهٔ قدیمی ریخته شد؛ `/smart/` با وجود تنظیمات 404 می‌داد چون **برگه‌ای** با آن slug/templates وجود نداشت (flush پیوند یکتا مشکل را حل نمی‌کند — چیزی برای resolve شدن نیست).
- تحویل: `sanirma_theme_pages()` (تک‌منبع برگه‌های قالب، شامل `smart`)؛ `sanirma_missing_theme_pages()` (فقط منتشرشده‌ها «موجود» حساب می‌شوند)؛ `sanirma_migrate_missing_pages()` (پیش‌نویس/زباله‌دان همان slug منتشر می‌شود، نه تکراری؛ route option فقط وقتی خالی است ست می‌شود؛ flush rewrite)؛ `sanirma_version_migrate()` روی `admin_init` (یک‌بار برای هر نسخه) + بنر سبز «قالب به‌روز شد» با لینک ابزارها؛ دکمهٔ «ساخت برگه‌های ناموجود (N)» در ابزارها (فقط وقتی چیزی کم است).
- تست: شبیه‌سازی نصب قدیمی (حذف smart) → شناسایی، ساخت با قالب صحیح، idempotent، رندر تب، resolve — MIG-ALL-OK. سپس باگ واقعی پیدا شد: smart محلی draft بود و «موجود» حساب می‌شد → شرط به publish-only اصلاح + انتشار درجا؛ تست دوم: `created:{"smart":270}` بدون ردیف تکراری، `/smart/` در مرورگر واقعی باز شد (h1 صحیح). رگرسیون: lint هر ۳ فایل + TAB-OK + هر دو آزمون ذخیره PASS.
- توجه: برگهٔ smart محلی که draft بود، در جریان تست **منتشر** شد (همان رفتاری که مهاجرت برای مشتری انجام می‌دهد).
- رفع باگ 2026-09-18: بنر «به‌روز شد» با هر رفرش تکرار می‌شد — `is-dismissible` فقط در مرورگر مخفی می‌کند؛ حالا transient در اولین نمایش consume (حذف) می‌شود: نمایش اول OK، رفرش دوم سکوت، transient پاک. تست FIRST-SHOWS/SECOND-QUIET/CONSUMED هر سه OK.

### T-113 — رفع لینک‌های 404 منوی تنظیمات قالب — DONE 2026-09-18
- شکایت کاربر: «دو داشبورد روی هم» + لینک‌های خراب/404 در پنل ادمین.
- ریشهٔ سمت قالب: تب‌ها با slug نامعتبر `admin.php?page=sanirma&tab=<tab>` در `add_submenu_page()` ثبت می‌شدند (آرگومان menu_slug باید slug ساده باشد، نه URL) → وردپرس برایشان صفحه نمی‌ساخت = 404.
- اصلاح (`inc/admin/dashboard.php`): ثبت تب‌ها با slug سادهٔ `sanirma-<tab>`؛ `sanirma_dashboard_page()` تب را از slug صفحه هم تشخیص می‌دهد (URL قدیمی `?tab=` سازگار ماند)؛ `sanirma_submenu_highlight()` به‌جای URL، slug ساده برمی‌گرداند (+ گارد `is_string` و اعتبارسنجی تب).
- تست بخش‌به‌بخش: هر ۱۹ تب از هر دو مسیر (slug جدید + `?tab=` قدیمی) رندر و عنوان صحیح برگرداندند؛ TOOLS و SEO-AUDIT هم OK؛ هر ۳۱ لینک داشبورد (تب‌ها، ابزارها، CPTها، منو/ابزارک) در رجیستری منو resolve شدند؛ هر دو آزمون ذخیره (smart + hero-opacity) PASS؛ `php -l` تمیز. کاربر موقت پروب ساخته و پس از تست حذف شد (بدون تغییر دیتابیس).
- نتیجه: سمت قالب ۳۲ slug یکتا، صفر slug خراب. ⚠️ «دو داشبورد» باقی‌مانده از تداخل با افزونهٔ فعال `sanirma-core` است که منوی سطح‌بالای `sanirma` + زیرمنوهای هم‌نام (`sanirma`، `sanirma-header`، `sanirma-forms`، `sanirma-footer`) را جداگانه ثبت می‌کند — تصمیم مالکیت منو (قالب یا افزونه) با کاربر است؛ تا آن زمان هر دو پنل کنار هم می‌مانند.

### T-112 — کنترل وضوح تصویر سربرگ برگه‌ها — DONE 2026-09-17
- درخواست کاربر: تصویر پس‌زمینهٔ سربرگ برگه‌ها (حالت روشن، «تمام بخش‌های بالایی») خیلی محو است؛ کنترل کم/زیاد کردن آن خواسته شد.
- تحویل: گزینهٔ `hero_image_opacity` (range ۵–۱۰۰٪، پیش‌فرض ۲۰) در «صفحات داخلی → سربرگ برگه‌ها (هیرو مشترک)»؛ `sanirma_page_hero()` به‌جای کلاس ثابت `opacity-20` استایل درون‌خطی با clamp دوبل (رندر ۵–۱۰۰ و ذخیره min/max) می‌نویسد — روی همهٔ برگه‌ها/آرشیوها که از هیرو مشترک استفاده می‌کنند اثر دارد.
- تأیید: `php -l`؛ آزمون `tests/php/check-hero-opacity.php` (رندر کنترل + محدودسازی -۳→۵ و ۵۰۰→۱۰۰، بدون نوشتن DB) PASS؛ آزمون smart-settings پس از تغییر اسکیما PASS. سرتاسری در مرورگر: مقدار ۶۵ در دیتابیس محلی → `style="opacity:0.65"` روی برگهٔ smart؛ بازگردانی → `0.2`. بدون نیاز به بیلد CSS (استایل درون‌خطی).

### T-111 — بهبود برگه هوشمند و تنظیمات — DONE 2026-09-17
- کنتراست اختصاصی آکاردئون، نشان‌ها و دکمه‌ها در روز/شب؛ حذف brightness هاور، ابعاد ثابت آیکون‌ها، شبکه آمار منعطف و حذف فضای خالی تصاویر حذف‌شده.
- کنترل مستقل نشان و کارت تصویر، آیکون‌ها، هیرو، چیدمان تصاویر و حالت cover/contain؛ برچسب اختیاری قابلیت‌ها بدون تکرار عنوان.
- رندر repeater: پشتیبانی از داده JSON و رفع ساختار نامعتبر div داخل p در انتخاب آیکون.
- تأیید: PHP lint، build:css، رندر ۴ تصویر قابلیت و آیکون‌های ۲۴px؛ آزمون `tests/php/check-smart-settings.php` برای ۴۶ کنترل و ذخیره/حذف ردیف بدون نوشتن در DB. بررسی DOM کنتراست CTA عادی ۸٫۲ و ۵٫۷۹، FAQ باز ۱۴٫۹۶ و ۱۲٫۶۴ در شب/روز؛ قواعد هاور به‌صورت موقت اعمال و بررسی شدند، آکاردئون باز و بسته شد.
- محدودیت: مرورگر پنل ادمین صفحه ورود نشان داد؛ ورود یا تغییر رمز انجام نشد. آزمون GUI ذخیره و انتخاب رسانه انجام نشده؛ بررسی این مسیر محدود به رندر PHP و sanitizer است. ارزیابی تصویری اسکرین‌شات انجام نشده است.

### T-110 — بخش و برگهٔ «سیستم‌های هوشمند» (مانیتورینگ از راه دور) — DONE 2026-09-17
- درخواست کاربر: همهٔ سیستم‌های ساخته‌شده هوشمندند و تمام بخش‌ها قابل مانیتور از راه دور — بخش صفحهٔ اصلی + تنظیمات + برگهٔ اختصاصی با عکس، همه قابل شخصی‌سازی.
- تحویل: سکشن `smart` در صفحهٔ اصلی (`template-parts/home/smart.php`، درج خودکار بعد از packages برای سایت‌های قدیمی — هم `front-page.php` هم `templates/template-home.php`)، برگهٔ `templates/template-smart.php` (هیرو + ۴ بلوک تصویری + آمار + FAQ + CTA)، تب تنظیمات `smartpage` (۱۷ گزینه) + پنل بخش (۱۳ گزینه) + `page_smart` در مسیرها. تصاویر پیش‌فرض از باندل دموی محلی؛ متن‌های نمونه بدون وعدهٔ ساختگی (وابسته به تجهیزات).
- تأیید: `php -l` همهٔ فایل‌ها + رندر واقعی مرورگر روی `wor2.test` (برگهٔ ۲۷۰، آکاردئون کلیک‌شدنی، تصاویر لودشده، ۳۹۰px بدون overflow-x). CHANGELOG 6.2.0 آمادهٔ انتشار نوشته شد؛ bump نسخه به عهدهٔ ریلیز بعدی.

### T-109 — Drawer still left-docked after v6.1.6 because the stale value was persisted in the DB (DONE, v6.1.7)
- Settings save writes the full form (array_merge into SANIRMA_OPTION_KEY) → legacy `drawer-end` default got persisted; stored values outrank schema defaults, so bumping the default could not heal existing sites.
- v6.1.7 adds `sanirma_migrate_drawer_dock_616()` (after_setup_theme, one-shot flag option `sanirma_drawer_dock_616`, flips only the exact legacy value). Pattern available for future default-heals that must reach live installs.
### T-108 — Hamburger drawer wrong side + broken responsive open (DONE, v6.1.6)
- Symptoms: drawer stuck to LEFT in RTL and animated from/into mid-viewport. Causes: (1) `mmenu_style` default was `drawer-end` = inline-end = left in RTL; (2) closed-state transforms in src AND built tailwind.css were physically mirrored (translated toward the visible side, not off its docking edge).
- Fixed: default → `drawer-start` (schema + header fallback); corrected unlayered overrides in theme.css (wins over the stale @layer build) covering both dock sides per direction + `is-open !important`; src/tailwind-input.css swapped to match for future rebuilds.
- Note learned this session: `grep -c` on minified tailwind.css misleads (1 line ≠ 1 occurrence — the drawer rules WERE in the build). Verify built CSS by extracting selector blocks, not line counts.
### T-107 — Consultation form STILL failed on user's host after v6.1.4 — root-caused to transport layer (DONE, v6.1.5)
- Prior fixes (D-013 honeypot/JSON) were real defects but NOT the user's failure; generic «ارسال انجام نشد» is ALSO the client `catch` text (fetch blocked / non-JSON / HTTP error).
- Two remaining deterministic classes fixed: (1) `sanirmaData.ajax` was absolute `admin_url()` → mixed-content/alias/proxy kills ALL sections → now `set_url_scheme(..., 'relative')`; (2) `wp_mail()` ran BEFORE the JSON response → hung host SMTP = fatal = catch → now `sanirma_send_json_success_after_response()` answers first (fastcgi/litespeed finish-request), mails in closure after.
- Client now logs real status/body (`parseAjax`/guarded text+JSON.parse) so any remaining failure (403 WAF / 500 / cached HTML) is one console line, not a mystery. TROUBLESHOOTING-FA has the checklist. Tests: 13 in test_forms_ajx (+4 new pins). Awaiting user's live result; if it still fails the console line identifies the cause.
### T-106 — v6.1.3 shipped with a broken theme.js (SyntaxError) — fixed in v6.1.4

**Status:** [x] Complete (2026-09-06). Root cause: while adding the console diagnostic, the line-based edit turned `.catch(function () {` into `.catch(function ()(err) {` — the entire file failed to parse → `.reveal` content (opacity:0 until JS adds `in`), menus, tabs, lazy-load died site-wide. Detected via `node --check` after user's «المان‌ها لود نمی‌شوند» report.

**Fix + guard:** signature restored (`function (err)`); new permanent gate `TestAssetsCompile` runs `node --check` on every `assets/js/*.js`; release v6.1.4 (style.css + constant + 10 pins + docs/CHANGELOG) with the zip validated by compiling theme.js **extracted from inside the archive**. Lesson recorded in AGENTS.md: any JS edit must pass a compile check — source-grep cannot catch syntax damage.

### T-105 — Fix generic «ارسال انجام نشد» on ALL form submissions (root cause)

**Status:** [x] Complete + shipped 2026-09-06 as v6.1.3. Verified by `tests/python/test_forms_ajx.py` (8 source pins PASSED here) + release run 17 passed. NOT runtime-tested (no PHP/WP sandbox); user to confirm on-device: submit the consultation form in Chrome/Android with autofill enabled, and checkout place-order.

**Root causes (full analysis in D-013):** (a) honeypot `name="website"` was a browser-autofill magnet → the server rejected complete legit fills as spam (contact + single forms: exact `form_error` string; checkout: «ارسال نامعتبر است»); (b) stray host output before `wp_send_json_*` corrupted the JSON → client `res.json()` threw → same generic string (all sections).

**Fix:** honeypot → `name="snr_hp"` + `readonly` + `.sanirma-hp` marker class in all 3 renderers (`inc/forms.php`, `inc/form-builder.php`, `templates/template-cart.php`); server reads only snr_hp, legacy `website` stays in `$known` (never a rejection reason, never leaks into lead data); JS skips by marker class (theme.js ×1, woo-cart.js ×2); all 7 frontend AJAX entries capture output + send via `sanirma_send_json_*` wrappers (helpers in `inc/template-helpers.php`); catch logs `[sanirma] submit failed:` to console. Bump 6.1.2→6.1.3 + 10 pins + docs; package `download/sanirma-v6.1.3-final.zip` validated from inside the archive.

### T-104### T-104 — Fix horizontal scroll on mobile/responsive (root cause)

**Status:** [x] Complete (2026-09-06, user-requested). Verified by `tests/python/test_overflow_x.py` — 5 source pins PASSED in-sandbox. NOT browser-verified (no PHP/WP runtime here); user to confirm on-device: contact page + mobile bar ON, 375px and desktop responsive mode.

**Root cause:** `.sanirma-map--full` (and `.alignfull`) used `width:100vw; margin-inline:calc(50% - 50vw)` — vw includes the vertical scrollbar → overshoot in responsive mode. Containment was `body{overflow-x:hidden}` only, which (a) turns body into a scroll container (`overflow-y` computes to auto → sticky breakage) and (b) is unreliable on WebKit touch panning; the fixed `backdrop-filter` bottom bar composites outside body's clip and made the leak maximally visible — exactly the user's "worst when the sticky bar is on".

**Fix:** `theme.css`: html `overflow-x: hidden; overflow-x: clip; overscroll-behavior-x: none;` + body clip-with-fallback; `.sanirma-map--full` → `width:100%; margin-inline:0` (parent section is already full-bleed — verified: main/section carry no padding; all decorative overflows already inside `overflow-hidden` sections; bar grid already `minmax(0,1fr)` — pinned). Decision D-012; CHANGELOG 6.1.2. **Delivered 2026-09-06 as `download/sanirma-v6.1.2-final.zip`** (bump + 10 pins + docs aligned; on-device confirmation by user still open).

### T-103 — Make tests/python path-portable (unblocks all verification in new workspace)

**Status:** [~] Partial — 2026-09-06: `THEME_DIR` portability shipped in `test_phase_g_bug_hunter.py`/`test_wc_badge.py`/`test_demo_import.py` (during v6.1.1 release verification; pins run green in `/home/user`). REMAINING: env overrides for conftest `PHP_BIN`/`TOGGLE_SCRIPT`/`RUN_PHP`/`db_path`; port roots in the other 6 files + `tests/php/run-demo-import.php`; make live-WC-gated fixtures SKIP (not error) without a sandbox (e.g. `TestPhaseFSourceIntegration::test_version_bumped`).

**Evidence:** `grep -rn "/home/z" tests/` → 54 hits (THEME_DIR, PHP_BIN, WP db path, toggle script) in `conftest.py` + 8 test files + `tests/php/run-demo-import.php`. Running `pytest tests/python/test_phase_g_bug_hunter.py` in `/home/user` fails all 11 with `FileNotFoundError: /home/z/my-project/workspace/sanirma/...` — harness pinning, NOT a production bug (6.1.0 pins match `style.css`/`functions.php`).

**Plan (smallest correct change):** default theme root = `Path(__file__).resolve().parents[2]`; overrides via env (`SANIRMA_THEME_DIR`, `SANIRMA_PHP_BIN`, `SANIRMA_WP_DB`, `SANIRMA_SCRIPTS_DIR`). Live-server tests keep skipping via existing conftest login-skip logic.

**DoD:** source-inspection groups (version pins, guard checks, file-existence) PASS here with no server; live-site tests SKIP (not fail); full-suite command documented in AGENTS.md.

### T-102 — Contact map full-width + adjustable height (v6.1.1 prep)

**Status:** [x] Complete (2026-09-02). Code review + visual inspection only — sandbox lacks PHP CLI / WordPress runtime. Rollback point: git `40f3535` (baseline before this change).

**User request (2026-09-02):** "در برگه تماس با ما نقشه iframe خوب لود نمیشه؛ می‌خوام به صورت یک مستطیل از چپ تا راست صفحه رو بگیره و ارتفاعش قابل تنظیم باشه، UI نمایش مپ رو بهبود بده."

**Plan:** تماس → فرم → نقشه تمام‌عرض → FAQ (الگو: section جدا با `width: 100vw; margin-inline: calc(50% - 50vw)`، در `lg` با `max-width: min(96vw, 1600px)` + radius بازمی‌گردد). ارتفاع از option `contact_map_height` (range 200-700px، default 420) به CSS variable `--snr-map-h` تبدیل می‌شود. یک toggle `contact_map_full` (default 1) اجازه می‌دهد برای backward compat به حالت inline (در ستون چپ) برگردد.

**Files changed:**
- `inc/options-schema.php:1444-1446` — 2 option جدید (`contact_map_height` range, `contact_map_full` toggle) با condition `contact_map=!empty`
- `templates/template-contact.php:91-138` — استخراج نقشه از ستون چپ به section جدا، تمام‌عرض (conditional)
- `assets/css/theme.css:107-162` — بازنویسی کامل `.sanirma-map` با variant `--full`، glow overlay، shadow، hover effect، `--snr-map-h` CSS var
- `assets/css/theme.css:194` — اضافه `.sanirma-map` به print-hidden list
- `assets/js/theme.js:645-656, 708` — `initMaps()` function که `--snr-map-h` را از `data-height` می‌خواند (با clamp 200-700)

**Decisions:**
- D-008 — نقشه در حالت پیش‌فرض (`contact_map_full=1`) به‌صورت section جدا، زیر فرم تماس و قبل از FAQ نمایش داده می‌شود.
- D-009 — ارتفاع از admin تنظیم می‌شود (range 200-700) و به CSS var `--snr-map-h` تبدیل می‌شود؛ JS init فقط در init time مقداردهی می‌کند (نه auto-resize).
- D-010 — backward compat: اگر `contact_map_full` ذخیره نشده باشد، مقدار `false` ارزیابی می‌شود و نقشه در حالت inline (ستون چپ) نمایش داده می‌شود.

**Verification:**
- Visual review: ✅ template-contact.php ساختار صحیح HTML دارد (8/16/24 space indent، بسته شدن صحیح `<div>`/`<section>`)
- Visual review: ✅ options-schema.php در همون panel با 2 field دیگر (contact_map)، condition صحیح
- Visual review: ✅ theme.css syntax CSS معتبر (multiline values تبدیل به single line)
- Visual review: ✅ theme.js initMaps قبل از initMisc و در ready() ثبت شده
- Bug-hunter pass: 1 یافته — `.sanirma-map` در print media نمایش داده می‌شد، اصلاح شد
- **NOT verified** (sandbox limits): بدون PHP CLI، WordPress runtime، یا مرورگر؛ تنها visual review + grep

**Rollback:** `git revert HEAD` یا `git reset --hard 40f3535` (baseline قبل از این تغییر)


### T-100 — WooCommerce conversion (v5.8.0 → v6.0.0-woo)

**Status:** [x] Plan v3 (2026-08-26) fully delivered — Phases A–G verified in the old sandbox; Phase H closed 2026-09-06 as the v6.1.1 release (docs aligned + validated package `sanirma-v6.1.1-final.zip`).

**Plan file:** `plans/woocommerce-conversion.md` (v3 — symlinked to `woocommerce-conversion-v3.md`)

**Sandbox status:** ✅ All running at http://127.0.0.1:8080/ (PHP 8.3.14 + SQLite + WordPress 6.5.5 + WooCommerce 9.3.3 + Sanirma 6.0.0-rc.3 (demo-imported state) + Python pytest suite — 373 tests green).

**Dashboard:** Next.js preview dashboard running at http://127.0.0.1:3000/ with live phase tracker, decisions log, test results, downloads center.

**Phases (each pauses for user review before next):**
- [x] **Phase A — Foundation** — `inc/woocommerce.php` skeleton + soft dependency check + admin notice (R2 wording) + WC theme supports + new `wc_*` options + `style.css` bumped to 6.0.0-rc.1. **15 Python tests added, all passing.**
- [x] **Phase B — Product CPT removal + WC product integration** — `sanirma_product` CPT removed, brand metabox on WC `product`, `woocommerce/` template overrides (archive/single/content-product), `assets/css/woocommerce.css` (580 LOC). **48 Python tests added, all passing.**
- [x] **Phase C — 4-step checkout WC-backed** — `inc/wc-cart-adapter.php` + `inc/wc-checkout-ajax.php` (6 AJAX endpoints, real gateway process_payment) + `assets/js/woo-cart.js` + `templates/template-cart.php` + `woocommerce/checkout/thankyou.php`; localStorage inquiry module retired. **78 Python tests added, all passing.**
- [x] **Phase D — Lead sync + sales emails** — `sanirma_wc_order_placed` + `woocommerce_thankyou` + `woocommerce_order_status_changed` hooks in `inc/woocommerce.php`; order→lead creation (kind=order, idempotent, one-way R5 status sync); `inc/admin/leads.php` order column + HPOS deep-link; `woocommerce/emails/sanirma-sales-notice.php` Persian HTML email; 26 gettext Persian overrides (R6); `SANIRMA_MAIL_LOG` test hook. **34 Python tests added (test_wc_leads.py), all passing — 195 total green.**
- [x] **Phase E — SEO + schema for ALL post types + theme-settings controllers** — `inc/seo.php`: WC-aware Product schema (`wc_get_product()`: price/sale price/priceSpecification, stock→InStock/OutOfStock/PreOrder, SKU, gallery images, aggregateRating only with real reviews, brand from `_sanirma_brand`), NEW `sanirma_schema_page()` WebPage for pages, per-type dispatcher `sanirma_schema_entity_for()` + `sanirma_schema_type_enabled()` (post→BlogPosting, page→WebPage, product→Product, package/service→Service, project→CreativeWork, archives→ItemList gated by controller), product auto-description + og:type=product + shop desc; `inc/seo-metabox.php`: WC `product` added (metabox + SEO column on every content type); `inc/options-schema.php`: 7 new controllers (seo_schema_article/page/product/package/service/project/list) in the Schema panel; `inc/woocommerce.php`: WC's duplicate footer structured data deduped while theme graph active (USD/IRR conflict solved). **63 Python tests added (test_seo_schema.py), all passing — 258 total green.**
- [x] **Phase F — Header / footer / nav cart badge (WC-native fragments)** — `inc/wc-cart-adapter.php`: unified `sanirma_wc_cart_badge_html()` renderer (header / mobile-bar / nav variants — the ONE markup everywhere), `sanirma_wc_cart_subtotal_html()` (wc_price markup, خالی variant keeps a stable selector), `sanirma_wc_nav_cart_item()` (walker-mirroring nav item), `wp_nav_menu_items` filter append for assigned menus, `sanirma_wc_mobile_cart_row()` drawer row, `woocommerce_add_to_cart_fragments` registration (3 badge selectors + gated subtotal — WC's own JS now refreshes every badge site-wide with zero page reloads); `header.php`/`footer.php` switched to the unified renderer; `inc/nav-walker.php` fallback shop link repaired (retired `sanirma_product` → WC `product`, /shop/ URL) + fallback appends the cart item; `footer.php` default column shop link made WC-aware; 3 new theme-settings controllers (`header_nav_cart` ON, `nav_cart_subtotal` OFF, `mmenu_cart` ON); `woo-cart.js` — fragment/updated_wc_div/updated_cart_totals listeners, pop animation, JS subtotal fallback setter; `woocommerce.css` — nav badge + subtotal + pop keyframes + drawer row styles; aria-live polite badges; version → 6.0.0-rc.2. **55 Python tests added (test_wc_badge.py) — 313 total green.** Browser-verified: add-to-cart → header+nav+bar badges and subtotal update with zero console errors, zero reloads.
- [x] **Phase G — Demo importer WC rewrite** — `assets/demo/demo-content.json`: price + salePrice (2 products) + SKU for all 10 products, nav `/products`→`/shop/`; `inc/demo-content.php`: NEW `sanirma_import_wc_product()` — post row + `_sanirma_*` meta via the shared idempotent importer, commerce data via WC CRUD (`set_regular_price/set_sale_price/set_price/set_sku/set_stock_status/set_manage_stock/set_virtual/set_catalog_visibility` + `save()`), `product_type`=simple term, Persian `product_cat` from catLabel, WC-off branch skips products with the «محصولات (نیازمند ووکامرس)» report label (retired CPT never touched), menu item «فروشگاه تجهیزات» → `wc_get_page_permalink('shop')`, WC core pages re-titled Persian while they still carry English defaults (فروشگاه/سبد خرید/تسویه حساب/حساب کاربری); `inc/nav-walker.php`: NEW `sanirma_nav_strip_wc_pages_when_off()` on `wp_nav_menu_objects` — assigned menus hide shop/cart/checkout/myaccount links while WC is off (footer.php column reuses it); `tests/php/run-demo-import.php` CLI runner; version → 6.0.0-rc.3. **60 Python tests added (test_demo_import.py) — 373 total green across 4 runs.** Browser-verified: shop shows 11 cards with prices/images/sale badges, real admin button click → «محصولات: ۱۰» notice, zero console errors. Phase E/F suites made demo-content tolerant (dynamic post/page resolvers, rc.3 pins).
- [x] **Phase G v2 — Bug-hunter pass** — strict review of Phase G code with a bug-hunter mindset; 3 production bugs found and fixed: **B1.** `woocommerce/archive-product.php` loop body gated by `if ( wc_get_loop_prop( 'total' ) )` which was always `''` because the Sanirma override never calls `woocommerce_product_loop_start()` → empty `<ul class="products grid">` despite 11 published products; guard removed (loop now matches WC stock `archive-product.php`). **B2.** `scripts/wc-toggle-light.php` updated the `active_plugins` row via PDO (to avoid `wp-load.php` OOM-kill) but skipped WC's activation/deactivation hooks → `rewrite_rules` cache stayed stale → `/shop/` resolved to the shop PAGE instead of the product post-type archive → same B1 symptom after every off→on cycle; fix: `DELETE FROM wp_options WHERE option_name = 'rewrite_rules'` after every activate/deactivate so WP regenerates them on next request. **B3.** `woocommerce/content-product.php` opened its own card `<a>` AND called `do_action('woocommerce_before_shop_loop_item')` which opens WC's nested `<a class="woocommerce-LoopProduct-link">` — invalid HTML5 (anchors cannot nest) → browsers + `html.parser` auto-close the outer anchor on the inner one, mis-nesting every subsequent `<li>` inside the first card's anchor (shop looked like 1 card to any HTML5 parser); fix: `inc/woocommerce.php::sanirma_wc_unhook_default_wrappers()` now also unhooks `woocommerce_template_loop_product_link_open` from `woocommerce_before_shop_loop_item` and `woocommerce_template_loop_product_link_close` from `woocommerce_after_shop_loop_item`. NEW `tests/python/test_phase_g_bug_hunter.py` (11 tests / 4 groups) pins each fix. version → 6.0.0-rc.4. **384 total green** across 2 full-suite runs (161 + 152 + 71).
- [x] Phase H — Documentation + package — closed 2026-09-06 as **v6.1.1** (name follows INSTALL-FA convention; supersedes the 'v6.0.0-woo' label). Verification: bump `style.css`+`functions.php`+6 test pins; targeted pytest → `test_theme_version_bumped` + `test_functions_php_version_constant` + 2× B3 source-inspection = **4 passed**; 1 env error (`test_wc_badge::test_version_bumped` — live-WC gate, see T-103); zip re-opened post-build and Version read from inside archive.
  - Evidence 2026-09-06 (user-extracted v6.1.0 package): docs updated (CHANGELOG covers 6.0.0/6.1.0/6.1.1); zip already follows H's packaging rule (root = `sanirma/`); `test_sales_team.py` header says "Phase H2 (v6.1.0)" — part of H shipped. OPEN: final package naming + 6.1.1 version bump; confirm with user before marking done.

**Next step:** await user approval to start Phase H — final docs + v6.0.0-woo package. Per-phase delivery zips (theme + git bundle + docs + tests + commands) ship from Phase F onward — Phase G v2 zip: `download/sanirma-v6.0.0-rc.4-phase-G-v2.zip`.

### T-101 — Sandbox environment setup

**Status:** [x] Complete — sandbox fully operational.

- ✅ PHP 8.3.14 built from source at `/home/z/my-project/sandbox/local/php/bin/php` (mbstring, curl, openssl, zip, sqlite3, pdo, xml, dom, etc.)
- ✅ WordPress 6.5.5 installed with SQLite backend (no MySQL/MariaDB needed!)
- ✅ WooCommerce 9.3.3 plugin installed + activated
- ✅ Sanirma theme 5.8.0 symlinked + activated
- ✅ PHP built-in server running on port 8080 with watchdog
- ✅ Test product created at http://127.0.0.1:8080/product/test-solar-panel-550w/
- ✅ Python pytest suite at `tests/python/` (20 tests, all passing)

### T-99 — Download center (preview panel)

**Status:** [x] Complete (verified: file exists at `/home/z/my-project/download/index.html`)

- HTML download center with one card per project version
- v5.8.0 zip available for download
- v6.0.0-woo card placeholder (link disabled until plan is executed)


## Done (this session)

- [x] Initialize project memory: AGENTS.md, PROJECT_MAP.md, TASKS.md, DECISIONS.md, GLOSSARY.md, SESSION_SUMMARY.md
- [x] Build PHP 8.3.14 from source with all needed extensions for WP+WC
- [x] Install WordPress 6.5.5 with SQLite backend (no MySQL needed)
- [x] Install WooCommerce 9.3.3 plugin
- [x] Activate Sanirma theme on the test site
- [x] Write 20 Python pytest smoke tests (all passing)
- [x] Update plan to v2 with user's 9 answers + 7 remaining questions
- [x] Update plan to v3 with all 7 R-question answers (gateways=ZarinPal+Melli, admin notice text=own, _test prefix, sync=yes, hide menu when WC inactive, ship Persian overrides, skip-if-no-gd)
- [x] Build Next.js preview dashboard at `src/app/page.tsx` — phase tracker, decisions log, tests grid, downloads center, worklog tail, live status
- [x] Add 5 API endpoints: `/api/status`, `/api/phases`, `/api/decisions`, `/api/tests`, `/api/downloads`
- [x] **Phase A.1** — Write `inc/woocommerce.php` skeleton with soft dependency check (`sanirma_wc_active()`) + admin notice (custom Persian wording per R2)
- [x] **Phase A.2** — Add WC theme supports in `inc/setup.php` (woocommerce, gallery zoom/lightbox/slider, dequeue WC default styles) + new `wc_*` options tab in `inc/options-schema.php` (gateways: ZarinPal, Mellat, COD, manual; sync toggle; Persian override toggle)
- [x] **Phase A.3** — Bump `style.css` Version: 5.8.0 → 6.0.0-rc.1, add `e-commerce, woocommerce` tags, mention WC integration in description. Update `SANIRMA_VERSION` constant.
- [x] **Phase A.4** — Extend `tests/python/test_smoke.py` with 15 Phase A tests across 4 classes: `TestPhaseAVersionBump`, `TestPhaseAOptionsSchema`, `TestWooCommerceSoftDependency`, `TestPhaseAThemeStaysActive`
- [x] **Phase A.5** — All 15 Phase A tests pass against live sandbox; 20 pre-existing smoke tests still pass.
- [x] **Phase A.6** — Add `wc-toggle-light.php` SQLite-direct toggle (bypasses wp-load.php to avoid OOM-killing the PHP built-in server)
- [x] Fix sandbox `router.php` to route `/wp-admin/*` through the actual wp-admin/ PHP files (was previously rendering the front-end theme for /wp-admin/ URLs)
- [x] Fix `wp-config.php` to use `127.0.0.1:8080` instead of `localhost:8080` (so httpx can follow login redirects)
- [x] **Phase D.1** — Lead pipeline in `inc/woocommerce.php`: `sanirma_wc_sync_lead_for_order()` (idempotent create-or-update), `sanirma_wc_find_lead_for_order()` (direct `$wpdb` SQL — the SQLite drop-in mistranslates `meta_value_num` and collapsed all orders onto one lead), status mapping WC→lead (pending→new, processing/on-hold→progress, completed→done, cancelled/refunded/failed→archived), `sanirma_wc_order_number()` prefix helper, HPOS deep-link helper
- [x] **Phase D.2** — Persian RTL HTML sales email `woocommerce/emails/sanirma-sales-notice.php` (items table with brands, customer card, CTA to order admin) + `sanirma_wc_send_sales_notice()` with sent-once order-meta guard
- [x] **Phase D.3** — `inc/admin/leads.php`: `order` kind (سفارش فروشگاه), سفارش column with HPOS deep-link (hidden when WC inactive), order button + total/method meta on the lead card; order leads reuse the `اقلام درخواست` items table
- [x] **Phase D.4** — 26 Persian gettext overrides (R6) with `wc_override_strings` toggle + `sanirma_wc_string_overrides` filter; `SANIRMA_MAIL_LOG` wp_mail capture for sandbox email tests
- [x] **Phase D.5** — `tests/python/test_wc_leads.py`: 34 tests in 10 groups (files+lint, status mapping unit test, lead creation, idempotency, inbox UI + deep-link, status sync incl. cancelled→archived + toggle-off, sales email content/recipient/toggle, Persian overrides + toggle, order prefix, soft dependency)
- [x] Fix test helper `set_theme_options({})` — DELETE path had no commit so cleanups rolled back silently (left stale `wc_order_prefix`); suite now also resets `sanirma_options` + product stock at module start

## Backlog / Known Issues (informational only — not yet requested)

These were observed during initialization and are noted here for the user to optionally turn into tasks later. **No action taken yet** per Orchestrator rule 5 (minimal changes) and the project initialization rule (don't start unrelated coding).

- [ ] README references `qa-*.js` test suites (16 scripts) and `_src/skill/run.js` analyzer — these are **not present** in `sanirma-v5.8.0.zip`. Decision pending from user: (a) treat as missing tooling, ignore; (b) request the user to provide them; (c) scaffold replacements.
- [ ] No `.gitignore` shipped — recommend adding one (`node_modules/`, `.DS_Store`, `*.log`) before first commit.
- [ ] No `composer.json` — PHP dependencies are absent (theme is dependency-free), but a `phpcs.xml.dist` and `php-cs-fixer` config would help with code style consistency.
- [ ] No CI config (`.github/workflows/`, `.gitlab-ci.yml`, etc.) — README implies tests run via Playwright/headless Chromium outside the repo.

## Completed in Past Sessions (before this snapshot)

_None recorded — this is the first initialization._

