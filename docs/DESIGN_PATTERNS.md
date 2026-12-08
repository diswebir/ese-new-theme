---
id: design-patterns
type: module-design
status: draft
title: حافظه الگوهای طراحی UI تأییدشده قالب
parent: architecture
tags: [ui, css, design-memory]
---

# DESIGN_PATTERNS.md — حافظه الگوهای طراحی رابط کاربری قالب عرفان صنعت (`ese-new-theme`)

این سند الگوهای بصری تأییدشده‌ی پروژه را با توکن‌ها، ساختار HTML/SVG و CSS دقیق ثبت می‌کند تا در بخش‌های جدید یا بازطراحی‌ها عیناً بازاستفاده شوند.

---

## ۱. قاب کارت موزه‌ای اسلایدر و نمایشگر پروژه («Clean Museum Frame Card + S-Curve Fillet Notch»)

- **مرجع زنده:** صفحه فروشگاه (`/shop/`) — اسلایدر «آخرین پروژه‌های اجراشده عرفان صنعت»
- **فایل‌های منبع:**
  - مارکاپ: `woocommerce/archive-product.php` (خطوط `334–415`)
  - استایل: `assets/css/woocommerce-custom.css` (خطوط `4884–5178`)
  - کامیت مرجع: `940fef4` (`UI: polish shop hero curved dots notch...`)

### الف) ساختار و زیبایی‌شناسی قاب بیرونی (Clean Museum Frame)

1. **کارت بیرونی (`.es-shop-hero__frame.ese-cat-hero-card`):**
   - پس‌زمینه سفید خالص (`#ffffff`) با حاشیه ظریف `1px solid #e2e8f0` (هاور: `#cbd5e1`).
   - گوشه‌های نرم `border-radius: 1.25rem` (`20px`) و پدینگ قاب `0.625rem` (`10px`) مثل قاب عکس گالری/موزه‌ای.
   - سایه‌ی کم‌عمق و تمیز: `0 12px 32px -18px rgba(15, 23, 42, 0.14)` (بدون جابه‌جایی `transform` روی هاور).
2. **ویوپورت تصویر (`.es-shop-hero__img-wrap`):**
   - نسبت تصویر `aspect-ratio: 16 / 10`، `border-radius: 0.875rem` (`14px`)، `overflow: hidden`، پس‌زمینه `#f1f5f9`.
   - **حاشیه داخلی پیوسته روی تصویر (`::after`):** یک لایه `pointer-events: none` با `inset: 0; border-radius: inherit; border: 1px solid #cbd5e1; z-index: 3;` روی تصویر قرار می‌گیرد تا خط مرزی تصویر دقیقاً با خط بالای ناچ (`#cbd5e1`) هم‌جنس و یکپارچه دیده شود.
3. **فلش‌های ناوبری (`.es-shop-slider__arrow`):**
   - دایره `34×34px` (`border-radius: 9999px`)، پس‌زمینه نیمه‌شفاف شیشه‌ای `rgba(255, 255, 255, 0.9)` با `backdrop-filter: blur(6px)`، حاشیه `1px solid rgba(226, 232, 240, 0.92)` و آیکون `#0f172a` (هاور: `#047857`).
4. **نوار کپشن و دکمه اقدام پایین قاب (`.es-shop-hero__cap`):**
   - چیدمان Flex دوطرفه (`justify-content: space-between; gap: 0.75rem; padding: 0.7rem 0.4rem 0.2rem`).
   - عنوان بولد (`0.8125rem`, `font-weight: 800`, `#0f172a`, هاور `#047857`) و زیرعنوان سال/توضیح (`0.72rem`, `font-weight: 600`, `#64748b`).
   - دکمه ثانویه کاتالوگ (`.es-shop-hero__catalog-btn`): تم سبز زمردی ملایم (`background: #ecfdf5`, `border: 1px solid #a7f3d0`, `color: #065f46`, `border-radius: 0.625rem`, `min-height: 36px`) که در هاور به `#047857` با متن سفید تبدیل می‌شود.

---

### ب) الگوی خم اطراف نقطه‌ها («Curved Dots Notch / S-Curve Fillet»)

