<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

final class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = ['full_name', 'username', 'email', 'password', 'phone', 'role', 'is_active', 'last_login_at'];

    public function findByUsername(string $username): ?array
    {
        return $this->db->fetch('SELECT * FROM users WHERE username = ? LIMIT 1', [$username]);
    }

    /** Users list with their number of active leads (for the management page). */
    public function listAll(?string $q = null, ?string $role = null): array
    {
        $where = [];
        $params = [];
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
                       (SELECT COUNT(*) FROM leads l WHERE l.assigned_to = u.id AND l.status = 'active') AS active_leads
                FROM users u" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY u.is_active DESC, u.role ASC, u.full_name ASC';
        return $this->db->fetchAll($sql, $params);
    }

    /** Active users that leads / follow-ups can be assigned to: [id => full_name]. */
    public function assignable(): array
    {
        $rows = $this->db->fetchAll('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name');
        return array_column($rows, 'full_name', 'id');
    }

    public function touchLogin(int $id, string $now): void
    {
        $this->db->execute('UPDATE users SET last_login_at = ? WHERE id = ?', [$now, $id]);
    }

    public function setPassword(int $id, string $hash): void
    {
        $this->db->execute('UPDATE users SET password = ? WHERE id = ?', [$hash, $id]);
    }

    public function countActiveAdmins(?int $exceptId = null): int
    {
        $sql = "SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1";
        $params = [];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (int)$this->db->fetchColumn($sql, $params);
    }
}
