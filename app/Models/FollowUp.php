<?php
declare(strict_types=1);

namespace App\Models;

use Core\TenantScopedModel;

/**
 * Follow-ups. Definitions (all relative to "now" = application time):
 *   overdue   : pending and follow_up_at < now
 *   today     : pending and now <= follow_up_at <= end of today
 *   upcoming  : pending and follow_up_at > end of today
 * They are mutually exclusive, so the counts add up.
 */
final class FollowUp extends TenantScopedModel
{
    protected string $table = 'follow_ups';
    protected array $fillable = ['lead_id', 'assigned_to', 'follow_up_at', 'description', 'status', 'completed_at'];

    private const SELECT = "SELECT f.*, l.customer_name, l.phone, l.company_name, l.status AS lead_status,
                                   l.assigned_to AS lead_assigned_to, u.full_name AS assignee_name
                            FROM follow_ups f
                            JOIN leads l ON l.id = f.lead_id AND l.tenant_id = f.tenant_id
                            LEFT JOIN users u ON u.id = f.assigned_to AND u.tenant_id = f.tenant_id";

    private function where(array $f, ?int $scope): array
    {
        $w = ['f.tenant_id = ?'];          // همیشه: ایزوله‌سازی مستأجر
        $p = [$this->tid()];
        if ($scope !== null) {
            $w[] = 'f.assigned_to = ?';
            $p[] = $scope;
        }
        if (($f['assigned_to'] ?? '') !== '') {
            $w[] = 'f.assigned_to = ?';
            $p[] = (int)$f['assigned_to'];
        }
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes((string)$f['q'], '%_\\') . '%';
            $w[] = '(l.customer_name LIKE ? OR l.phone LIKE ? OR l.company_name LIKE ? OR f.description LIKE ?)';
            array_push($p, $like, $like, $like, $like);
        }
        switch ($f['tab'] ?? 'today') {
            case 'overdue':
                $w[] = "f.status = 'pending' AND f.follow_up_at < ?";
                $p[] = $f['now'];
                break;
            case 'today':
                $w[] = "f.status = 'pending' AND f.follow_up_at >= ? AND f.follow_up_at <= ?";
                array_push($p, $f['now'], $f['today_end']);
                break;
            case 'upcoming':
                $w[] = "f.status = 'pending' AND f.follow_up_at > ?";
                $p[] = $f['today_end'];
                break;
            case 'completed':
                $w[] = "f.status = 'completed'";
                break;
            case 'cancelled':
                $w[] = "f.status = 'cancelled'";
                break;
        }
        return [implode(' AND ', $w), $p];
    }

    public function search(array $f, ?int $scope, int $limit, int $offset): array
    {
        [$where, $params] = $this->where($f, $scope);
        $order = match ($f['tab'] ?? 'today') {
            'completed' => 'f.completed_at DESC, f.id DESC',
            'cancelled' => 'f.updated_at DESC, f.id DESC',
            default     => 'f.follow_up_at ASC, f.id ASC',
        };
        return $this->db->fetchAll(self::SELECT . " WHERE $where ORDER BY $order LIMIT ? OFFSET ?", [...$params, $limit, $offset]);
    }

    public function countSearch(array $f, ?int $scope): int
    {
        [$where, $params] = $this->where($f, $scope);
        return (int)$this->db->fetchColumn(
            "SELECT COUNT(*) FROM follow_ups f JOIN leads l ON l.id = f.lead_id AND l.tenant_id = f.tenant_id WHERE $where",
            $params
        );
    }

    /** Counts for the tab badges. */
    public function counts(?int $scope, string $now, string $todayEnd): array
    {
        $row = $this->db->fetch(
            "SELECT COALESCE(SUM(f.status = 'pending' AND f.follow_up_at < ?), 0) AS overdue,
                    COALESCE(SUM(f.status = 'pending' AND f.follow_up_at >= ? AND f.follow_up_at <= ?), 0) AS today,
                    COALESCE(SUM(f.status = 'pending' AND f.follow_up_at > ?), 0) AS upcoming,
                    COALESCE(SUM(f.status = 'completed'), 0) AS completed,
                    COALESCE(SUM(f.status = 'cancelled'), 0) AS cancelled
             FROM follow_ups f WHERE f.tenant_id = ?" . ($scope !== null ? ' AND f.assigned_to = ?' : ''),
            $scope !== null ? [$now, $now, $todayEnd, $todayEnd, $this->tid(), $scope] : [$now, $now, $todayEnd, $todayEnd, $this->tid()]
        ) ?? [];
        return array_map('intval', $row + ['overdue' => 0, 'today' => 0, 'upcoming' => 0, 'completed' => 0, 'cancelled' => 0]);
    }

    public function findDetailed(int $id): ?array
    {
        return $this->db->fetch(self::SELECT . ' WHERE f.id = ? AND f.tenant_id = ? LIMIT 1', [$id, $this->tid()]);
    }

    public function forLead(int $leadId): array
    {
        return $this->db->fetchAll(
            self::SELECT . " WHERE f.lead_id = ? AND f.tenant_id = ? ORDER BY FIELD(f.status,'pending','completed','cancelled'), f.follow_up_at ASC",
            [$leadId, $this->tid()]
        );
    }

    /** Pending follow-ups (soonest + overdue first) for the dashboard. */
    public function upcoming(?int $scope, int $limit): array
    {
        return $this->db->fetchAll(
            self::SELECT . " WHERE f.tenant_id = ? AND f.status = 'pending'" . ($scope !== null ? ' AND f.assigned_to = ?' : '') . ' ORDER BY f.follow_up_at ASC LIMIT ?',
            $scope !== null ? [$this->tid(), $scope, $limit] : [$this->tid(), $limit]
        );
    }

    public function overdueCount(?int $scope, string $now): int
    {
        return (int)$this->db->fetchColumn(
            "SELECT COUNT(*) FROM follow_ups WHERE tenant_id = ? AND status = 'pending' AND follow_up_at < ?" . ($scope !== null ? ' AND assigned_to = ?' : ''),
            $scope !== null ? [$this->tid(), $now, $scope] : [$this->tid(), $now]
        );
    }

    /** Earliest pending follow-up of a lead (row) or null. */
    public function earliestPending(int $leadId): ?array
    {
        return $this->db->fetch("SELECT * FROM follow_ups WHERE tenant_id = ? AND lead_id = ? AND status = 'pending' ORDER BY follow_up_at ASC, id ASC LIMIT 1", [$this->tid(), $leadId]);
    }

    public function minPendingTime(int $leadId): ?string
    {
        $v = $this->db->fetchColumn("SELECT MIN(follow_up_at) FROM follow_ups WHERE tenant_id = ? AND lead_id = ? AND status = 'pending'", [$this->tid(), $leadId]);
        return $v === null ? null : (string)$v;
    }

    public function cancelPending(int $leadId): int
    {
        return $this->db->execute("UPDATE follow_ups SET status = 'cancelled' WHERE tenant_id = ? AND lead_id = ? AND status = 'pending'", [$this->tid(), $leadId]);
    }

    /** Move pending follow-ups from one assignee to another (when a lead is re-assigned). */
    public function reassignPending(int $leadId, ?int $from, ?int $to): void
    {
        if ($from === null) {
            $this->db->execute("UPDATE follow_ups SET assigned_to = ? WHERE tenant_id = ? AND lead_id = ? AND status = 'pending' AND assigned_to IS NULL", [$to, $this->tid(), $leadId]);
        } else {
            $this->db->execute("UPDATE follow_ups SET assigned_to = ? WHERE tenant_id = ? AND lead_id = ? AND status = 'pending' AND assigned_to = ?", [$to, $this->tid(), $leadId, $from]);
        }
    }
}
