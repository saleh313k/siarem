<?php
declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\TenantContext;

/** تنظیمات هر مستأجر (نام نمایشی شرکت، واحد پول، ...). فقط کلیدهای مجاز. */
final class TenantSetting
{
    public const KEYS = ['company_name', 'currency'];

    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** @return array<string,string> */
    public function all(): array
    {
        $rows = $this->db->fetchAll('SELECT setting_key, setting_value FROM tenant_settings WHERE tenant_id = ?', [TenantContext::id()]);
        return array_column($rows, 'setting_value', 'setting_key');
    }

    public function set(string $key, ?string $value): void
    {
        if (!in_array($key, self::KEYS, true)) {
            throw new \InvalidArgumentException("Unknown tenant setting: $key");
        }
        $this->db->execute(
            'INSERT INTO tenant_settings (tenant_id, setting_key, setting_value) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
            [TenantContext::id(), $key, $value]
        );
    }
}
