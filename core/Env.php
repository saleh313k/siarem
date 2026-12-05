<?php
declare(strict_types=1);

namespace Core;

/**
 * خواندن فایل .env (خارج از public، در Git ردیابی نمی‌شود).
 * قالب: KEY=VALUE ، مقدارهای داخل "..." یا '...' ، خط‌های توضیح با # .
 * متغیرهای محیطی واقعی سرور بر مقدار فایل اولویت دارند.
 */
final class Env
{
    private static array $values = [];
    private static bool $loaded = false;

    public static function load(string $file): void
    {
        self::$loaded = true;
        if (!is_file($file) || !is_readable($file)) {
            return;
        }
        foreach (self::parse((string)file_get_contents($file)) as $k => $v) {
            self::$values[$k] = $v;
        }
    }

    /** تجزیه‌ی متن .env (برای تست هم استفاده می‌شود). */
    public static function parse(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v);
            if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $k)) {
                continue;
            }
            if ($v !== '' && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0] && strlen($v) >= 2) {
                $v = substr($v, 1, -1);
            } else {
                $v = trim(preg_replace('/\s+#.*$/', '', $v) ?? $v); // توضیح انتهای خط
            }
            $out[$k] = $v;
        }
        return $out;
    }

    /** مقدار را برمی‌گرداند؛ true/false/null متنی به نوع واقعی تبدیل می‌شوند. */
    public static function get(string $key, mixed $default = null): mixed
    {
        $raw = getenv($key);
        if ($raw === false) {
            $raw = self::$values[$key] ?? null;
        }
        if ($raw === null) {
            return $default;
        }
        return match (strtolower((string)$raw)) {
            'true', '(true)'   => true,
            'false', '(false)' => false,
            'null', '(null)'   => null,
            default            => $raw,
        };
    }

    /** فقط برای تست‌ها. */
    public static function set(string $key, string $value): void
    {
        self::$values[$key] = $value;
        putenv($key . '=' . $value);
    }
}
