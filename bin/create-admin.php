<?php
declare(strict_types=1);
/**
 * ساخت مدیر کل اولیه روی نصب تازه (بدون داده‌ی دمو):
 *   php bin/create-admin.php --username=owner --name="نام مدیر" [--email=a@b.ir] [--password=...]
 * اگر --password داده نشود، یک رمز تصادفی قوی ساخته و فقط یک‌بار نمایش داده می‌شود.
 */
require __DIR__ . '/bootstrap.php';

$opts = getopt('', ['username:', 'name:', 'email::', 'password::']);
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
$exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
$exists->execute([$opts['username']]);
if ((int)$exists->fetchColumn() > 0) {
    fwrite(STDERR, "این نام کاربری قبلاً وجود دارد.\n");
    exit(1);
}
$pdo->prepare("INSERT INTO users (full_name, username, email, password, role, is_active) VALUES (?,?,?,?, 'admin', 1)")
    ->execute([$opts['name'], $opts['username'], ($opts['email'] ?? '') ?: null, password_hash($password, PASSWORD_DEFAULT)]);
echo "مدیر کل ساخته شد.\nنام کاربری: {$opts['username']}\n" . (isset($opts['password']) ? '' : "رمز عبور: $password\n(این رمز دیگر نمایش داده نمی‌شود؛ پس از اولین ورود تغییرش دهید.)\n");
