<?php
declare(strict_types=1);

namespace Core;

use PDO;

/**
 * اجرای مهاجرت‌های نسخه‌دار از `database/migrations/NNNN_name.sql`.
 * - نسخه‌های اجراشده در جدول `schema_migrations` ثبت می‌شوند.
 * - هر فایل فقط یک بار اجرا می‌شود؛ ترتیب = ترتیب نام فایل.
 * - فایل‌ها باید غیرمخرب و ترجیحاً idempotent باشند (CREATE TABLE IF NOT EXISTS ...).
 * توجه: DDL در MySQL تراکنشی نیست؛ در صورت خطا اجرا متوقف و فایل ناقص «ثبت‌نشده» می‌ماند.
 */
final class Migrator
{
    public function __construct(private PDO $pdo, private string $dir)
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS `schema_migrations` (
            `version` VARCHAR(100) NOT NULL PRIMARY KEY,
            `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /** اتصال خام PDO با تنظیمات config/database.php (برای CLI و تست). */
    public static function connect(): PDO
    {
        $c = App::config('database');
        $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int)$c['port'], $c['database']),
            $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('SET NAMES utf8mb4');
        return $pdo;
    }

    /** @return string[] نسخه‌های موجود روی دیسک به ترتیب */
    public function available(): array
    {
        $files = glob(rtrim($this->dir, '/') . '/*.sql') ?: [];
        sort($files, SORT_STRING);
        return array_map(static fn($f) => basename($f, '.sql'), $files);
    }

    /** @return string[] */
    public function applied(): array
    {
        return $this->pdo->query('SELECT version FROM schema_migrations ORDER BY version')->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return string[] */
    public function pending(): array
    {
        return array_values(array_diff($this->available(), $this->applied()));
    }

    /** مهاجرت‌های اجرانشده را اجرا می‌کند و فهرست نسخه‌های اجراشده را برمی‌گرداند. */
    public function migrate(): array
    {
        $done = [];
        foreach ($this->pending() as $version) {
            $sql = (string)file_get_contents(rtrim($this->dir, '/') . '/' . $version . '.sql');
            foreach (self::splitStatements($sql) as $stmt) {
                $this->pdo->exec($stmt);
            }
            $this->pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)')->execute([$version]);
            $done[] = $version;
        }
        return $done;
    }

    /** تقسیم فایل SQL به دستورها با رعایت رشته‌ها و توضیح‌ها (DELIMITER پشتیبانی نمی‌شود). */
    public static function splitStatements(string $sql): array
    {
        $out = [];
        $buf = '';
        $len = strlen($sql);
        $quote = null;
        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $sql[$i + 1] ?? '';
            if ($quote !== null) {
                $buf .= $ch;
                if ($ch === '\\' && $quote !== '`') {
                    $buf .= $next;
                    $i++;
                } elseif ($ch === $quote) {
                    if ($next === $quote) { // '' داخل رشته
                        $buf .= $next;
                        $i++;
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }
            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $quote = $ch;
                $buf .= $ch;
            } elseif (($ch === '-' && $next === '-' && (($sql[$i + 2] ?? ' ') === ' ' || ($sql[$i + 2] ?? '') === "\n" || ($sql[$i + 2] ?? '') === "\r")) || $ch === '#') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                $buf .= "\n";
            } elseif ($ch === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $len : $end + 1;
            } elseif ($ch === ';') {
                if (trim($buf) !== '') {
                    $out[] = trim($buf);
                }
                $buf = '';
            } else {
                $buf .= $ch;
            }
        }
        if (trim($buf) !== '') {
            $out[] = trim($buf);
        }
        return $out;
    }
}
