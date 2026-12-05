<?php
declare(strict_types=1);

/**
 * Minimal PSR-4 style autoloader (no Composer needed on shared hosting).
 *   Core\...  -> /core/...
 *   App\...   -> /app/...
 */
spl_autoload_register(static function (string $class): void {
    $map = ['Core\\' => BASE_PATH . '/core/', 'App\\' => BASE_PATH . '/app/'];
    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

require_once BASE_PATH . '/core/helpers.php';

// پیکربندی محیطی (.env) پیش از هر چیز بارگذاری می‌شود
Core\Env::load(BASE_PATH . '/.env');
