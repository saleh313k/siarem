<?php
declare(strict_types=1);

namespace Core;

/**
 * Application kernel: configuration, bootstrapping, error handling, dispatch.
 */
final class App
{
    private static array $config = [];
    private static string $basePath = '';
    private static string $currentPath = '/';
    private static array $runtime = [];

    /** Dot-notation config access: App::config('app.session.name'). */
    public static function config(string $key, mixed $default = null): mixed
    {
        $parts = explode('.', $key);
        $file  = array_shift($parts);
        if (!isset(self::$config[$file])) {
            $path = BASE_PATH . '/config/' . basename($file) . '.php';
            self::$config[$file] = is_file($path) ? (require $path) : [];
        }
        $value = self::$config[$file];
        foreach ($parts as $p) {
            if (!is_array($value) || !array_key_exists($p, $value)) {
                return $default;
            }
            $value = $value[$p];
        }
        return $value;
    }

    /** فقط برای تست‌ها: بازنویسی موقت یک مقدار پیکربندی (dot-notation). */
    public static function setConfig(string $key, mixed $value): void
    {
        $parts = explode('.', $key);
        $file = array_shift($parts);
        self::config($file);
        $ref = &self::$config[$file];
        foreach ($parts as $p) {
            $ref = &$ref[$p];
        }
        $ref = $value;
    }

    /** مقادیر زمان اجرا (مثلاً واحد پول مستأجر) که کنترلر تعیین می‌کند. */
    public static function runtime(string $key, mixed $default = null): mixed { return self::$runtime[$key] ?? $default; }
    public static function setRuntime(string $key, mixed $value): void { self::$runtime[$key] = $value; }

    /** URL path prefix of the app ('' at domain root, '/crm' in a sub-folder). */
    public static function basePath(): string { return self::$basePath; }
    public static function path(): string { return self::$currentPath; }
    public static function setCurrentPath(string $p): void { self::$currentPath = $p; }

    /** آیا درخواست (یا APP_URL پیکربندی‌شده) HTTPS است؟ هدرهای پراکسی فقط با TRUST_PROXY معتبرند. */
    public static function isHttps(): bool
    {
        if (str_starts_with(strtolower((string)self::config('app.base_url', '')), 'https://')) {
            return true;
        }
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (($_SERVER['SERVER_PORT'] ?? '') === '443') {
            return true;
        }
        return (bool)self::config('app.trust_proxy', false)
            && strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    public static function run(): void
    {
        self::boot();
        $request = Request::capture();
        self::$currentPath = $request->path();

        try {
            $router = new Router();
            (require BASE_PATH . '/routes/web.php')($router);
            $router->dispatch($request);
        } catch (HttpException $e) {
            self::renderError($e->status, $e->getMessage(), $request);
        }
    }

    private static function boot(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', self::config('app.debug') ? '1' : '0');
        ini_set('log_errors', '1');
        mb_internal_encoding('UTF-8');
        date_default_timezone_set((string)self::config('app.timezone', 'Asia/Tehran'));

        // Warnings/notices are logged, never displayed to end users.
        set_error_handler(static function (int $no, string $str, string $file, int $line): bool {
            if (!(error_reporting() & $no)) {
                return true; // suppressed with @
            }
            Logger::error("PHP[$no] $str", ['file' => basename($file), 'line' => $line]);
            return true;
        });
        set_exception_handler(static function (\Throwable $e): void {
            Logger::error(get_class($e) . ': ' . $e->getMessage(), ['file' => basename($e->getFile()), 'line' => $e->getLine()]);
            self::renderError(500, '', null, $e);
        });

        // Base path detection
        $cfg = (string)self::config('app.base_url', '');
        if ($cfg !== '') {
            $path = (string)(parse_url($cfg, PHP_URL_PATH) ?? '');
            self::$basePath = rtrim($path, '/');
        } else {
            $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
            self::$basePath = ($dir === '/' || $dir === '.' || $dir === '\\') ? '' : rtrim($dir, '/');
        }

        self::securityHeaders();
        Session::start();
    }

    private static function securityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        // No inline scripts are used anywhere, so scripts are restricted to our own origin.
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; "
            . "font-src 'self'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=15552000');
        }
    }

    /** Render an error page (generic message only — details go to the log). */
    public static function renderError(int $status, string $message, ?Request $request, ?\Throwable $e = null): void
    {
        $titles = [
            403 => 'دسترسی غیرمجاز', 404 => 'صفحه پیدا نشد', 405 => 'درخواست نامعتبر',
            419 => 'نشست منقضی شده است', 422 => 'داده‌های نامعتبر', 429 => 'تعداد درخواست‌ها زیاد است',
            500 => 'خطای داخلی سرور',
        ];
        $texts = [
            403 => 'شما اجازه دسترسی به این بخش را ندارید.',
            404 => 'صفحه‌ای که دنبال آن هستید وجود ندارد یا حذف شده است.',
            405 => 'این نوع درخواست برای این آدرس مجاز نیست.',
            419 => 'اعتبار فرم به پایان رسیده است. لطفاً صفحه را دوباره بارگذاری کنید و مجدداً تلاش کنید.',
            500 => 'متأسفانه مشکلی پیش آمد. لطفاً دوباره تلاش کنید؛ در صورت تکرار با مدیر سیستم تماس بگیرید.',
        ];
        $title = $titles[$status] ?? 'خطا';
        $text  = $message !== '' ? $message : ($texts[$status] ?? $texts[500]);

        if (!headers_sent()) {
            http_response_code($status);
        }
        if ($request !== null && $request->wantsJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'message' => $text], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            $layout = (Auth::check() && $status !== 500) ? 'main' : 'auth';
            echo View::render('errors/error', [
                'title' => $title, 'status' => $status, 'text' => $text,
                'debug' => (bool)self::config('app.debug') ? ($e?->getMessage() ?? '') : '',
            ], $layout);
        } catch (\Throwable) {
            echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>' . htmlspecialchars($title)
                . '</title><body style="font-family:sans-serif;text-align:center;padding:3rem"><h1>'
                . htmlspecialchars($title) . '</h1><p>' . htmlspecialchars($text) . '</p></body></html>';
        }
    }
}
