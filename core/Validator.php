<?php
declare(strict_types=1);

namespace Core;

use App\Services\JalaliDateService;

/**
 * Server-side validator with Persian messages.
 *
 * Rules (pipe separated): required, nullable, string, min:N, max:N, email,
 * numeric, integer, in:a,b,c, phone, jdate, jdatetime, username, strong_password,
 * unique:table,column[,exceptId], exists:table,column, confirmed, boolean.
 * Persian/Arabic digits are normalised to ASCII for numeric-like rules.
 */
final class Validator
{
    /** جدول‌های متعلق به مستأجر: قاعده‌های unique/exists خودکار با tenant_id جاری محدود می‌شوند. */
    private const TENANT_TABLES = ['users', 'leads', 'follow_ups', 'activities', 'pipeline_stages'];

    private array $errors = [];
    private array $validated = [];

    private function __construct(private array $data, private array $rules, private array $labels)
    {
        $this->run();
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        return new self($data, $rules, $labels);
    }

    public function fails(): bool { return $this->errors !== []; }
    public function errors(): array { return $this->errors; }
    public function validated(): array { return $this->validated; }

    private function run(): void
    {
        $dates = JalaliDateService::instance();

        foreach ($this->rules as $field => $ruleSet) {
            $rules = is_array($ruleSet) ? $ruleSet : explode('|', $ruleSet);
            $names = array_map(static fn($r) => explode(':', $r, 2)[0], $rules);
            $value = $this->data[$field] ?? null;

            if (is_string($value)) {
                $value = trim($value);
                $value = preg_replace('/[\x{200C}\x{200B}\x{200E}\x{200F}]+$/u', '', $value) ?? $value; // stray invisible chars
            }
            if (is_string($value) && array_intersect($names, ['numeric', 'integer', 'phone', 'jdate', 'jdatetime', 'boolean'])) {
                $value = $dates->latinDigits($value);
            }
            if (is_string($value) && array_intersect($names, ['numeric', 'integer'])) {
                $value = str_replace([',', '٬', ' ', "\u{00A0}"], '', $value);
            }
            if (is_string($value) && in_array('phone', $names, true)) {
                $value = preg_replace('/[\s\-\(\)]+/', '', $value) ?? $value;
                $value = preg_replace('/^(\+98|0098)/', '0', $value) ?? $value;
                if (preg_match('/^9\d{9}$/', $value)) {
                    $value = '0' . $value;
                }
            }
            if (is_string($value) && in_array('email', $names, true)) {
                $value = mb_strtolower($value);
            }

            $empty = $value === null || $value === '';
            if ($empty) {
                if (in_array('required', $names, true)) {
                    $this->fail($field, 'required');
                } else {
                    $this->validated[$field] = null;
                }
                continue;
            }

            $numeric = (bool)array_intersect($names, ['numeric', 'integer']);
            $ok = true;
            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, '');
                if (!$this->check($name, $arg, $field, $value, $numeric, $dates)) {
                    $ok = false;
                    break; // report the first failing rule per field
                }
            }
            if ($ok) {
                $this->validated[$field] = $value;
            }
        }
    }

    private function check(string $rule, string $arg, string $field, mixed $value, bool $numeric, JalaliDateService $dates): bool
    {
        switch ($rule) {
            case 'required': case 'nullable': case 'string':
                return true;
            case 'min':
                $bad = $numeric ? (float)$value < (float)$arg : mb_strlen((string)$value) < (int)$arg;
                return $bad ? $this->fail($field, $numeric ? 'min_num' : 'min', ['n' => $arg]) : true;
            case 'max':
                $bad = $numeric ? (float)$value > (float)$arg : mb_strlen((string)$value) > (int)$arg;
                return $bad ? $this->fail($field, $numeric ? 'max_num' : 'max', ['n' => $arg]) : true;
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) ? true : $this->fail($field, 'email');
            case 'numeric':
                return is_numeric($value) ? true : $this->fail($field, 'numeric');
            case 'integer':
                return preg_match('/^-?\d+$/', (string)$value) ? true : $this->fail($field, 'integer');
            case 'boolean':
                return in_array((string)$value, ['0', '1'], true) ? true : $this->fail($field, 'invalid');
            case 'in':
                return in_array((string)$value, explode(',', $arg), true) ? true : $this->fail($field, 'invalid');
            case 'phone':
                return preg_match('/^0\d{9,10}$/', (string)$value) ? true : $this->fail($field, 'phone');
            case 'jdate':
                return $dates->parseJalaliInput((string)$value, false) !== null ? true : $this->fail($field, 'jdate');
            case 'jdatetime':
                return $dates->parseJalaliInput((string)$value, true) !== null ? true : $this->fail($field, 'jdatetime');
            case 'username':
                return preg_match('/^[A-Za-z0-9_.]{3,50}$/', (string)$value) ? true : $this->fail($field, 'username');
            case 'strong_password':
                return (mb_strlen((string)$value) >= 8 && preg_match('/[A-Za-z]/', (string)$value) && preg_match('/\d/', (string)$value))
                    ? true : $this->fail($field, 'strong_password');
            case 'confirmed':
                return ($this->data[$field . '_confirmation'] ?? null) === $value ? true : $this->fail($field, 'confirmed');
            case 'unique':
                [$table, $col, $except] = array_pad(explode(',', $arg), 3, '');
                $this->assertIdent($table, $col);
                $sql = "SELECT COUNT(*) FROM `$table` WHERE `$col` = ?";
                $params = [$value];
                if (in_array($table, self::TENANT_TABLES, true)) {
                    $sql .= ' AND tenant_id = ?';
                    $params[] = TenantContext::id();   // بدون زمینه‌ی مستأجر استثنا می‌دهد (fail closed)
                }
                if ($except !== '') {
                    $sql .= ' AND id <> ?';
                    $params[] = (int)$except;
                }
                return (int)Database::getInstance()->fetchColumn($sql, $params) === 0 ? true : $this->fail($field, 'unique');
            case 'exists':
                [$table, $col] = array_pad(explode(',', $arg), 2, 'id');
                $this->assertIdent($table, $col);
                $sql = "SELECT COUNT(*) FROM `$table` WHERE `$col` = ?";
                $params = [$value];
                if (in_array($table, self::TENANT_TABLES, true)) {
                    $sql .= ' AND tenant_id = ?';
                    $params[] = TenantContext::id();
                }
                return (int)Database::getInstance()->fetchColumn($sql, $params) > 0
                    ? true : $this->fail($field, 'invalid');
        }
        throw new \InvalidArgumentException("Unknown validation rule: $rule");
    }

    private function assertIdent(string ...$names): void
    {
        foreach ($names as $n) {
            if (!preg_match('/^\w+$/', $n)) {
                throw new \InvalidArgumentException('Invalid identifier in validation rule.');
            }
        }
    }

    private function fail(string $field, string $type, array $vars = []): bool
    {
        $label = $this->labels[$field] ?? $field;
        $messages = [
            'required'        => "«{$label}» الزامی است.",
            'min'             => "«{$label}» باید حداقل " . ($vars['n'] ?? '') . ' کاراکتر باشد.',
            'max'             => "«{$label}» نباید بیشتر از " . ($vars['n'] ?? '') . ' کاراکتر باشد.',
            'min_num'         => "«{$label}» نباید کمتر از " . ($vars['n'] ?? '') . ' باشد.',
            'max_num'         => "«{$label}» نباید بیشتر از " . ($vars['n'] ?? '') . ' باشد.',
            'email'           => "«{$label}» معتبر نیست.",
            'numeric'         => "«{$label}» باید عدد باشد.",
            'integer'         => "«{$label}» باید عدد صحیح باشد.",
            'phone'           => "«{$label}» معتبر نیست (مثال: ۰۹۱۲۱۲۳۴۵۶۷).",
            'jdate'           => "«{$label}» تاریخ شمسی معتبر نیست (مثال: ۱۴۰۵/۰۹/۰۷).",
            'jdatetime'       => "«{$label}» تاریخ و ساعت معتبر نیست (مثال: ۱۴۰۵/۰۹/۰۷ ۱۴:۳۰).",
            'username'        => "«{$label}» فقط می‌تواند شامل حروف انگلیسی، عدد، نقطه و زیرخط (۳ تا ۵۰ کاراکتر) باشد.",
            'strong_password' => "«{$label}» باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.",
            'confirmed'       => "تکرار «{$label}» با مقدار اصلی یکسان نیست.",
            'unique'          => "«{$label}» قبلاً ثبت شده است.",
            'invalid'         => "مقدار «{$label}» نامعتبر است.",
        ];
        $this->errors[$field] ??= $messages[$type] ?? "«{$label}» نامعتبر است.";
        return false;
    }
}
