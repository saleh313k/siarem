<?php
declare(strict_types=1);
/**
 * تنظیم/ریست رمز یک کاربر از خط فرمان:
 *   php bin/set-password.php --username=admin [--password=...]
 * بدون --password یک رمز تصادفی ساخته و فقط یک‌بار نمایش داده می‌شود.
 */
require __DIR__ . '/bootstrap.php';
$o = getopt('', ['username:', 'password::']);
if (empty($o['username'])) { fwrite(STDERR, "استفاده: php bin/set-password.php --username=NAME [--password=..]\n"); exit(1); }
$pw = $o['password'] ?? substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 14) . 'A9';
if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) { fwrite(STDERR, "رمز باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.\n"); exit(1); }
$st = Core\Migrator::connect()->prepare('UPDATE users SET password = ? WHERE username = ?');
$st->execute([password_hash($pw, PASSWORD_DEFAULT), $o['username']]);
if ($st->rowCount() === 0) { fwrite(STDERR, "کاربری با این نام یافت نشد.\n"); exit(1); }
echo "رمز تغییر کرد." . (isset($o['password']) ? '' : "\nرمز جدید: $pw") . "\n";
