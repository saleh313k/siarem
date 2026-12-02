<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Core\App;
use Core\Auth;
use Core\TenantContext;

/**
 * ورود/خروج کاربران مستأجر.
 * - SaaS: «کد شرکت» (slug) الزامی است و مستأجر از روی آن (فقط در سرور) تعیین می‌شود.
 * - Dedicated: مستأجر پیش‌فرض نصب به‌کار می‌رود.
 * پیام خطا عمداً یکسان است تا وجود شرکت/کاربر لو نرود.
 */
final class AuthService
{
    private const GENERIC_ERROR = 'اطلاعات ورود نادرست است.';
    /** هش bcrypt یک رشته‌ی تصادفی برای یکسان‌سازی زمان پاسخ در حالت «کاربر/شرکت ناموجود». */
    private const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    private JalaliDateService $dates;
    private LoginThrottle $throttle;

    public function __construct()
    {
        $this->dates = JalaliDateService::instance();
        $cfg = App::config('app.login_throttle', ['max_attempts' => 5, 'window' => 600]);
        $this->throttle = new LoginThrottle((int)$cfg['max_attempts'], (int)$cfg['window']);
    }

    /** @return array{ok:bool,message:string} */
    public function attempt(string $username, string $password, string $ip, ?string $tenantSlug = null): array
    {
        $slug = mb_strtolower(trim((string)$tenantSlug));
        $key = $this->throttle->file($slug, $username, $ip);

        $tenantModel = new Tenant();
        $tenant = App::config('app.deployment') === 'saas'
            ? ($slug !== '' ? $tenantModel->findBySlug($slug) : null)
            : $tenantModel->defaultTenant();
        $tenantOk = $tenant !== null && $tenant['status'] === 'active';

        if ($this->throttle->isLocked($key)) {
            $tenantOk ? TenantContext::set((int)$tenant['id']) : TenantContext::clear();   // برای ثبت لاگ در مستأجر درست
            AuditService::log('login.locked', null, null, ['tenant' => $slug], [], $username);
            TenantContext::clear();
            return ['ok' => false, 'message' => 'تعداد تلاش‌های ناموفق زیاد بود. چند دقیقه بعد دوباره تلاش کنید.'];
        }

        $user = null;
        if ($tenantOk) {
            TenantContext::set((int)$tenant['id']);
            $user = (new User())->findByUsername($username);
        } else {
            TenantContext::clear();
        }
        $valid = password_verify($password, $user['password'] ?? self::DUMMY_HASH);

        if (!$tenantOk || $user === null || !$valid || (int)$user['is_active'] !== 1) {
            $this->throttle->hit($key);
            $reason = !$tenantOk ? ($tenant === null ? 'unknown_tenant' : 'tenant_suspended') : ($user === null ? 'unknown_user' : ($valid ? 'inactive' : 'bad_password'));
            AuditService::log('login.failed', null, null, ['reason' => $reason, 'tenant' => $slug], [], $username);
            TenantContext::clear();
            return ['ok' => false, 'message' => self::GENERIC_ERROR];
        }

        $this->throttle->clear($key);
        $users = new User();
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $users->setPassword((int)$user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $users->touchLogin((int)$user['id'], $this->dates->nowString());
        Auth::login($user);
        AuditService::log('login.success', 'user', (int)$user['id'], [], $user);
        return ['ok' => true, 'message' => ''];
    }

    public function logout(): void
    {
        AuditService::log('logout', 'user', Auth::id());
        Auth::logout();
    }
}
