<?php
declare(strict_types=1);
/**
 * تنظیم/ریست رمز یک کاربر از خط فرمان:
 *   php bin/set-password.php --username=admin [--password=...] [--tenant=slug]   (پیش‌فرض: مستأجر پیش‌فرض نصب)
 * بدون --password یک رمز تصادفی ساخته و فقط یک‌بار نمایش داده می‌شود.
 */
require __DIR__ . '/bootstrap.php';
$o = getopt('', ['username:', 'password::', 'tenant::']);
if (empty($o['username'])) { fwrite(STDERR, "استفاده: php bin/set-password.php --username=NAME [--password=..]\n"); exit(1); }
$pw = $o['password'] ?? substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 14) . 'A9';
if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) { fwrite(STDERR, "رمز باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.\n"); exit(1); }
$pdo = Core\Migrator::connect();
$tq = $pdo->prepare(isset($o['tenant']) ? 'SELECT id FROM tenants WHERE slug = ?' : 'SELECT id FROM tenants ORDER BY id LIMIT 1');
$tq->execute(isset($o['tenant']) ? [$o['tenant']] : []);
$tenantId = (int)$tq->fetchColumn();
$st = $pdo->prepare('UPDATE users SET password = ? WHERE tenant_id = ? AND username = ?');
$st->execute([password_hash($pw, PASSWORD_DEFAULT), $tenantId, $o['username']]);
if ($st->rowCount() === 0) { fwrite(STDERR, "کاربری با این نام یافت نشد.\n"); exit(1); }
echo "رمز تغییر کرد." . (isset($o['password']) ? '' : "\nرمز جدید: $pw") . "\n";
