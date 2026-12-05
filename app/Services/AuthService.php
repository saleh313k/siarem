<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Core\App;
use Core\Auth;

/**
 * Login / logout rules: password verification, inactive accounts and a
 * file-based brute-force throttle (works without extra DB tables).
 */
final class AuthService
{
    private const GENERIC_ERROR = 'نام کاربری یا رمز عبور اشتباه است.';
    /** bcrypt hash of a random string, used to equalise timing for unknown usernames. */
    private const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    private User $users;
    private JalaliDateService $dates;

    public function __construct()
    {
        $this->users = new User();
        $this->dates = JalaliDateService::instance();
    }

    /** @return array{ok:bool,message:string} */
    public function attempt(string $username, string $password, string $ip): array
    {
        $key = $this->throttleKey($username, $ip);
        if ($this->isLocked($key)) {
            AuditService::log('login.locked', null, null, [], [], $username);
            return ['ok' => false, 'message' => 'تعداد تلاش‌های ناموفق زیاد بود. چند دقیقه بعد دوباره تلاش کنید.'];
        }

        $user = $this->users->findByUsername($username);
        $hash = $user['password'] ?? self::DUMMY_HASH;
        $valid = password_verify($password, $hash);

        if ($user === null || !$valid || (int)$user['is_active'] !== 1) {
            $this->recordFailure($key);
            AuditService::log('login.failed', null, null, ['reason' => $user === null ? 'unknown_user' : ($valid ? 'inactive' : 'bad_password')], [], $username);
            return ['ok' => false, 'message' => self::GENERIC_ERROR];
        }

        $this->clearFailures($key);
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->users->setPassword((int)$user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $this->users->touchLogin((int)$user['id'], $this->dates->nowString());
        Auth::login($user);
        AuditService::log('login.success', 'user', (int)$user['id'], [], $user);
        return ['ok' => true, 'message' => ''];
    }

    public function logout(): void
    {
        AuditService::log('logout', 'user', Auth::id());
        Auth::logout();
    }

    // ------------------------------------------------------------- throttling
    private function throttleKey(string $username, string $ip): string
    {
        return BASE_PATH . '/storage/cache/login_' . hash('sha256', mb_strtolower($username) . '|' . $ip) . '.json';
    }

    private function read(string $file): array
    {
        $raw = @file_get_contents($file);
        $d = $raw ? json_decode($raw, true) : null;
        return is_array($d) ? $d : ['count' => 0, 'first' => 0];
    }

    private function isLocked(string $file): bool
    {
        $cfg = App::config('app.login_throttle', ['max_attempts' => 5, 'window' => 600]);
        $d = $this->read($file);
        return $d['count'] >= (int)$cfg['max_attempts'] && (time() - (int)$d['first']) < (int)$cfg['window'];
    }

    private function recordFailure(string $file): void
    {
        $cfg = App::config('app.login_throttle', ['max_attempts' => 5, 'window' => 600]);
        $d = $this->read($file);
        if ((time() - (int)$d['first']) >= (int)$cfg['window']) {
            $d = ['count' => 0, 'first' => time()];
        }
        $d['count']++;
        @file_put_contents($file, json_encode($d), LOCK_EX);
    }

    private function clearFailures(string $file): void
    {
        @unlink($file);
    }
}
