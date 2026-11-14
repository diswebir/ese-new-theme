# DATA_BLUEPRINT.md: مستند جامع ساختار داده‌ها و مشخصات فنی سایت عرفان صنعت اصفهان

این مستند بر اساس مشخصات فنی استخراج‌شده از دیتابیس زنده `erfansanat.com` تهیه شده و مرجع کدنویسی CPTها، تکسونومی‌ها، متاباکس‌ها و مسیرها در قالب جدید است.

---

## ۱. مشخصات محیط فنی و افزونه‌ها

- **سیستم هدف:** WordPress 7.1+ / PHP 8.4+ / WooCommerce 10.9+
- **واحد پول پیش‌فرض:** تومان (`IRT`)
- **جهت چیدمان:** راست‌چین (`is_rtl() === true`)
- **افزونه‌هایی که حذف شده و وظایف آن‌ها در قالب ادغام می‌شود:**
  - `Elementor` و `Elementor Pro`
  - `JetEngine`
  - `JetSearch`
  - `JetSmartFilters`
  - `JetTabs`
- **افزونه‌های فعال و همکار (قالب باید ۱۰۰٪ با آن‌ها سازگار باشد):**
  - `WooCommerce`
  - `Variation Swatches for WooCommerce`
  - `WPC Product Quantity for WooCommerce`
  - `SEOPress` و `SEOPress PRO` (همراه با خواندن متای قدیمی `rank_math_*`)
  - `LiteSpeed Cache`
  - `WP-Parsidate` (سازگاری با تقویم خورشیدی و اصلاح ارقام)
  - `voorodak` (سیستم ورود پیامکی OTP)
  - `fl-panel` (داشبورد کاربری سفارشی)
  - `hreflangpch`

---

## ۲. ساختار پست‌تایپ‌های سفارشی (Custom Post Types)

### الف) پست‌تایپ پروژه‌ها (`projects`)
- **ثبت در قالب:** `register_post_type('projects', ...)`
- **تنظیمات دقیق:**
  - `'public' => true`
  - `'has_archive' => true`
  - `'rewrite' => ['slug' => 'projects', 'with_front' => false]`
  - `'hierarchical' => false`
  - `'menu_icon' => 'dashicons-screenoptions'`
  - `'supports' => ['title', 'editor', 'thumbnail', 'comments', 'custom-fields', 'revisions']`
  - `'show_in_rest' => true`

### ب) پست‌تایپ محصولات ووکامرس (`product`)
- **آرشیو اصلی:** برگه با اسلاگ `shop` (آیدی `8574`)
- **پیوند یکتای سینگل محصول:** `'rewrite' => ['slug' => 'product', 'with_front' => false]` (نمونه: `https://erfansanat.com/product/artam-light-tree/`)

### ج) نوشته‌های وبلاگ (`post`) و برگه‌ها (`page`)
- **برگه اصلی (Front Page):** آیدی `8146` (اسلاگ `home`)
- **برگه وبلاگ (Blog/Posts Page):** آیدی `7426` (اسلاگ `blog`)

---

## ۳. ساختار تکسونومی‌ها (Taxonomies) و ویژگی‌ها

### الف) تکسونومی‌های پروژه‌ها:
1. **`project_type` (نوع پروژه):**
   - اتصال به: `projects`
   - `'hierarchical' => true`
   - `'rewrite' => ['slug' => 'project_type', 'with_front' => false, 'hierarchical' => false]`
   - `'show_in_rest' => true`
   - فیلتر دراپ‌داون در جدول ادمین پروژه‌ها
2. **`city` (شهر/محل پروژه):**
   - اتصال به: `projects`
   - `'hierarchical' => true`
   - `'rewrite' => ['slug' => 'city', 'with_front' => false, 'hierarchical' => false]`
   - `'show_in_rest' => true`
   - فیلتر دراپ‌داون در جدول ادمین پروژه‌ها

