# STATIC_TEMPLATE_MAP.md: گزارش اسکن استاتیک و جدول نگاشت به معماری وردپرس

این مستند نتیجه اسکن جامع و تحلیل ساختاری پوشه `static-mirror/` شامل **۱۲۹ فایل HTML استاتیک**، **استایل‌های Tailwind کامپایل‌شده**، **اسکریپت‌های تعاملی Vanilla JS**، **فونت‌های محلی وزیرمتن** و **تصاویر محلی** است.

---

## ۱. آمار و تحلیل دارایی‌های استاتیک (Assets Inventory)

| نوع دارایی | تعداد | مسیر در میرور استاتیک | مقصد در قالب وردپرس | توضیحات |
| :--- | :--- | :--- | :--- | :--- |
| **فایل‌های HTML** | ۱۲۹ | `static-mirror/**/*.html` | برش به فایل‌های ساختاری پوسته | شامل صفحات اصلی، آرشیوها، سینگل‌ها و دسته‌بندی‌ها |
| **استایل‌های CSS** | ۱ | `static-mirror/assets/css/styles.css` | `assets/css/styles.css` | حجم: ۱۹۲ کیلوبایت (Tailwind CSS کامپایل شده) |
| **اسکریپت‌های JS** | ۱ | `static-mirror/assets/js/main.js` | `assets/js/main.js` | حجم: ۱۲۵ کیلوبایت (فیلتر ایجکس، تب‌ها، آکاردئون، گالری) |
| **فونت‌های WOFF2** | ۳ | `static-mirror/assets/fonts/*.woff2` | `assets/fonts/*.woff2` | فونت وزیرمتن (عربی/فارسی، لاتین، لاتین تکمیلی) |
| **تصاویر و مدیا** | ۲۱ | `static-mirror/images/**` | `assets/images/**` | تصاویر بهینه‌شده پروژه‌ها، محصولات و پوشه `pexels/` |

---

## ۲. جدول جامع نگاشت فایل‌های استاتیک به ساختار فایل‌های وردپرس

### الف) صفحات کلیدی ریشه (Root Pages)

| نام فایل استاتیک | عنوان صفحه در استاتیک | فایل معادل در قالب وردپرس | ماژول‌ها و قطعات (`template-parts`) | نحوه اتصال به دیتابیس |
| :--- | :--- | :--- | :--- | :--- |
| `index.html` | صفحه اصلی شرکت | `front-page.php` | `template-parts/home/section-*.php` (۱۵ سکشن) | کنترل کامل از طریق `SectionManager` و کوئری‌های داینامیک |
| `shop.html` / `products.html` | کاتالوگ و فروشگاه | `woocommerce/archive-product.php` | `template-parts/cards/card-product.php`, فیلتر ایجکس | حلقه پیش‌فرض ووکامرس + فیلترهای هوشمند |
| `projects.html` | آرشیو پروژه‌های نوری | `archive-projects.php` | `template-parts/cards/card-project.php`, فیلتر شهر و نوع | کوئری پست‌تایپ `projects` + فیلتر تکسونومی |
| `blog.html` | وبلاگ و مقالات تخصصی | `home.php` یا `archive.php` | `template-parts/cards/card-post.php`, سایدبار دسته‌ها | حلقه استاندارد نوشته‌های وردپرس (`post`) |
| `services.html` | خدمات تخصصی نورپردازی | `page-templates/page-services.php` | `template-parts/cards/card-service.php` | فیلدهای تکرارشونده داشبورد اختصاصی یا CPT خدمات |
| `about.html` | درباره ما و تاریخچه | `page-templates/page-about.php` | سکشن‌های درباره، افتخارات، اعضای هیئت‌مدیره | تنظیمات تب «درباره ما» در داشبورد اختصاصی |
| `contact.html` | تماس با ما و فرم استعلام | `page-templates/page-contact.php` | فرم تماس ایجکس، اطلاعات شعب، نقشه | فرم Native با ذخیره در دیتابیس + اطلاعات تماس تب عمومی |
| `faq.html` | سوالات متداول | `page-templates/page-faq.php` | آکاردئون موضوعی سوالات متداول | خواندن از تب سوالات متداول داشبورد یا ترم‌های کمکی |
| `licenses-and-honors.html`| مجوزها و افتخارات | `page-templates/page-licenses.php` | گرید گواهینامه‌ها، استانداردها و لوح‌ها | فیلد تکرارشونده Media در داشبورد اختصاصی |
| `recruitment.html` | فرصت‌های شغلی و استخدام | `page-templates/page-recruitment.php`| فرم چندمرحله‌ای ارسال رزومه | پردازش امن Native، ذخیره متقاضیان در ادمین |
| `refund_returns.html` | شرایط گارانتی و خدمات | `page-templates/page-warranty.php` | شرایط ضمانت ۲۴ ماهه، فرم استعلام گارانتی | متون قابل ویرایش در داشبورد اختصاصی |
| `cart.html` | سبد خرید | `woocommerce/cart/cart.php` | استایل‌دهی و تطبیق ساختار ووکامرس با HTML استاتیک | شورت‌کد/قالب بومی ووکامرس با کلاس‌های استاتیک |
| `checkout.html` | تسویه حساب و پیش‌فاکتور | `woocommerce/checkout/form-checkout.php`| فرم اطلاعات صورتحساب، انتخاب درگاه | هوک‌ها و فیلدهای استاندارد ووکامرس |
| `my-account.html` | پنل کاربری | `woocommerce/myaccount/my-account.php` | فرم لاگین OTP (ورودک) + تب‌های سفارشات و گارانتی | ادغام با افزونه `voorodak` و `fl-panel` |

