<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

/** مدیران پلتفرم (SaaS)؛ کاملاً جدا از کاربران مستأجر. */
final class PlatformAdmin extends Model
{
    protected string $table = 'platform_admins';
    protected array $fillable = ['full_name', 'username', 'email', 'password', 'is_active', 'last_login_at'];

    public function findByUsername(string $username): ?array
    {
        return $this->db->fetch('SELECT * FROM platform_admins WHERE username = ? LIMIT 1', [$username]);
    }

    public function touchLogin(int $id, string $now): void
    {
        $this->db->execute('UPDATE platform_admins SET last_login_at = ? WHERE id = ?', [$now, $id]);
    }
}
