<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use Core\Auth;
use Core\Logger;

/**
 * ثبت رویدادهای حساس. شکست در ثبت لاگ هرگز نباید درخواست کاربر را خراب کند.
 * اگر داخل تراکنش فراخوانی شود، با rollback همان تراکنش لاگ هم برگشت می‌خورد (سازگاری).
 * هرگز رمز یا توکن در details ذخیره نکنید.
 */
final class AuditService
{
    /**
     * @param array<string,mixed> $details اطلاعات تکمیلی (JSON می‌شود)
     * @param array|null $actor کاربر؛ پیش‌فرض = کاربر وارد‌شده
     */
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, array $details = [], ?array $actor = null, ?string $usernameOverride = null): void
    {
        try {
            $actor ??= Auth::user();
            (new AuditLog())->create([
                'user_id'     => $actor['id'] ?? null,
                'username'    => $usernameOverride ?? ($actor['username'] ?? null),
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'ip_address'  => self::ip(),
                'user_agent'  => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null,
                'details'     => $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            ]);
        } catch (\Throwable $e) {
            Logger::error('Audit log failed: ' . $e->getMessage(), ['action' => $action]);
        }
    }

    private static function ip(): ?string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        if (\Core\App::config('app.trust_proxy', false) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $first = trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
            if (filter_var($first, FILTER_VALIDATE_IP)) {
                $ip = $first;
            }
        }
        return $ip !== '' ? mb_substr($ip, 0, 45) : null;
    }
}
