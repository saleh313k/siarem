<?php
declare(strict_types=1);
/**
 * ساخت مدیر کل اولیه روی نصب تازه (بدون داده‌ی دمو):
 *   php bin/create-admin.php --username=owner --name="نام مدیر" [--email=a@b.ir] [--password=...] [--tenant=slug]
 * بدون --tenant: مستأجر پیش‌فرض نصب (نصب اختصاصی).
 * اگر --password داده نشود، یک رمز تصادفی قوی ساخته و فقط یک‌بار نمایش داده می‌شود.
 */
require __DIR__ . '/bootstrap.php';

$opts = getopt('', ['username:', 'name:', 'email::', 'password::', 'tenant::']);
if (empty($opts['username']) || empty($opts['name'])) {
    fwrite(STDERR, "استفاده: php bin/create-admin.php --username=owner --name=\"نام مدیر\" [--email=..] [--password=..]\n");
    exit(1);
}
if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', (string)$opts['username'])) {
    fwrite(STDERR, "نام کاربری نامعتبر است (حروف انگلیسی، عدد، نقطه و زیرخط؛ ۳ تا ۵۰ کاراکتر).\n");
    exit(1);
}
$password = $opts['password'] ?? substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 14) . 'A9';
if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    fwrite(STDERR, "رمز عبور باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.\n");
    exit(1);
}
$pdo = Core\Migrator::connect();
(new Core\Migrator($pdo, BASE_PATH . '/database/migrations'))->migrate();
$tq = $pdo->prepare($opts['tenant'] ?? null ? 'SELECT id FROM tenants WHERE slug = ?' : 'SELECT id FROM tenants ORDER BY id LIMIT 1');
$tq->execute(isset($opts['tenant']) ? [$opts['tenant']] : []);
$tenantId = (int)$tq->fetchColumn();
if ($tenantId < 1) {
    fwrite(STDERR, "مستأجر پیدا نشد.\n");
    exit(1);
}
$exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE tenant_id = ? AND username = ?');
$exists->execute([$tenantId, $opts['username']]);
if ((int)$exists->fetchColumn() > 0) {
    fwrite(STDERR, "این نام کاربری قبلاً وجود دارد.\n");
    exit(1);
}
$pdo->prepare("INSERT INTO users (tenant_id, full_name, username, email, password, role, is_active) VALUES (?,?,?,?,?, 'admin', 1)")
    ->execute([$tenantId, $opts['name'], $opts['username'], ($opts['email'] ?? '') ?: null, password_hash($password, PASSWORD_DEFAULT)]);
echo "مدیر کل ساخته شد.\nنام کاربری: {$opts['username']}\n" . (isset($opts['password']) ? '' : "رمز عبور: $password\n(این رمز دیگر نمایش داده نمی‌شود؛ پس از اولین ورود تغییرش دهید.)\n");
