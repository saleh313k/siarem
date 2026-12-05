<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\PlatformAdmin;
use Core\App;
use Core\PlatformAuth;

/** ورود مدیر پلتفرم (با همان محدودیت تلاش و پیام خطای یکسان). */
final class PlatformAuthService
{
    private const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    /** @return array{ok:bool,message:string} */
    public function attempt(string $username, string $password, string $ip): array
    {
        $cfg = App::config('app.login_throttle', ['max_attempts' => 5, 'window' => 600]);
        $throttle = new LoginThrottle((int)$cfg['max_attempts'], (int)$cfg['window'], 'platform');
        $key = $throttle->file($username, $ip);
        if ($throttle->isLocked($key)) {
            return ['ok' => false, 'message' => 'تعداد تلاش‌های ناموفق زیاد بود. چند دقیقه بعد دوباره تلاش کنید.'];
        }
        $admins = new PlatformAdmin();
        $admin = $admins->findByUsername($username);
        $valid = password_verify($password, $admin['password'] ?? self::DUMMY_HASH);
        if ($admin === null || !$valid || (int)$admin['is_active'] !== 1) {
            $throttle->hit($key);
            AuditService::logPlatform('platform.login_failed', null, ['username' => $username], null);
            return ['ok' => false, 'message' => 'اطلاعات ورود نادرست است.'];
        }
        $throttle->clear($key);
        $admins->touchLogin((int)$admin['id'], JalaliDateService::instance()->nowString());
        PlatformAuth::login($admin);
        AuditService::logPlatform('platform.login', null, [], $admin);
        return ['ok' => true, 'message' => ''];
    }
}
