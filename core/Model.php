<?php
declare(strict_types=1);

namespace Core;

/**
 * Base model: generic single-table CRUD. Column names come only from the
 * $fillable whitelist, values are always bound parameters.
 */
abstract class Model
{
    protected string $table = '';
    /** @var string[] */
    protected array $fillable = [];
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function find(int $id): ?array
    {
        return $this->db->fetch("SELECT * FROM `{$this->table}` WHERE id = ? LIMIT 1", [$id]);
    }

    public function create(array $data): int
    {
        $data = $this->filter($data);
        if (!$data) {
            throw new \InvalidArgumentException('No fillable data.');
        }
        $cols = implode(',', array_map(fn($c) => "`$c`", array_keys($data)));
        $this->db->execute("INSERT INTO `{$this->table}` ($cols) VALUES (" . Database::placeholders($data) . ')', array_values($data));
        return $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data = $this->filter($data);
        if (!$data) {
            return false;
        }
        $set = implode(',', array_map(fn($c) => "`$c` = ?", array_keys($data)));
        $this->db->execute("UPDATE `{$this->table}` SET $set WHERE id = ?", [...array_values($data), $id]);
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->db->execute("DELETE FROM `{$this->table}` WHERE id = ?", [$id]) > 0;
    }

    public function count(): int
    {
        return (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `{$this->table}`");
    }

    private function filter(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
