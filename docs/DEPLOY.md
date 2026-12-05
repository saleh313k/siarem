# راهنمای استقرار (siarem.ir و سایر نصب‌ها)

## ۱. آماده‌سازی
1. PHP ‎8.2+ (`pdo_mysql`, `mbstring`) و MySQL/MariaDB.
2. یک پایگاه‌داده‌ی `utf8mb4_unicode_ci` و یک کاربر مخصوص آن با دسترسی کامل **فقط به همان پایگاه‌داده** بسازید.
3. فایل‌ها را روی سرور قرار دهید (Git clone یا آپلود). **فایل `.env` را هرگز در Git/آپلود عمومی نگذارید.**

## ۲. پیکربندی
```bash
cp .env.example .env
```
مقادیر پیشنهادی تولید:
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://siarem.ir
DEPLOYMENT_MODE=dedicated      # یا saas (چندمستأجری: پس از پیاده‌سازی فاز ۲)
DB_HOST=127.0.0.1  DB_NAME=...  DB_USER=...  DB_PASS=...
TRUST_PROXY=false              # فقط پشت پراکسی مورد اعتماد true
```
با `APP_URL=https://...` کوکی نشست به‌صورت خودکار `Secure` می‌شود.

## ۳. پایگاه‌داده
- **با دسترسی SSH/CLI:** `php bin/migrate.php` ؛ سپس `php bin/create-admin.php --username=... --name="..."`
- **بدون CLI (هاست اشتراکی):** در phpMyAdmin پایگاه‌داده را انتخاب و `database/schema.sql` را Import کنید (غیرمخرب است)؛ سپس مدیر اولیه را با یک دستور SQL بسازید (هش رمز را روی سیستم دیگری با `php -r 'echo password_hash("رمز",PASSWORD_DEFAULT);'` بسازید):
  ```sql
  INSERT INTO users (full_name, username, password, role, is_active) VALUES ('مدیر', 'owner', '<HASH>', 'admin', 1);
  ```
- `database/seed.sql` فقط برای دمو/توسعه است؛ **روی تولید اجرا نشود.**

## ۴. ریشه‌ی وب
- **حالت توصیه‌شده:** Document Root را روی `public/` بگذارید.
- **هاست بدون امکان تغییر Document Root:** پروژه را در زیرپوشه (مثلاً `public_html/crm`) بگذارید و `APP_URL=/crm` تنظیم کنید. `.htaccess` ریشه درخواست‌ها را به `public/` می‌فرستد و پوشه‌های `app config core database routes storage bin docs tests` هرکدام `.htaccess` «Deny all» دارند. **پس از نصب حتماً بررسی کنید** که آدرس‌های `/crm/.env`، `/crm/config/database.php` و `/crm/.git/config` خطای 403/404 می‌دهند.
- **Nginx:**
  ```nginx
  root /path/to/siarem/public;
  location / { try_files $uri /index.php?$query_string; }
  location ~ \.php$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root/index.php; fastcgi_pass unix:/run/php/php8.2-fpm.sock; }
  location ~ /\.(?!well-known) { deny all; }
  ```

## ۴.۱ حالت SaaS
`DEPLOYMENT_MODE=saas` را در `.env` بگذارید، سپس `php bin/migrate.php` و `php bin/create-platform-admin.php --username=... --name=...`. جزئیات: [MULTITENANCY.md](MULTITENANCY.md). ثبت‌نام عمومی را تا زمان افزودن کپچا/تأیید ایمیل خاموش نگه دارید (`REGISTRATION_ENABLED=false`).

## ۵. مجوز نوشتن
`storage/logs` و `storage/cache` (و در آینده `storage/uploads`) باید برای PHP قابل‌نوشتن باشند: `chmod -R 775 storage`.

## ۶. SSL
گواهی (Let's Encrypt یا پنل هاست) فعال و ریدایرکت HTTP→HTTPS انجام شود. برنامه در حالت HTTPS هدر HSTS و کوکی Secure می‌فرستد.

## ۷. XAMPP (توسعه روی ویندوز)
پوشه را در `C:\xampp\htdocs\siarem` بگذارید، در phpMyAdmin یک پایگاه‌داده بسازید و در `.env` بنویسید: `APP_URL=/siarem` ، `DB_NAME=...` ، `DB_USER=root` ، `DB_PASS=`. سپس `C:\xampp\php\php.exe bin\migrate.php` و آدرس `http://localhost/siarem/`.

## ۸. فهرست بررسی پیش از رفتن به تولید
- [ ] `APP_DEBUG=false` و `APP_ENV=production`
- [ ] هیچ حساب/رمز دموی فعالی وجود ندارد (seed اجرا نشده یا رمزها عوض شده)
- [ ] دسترسی وب به `.env`, `config`, `storage`, `.git` مسدود است (تست شده)
- [ ] SSL فعال و `APP_URL` با `https://`
- [ ] پشتیبان خودکار روزانه برقرار و **بازیابی آن آزموده شده** ([BACKUP.md](BACKUP.md))
- [ ] مدیر کل اولیه ساخته و رمز قوی تنظیم شده
