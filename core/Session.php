<?php
declare(strict_types=1);

namespace Core;

/**
 * Hardened native-session wrapper with read-once "flash" data.
 */
final class Session
{
    /** Flash data written by the PREVIOUS request (readable during this one). */
    private static array $flashNow = [];

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $cfg = App::config('app.session', []);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');

        session_name($cfg['name'] ?? 'SIAREMSESS');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => App::basePath() !== '' ? App::basePath() : '/',
            'secure'   => App::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // Idle timeout
        $idle = (int)($cfg['idle_timeout'] ?? 7200);
        if (isset($_SESSION['_last_activity']) && (time() - (int)$_SESSION['_last_activity']) > $idle) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        // سقف مطلق عمر نشست (حتی با فعالیت مداوم)
        $abs = (int)($cfg['absolute_timeout'] ?? 43200);
        if (isset($_SESSION['_started_at']) && (time() - (int)$_SESSION['_started_at']) > $abs) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['_started_at'] ??= time();
        $_SESSION['_last_activity'] = time();

        // Promote flash data: written last request -> readable now, gone next time.
        self::$flashNow = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Drop all session data but keep the session alive (used on logout). */
    public static function clear(): void
    {
        $_SESSION = ['_last_activity' => time(), '_started_at' => time()];
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'],
                'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /** Store a value for the NEXT request. */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    /** Read flash data that was stored by the previous request. */
    public static function flashed(string $key, mixed $default = null): mixed
    {
        return self::$flashNow[$key] ?? $default;
    }
}