### ب) تکسونومی‌های محصولات ووکامرس:
1. **`product_cat` (دسته‌بندی محصولات):**
   - **اسلاگ حیاتی سئو:** `product_cat` (نه `product-category`)
   - `'with_front' => true`
   - `'hierarchical' => true`
   - *نمونه URL زنده:* `/product_cat/strings-and-lighting-decorations/`
   - *فیلدهای متای ترم دسته‌بندی:*
     - `thumbnail`: آیدی تصویر شاخص دسته (Media ID)
     - `faq`: تکرارشونده سوالات متداول با زیرفیلدهای `name_question` (عنوان) و `answer_question` (پاسخ)
2. **`product_tag` (برچسب محصولات):**
   - اسلاگ: `product-tag` با `'with_front' => false`
3. **`product_brand` (برند محصولات):**
   - سلسله‌مراتبی: `'hierarchical' => true`
4. **۱۸ ویژگی فنی محصولات (`pa_*` Attributes):**
   - `pa_after-sales-support` (خدمات پس از فروش)
   - `pa_beam-angle` (زاویه تابش)
   - `pa_body-material` (جنس بدنه)
   - `pa_brand` (برند)
   - `pa_bulb-type` (جنس حباب)
   - `pa_cable-material` (جنس سیم)
   - `pa_certifications` (گواهینامه‌ها)
   - `pa_color` (رنگ نور - پشتیبانی از نمایش رنگ swatch)
   - `pa_diameter` (قطر)
   - `pa_diffuser-color` (رنگ حباب)
   - `pa_input-voltage` (ولتاژ ورودی)
   - `pa_intensity` (شدت نور)
   - `pa_ip-rating` (درجه حفاظت IP)
   - `pa_led-chip-type` (نوع چیپ LED)
   - `pa_lifespan` (طول عمر مفید)
   - `pa_size` (طول / تراکم)
   - `pa_warranty` (گارانتی)
   - `pa_wattage` (توان مصرفی بر حسب وات)

---

## ۴. نقشه املای دقیق کلیدهای متا در دیتابیس (Database Meta Keys Map)

### الف) متادیتاهای محصول (`product`)
- **شناسه‌های کاتالوگی، صنعتی و قانونی:**
  - `gs1_id`: کد بین‌المللی GTIN / GS1
  - `national_code`: کد ملی کالا
  - `hs_id`: کد تعرفه گمرکی HS
  - `isic_id`: کد صنعتی بین‌المللی ISIC
  - `cpc_id`: کد طبقه‌بندی مرکزی محصول CPC
  - `product_id`: شناسه اختصاصی محصول
- **عناوین و وضعیت بازرگانی:**
  - `zireonvan`: زیرعنوان فارسی محصول
  - `english_titl`: عنوان انگلیسی محصول (*دقت به املای بدون e پایانی*)
  - `before-sale-c`: یادداشت/اطلاعیه پیش از خرید
  - `true_sale`: وضعیت خرید آنلاین (`"true"` = امکان خرید اینترنتی با دکمه سبد خرید، `"false"` = فقط استعلام قیمت و تماس تلفنی)
- **فایل‌ها و گالری:**
  - `product-catalog-file`: آدرس فایل PDF کاتالوگ محصول (URL)
  - `galerry_produ`: لیست آیدی‌های تصویر گالری با کاما (`"123,124,125"`) (*دقت به املای `galerry_produ`*)
  - *Fallback گالری:* پشتیبانی همزمان از `_product_image_gallery`، `gallery-filed` و `image-2` تا `image-6`
- **روابط محتوایی (Relations):**
  - `project-ids`: آرایه/JSON از شناسه‌های پست‌تایپ `projects` که این محصول در آن‌ها اجرا شده است
  - `usage_countr`: کاربردهای محصول به صورت آرایه/JSON از شناسه‌های `term_id` تکسونومی `project_type` (*دقت به املا*)
- **فیلدهای تکرارشونده (Repeaters - ذخیره سازگار با `{"item-0": {...}}` و فرمت آرایه‌ای استاندارد):**
  - `product-feature`: مشخصات محصول در صفحه تک‌محصول -> زیرفیلد: `add-new-feature`
  - `product-feature2_copy`: مشخصات دوتایی (عنوان و مقدار) -> زیرفیلدها: `add-new-feature` و `vaule_of_variable` (*دقت به املا*)
  - `usage_product`: کاربردها و زمینه‌های استفاده -> زیرفیلد: `add-new-usage`
  - `faq`: سوالات متداول محصول -> زیرفیلدها: `name_question` و `answer_question`

