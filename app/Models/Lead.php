<?php
declare(strict_types=1);

namespace App\Models;

use Core\TenantScopedModel;

/**
 * Leads. All lead SQL lives here. `$scope` (user id) restricts results to
 * the leads assigned to that user (sales role); null = no restriction.
 */
final class Lead extends TenantScopedModel
{
    protected string $table = 'leads';
    protected array $fillable = [
        'customer_name', 'phone', 'email', 'company_name', 'lead_source', 'request_type', 'description',
        'pipeline_stage_id', 'assigned_to', 'next_follow_up_at', 'estimated_value', 'priority', 'status',
        'lost_reason', 'closed_at',
    ];

    /** Whitelisted sort keys => ORDER BY expressions (direction is appended). */
    private const SORTS = [
        'created_at'        => 'l.created_at',
        'customer_name'     => 'l.customer_name',
        'estimated_value'   => 'l.estimated_value',
        'next_follow_up_at' => 'l.next_follow_up_at IS NULL, l.next_follow_up_at',
        'priority'          => "FIELD(l.priority,'low','medium','high')",
        'stage'             => 's.sort_order',
        'status'            => 'l.status',
    ];

    private const SELECT = 'SELECT l.*, s.stage_key, s.title_fa AS stage_title, s.is_final, s.sort_order AS stage_order,
                               u.full_name AS assignee_name
                            FROM leads l
                            JOIN pipeline_stages s ON s.id = l.pipeline_stage_id AND s.tenant_id = l.tenant_id
                            LEFT JOIN users u ON u.id = l.assigned_to AND u.tenant_id = l.tenant_id';

    public static function sortKeys(): array { return array_keys(self::SORTS); }