- **نام در کدبیس:** `dots-fillet` (`.es-shop-hero__dots-dock` + `.es-shop-hero__dots` + `.es-shop-hero__dots-fillet--left / --right`)
- **نام‌های استاندارد UI/UX:**
  - **S-Curve Fillet Notch** (ناچِ خم‌دار با فیلت Sشکل)
  - **Inverted Corner Radius / Concave Outer Fillet** (شعاع گوشه معکوس / فیلت مقعر بیرونی)
  - **Docked Pill Notch** (زبانه‌ی کپسولی چسبیده به کف قاب)

#### چگونگی ساخت دقیق خم:
این خم با CSS `border-radius` ساده قابل ساخت نیست (چون ترکیب گوشه محدب در بالا و گوشه مقعر در پایین است). در عوض از **دو SVG هم‌ارتفاع با داک** در چپ و راست استفاده می‌شود که با **منحنی بزیه مکعبی (Cubic Bézier S-Curve)** خط بالای داک (`y = 0.5`) را به‌صورت پیوسته به لبه‌ی پایین قاب (`y = 25.5`) می‌رساند:

- **نکته کلیدی پیاده‌سازی:**
  1. عرض SVG در موبایل `28px` با آفست `-27px` و در `>=640px` برابر `36px` با آفست `-35px` است — یعنی **۱ پیکسل همپوشانی عمدی** روی بدنه سفید داک تا هیچ درز ساب‌پیکسلی (subpixel gap) بین SVG و پس‌زمینه `#ffffff` دیده نشود.
  2. روی `<path>` خط حاشیه، ویژگی `vector-effect="non-scaling-stroke"` گذاشته شده تا با وجود `preserveAspectRatio="none"` ضخامت `stroke-width: 1px` دفرمه نشود.
  3. رنگ `#cbd5e1` هم در `border-top` داک، هم در `stroke` فایلِت‌ها و هم در `::after` تصویر یکسان است تا کل کادر یک تکه واحد به نظر برسد.
  4. برای سایه بیرونیِ پیوسته دور کل داک و فیلت‌ها از `filter: drop-shadow(0 -2px 8px rgba(15, 23, 42, 0.08))` روی `.es-shop-hero__dots` استفاده شده است (نه `box-shadow`، چون `drop-shadow` شکل واقعی SVGهای چسبیده را هم دنبال می‌کند).

#### کد مرجع HTML/SVG (قابل کپی و استفاده مجدد):

```html
<div class="es-shop-hero__dots-dock">
    <div class="es-shop-hero__dots" role="tablist" aria-label="اسلایدهای پروژه‌های اخیر">
        <svg viewBox="0 0 36 26" preserveAspectRatio="none" aria-hidden="true" class="es-shop-hero__dots-fillet es-shop-hero__dots-fillet--left">
            <path class="es-shop-hero__dots-fillet-fill" d="M 36 0.5 C 18.72 0.5, 17.28 25.5, 0 25.5 L 0 26 L 36 26 Z"></path>
            <path class="es-shop-hero__dots-fillet-stroke" d="M 36 0.5 C 18.72 0.5, 17.28 25.5, 0 25.5" fill="none" vector-effect="non-scaling-stroke"></path>
        </svg>
        <svg viewBox="0 0 36 26" preserveAspectRatio="none" aria-hidden="true" class="es-shop-hero__dots-fillet es-shop-hero__dots-fillet--right">
            <path class="es-shop-hero__dots-fillet-fill" d="M 0 0.5 C 17.28 0.5, 18.72 25.5, 36 25.5 L 36 26 L 0 26 Z"></path>
            <path class="es-shop-hero__dots-fillet-stroke" d="M 0 0.5 C 17.28 0.5, 18.72 25.5, 36 25.5" fill="none" vector-effect="non-scaling-stroke"></path>
        </svg>
        <!-- دکمه‌های دات اسلایدر -->
    </div>
</div>
```

#### کد مرجع CSS:

