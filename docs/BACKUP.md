# پشتیبان‌گیری و بازیابی

> یک پشتیبان تا وقتی بازیابی‌اش آزموده نشده، پشتیبان نیست. حداقل ماهی یک‌بار بازیابی را روی یک پایگاه‌داده‌ی آزمایشی تمرین کنید.

## چه چیزهایی باید پشتیبان‌گیری شوند؟
1. **پایگاه‌داده** (مهم‌ترین).
2. فایل `.env` (در جای امن و جدا از پشتیبان عمومی).
3. `storage/uploads/` (پیوست‌ها، از فاز ۳ به بعد).
کد برنامه در Git موجود است.

## پشتیبان‌گیری
**با mysqldump (توصیه‌شده):**
```bash
mysqldump --single-transaction --routines --default-character-set=utf8mb4 -u USER -p DB_NAME | gzip > siarem-$(date +%F).sql.gz
```
**هاست اشتراکی:** phpMyAdmin ← Export ← روش «Custom»، فرمت SQL، گزینه‌ی «Add DROP TABLE» **فعال** (برای بازیابی روی پایگاه‌داده‌ی خالی/آزمایشی)، کدگذاری utf8mb4. یا از ابزار «Backup» پنل هاست استفاده کنید.

**خودکار (cron روزانه)** — نمونه:
```
15 3 * * * mysqldump --single-transaction -u USER -pPASS DB_NAME | gzip > /home/USER/backups/siarem-$(date +\%F).sql.gz && find /home/USER/backups -name 'siarem-*.sql.gz' -mtime +14 -delete
```
پشتیبان‌ها را **خارج از وب‌روت** و ترجیحاً روی یک سرور/فضای دیگر نگه دارید. رمز را در خط فرمان نگذارید؛ از فایل `~/.my.cnf` با دسترسی 600 استفاده کنید.

## بازیابی
```bash
# ۱) سرویس را موقتاً متوقف کنید (صفحه‌ی نگهداری) ۲) پایگاه‌داده‌ی خالی بسازید
gunzip -c siarem-2026-11-30.sql.gz | mysql -u USER -p DB_NAME
php bin/migrate.php status      # اطمینان از هم‌خوانی نسخه‌ی ساختار
```
سپس `.env` و `storage/uploads` را برگردانید، ورود و چند رکورد را بررسی کنید.

## نکته
فایل‌های `database/schema.sql` و `seed.sql` پشتیبان **نیستند** (ساختار تازه/داده‌ی دمو هستند).