---

### ب) صفحات اختصاصی محتوا و جزئیات (Single Pages)

| دایرکتوری در استاتیک | نمونه فایل‌ها | فایل معادل در قالب وردپرس | داده‌های متای متصل |
| :--- | :--- | :--- | :--- |
| `product/*.html` (۲۰ فایل) | `artam-light-tree.html`, `baloti-string.html`, `sun-light-32.html` | `woocommerce/single-product.php` | شناسه‌های صنعتی (`gs1_id`, `hs_id`, ...)، گالری (`galerry_produ`)، ویژگی‌ها (`pa_*`)، تکرارشونده‌ها (`product-feature`, `product-feature2_copy` با `vaule_of_variable`, `faq`, `usage_product`)، وضعیت فروش (`true_sale`) و کاتالوگ PDF |
| `projects/*.html` (۱۲ فایل جزئیات) | `esfahan-shohada-square.html`, `bridge-fullcolor-qom.html` | `single-projects.php` | گالری ۵ تایی (`second-image` تا `six-image` با `foure-image`)، تاریخ (`finish-pro-time`)، شهر (`city`)، نوع (`project_type`) و محصولات مرتبط (`mortabet_mahsole_2`) |
| `blog/*.html` (۷ فایل مقاله) | `baloti-seven-color-string.html`, `led-wall-washer-guide.html` | `single.php` | محتوای مقاله، جدول محتوا (TOC)، شمارنده بازدید (`number2-viewc`)، مقالات مرتبط و فرم دیدگاه‌ها |
| `services/*.html` (۵ فایل خدمت) | `bridge-lighting.html`, `square-lighting.html` | `page-templates/page-service-single.php` یا CPT | مشخصات فنی خدمت، پروژه‌های نمونه، فرم درخواست مشاوره |

---

### ج) صفحات آرشیو و تکسونومی‌ها (Taxonomy & Archive Pages)

| دایرکتوری در استاتیک | تعداد | نام تکسونومی در وردپرس | فایل معادل در قالب وردپرس | ویژگی‌های خاص |
| :--- | :--- | :--- | :--- | :--- |
| `product_cat/*.html` | ۱۵ فایل | `product_cat` | `taxonomy-product_cat.php` | اسلاگ `/product_cat/.../`، نمایش بنر `thumbnail`، توضیحات و آکاردئون سوالات متداول `faq` دسته |
| `project_type/*.html` | ۸ فایل | `project_type` | `taxonomy-project_type.php` | اسلاگ `/project_type/.../`، فیلتر و گرید پروژه‌های متناظر |
| `city/*.html` | ۱۰ فایل | `city` | `taxonomy-city.php` | اسلاگ `/city/.../`، نمایش پروژه‌های اجراشده در شهر مربوطه |
| `category/*.html` | ۲ فایل | `category` (دسته‌بندی وبلاگ)| `category.php` | مقالات دسته مجله و اخبار و رویدادها |