```css
.es-shop-hero__dots-dock {
    position: absolute;
    inset-inline: 0;
    bottom: 0;
    z-index: 5;
    display: flex;
    justify-content: center;
    pointer-events: none;
}

.es-shop-hero__dots {
    position: relative;
    pointer-events: auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: max-content;
    height: 26px;
    gap: 0.1rem;
    padding: 2px 0.5rem 0;
    background-color: #ffffff;
    border-top: 1px solid #cbd5e1;
    filter: drop-shadow(0 -2px 8px rgba(15, 23, 42, 0.08));
}

.es-shop-hero__dots-fillet {
    position: absolute;
    top: 0;
    bottom: 0;
    width: 28px;
    height: 100%;
    pointer-events: none;
    z-index: 1;
}

.es-shop-hero__dots-fillet--left { left: -27px; right: auto; }
.es-shop-hero__dots-fillet--right { right: -27px; left: auto; }

@media (min-width: 640px) {
    .es-shop-hero__dots { padding-inline: 0.625rem; }
    .es-shop-hero__dots-fillet { width: 36px; }
    .es-shop-hero__dots-fillet--left { left: -35px; }
    .es-shop-hero__dots-fillet--right { right: -35px; }
}

.es-shop-hero__dots-fillet-fill { fill: #ffffff; }
.es-shop-hero__dots-fillet-stroke { stroke: #cbd5e1; stroke-width: 1px; }

/* دات فعال کپسولی سبز زمردی */
.es-shop-hero__dot span {
    width: 6px;
    height: 6px;
    border-radius: 9999px;
    background-color: #cbd5e1;
    transition: width 0.28s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.22s ease;
}
.es-shop-hero__dot.is-active span {
    width: 16px;
    background-color: #047857;
}
```

---

## ۲. الگوی استاندارد بخش سوالات متداول (Standard FAQ Accordion Pattern)

- **مرجع رسمی:** `template-parts/product/faq.php` (و پیاده‌سازی‌شده در `woocommerce/archive-product.php`)
- **اسکریپت مشترک:** `assets/js/main.js` (از طریق `[data-faq-list="true"]`، `[data-faq-toggle]`، `[data-faq-icon]`، `[data-faq-body]`)
- **اجزای الزامی استایل:**
  - کانتینر سفید: `rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8 lg:p-10`
  - هدر دوقسمتی با `border-b border-slate-100 pb-6`:
    - سمت راست: آیکون مربعی `h-12 w-12 rounded-2xl border border-emerald-100 bg-emerald-50 text-emerald-700` + کیکر با نقطه سبز (`راهنمای خریداران و کارفرمایان`) + تیتر `text-xl font-black text-slate-900 sm:text-2xl` + زیرعنوان کوتاه.
    - سمت چپ: بج کپسولی تعداد سوالات (`rounded-full border border-emerald-100 bg-emerald-50/70 px-3.5 py-1.5 text-xs font-bold text-emerald-900`).
  - آیتم‌های آکاردئون (`.es-faq-item` داخل `divide-y divide-slate-100`):
    - آیتم اول به‌صورت پیش‌فرض باز (`aria-expanded="true"`, `block`).
    - دکمه `+` (`h-8 w-8 rounded-xl`) در حالت بسته: `bg-emerald-50 text-emerald-700` و در حالت باز: `bg-emerald-800 text-white rotate-45 shadow-sm`.
    - باکس پاسخ (`.es-faq-ans-box`): `rounded-2xl bg-emerald-50/50 px-5 py-4 text-slate-700` با فونت `text-[14px] leading-8 sm:text-[15px]`.

---

## ۳. کارت‌های محصول `style-1` و `style-2` — طراحی عمداً مینیمال (`WOO-18`)

- **مرجع:** `template-parts/cards/card-product.php` (خطوط `473–550`)
- **تصمیم تاییدشده کاربر (۲۰۲۶-۱۲-۰۸):** سبک‌های **`style-1`** (تیره صنعتی) و **`style-2`** (شیشه‌ای مینیمال) به‌صورت **عمداً مینیمال** طراحی شده‌اند. نبود بج «ناموجود»، نبود بج «درصد تخفیف» و عدم جایگزینی متن مخفی قیمت (`shop_hide_price_text`) در این دو سبک **باگ نیست** و نباید با اضافه‌کردن بج‌های شلوغ تغییر داده شود (برخلاف سبک‌های کامل‌تر `card-1..10`).
