<?php
declare(strict_types=1);
/** راه‌انداز مشترک اسکریپت‌های خط فرمان (فقط CLI). */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/core/autoload.php';
date_default_timezone_set((string)Core\App::config('app.timezone', 'Asia/Tehran'));
