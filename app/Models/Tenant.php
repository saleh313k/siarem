<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

/** سطح پلتفرم: جدول tenants (عمداً tenant-scoped نیست). */
final class Tenant extends Model
{
    protected string $table = 'tenants';
    protected array $fillable = ['name', 'slug', 'status'];

    public function findBySlug(string $slug): ?array
    {
        return $this->db->fetch('SELECT * FROM tenants WHERE slug = ? LIMIT 1', [$slug]);
    }

    /** مستأجر پیش‌فرض نصب اختصاصی (کوچک‌ترین شناسه). */
    public function defaultTenant(): ?array
    {
        return $this->db->fetch('SELECT * FROM tenants ORDER BY id ASC LIMIT 1');
    }

    public function slugExists(string $slug): bool
    {
        return (int)$this->db->fetchColumn('SELECT COUNT(*) FROM tenants WHERE slug = ?', [$slug]) > 0;
    }

    public function setStatus(int $id, string $status): void
    {
        $this->db->execute('UPDATE tenants SET status = ? WHERE id = ?', [$status, $id]);
    }

    /** فهرست مستأجران با آمار برای پنل پلتفرم. */
    public function listWithStats(): array
    {
        return $this->db->fetchAll(
            'SELECT t.*, (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.id) AS users_count,
                    (SELECT COUNT(*) FROM leads l WHERE l.tenant_id = t.id) AS leads_count
             FROM tenants t ORDER BY t.id DESC'
        );
    }

    public function totals(): array
    {
        return $this->db->fetch(
            "SELECT COUNT(*) AS tenants, COALESCE(SUM(status = 'active'), 0) AS active, COALESCE(SUM(status = 'suspended'), 0) AS suspended,
                    (SELECT COUNT(*) FROM users) AS users, (SELECT COUNT(*) FROM leads) AS leads FROM tenants"
        ) ?? [];
    }
}
