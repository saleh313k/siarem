<?php
declare(strict_types=1);
/**
 * اجرای تست‌ها:   php tests/run.php
 * به یک پایگاه‌دادهٔ «تست» نیاز دارد (نامش باید شامل "test" باشد؛ داده‌های جدول‌های آن پاک می‌شود).
 * متغیرها: TEST_DB_HOST, TEST_DB_PORT, TEST_DB_NAME(پیش‌فرض siarem_test), TEST_DB_USER, TEST_DB_PASS
 * (در غیر این صورت از DB_USER/DB_PASS فایل .env استفاده می‌شود)
 */
if (PHP_SAPI !== 'cli') { exit('CLI only'); }
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/core/autoload.php';

use Core\Env;

Env::set('DB_NAME', (string)(getenv('TEST_DB_NAME') ?: 'siarem_test'));
foreach (['HOST', 'PORT', 'USER', 'PASS'] as $k) {
    if (getenv("TEST_DB_$k") !== false) {
        Env::set("DB_$k", (string)getenv("TEST_DB_$k"));
    }
}
Env::set('APP_ENV', 'testing');
if (!str_contains((string)Core\App::config('database.database'), 'test')) {
    fwrite(STDERR, "ایمن‌سازی: نام پایگاه‌دادهٔ تست باید شامل «test» باشد.\n");
    exit(2);
}
date_default_timezone_set((string)Core\App::config('app.timezone'));
$_SESSION = [];
Core\TenantContext::set(1);   // مستأجر پیش‌فرض برای تست‌ها؛ تست‌های چندمستأجری خودشان تغییر می‌دهند

require __DIR__ . '/TestRunner.php';

// آماده‌سازی: مهاجرت‌ها + پاک‌سازی داده‌های تست (فقط روی DB تست)
$pdo = Core\Migrator::connect();
(new Core\Migrator($pdo, BASE_PATH . '/database/migrations'))->migrate();
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
foreach (['audit_logs', 'activities', 'follow_ups', 'leads', 'users', 'tenant_settings', 'platform_admins'] as $t) {
    $pdo->exec("TRUNCATE TABLE `$t`");
}
$pdo->exec('DELETE FROM pipeline_stages WHERE tenant_id <> 1');
$pdo->exec('DELETE FROM tenants WHERE id <> 1');
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
foreach (glob(BASE_PATH . '/storage/cache/login_*.json') ?: [] as $f) { @unlink($f); }

$t = new TestRunner();
foreach (glob(__DIR__ . '/cases/*.php') as $file) {
    (require $file)($t);
}
exit($t->summary());
