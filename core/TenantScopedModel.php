<?php
declare(strict_types=1);

namespace Core;

/**
 * پایه‌ی همه‌ی مدل‌های متعلق به مستأجر. find/create/update/delete/count همیشه با tenant_id
 * مستأجر جاری محدود می‌شوند و tenant_id هرگز از ورودی گرفته نمی‌شود.
 * کوئری‌های سفارشی در مدل‌های فرزند هم باید `tenant_id` را اعمال کنند (با $this->tid()).
 */
abstract class TenantScopedModel extends Model
{
    protected function tid(): int
    {
        return TenantContext::id();
    }

    public function find(int $id): ?array
    {
        return $this->db->fetch("SELECT * FROM `{$this->table}` WHERE id = ? AND tenant_id = ? LIMIT 1", [$id, $this->tid()]);
    }

    public function create(array $data): int
    {
        $data = array_intersect_key($data, array_flip($this->fillable));
        $data['tenant_id'] = $this->tid();           // همیشه از زمینه‌ی سرور
        $cols = implode(',', array_map(fn($c) => "`$c`", array_keys($data)));
        $this->db->execute("INSERT INTO `{$this->table}` ($cols) VALUES (" . Database::placeholders($data) . ')', array_values($data));
        return $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data = array_intersect_key($data, array_flip($this->fillable));
        if (!$data) {
            return false;
        }
        $set = implode(',', array_map(fn($c) => "`$c` = ?", array_keys($data)));
        $this->db->execute("UPDATE `{$this->table}` SET $set WHERE id = ? AND tenant_id = ?", [...array_values($data), $id, $this->tid()]);
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->db->execute("DELETE FROM `{$this->table}` WHERE id = ? AND tenant_id = ?", [$id, $this->tid()]) > 0;
    }

    public function count(): int
    {
        return (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `{$this->table}` WHERE tenant_id = ?", [$this->tid()]);
    }
}
