<?php
declare(strict_types=1);

namespace Core;

/**
 * مستأجر جاری درخواست. فقط سرور آن را تعیین می‌کند (از نشستِ احرازهویت‌شده)،
 * هرگز از ورودی مرورگر (فرم، query، هدر، JSON). اگر تنظیم نشده باشد، هر دسترسی به داده‌ی
 * مستأجر با استثنا متوقف می‌شود (fail closed).
 */
final class TenantContext
{
    private static ?int $id = null;

    public static function set(int $id): void
    {
        if ($id < 1) {
            throw new \InvalidArgumentException('Invalid tenant id.');
        }
        self::$id = $id;
    }

    public static function clear(): void { self::$id = null; }
    public static function has(): bool { return self::$id !== null; }

    public static function id(): int
    {
        if (self::$id === null) {
            throw new \LogicException('No tenant context: tenant-owned data cannot be accessed.');
        }
        return self::$id;
    }

    /** اجرای موقت در زمینه‌ی یک مستأجر (ساخت مستأجر، CLI، تست) و بازگردانی زمینه‌ی قبلی. */
    public static function run(int $id, callable $fn): mixed
    {
        $prev = self::$id;
        self::$id = $id;
        try {
            return $fn();
        } finally {
            self::$id = $prev;
        }
    }
}