    /** Builds WHERE from filters. @return array{0:string,1:array} */
    private function where(array $f, ?int $scope): array
    {
        $w = ['l.tenant_id = ?'];          // همیشه: ایزوله‌سازی مستأجر
        $p = [$this->tid()];
        if ($scope !== null) {
            $w[] = 'l.assigned_to = ?';
            $p[] = $scope;
        }
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes((string)$f['q'], '%_\\') . '%';
            $w[] = '(l.customer_name LIKE ? OR l.company_name LIKE ? OR l.phone LIKE ? OR l.email LIKE ?)';
            array_push($p, $like, $like, $like, $like);
        }
        foreach (['lead_source', 'request_type', 'priority', 'status'] as $col) {
            if (($f[$col] ?? '') !== '') {
                $w[] = "l.$col = ?";
                $p[] = (string)$f[$col];
            }
        }
        if (($f['stage_id'] ?? '') !== '') {
            $w[] = 'l.pipeline_stage_id = ?';
            $p[] = (int)$f['stage_id'];
        }
        if (($f['assigned_to'] ?? '') !== '') {
            if ($f['assigned_to'] === 'none') {
                $w[] = 'l.assigned_to IS NULL';
            } else {
                $w[] = 'l.assigned_to = ?';
                $p[] = (int)$f['assigned_to'];
            }
        }
        if (($f['follow_from'] ?? '') !== '') {
            $w[] = 'l.next_follow_up_at >= ?';
            $p[] = $f['follow_from'] . ' 00:00:00';
        }
        if (($f['follow_to'] ?? '') !== '') {
            $w[] = 'l.next_follow_up_at <= ?';
            $p[] = $f['follow_to'] . ' 23:59:59';
        }
        switch ($f['follow_quick'] ?? '') {
            case 'overdue':
                $w[] = "l.status = 'active' AND l.next_follow_up_at < ?";
                $p[] = $f['now'];
                break;
            case 'today':
                $w[] = "l.status = 'active' AND l.next_follow_up_at >= ? AND l.next_follow_up_at <= ?";
                array_push($p, $f['now'], $f['today_end']);
                break;
            case 'none':
                $w[] = "l.status = 'active' AND l.next_follow_up_at IS NULL";
                break;
        }
        return [implode(' AND ', $w), $p];
    }

    public function search(array $f, ?int $scope, string $sort, string $dir, int $limit, int $offset): array
    {
        [$where, $params] = $this->where($f, $scope);
        $order = self::SORTS[$sort] ?? self::SORTS['created_at'];
        $dir   = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        return $this->db->fetchAll(
            self::SELECT . " WHERE $where ORDER BY $order $dir, l.id DESC LIMIT ? OFFSET ?",
            [...$params, $limit, $offset]
        );
    }

    public function countSearch(array $f, ?int $scope): int
    {
        [$where, $params] = $this->where($f, $scope);
        return (int)$this->db->fetchColumn(
            "SELECT COUNT(*) FROM leads l JOIN pipeline_stages s ON s.id = l.pipeline_stage_id AND s.tenant_id = l.tenant_id WHERE $where",
            $params
        );
    }

    public function findDetailed(int $id): ?array
    {
        return $this->db->fetch(self::SELECT . ' WHERE l.id = ? AND l.tenant_id = ? LIMIT 1', [$id, $this->tid()]);
    }

    /** Other leads of the same customer (same phone number). */
    public function sameCustomer(string $phone, int $exceptId, ?int $scope): array
    {
        $sql = self::SELECT . ' WHERE l.tenant_id = ? AND l.phone = ? AND l.id <> ?';
        $params = [$this->tid(), $phone, $exceptId];
        if ($scope !== null) {
            $sql .= ' AND l.assigned_to = ?';
            $params[] = $scope;
        }
        return $this->db->fetchAll($sql . ' ORDER BY l.created_at DESC', $params);
    }

    /** Cards for one pipeline column. */
    public function boardLeads(int $stageId, bool $isFinal, ?int $scope, array $f, int $limit): array
    {
        $f['stage_id'] = $stageId;
        [$where, $params] = $this->where($f, $scope);
        $order = $isFinal
            ? 'l.closed_at DESC, l.id DESC'
            : "FIELD(l.priority,'low','medium','high') DESC, l.next_follow_up_at IS NULL, l.next_follow_up_at ASC, l.id DESC";
        return $this->db->fetchAll(self::SELECT . " WHERE $where ORDER BY $order LIMIT ?", [...$params, $limit]);
    }

    // ------------------------------------------------------------ statistics
    /** One row per pipeline stage with active/won/lost counts (zero rows included). */
    public function countByStage(?int $scope): array
    {
        $on = $scope !== null ? ' AND l.assigned_to = ?' : '';
        $rows = $this->db->fetchAll(
            "SELECT s.id, s.stage_key, s.title_fa, s.sort_order, s.is_final,
                    COUNT(l.id) AS total, COALESCE(SUM(l.status = 'active'), 0) AS active_count,
                    COALESCE(SUM(l.status = 'won'), 0) AS won_count, COALESCE(SUM(l.status = 'lost'), 0) AS lost_count
             FROM pipeline_stages s LEFT JOIN leads l ON l.pipeline_stage_id = s.id AND l.tenant_id = s.tenant_id$on
             WHERE s.tenant_id = ?
             GROUP BY s.id, s.stage_key, s.title_fa, s.sort_order, s.is_final ORDER BY s.sort_order",
            $scope !== null ? [$scope, $this->tid()] : [$this->tid()]
        );
        foreach ($rows as &$r) {
            foreach (['total', 'active_count', 'won_count', 'lost_count'] as $k) {
                $r[$k] = (int)$r[$k];
            }
        }
        return $rows;
    }

    public function countBySource(?int $scope): array
    {
        $sql = 'SELECT lead_source, COUNT(*) AS c FROM leads WHERE tenant_id = ?' . ($scope !== null ? ' AND assigned_to = ?' : '') . ' GROUP BY lead_source ORDER BY c DESC';
        return $this->db->fetchAll($sql, $scope !== null ? [$this->tid(), $scope] : [$this->tid()]);
    }

    /** [Y-m-d => count] of leads created on/after $since. */
    public function dailyCreated(string $since, ?int $scope): array
    {
        $sql = 'SELECT DATE(created_at) AS d, COUNT(*) AS c FROM leads WHERE tenant_id = ? AND created_at >= ?' . ($scope !== null ? ' AND assigned_to = ?' : '') . ' GROUP BY DATE(created_at)';
        $rows = $this->db->fetchAll($sql, $scope !== null ? [$this->tid(), $since, $scope] : [$this->tid(), $since]);
        return array_column($rows, 'c', 'd');
    }

    /** [status => ['count'=>n,'value'=>sum]] */
    public function totalsByStatus(?int $scope): array
    {
        $sql = 'SELECT status, COUNT(*) AS c, COALESCE(SUM(estimated_value), 0) AS v FROM leads WHERE tenant_id = ?' . ($scope !== null ? ' AND assigned_to = ?' : '') . ' GROUP BY status';
        $out = ['active' => ['count' => 0, 'value' => 0.0], 'won' => ['count' => 0, 'value' => 0.0], 'lost' => ['count' => 0, 'value' => 0.0]];
        foreach ($this->db->fetchAll($sql, $scope !== null ? [$this->tid(), $scope] : [$this->tid()]) as $r) {
            $out[$r['status']] = ['count' => (int)$r['c'], 'value' => (float)$r['v']];
        }
        return $out;
    }

    public function recent(?int $scope, int $limit): array
    {
        $sql = self::SELECT . ' WHERE l.tenant_id = ?' . ($scope !== null ? ' AND l.assigned_to = ?' : '') . ' ORDER BY l.created_at DESC, l.id DESC LIMIT ?';
        return $this->db->fetchAll($sql, $scope !== null ? [$this->tid(), $scope, $limit] : [$this->tid(), $limit]);
    }

    /** Active leads for <select> lists (id, name, company), alphabetically. */
    public function activeOptions(?int $scope, int $limit = 500): array
    {
        $sql = "SELECT id, customer_name, company_name FROM leads WHERE tenant_id = ? AND status = 'active'" . ($scope !== null ? ' AND assigned_to = ?' : '') . ' ORDER BY customer_name ASC LIMIT ?';
        return $this->db->fetchAll($sql, $scope !== null ? [$this->tid(), $scope, $limit] : [$this->tid(), $limit]);
    }
}