---

## ۳. نگاشت سکشن‌های صفحه اصلی (`index.html` -> `front-page.php`)

صفحه اصلی دارای **۱۵ سکشن ساختاریافته** است که به صورت قطعات ماژولار در `template-parts/home/` پیاده‌سازی شده و از طریق موتور `SectionManager` با امکان **تغییر ترتیب (Drag & Drop) و فعال/غیرفعال‌سازی** در پیشخوان ادمین رندر خواهند شد:

1. `template-parts/home/section-hero.php`: اسلایدر/بنر هیرو، تیتر اصلی («وقتی کیفیت و ماندگاری مهمه»)، شمارنده‌های دستاورد و دکمه‌های اقدام به عمل (CTA).
2. `template-parts/home/section-projects-filter.php`: نوار فیلتر تب‌بندی‌شده انواع پروژه نوری.
3. `template-parts/home/section-projects-grid.php`: گرید هوشمند کارت‌های پروژه‌های برگزیده کلان‌شهرها با لایت‌باکس.
4. `template-parts/home/section-about-intro.php`: معرفی کارخانه و سابقه ۲۵ ساله مهندسی و نوآوری.
5. `template-parts/home/section-features.php`: ویژگی‌های متمایز، تکنولوژی آب‌بندی IP68 و استانداردها.
6. `template-parts/home/section-timeline.php`: تایم‌لاین دستاوردها و تاریخچه شرکت (۱۳۸۰ تا ۱۴۰۵).
7. `template-parts/home/section-products-featured.php`: اسلایدر/گرید ویترین محصولات برگزیده و پرچمدار.
8. `template-parts/home/section-products-catalog.php`: تب‌بندی کاتالوگ جامع محصولات (درخت‌های نوری، المان‌ها، ریسه‌ها و والواشرها).
9. `template-parts/home/section-services.php`: معرفی خدمات ۵ گانه تخصصی نورپردازی معابر، پل‌ها و میادین.
10. `template-parts/home/section-standards.php`: استانداردهای فنی، مقاومت آب‌وهوایی و آزمون‌های آزمایشگاهی.
11. `template-parts/home/section-warranty-support.php`: گارانتی تعویض ۲۴ ماهه و شبکه خدمات پس از فروش سراسری.
12. `template-parts/home/section-clients.php`: لوگوی شهرداری‌ها، سازمان‌ها و مشتریان همکار در کلان‌شهرها.
13. `template-parts/home/section-blog-preview.php`: آخرین مقالات، آموزش‌ها و راهنماهای نورپردازی شهری.
14. `template-parts/home/section-contact-cta.php`: بنر فراخوان اقدام و فرم ثبت درخواست مشاوره و استعلام پروژه.
15. `template-parts/home/section-branches-info.php`: نشانی، شماره‌های تماس کارخانه اصفهان و دفتر مرکزی تهران همراه با نقشه.

---

## ۴. کامپوننت‌های اشتراکی کارت‌ها (`template-parts/cards/`)

برای رعایت اصل DRY و هماهنگی کامل فرانت‌اند، تمامی کارت‌ها به کامپوننت‌های مستقل تبدیل می‌شوند:
- `template-parts/cards/card-product.php`: کارت محصول شامل تصویر، برچسب‌های ویژگی، عنوان فارسی و انگلیسی، وضعیت استعلامی/خرید آنلاین، قیمت و دکمه مشاهده.
- `template-parts/cards/card-project.php`: کارت پروژه شامل تصویر شاخص، بج شهر، برچسب نوع پروژه، عنوان پروژه و سال اجرا.
- `template-parts/cards/card-post.php`: کارت مقاله شامل تصویر شاخص، دسته‌بندی، تاریخ انتشار شمسی، زمان مطالعه، عنوان و خلاصه متن.
- `template-parts/cards/card-service.php`: کارت خدمت شامل آیکون اختصاصی، عنوان خدمت، خلاصه توضیحات و دکمه جزئیات.
