<?php
declare(strict_types=1);

namespace App\Services;

/**
 * محدودیت تعداد تلاش (ورود، ثبت‌نام) به‌صورت فایل‌محور در storage/cache.
 * کلید = هش مقدارهای داده‌شده؛ برای چندسروره‌ها بعداً به DB منتقل می‌شود.
 */
final class LoginThrottle
{
    public function __construct(private int $maxAttempts, private int $window, private string $prefix = 'login')
    {
    }

    public function file(string ...$parts): string
    {
        return BASE_PATH . '/storage/cache/' . $this->prefix . '_' . hash('sha256', mb_strtolower(implode('|', $parts))) . '.json';
    }

    private function read(string $file): array
    {
        $raw = @file_get_contents($file);
        $d = $raw ? json_decode($raw, true) : null;
        return is_array($d) ? $d : ['count' => 0, 'first' => 0];
    }

    public function isLocked(string $file): bool
    {
        $d = $this->read($file);
        return $d['count'] >= $this->maxAttempts && (time() - (int)$d['first']) < $this->window;
    }

    public function hit(string $file): void
    {
        $d = $this->read($file);
        if ((time() - (int)$d['first']) >= $this->window) {
            $d = ['count' => 0, 'first' => time()];
        }
        $d['count']++;
        @file_put_contents($file, json_encode($d), LOCK_EX);
    }

    public function clear(string $file): void
    {
        @unlink($file);
    }
}
