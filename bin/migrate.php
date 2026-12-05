<?php
declare(strict_types=1);
/**
 * ابزار مهاجرت پایگاه‌داده.
 *   php bin/migrate.php            اجرای مهاجرت‌های اجرانشده
 *   php bin/migrate.php status     نمایش وضعیت
 *   php bin/migrate.php seed       بارگذاری داده‌ی دمو (فقط روی پایگاه‌داده‌ی خالی؛ با --force نادیده گرفتن)
 *   php bin/migrate.php build      بازسازی database/schema.sql از مهاجرت‌ها (برای توسعه‌دهنده)
 */
require __DIR__ . '/bootstrap.php';

use Core\Migrator;

$cmd = $argv[1] ?? 'migrate';
$pdo = Migrator::connect();
$m = new Migrator($pdo, BASE_PATH . '/database/migrations');

switch ($cmd) {
    case 'migrate':
        $done = $m->migrate();
        echo $done ? "اجرا شد:\n  " . implode("\n  ", $done) . "\n" : "پایگاه‌داده به‌روز است؛ مهاجرت جدیدی وجود ندارد.\n";
        break;
    case 'status':
        $applied = $m->applied();
        foreach ($m->available() as $v) {
            echo (in_array($v, $applied, true) ? '[اجرا شده] ' : '[در انتظار] ') . $v . "\n";
        }
        break;
    case 'seed':
        $m->migrate();
        $users = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($users > 0 && !in_array('--force', $argv, true)) {
            fwrite(STDERR, "خطا: پایگاه‌داده کاربر دارد. داده‌ی دمو فقط روی پایگاه‌داده‌ی خالی بارگذاری می‌شود.\n");
            exit(1);
        }
        foreach (Migrator::splitStatements((string)file_get_contents(BASE_PATH . '/database/seed.sql')) as $stmt) {
            $pdo->exec($stmt);
        }
        echo "داده‌ی دمو بارگذاری شد. رمزهای دمو را فوراً تغییر دهید و روی سرور تولید هرگز seed اجرا نکنید.\n";
        break;
    case 'build':
        $sql = "-- =====================================================================\n-- Siarem CRM — ساختار کامل برای «نصب تازه» (تولیدشده از database/migrations با: php bin/migrate.php build)\n"
            . "-- غیرمخرب: DROP/DELETE ندارد. در هاست اشتراکی ابتدا پایگاه‌داده را در پنل بسازید و در phpMyAdmin انتخاب کنید، سپس این فایل را Import کنید.\n"
            . "-- =====================================================================\nSET NAMES utf8mb4;\n\n"
            . "CREATE TABLE IF NOT EXISTS `schema_migrations` (\n    `version` VARCHAR(100) NOT NULL PRIMARY KEY,\n    `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
        foreach ($m->available() as $v) {
            $sql .= "-- >>> $v\n" . trim((string)file_get_contents(BASE_PATH . "/database/migrations/$v.sql")) . "\n\n";
            $sql .= "INSERT IGNORE INTO `schema_migrations` (`version`) VALUES ('$v');\n\n";
        }
        file_put_contents(BASE_PATH . '/database/schema.sql', $sql);
        echo "database/schema.sql بازسازی شد.\n";
        break;
    default:
        fwrite(STDERR, "دستور ناشناخته. گزینه‌ها: migrate | status | seed | build\n");
        exit(1);
}
