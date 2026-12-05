# راهنمای ارتقا

## قواعد
- پیش از هر ارتقا **پشتیبان کامل** بگیرید ([BACKUP.md](BACKUP.md)).
- تغییرات ساختار پایگاه‌داده فقط با فایل‌های `database/migrations/NNNN_name.sql` انجام می‌شود (غیرمخرب، یک‌بار اجرا، ثبت در `schema_migrations`).

## مراحل
1. پشتیبان‌گیری از پایگاه‌داده و پوشه‌ی پروژه (به‌ویژه `.env` و `storage/uploads`).
2. دریافت کد جدید (`git pull` یا جایگزینی فایل‌ها؛ `.env` و `storage/` را دست نزنید).
3. `php bin/migrate.php` (وضعیت: `php bin/migrate.php status`).
   - بدون CLI: فایل‌های جدید داخل `database/migrations/` را به ترتیب شماره در phpMyAdmin اجرا کنید و سپس به‌صورت دستی نسخه را ثبت کنید: `INSERT INTO schema_migrations (version) VALUES ('0003_name');`
4. پاک‌کردن کش در صورت نیاز: `storage/cache/*` (فقط فایل‌های `login_*.json`).
5. بررسی صفحه‌ی ورود، داشبورد و یک سناریوی ساده.

## ارتقا از نسخه‌ی پیش از Siarem (service_crm)
- پایگاه‌داده‌ی قدیمی با `php bin/migrate.php` بدون از دست رفتن داده به‌روز می‌شود (آزموده شده؛ جدول `audit_logs` و `schema_migrations` افزوده می‌شود).
- تنظیمات قبلی `config/app.php` (مثل `base_url`) اکنون در `.env` است: `APP_URL=/service-crm` (یا آدرس جدید). نام نشست از `SVCCRMSESS` به `SIAREMSESS` تغییر کرده؛ کاربران یک‌بار باید دوباره وارد شوند.
- نام پایگاه‌داده پیش‌فرض اکنون `siarem` است؛ اگر نام قبلی (`service_crm`) را نگه می‌دارید، `DB_NAME=service_crm` بگذارید.

## بازگشت (Rollback)
مهاجرت‌ها «رو به جلو» هستند. برای بازگشت: بازیابی پشتیبان پیش از ارتقا + بازگرداندن نسخه‌ی قبلی کد.