### ب) متادیتاهای پروژه (`projects`)
- **گالری تصاویر اختصاصی پروژه:**
  - `second-image`: آیدی تصویر شماره ۲
  - `three-image`: آیدی تصویر شماره ۳
  - `foure-image`: آیدی تصویر شماره ۴ (*دقت به املا با حرف e*)
  - `five-image`: آیدی تصویر شماره ۵
  - `six-image`: آیدی تصویر شماره ۶
- **جزئیات اجرایی:**
  - `finish-pro-time`: تاریخ تحویل و تکمیل پروژه (مانند `1404/01/01`)
  - `mortabet_mahsole_2`: آرایه/JSON از آیدی‌های پست‌تایپ `product` که در این پروژه استفاده شده‌اند

### ج) متادیتای چندزبانه (Hreflang)
- قابل استفاده روی تمام پست‌تایپ‌ها (`post`, `page`, `product`, `projects`) و تکسونومی‌ها:
  - `hrefmeta_fa`: لینک صفحه معادل به زبان فارسی
  - `hrefmeta_en`: لینک صفحه معادل به زبان انگلیسی
  - `hrefmeta_ar`: لینک صفحه معادل به زبان عربی
  - `same_key_hrefl`: کلید مشترک گروه‌بندی جهت مرتب‌سازی و شناسایی در لیست ادمین

### د) متادیتای آمار و شمارنده بازدید
- روی `post`, `projects`, `product`:
  - `number2-viewc`: تعداد بازدید ثبت‌شده (*با Fallback خواندن از `number-viewc`*)

---

## ۵. لیست برگه‌های اصلی و لندینگ‌های سایت

| عنوان برگه | شناسه (ID) | اسلاگ (Slug) | نوع قالب در وردپرس |
| :--- | :--- | :--- | :--- |
| صفحه اصلی | `8146` | `home` | `front-page.php` |
| فروشگاه و کاتالوگ محصولات | `8574` | `shop` | `archive-product.php` |
| آرشیو پروژه‌ها | `8366` | `project` | `archive-projects.php` |
| مقالات و وبلاگ | `7426` | `blog` | `home.php` / `archive.php` |
| تماس با ما | `7666` | `تماس-با-ما` | `page-templates/page-contact.php` |
| درباره ما | `7578` | `درباره-ما` | `page-templates/page-about.php` |
| مجوزها و افتخارات | `7583` | `licenses-and-honors` | `page-templates/page-licenses.php` |
| سوالات متداول | `10195` | `faq` | `page-templates/page-faq.php` |
| فرصت‌های شغلی و استخدام | `17898` | `recruitment` | `page-templates/page-recruitment.php` |
| شرایط گارانتی و خدمات | `14922` | `refund_returns` | `page-templates/page-warranty.php` |
| لندینگ درب‌بازکن آریا | `16947` | `arya` | `page-templates/page-landing-arya.php` |
| خدمات شرکت عرفان صنعت | `11984` | `smartelement` | `page-templates/page-services.php` |
| سبد خرید | - | `cart` | قالب ووکامرس `woocommerce/cart/` |
| تسویه حساب و پیش‌فاکتور | - | `checkout` | قالب ووکامرس `woocommerce/checkout/` |
| حساب کاربری | - | `my-account` | قالب ووکامرس `woocommerce/myaccount/` |

---

## ۶. موقعیت‌های ثبت منو (Menu Locations)

- `main-mega-menu`: مگامنوی چندستونه ناوبری دسکتاپ
- `mobile-menu`: منوی کشویی چندسطحی موبایل
- `tolidat-sherkat`: منوی اختصاصی محصولات و تولیدات در فوتر
- `landing`: منوی تک‌صفحه‌ای اسکرول نرم برای لندینگ‌ها (مانند آریا)
