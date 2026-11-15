# MASTER_PLAN.md: نقشه راه جامع و وضعیت پیشرفت فازها و تسک‌ها

> وضعیت‌ها: `[PENDING]` (در انتظار) | `[IN_PROGRESS]` (در حال اجرا) | `[TESTING]` (در حال تست) | `[PASSED]` (تایید و پاس‌شده)

---

## وضعیت کلی پیشرفت پروژه (Progress Overview)

- **فازهای تکمیل‌شده:** ۲ از ۸
- **تسک‌های تکمیل‌شده:** ۸ از ۲۴
- **پیشرفت کل:** ۳۳.۳٪

---

## Phase 1: زیرساخت هسته قالب، Autoloader و انتقال بی‌نقص Assets استاتیک (`[PASSED]`)
- [x] **Task 1.1:** ساخت اسکلت پایه قالب (`style.css`, `functions.php`, `index.php`) و معماری OOP با نیم‌اسپیس `ErfanSanat\Theme` و ثبت Theme Supportها. `[PASSED]`
- [x] **Task 1.2:** ماژول `DeBloat.php` برای حذف کامل کدهای گوتنبرگ، ایموجی‌ها، تگ‌های اضافه `wp_head` و حداکثر پرفورمنس. `[PASSED]`
- [x] **Task 1.3:** انتقال کامل Assets استاتیک (CSS, JS, Fonts, Images) به پوشه `assets/` و ایجاد کلاس `AssetManager.php` با Enqueue شرطی و نسخه‌گذاری `filemtime`. `[PASSED]`
- [x] **تست جامع پایان فاز ۱ (`run-01-tests.php`):** اجرای مجدد تمام تست‌های ۱.۱ تا ۱.۳. `[PASSED]`

---

## Phase 2: مهندسی فریم‌ورک داشبورد اختصاصی ادمین و Section Builder (`[PASSED]`)
- [x] **Task 2.1:** ساخت پنل «داشبورد اختصاصی عرفان صنعت» در پیشخوان وردپرس (`inc/Admin/ThemeOptions.php`) با ظاهری مدرن، تب‌بندی، ذخیره ایجکس، Nonce و توابع کمکی `es_option()`. `[PASSED]`
- [x] **Task 2.2:** پیاده‌سازی تب‌های مدیریتی سراسری در داشبورد (هدر، مگامنو، لوگو، نوار اعلان، فوتر، اطلاعات تماس، شبکه‌های اجتماعی، استایل‌های برند و کدهای سفارشی). `[PASSED]`
- [x] **Task 2.3:** ساخت موتور مدیریت سکشن‌های صفحات (`inc/Admin/SectionManager.php`) با قابلیت فعال/غیرفعال‌سازی، جابجایی ترتیب (Drag & Drop) و ویرایش محتوای سکشن‌ها. `[PASSED]`
- [x] **تست جامع پایان فاز ۲ (`run-02-tests.php`):** تست امنیت، ذخیره و خواندن تنظیمات، و عملکرد Section Manager. `[PASSED]`

---

## Phase 3: معماری داده‌ها، CPTها، تکسونومی‌ها و متاباکس‌های سازگار با دیتابیس زنده (`[IN_PROGRESS]`)
- [x] **Task 3.1:** ثبت کدنویسی‌شده CPT `projects`، تکسونومی‌های `project_type` و `city`، تنظیمات Rewrite برای `product_cat` و فیلترهای ستون ادمین. `[PASSED]`
- [x] **Task 3.2:** ساخت متاباکس اختصاصی محصولات (`inc/Admin/ProductMetaboxes.php`) متصل به تمامی کلیدهای دیتابیس فعلی (`gs1_id`, `zireonvan`, `english_titl`, `galerry_produ`, `true_sale`, `product-feature` و...). `[PASSED]`
- [ ] **Task 3.3:** ساخت متاباکس پروژه‌ها (`second-image` تا `six-image` با `foure-image`, `finish-pro-time`, `mortabet_mahsole_2`)، سوالات متداول دسته محصول، تگ‌های Hreflang و شمارنده بازدید. `[PENDING]`
- [ ] **Task 3.3:** ساخت متاباکس پروژه‌ها (`second-image` تا `six-image` با `foure-image`, `finish-pro-time`, `mortabet_mahsole_2`)، سوالات متداول دسته محصول، تگ‌های Hreflang و شمارنده بازدید. `[PENDING]`
- [ ] **تست جامع پایان فاز ۳ (`run-phase-03-tests.sh`):** تست یکپارچگی دیتابیس و سازگاری ۱۰۰٪ با ساختار دیتای JetEngine. `[PENDING]`

---

