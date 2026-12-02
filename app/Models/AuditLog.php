<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

/** لاگ ممیزی: فقط درج و خواندن (هیچ ویرایش/حذفی از داخل برنامه وجود ندارد). */
final class AuditLog extends Model
{
    protected string $table = 'audit_logs';
    protected array $fillable = ['tenant_id', 'user_id', 'username', 'action', 'entity_type', 'entity_id', 'ip_address', 'user_agent', 'details'];

    private function where(array $f): array
    {
        // لاگ‌های هر مستأجر فقط برای خودش؛ رویدادهای پلتفرم (tenant_id=NULL) در رابط مستأجر دیده نمی‌شوند
        $w = ['a.tenant_id = ?'];
        $p = [\Core\TenantContext::id()];
        if (($f['action'] ?? '') !== '') {
            $w[] = 'a.action = ?';
            $p[] = $f['action'];
        }
        if (($f['user_id'] ?? '') !== '') {
            $w[] = 'a.user_id = ?';
            $p[] = (int)$f['user_id'];
        }
        if (($f['from'] ?? '') !== '') {
            $w[] = 'a.created_at >= ?';
            $p[] = $f['from'] . ' 00:00:00';
        }
        if (($f['to'] ?? '') !== '') {
            $w[] = 'a.created_at <= ?';
            $p[] = $f['to'] . ' 23:59:59';
        }
        return [implode(' AND ', $w), $p];
    }

    public function search(array $f, int $limit, int $offset): array
    {
        [$where, $params] = $this->where($f);
        return $this->db->fetchAll(
            "SELECT a.* FROM audit_logs a WHERE $where ORDER BY a.id DESC LIMIT ? OFFSET ?",
            [...$params, $limit, $offset]
        );
    }

    public function countSearch(array $f): int
    {
        [$where, $params] = $this->where($f);
        return (int)$this->db->fetchColumn("SELECT COUNT(*) FROM audit_logs a WHERE $where", $params);
    }

    /** کدهای رویدادی که تاکنون ثبت شده‌اند (برای فیلتر). */
    public function actions(): array
    {
        return array_column($this->db->fetchAll('SELECT DISTINCT action FROM audit_logs WHERE tenant_id = ? ORDER BY action', [\Core\TenantContext::id()]), 'action');
    }
}
