<?php
declare(strict_types=1);

namespace Core;

use App\Models\PlatformAdmin;

/** احرازهویت مدیران پلتفرم (SaaS) — کلید نشست جدا از کاربران مستأجر؛ هیچ زمینه‌ی مستأجری ندارد. */
final class PlatformAuth
{
    private static ?array $admin = null;
    private static bool $resolved = false;

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$admin;
        }
        self::$resolved = true;
        $id = Session::get('platform_admin_id');
        if (!$id) {
            return null;
        }
        $a = (new PlatformAdmin())->find((int)$id);
        if ($a === null || (int)$a['is_active'] !== 1) {
            Session::forget('platform_admin_id');
            return null;
        }
        unset($a['password']);
        return self::$admin = $a;
    }

    public static function check(): bool { return self::user() !== null; }

    public static function login(array $admin): void
    {
        Session::regenerate();
        Csrf::regenerate();
        Session::set('platform_admin_id', (int)$admin['id']);
        unset($admin['password']);
        self::$admin = $admin;
        self::$resolved = true;
    }

    public static function logout(): void
    {
        Session::clear();
        Session::regenerate();
        Csrf::regenerate();
        self::$admin = null;
        self::$resolved = true;
    }
}
