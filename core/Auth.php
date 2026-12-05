<?php
declare(strict_types=1);

namespace Core;

use App\Models\Tenant;
use App\Models\User;

/**
 * Session authentication + role based permission matrix.
 * The user row is re-read on every request so that deactivating an account
 * or changing a role takes effect immediately.
 */
final class Auth
{
    private static ?array $user = null;
    private static ?array $tenant = null;
    private static bool $resolved = false;

    /** Permission matrix. '*' = everything (admin). */
    private const PERMISSIONS = [
        'admin'   => ['*'],
        'manager' => [
            'dashboard.view', 'leads.view', 'leads.create', 'leads.edit', 'leads.delete', 'leads.assign',
            'customers.view', 'pipeline.view', 'pipeline.move',
            'followups.view', 'followups.manage', 'followups.delete', 'followups.all',
            'users.view', 'users.manage_sales', 'settings.profile',
        ],
        'sales'   => [
            'dashboard.view', 'leads.view', 'leads.create', 'leads.edit',
            'customers.view', 'pipeline.view', 'pipeline.move',
            'followups.view', 'followups.manage', 'settings.profile',
        ],
    ];

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;
        $id = Session::get('auth_user_id');
        $tid = Session::get('auth_tenant_id');
        if (!$id || !$tid) {
            return null;
        }
        // مستأجر باید وجود داشته باشد و فعال باشد؛ در غیر این صورت نشست بسته می‌شود
        $tenant = (new Tenant())->find((int)$tid);
        if ($tenant === null || $tenant['status'] !== 'active') {
            Session::clear();
            Session::flash('toast_error', 'حساب سازمان شما غیرفعال است. با پشتیبانی تماس بگیرید.');
            return null;
        }
        TenantContext::set((int)$tid);          // تنها نقطه‌ی تعیین مستأجر در درخواست‌های احرازهویت‌شده
        $user = (new User())->find((int)$id);   // find مدل، با tenant_id محدود است
        if ($user === null || (int)$user['is_active'] !== 1) {
            Session::clear();
            TenantContext::clear();
            return null;
        }
        unset($user['password']);
        self::$tenant = $tenant;
        return self::$user = $user;
    }

    /** پاک‌کردن کش کاربر جاری (برای تست‌ها). */
    public static function reset(): void
    {
        self::$user = null;
        self::$tenant = null;
        self::$resolved = false;
    }

    /** مستأجر کاربر جاری. */
    public static function tenant(): ?array
    {
        self::user();
        return self::$tenant;
    }

    public static function check(): bool { return self::user() !== null; }
    public static function id(): ?int { return self::user() ? (int)self::user()['id'] : null; }

    public static function login(array $user): void
    {
        Session::regenerate();      // prevent session fixation
        Csrf::regenerate();
        Session::set('auth_user_id', (int)$user['id']);
        Session::set('auth_tenant_id', (int)$user['tenant_id']);
        TenantContext::set((int)$user['tenant_id']);
        unset($user['password']);
        self::$user = $user;
        self::$tenant = (new Tenant())->find((int)$user['tenant_id']);
        self::$resolved = true;
    }

    public static function logout(): void
    {
        Session::clear();
        Session::regenerate();
        Csrf::regenerate();
        TenantContext::clear();
        self::$user = null;
        self::$tenant = null;
        self::$resolved = true;
    }

    public static function hasRole(string ...$roles): bool
    {
        $u = self::user();
        return $u !== null && in_array($u['role'], $roles, true);
    }

    public static function can(string $permission): bool
    {
        $u = self::user();
        if ($u === null) {
            return false;
        }
        $list = self::PERMISSIONS[$u['role']] ?? [];
        return in_array('*', $list, true) || in_array($permission, $list, true);
    }
}
