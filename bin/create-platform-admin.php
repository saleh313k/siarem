<?php
declare(strict_types=1);
/**
 * ساخت مدیر پلتفرم (فقط برای DEPLOYMENT_MODE=saas):
 *   php bin/create-platform-admin.php --username=root --name="نام" [--email=..] [--password=...]
 */
require __DIR__ . '/bootstrap.php';
$o = getopt('', ['username:', 'name:', 'email::', 'password::']);
if (empty($o['username']) || empty($o['name'])) { fwrite(STDERR, "استفاده: php bin/create-platform-admin.php --username=root --name=\"نام\" [--email=..] [--password=..]\n"); exit(1); }
if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', (string)$o['username'])) { fwrite(STDERR, "نام کاربری نامعتبر است.\n"); exit(1); }
$pw = $o['password'] ?? substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 14) . 'A9';
if (strlen($pw) < 10 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) { fwrite(STDERR, "رمز مدیر پلتفرم باید حداقل ۱۰ کاراکتر و شامل حرف و عدد باشد.\n"); exit(1); }
$pdo = Core\Migrator::connect();
(new Core\Migrator($pdo, BASE_PATH . '/database/migrations'))->migrate();
$c = $pdo->prepare('SELECT COUNT(*) FROM platform_admins WHERE username = ?'); $c->execute([$o['username']]);
if ((int)$c->fetchColumn() > 0) { fwrite(STDERR, "این نام کاربری قبلاً وجود دارد.\n"); exit(1); }
$pdo->prepare('INSERT INTO platform_admins (full_name, username, email, password, is_active) VALUES (?,?,?,?,1)')
    ->execute([$o['name'], $o['username'], ($o['email'] ?? '') ?: null, password_hash($pw, PASSWORD_DEFAULT)]);
echo "مدیر پلتفرم ساخته شد: {$o['username']}\n" . (isset($o['password']) ? '' : "رمز عبور: $pw (فقط همین یک‌بار نمایش داده می‌شود)\n") . "ورود: /platform/login\n";