## Phase 4: تبدیل هدر، مگامنو، منوی موبایل و فوتر استاتیک (`[PENDING]`)
- [ ] **Task 4.1:** برش هدر دسکتاپ، هدر موبایل و فوتر استاتیک و تبدیل آن‌ها به `header.php` و `footer.php` متصل به تنظیمات داشبورد اختصاصی و تگ‌های Hreflang. `[PENDING]`
- [ ] **Task 4.2:** پیاده‌سازی Custom Nav Walkers برای `main-mega-menu`، `mobile-menu` کشویی، منوی تولیدات فوتر و منوی لندینگ. `[PENDING]`
- [ ] **تست جامع پایان فاز ۴ (`run-phase-04-tests.sh`):** مقایسه ساختار DOM خروجی با فایل استاتیک مرجع. `[PENDING]`

---

## Phase 5: تبدیل صفحه اصلی و کامپوننت‌های ماژولار (`[PENDING]`)
- [ ] **Task 5.1:** برش ۱۵ سکشن صفحه اصلی به `template-parts/home/section-*.php` و ایجاد `front-page.php` مجهز به رندر پویای `SectionManager`. `[PENDING]`
- [ ] **Task 5.2:** اتصال سکشن‌های داینامیک صفحه اصلی به کوئری‌های بهینه `WP_Query` و ساخت کارت‌های مشترک در `template-parts/cards/`. `[PENDING]`
- [ ] **تست جامع پایان فاز ۵ (`run-phase-05-tests.sh`):** تست رندر صفحه اصلی، کوئری‌ها و کارکرد تعاملی المان‌ها. `[PENDING]`

---

## Phase 6: تبدیل قالب‌های ووکامرس، محصولات تکی و آرشیو فروشگاه (`[PENDING]`)
- [ ] **Task 6.1:** پیاده‌سازی قالب تک‌محصول (`single-product.php`) متصل به گالری، ویژگی‌های `pa_*`، تکرارشونده‌ها، دکمه خرید یا استعلام و کاتالوگ PDF. `[PENDING]`
- [ ] **Task 6.2:** پیاده‌سازی صفحات آرشیو محصولات (`archive-product.php`, `taxonomy-product_cat.php`, `taxonomy-product_tag.php`) با بنر دسته‌ها و سوالات متداول. `[PENDING]`
- [ ] **Task 6.3:** تطبیق استایل‌های سبد خرید (`cart`), تسویه حساب (`checkout`) و حساب کاربری (`my-account`) با حفظ کارکرد درگاه پرداخت و ورودک. `[PENDING]`
- [ ] **تست جامع پایان فاز ۶ (`run-phase-06-tests.sh`):** تست چرخه خرید و رندر انواع محصولات ساده، متغیر و استعلامی. `[PENDING]`

---

## Phase 7: تبدیل صفحات پروژه‌ها، وبلاگ، برگه‌های عمومی و لندینگ‌ها (`[PENDING]`)
- [ ] **Task 7.1:** پیاده‌سازی صفحه تک‌پروژه (`single-projects.php`) و آرشیو پروژه‌ها (`archive-projects.php`, `taxonomy-project_type.php`, `taxonomy-city.php`). `[PENDING]`
- [ ] **Task 7.2:** پیاده‌سازی وبلاگ (`home.php`), تک‌نوشته (`single.php` با TOC و شمارنده بازدید) و صفحات `category.php`, `search.php`, `404.php`. `[PENDING]`
- [ ] **Task 7.3:** پیاده‌سازی تمپلیت‌های برگه اختصاصی برای «درباره ما»، «تماس با ما»، «مجوزها»، «سوالات متداول»، «استخدام»، «گارانتی»، لندینگ «آریا» و خدمات. `[PENDING]`
- [ ] **تست جامع پایان فاز ۷ (`run-phase-07-tests.sh`):** تست رندر کامل تمام صفحات و قالب‌های برگه. `[PENDING]`

---

## Phase 8: جایگزینی Native برای JetSearch، JetSmartFilters، فرم‌ها و ممیزی نهایی (`[PENDING]`)
- [ ] **Task 8.1:** پیاده‌سازی موتور جستجوی زنده ایجکس و فیلتر هوشمند ایجکس محصولات و پروژه‌ها (جایگزینی کامل JetSearch و JetSmartFilters). `[PENDING]`
- [ ] **Task 8.2:** ساخت سیستم مدیریت فرم‌های اختصاصی در داشبورد ادمین (فرم تماس، استعلام سریع، استخدام چندمرحله‌ای با آپلود رزومه) با امنیت کامل. `[PENDING]`
- [ ] **Task 8.3:** ممیزی نهایی سئو، پرفورمنس، استانداردهای کدنویسی، تگ‌های Hreflang و اجرای سوئیت جامع تست‌های سرتاسری (`run-all-phases-e2e.sh`). `[PENDING]`
