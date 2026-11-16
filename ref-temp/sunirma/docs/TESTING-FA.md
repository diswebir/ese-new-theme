# راهنمای تست‌های خودکار سانیرما

قالب سانیرما با **۴۰۴ تست خودکار pytest** پوشش داده می‌شود که روی یک سایت وردپرس واقعی (ووکامرس فعال، SQLite) اجرا می‌شوند — نه ماک. این سند نحوهٔ اجرا، ساختار و افزودن تست را توضیح می‌دهد.

---

## راه‌اندازی سریع بستر تست

بستر آماده است (در `/home/z/my-project/sandbox/`):

```bash
# ۱) سرور تست را روشن نگه دار (keeper خودش PHP را زنده نگه می‌دارد)
setsid bash -c 'nohup python3 /home/z/my-project/scripts/server-keeper.py < /dev/null >> /home/z/my-project/sandbox/keeper-stdout.log 2>&1 &'

# ۲) سلامت بستر
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8080/   # باید 200 بدهد
```

مشخصات بستر:

| مورد | مقدار |
|---|---|
| URL | http://127.0.0.1:8080 |
| کاربر ادمین | `admin` / `sanirma123` |
| PHP | 8.3.14 (ساخته‌شده در sandbox/local) |
| وردپرس | 6.5.5 + SQLite (افزونه SQLite Integration) |
| ووکامرس | 9.3.3 |
| قالب | symlink به `workspace/sanirma` |

---

## اجرای تست‌ها

```bash
cd /home/z/my-project/workspace/sanirma/tests/python

# کل سوئیت (حدود ۵–۶ دقیقه)
python3 -m pytest -q

# یک فایل
python3 -m pytest test_sales_team.py -q

# یک تست
python3 -m pytest test_sales_team.py::TestSaveFlow::test_add_up_to_ten_people -q

# با جزئیات خطا
python3 -m pytest test_smoke.py -x -q
```

اجرای همه‌چیز (تست‌ها + اعتبارسنجی بستهٔ zip):

```bash
bash /home/z/my-project/scripts/run-all-tests.sh
```

---

## فایل‌های تست و پوشششان

| فایل | تعداد ~ | چه چیزی را تست می‌کند |
|---|---|---|
| `test_smoke.py` | ۲۵ | بالا آمدن صفحات، ادمین، منو، RTL، سبک/اسکریپت |
| `test_wc_integration.py` | ۶۰ | فروشگاه، محصول تکی، سبد، فیلدهای متا، سازگاری |
| `test_wc_checkout.py` | ۴۰ | تسویهٔ ۴ مرحله‌ای، AJAX سبد، سفارش COD، موجودی |
| `test_wc_leads.py` | ۳۵ | صندوق سرنخ‌ها، هم‌گام‌سازی سفارش→سرنخ، ایمیل فروش |
| `test_wc_badge.py` | ۲۵ | آیکون سبد، فرگمنت‌های AJAX، نوار موبایل |
| `test_seo_schema.py` | ۷۰ | دادهٔ ساخت‌یافتهٔ همهٔ نوع‌ها، متاباکس، متا تگ‌ها |
| `test_demo_import.py` | ۷۵ | درون‌ریزی: idempotency، بازنشانی، تصاویر باندل، برگه‌های WC |
| `test_phase_g_bug_hunter.py` | ۱۵ | رگرسیون باگ‌های پیدا‌شده (حلقهٔ فروشگاه خالی، لینک تودرتو و…) |
| `test_sales_team.py` | ۲۰ | **پرسنل فروش**: اسکیما، پنل، ذخیره، فرانت، ایمنی، درون‌ریزی |

---

## الگوی تست (چطور تست بنویسید)

سه ابزار اصلی در `conftest.py`:

```python
from conftest import fetch_html, php_shell   # client ادمین با fixture

def test_something(client):                    # client = بازدیدکنندهٔ ناشناس
    html = fetch_html(client, "/contact/")
    assert "sanirma-sales-card" in html

def test_admin_view(admin):                    # admin = لاگین‌شده
    html = fetch_html(admin, "/wp-admin/admin.php?page=sanirma&tab=contact")
    assert 'data-key="sales_team"' in html

def test_logic():
    out = php('require "wp-load"; echo sanirma_tel_href("0912...");')  # اجرای PHP در پروسهٔ جدا
    assert "tel:+98" in out
```

### تست ذخیرهٔ فرم (POST به پنل)

الگوی کامل در `test_sales_team.py::_save_team()`: nonce را از HTML بگیر، فیلدهای `sanirma[key]` را POST کن، بعد فرانت را دوباره بخوان و نتیجه را assert کن.

### قواعد تست خوب در این پروژه

1. **استقلال (isolation):** هر کلاس تست باید setup/teardown برای ریست گزینه‌های تغییریافته داشته باشد (`_reset_options()`).
2. **فیکسچرهای مشترک** ID ثابت دارند (مثلاً محصول تستی ID=10) — اگر محتوا را پاک می‌کنید، برش گردانید (`scripts/test-tmp/restore-fixture-product.php`).
3. **تست ایمنی (XSS/اسکیما)** برای هر ورودی کاربر اجباری است.
4. **تست رگرسیون باگ:** هر باگ واقعی که پیدا و رفع می‌شود باید تست pin داشته باشد (الگوی `test_phase_g_bug_hunter.py`).
5. **PHP در پروسهٔ جدا** (`php()` helper) برای تست توابع خالص — از state درخواست HTTP جدا می‌ماند.

---

## تست ساختار بستهٔ zip (WP-Installable)

جدا از تست‌های سایت، بستهٔ نهایی هم تست می‌شود — این تست دقیقاً منطق نصب وردپرس را شبیه‌سازی می‌کند:

```bash
bash /home/z/my-project/scripts/build-final-package.sh   # خودش اعتبارسنجی می‌کند
```

اعتبارسنجی (خلاصهٔ منطق `Theme_Upgrader::check_package` وردپرس):

1. zip باز می‌شود؛ باید دقیقاً **یک پوشه در سطح اول** باشد.
2. داخل آن پوشه باید `style.css` موجود باشد.
3. هدر style.css باید `Theme Name:` و `Version:` معتبر داشته باشد.
4. نام پوشه باید `sanirma` باشد (یکدستی).
5. هیچ فایل/پوشهٔ اضافه‌ای در **ریشهٔ zip** نباشد (فایل‌های شل‌نشده مثل `__MACOSX` یا `.DS_Store` reject می‌شوند).

> این تست بعد از فاجعهٔ v6.0.0 اضافه شد (بستهٔ نصب‌نشدنی). **هیچ بسته‌ای بدون سبز شدن این تست منتشر نمی‌شود.**

---

## CI / اجرای دوره‌ای

`scripts/run-all-tests.sh` کل چرخه را اجرا می‌کند:

1. اطمینان از زنده بودن سرور (keeper)
2. اجرای ۴۰۴ تست pytest
3. ساخت بستهٔ zip + اعتبارسنجی ساختار
4. خروجی: گزارش pass/fail + مسیر بسته

خروجی موفق: `ALL GREEN — 404 tests, package verified` در انتهای لاگ.
