<?php
declare(strict_types=1);

namespace App\Models;

use Core\TenantScopedModel;

final class User extends TenantScopedModel
{
    protected string $table = 'users';
    protected array $fillable = ['full_name', 'username', 'email', 'password', 'phone', 'role', 'is_active', 'last_login_at'];

    public function findByUsername(string $username): ?array
    {
        return $this->db->fetch('SELECT * FROM users WHERE tenant_id = ? AND username = ? LIMIT 1', [$this->tid(), $username]);
    }

    /** Users list with their number of active leads (for the management page). */
    public function listAll(?string $q = null, ?string $role = null): array
    {
        $where = ['u.tenant_id = ?'];
        $params = [$this->tid()];
        if ($q !== null && $q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if ($role !== null && $role !== '') {
            $where[] = 'u.role = ?';
            $params[] = $role;
        }
        $sql = "SELECT u.id, u.full_name, u.username, u.email, u.phone, u.role, u.is_active, u.last_login_at, u.created_at,
                       (SELECT COUNT(*) FROM leads l WHERE l.assigned_to = u.id AND l.tenant_id = u.tenant_id AND l.status = 'active') AS active_leads
                FROM users u WHERE " . implode(' AND ', $where) . ' ORDER BY u.is_active DESC, u.role ASC, u.full_name ASC';
        return $this->db->fetchAll($sql, $params);
    }

    /** Active users that leads / follow-ups can be assigned to: [id => full_name]. */
    public function assignable(): array
    {
        $rows = $this->db->fetchAll('SELECT id, full_name FROM users WHERE tenant_id = ? AND is_active = 1 ORDER BY full_name', [$this->tid()]);
        return array_column($rows, 'full_name', 'id');
    }

    public function touchLogin(int $id, string $now): void
    {
        $this->db->execute('UPDATE users SET last_login_at = ? WHERE id = ? AND tenant_id = ?', [$now, $id, $this->tid()]);
    }

    public function setPassword(int $id, string $hash): void
    {
        $this->db->execute('UPDATE users SET password = ? WHERE id = ? AND tenant_id = ?', [$hash, $id, $this->tid()]);
    }

    public function countActiveAdmins(?int $exceptId = null): int
    {
        $sql = "SELECT COUNT(*) FROM users WHERE tenant_id = ? AND role = 'admin' AND is_active = 1";
        $params = [$this->tid()];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (int)$this->db->fetchColumn($sql, $params);
    }
}
