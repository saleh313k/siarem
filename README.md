# Siarem CRM — سیارم

سامانه‌ی مدیریت ارتباط با مشتری (CRM) فارسی و راست‌به‌چپ، ساخته‌شده با **PHP 8.2+ خالص (MVC سفارشی)** و **MySQL/MariaDB**؛ بدون فریمورک، بدون ORM، و سازگار با هاست اشتراکی Apache (بدون نیاز به Composer، Node یا Docker).

- دامنه: <https://siarem.ir> · مخزن: <https://github.com/saleh313k/siarem>
- مدل ارائه: SaaS چندمستأجری **و** نصب اختصاصی — با یک کد مشترک (وضعیت پیاده‌سازی: [docs/ROADMAP.md](docs/ROADMAP.md))

> **وضعیت صادقانه:** فاز ۱ (پایداری هسته) و فاز ۲ (چندمستأجری) انجام شده‌اند. گسترش CRM، یکپارچه‌سازی‌ها، پلن/پرداخت و مجوزدهی نصب اختصاصی هنوز پیاده‌سازی نشده‌اند؛ محدودیت‌های فاز ۲ در [docs/MULTITENANCY.md](docs/MULTITENANCY.md) §۵ آمده است.

## امکانات فعلی
**چندمستأجری:** حالت SaaS (کد شرکت، پنل پلتفرم، تعلیق/فعال‌سازی، ثبت‌نام اختیاری) و حالت نصب اختصاصی با یک کد؛ ایزوله‌سازی سرور‌محور + کلیدهای خارجی مرکب.

داشبورد آماری و نمودارها · سرنخ‌ها (CRUD، جست‌وجو، فیلتر، مرتب‌سازی) · مشتریان · قیف فروش بصری (کشیدن‌ورها) · پیگیری‌ها و یادآوری · تاریخچه‌ی فعالیت · کاربران و نقش‌ها (مدیر کل/مدیر فروش/کارشناس) · **لاگ ممیزی** · تاریخ شمسی (ذخیره‌ی میلادی) · فونت وزیرمتن.

## نیازمندی‌ها
PHP ‎8.2+ با افزونه‌های `pdo_mysql` و `mbstring` · MySQL ‎8+ یا MariaDB ‎10.4+ · Apache با `mod_rewrite` (راهنمای Nginx در [docs/DEPLOY.md](docs/DEPLOY.md)).

## نصب سریع
```bash
cp .env.example .env            # سپس مقدارها (DB_*، APP_URL، ...) را ویرایش کنید
php bin/migrate.php             # ساخت/به‌روزرسانی جدول‌ها (غیرمخرب)
php bin/create-admin.php --username=owner --name="نام مدیر"   # ساخت مدیر کل اولیه (رمز تصادفی چاپ می‌شود)
# حالت SaaS: DEPLOYMENT_MODE=saas در .env و php bin/create-platform-admin.php --username=root --name="..."
```
سپس ریشه‌ی وب را روی پوشه‌ی `public/` بگذارید. جزئیات (هاست اشتراکی بدون CLI، XAMPP، Nginx، SSL): [docs/DEPLOY.md](docs/DEPLOY.md).

برای توسعه/دمو (فقط روی پایگاه‌داده‌ی **خالی** و هرگز روی تولید):
```bash
php bin/migrate.php seed        # کاربران و داده‌ی نمونه
php -S 127.0.0.1:8080 -t public
```
رمز حساب‌های دمو در مخزن ذخیره نمی‌شود؛ با `php bin/set-password.php --username=admin` رمز دلخواه بگذارید.

## پیکربندی
همه‌ی تنظیمات محیطی در فایل `.env` است (در Git ردیابی نمی‌شود). الگوی کامل: `.env.example`. مهم‌ها: `APP_URL`, `APP_ENV`, `APP_DEBUG` (در تولید `false`), `DEPLOYMENT_MODE` (`dedicated|saas`), `DB_*`, `TRUST_PROXY`.

## ساختار پروژه
```
public/            تنها پوشه‌ی قابل‌دسترس از وب (front controller: index.php)
core/              هسته: Router، View، Database(PDO)، Auth، Validator، Csrf، Session، Env، Migrator ...
app/Controllers    کنترلرها (نازک)      app/Services    قوانین کسب‌وکار (تراکنش‌ها)
app/Models         تمام SQL فقط اینجا   app/Views       قالب‌ها (بدون SQL، خروجی escape‌شده)
config/            پیکربندی (از .env می‌خواند)      routes/   مسیرها
database/          schema.sql ، seed.sql (دمو) ، migrations/
bin/               ابزارهای CLI: migrate، create-admin، set-password
tests/             تست‌های خودکار     docs/   مستندات فارسی
```

## تست‌ها
```bash
# ساخت یک پایگاه‌داده‌ی تست (نامش باید شامل «test» باشد) و اجرای تست‌ها:
TEST_DB_NAME=siarem_test TEST_DB_USER=... TEST_DB_PASS=... php tests/run.php     # تست واحد + یکپارچگی + ایزوله‌سازی مستأجر (۳۹ تست)
PLATFORM_USER=... PLATFORM_PW=... tests/tenant_isolation_http.sh http://127.0.0.1:8082   # سرور با DEPLOYMENT_MODE=saas؛ ۳۵ بررسی حمله‌ی بین‌مستأجری
php tests/jalali_test.php                                                         # تبدیل تاریخ شمسی
SMOKE_ADMIN_PW=... SMOKE_MANAGER_PW=... SMOKE_SALES_PW=... tests/smoke_test.sh http://127.0.0.1:8080
```

## مستندات
[ممیزی فنی](docs/AUDIT.md) · [چندمستأجری](docs/MULTITENANCY.md) · [استقرار](docs/DEPLOY.md) · [ارتقا](docs/UPGRADE.md) · [پشتیبان‌گیری و بازیابی](docs/BACKUP.md) · [نقشه‌ی راه](docs/ROADMAP.md)

## مجوزهای شخص ثالث
Bootstrap 5.3 (MIT)، Bootstrap Icons (MIT)، Chart.js 4 (MIT)، وزیرمتن (SIL OFL 1.1) — فایل‌های مجوز کنار دارایی‌ها در `public/assets/vendor/` است.
