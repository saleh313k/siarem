<?php
declare(strict_types=1);

/** رانر ساده‌ی تست (بدون وابستگی). هر تست داخل یک تراکنش DB اجرا و در پایان rollback می‌شود. */
final class TestRunner
{
    public int $passed = 0;
    public int $failed = 0;
    private array $failures = [];
    private string $current = '';

    public function group(string $name): void { echo "\n$name\n"; }

    public function test(string $name, callable $fn, bool $withDb = false): void
    {
        $this->current = $name;
        $db = $withDb ? Core\Database::getInstance() : null;
        try {
            $db?->beginTransaction();
            $fn($this);
            echo "  ✔ $name\n";
            $this->passed++;
        } catch (\Throwable $e) {
            echo "  ✘ $name\n      " . get_class($e) . ': ' . $e->getMessage() . "\n";
            $this->failed++;
            $this->failures[] = $name;
        } finally {
            $db?->rollBack();
            Core\Auth::reset();
            $_SESSION = [];
            Core\TenantContext::set(1);
            Core\App::setConfig('app.deployment', 'dedicated');
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            throw new \RuntimeException(($msg ? "$msg — " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
        }
    }

    public function assertTrue(mixed $v, string $msg = ''): void { $this->assertSame(true, (bool)$v, $msg); }

    public function assertThrows(string $class, callable $fn, ?string $reason = null): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            if (!($e instanceof $class)) {
                throw new \RuntimeException("expected $class, got " . get_class($e) . ': ' . $e->getMessage());
            }
            if ($reason !== null && ($e->reason ?? null) !== $reason) {
                throw new \RuntimeException("expected reason $reason, got " . var_export($e->reason ?? null, true));
            }
            return;
        }
        throw new \RuntimeException("expected $class to be thrown");
    }

    public function summary(): int
    {
        echo "\n" . str_repeat('=', 50) . "\n";
        echo "نتیجه: {$this->passed} موفق، {$this->failed} ناموفق\n";
        foreach ($this->failures as $f) {
            echo "  ✘ $f\n";
        }
        return $this->failed === 0 ? 0 : 1;
    }
}
