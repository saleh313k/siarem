<?php
declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\TenantContext;

/**
 * "Customers" are not a separate table: a customer is every distinct phone number
 * found in `leads`, with the history of all their requests (leads) and deals.
 * The representative row is the customer's most recent lead.
 */
final class Customer
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** @param string $type all | customers (has a won deal) | prospects (no won deal) */
    private function build(array $f, ?int $scope): array
    {
        $inner  = "SELECT phone, MAX(id) AS rep_id, COUNT(*) AS leads_count,
                          SUM(status = 'won') AS won_count, SUM(status = 'active') AS active_count,
                          COALESCE(SUM(CASE WHEN status = 'won' THEN estimated_value END), 0) AS won_value,
                          MAX(created_at) AS last_created
                   FROM leads WHERE tenant_id = ?";
        $params = [TenantContext::id()];
        if ($scope !== null) {
            $inner .= ' AND assigned_to = ?';
            $params[] = $scope;
        }
        $inner .= ' GROUP BY phone';
        $type = $f['type'] ?? 'all';
        if ($type === 'customers') {
            $inner .= " HAVING SUM(status = 'won') > 0";
        } elseif ($type === 'prospects') {
            $inner .= " HAVING SUM(status = 'won') = 0";
        }

        $where = 'l.tenant_id = ' . (int)TenantContext::id();   // عدد صحیح تأییدشده از زمینه‌ی سرور
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes((string)$f['q'], '%_\\') . '%';
            $where .= ' AND (l.customer_name LIKE ? OR l.company_name LIKE ? OR l.phone LIKE ? OR l.email LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        return [$inner, $where, $params];
    }

    public function search(array $f, ?int $scope, int $limit, int $offset): array
    {
        [$inner, $where, $params] = $this->build($f, $scope);
        return $this->db->fetchAll(
            "SELECT l.id, l.customer_name, l.company_name, l.phone, l.email, agg.leads_count, agg.won_count,
                    agg.active_count, agg.won_value, agg.last_created
             FROM ($inner) agg JOIN leads l ON l.id = agg.rep_id
             WHERE $where ORDER BY agg.last_created DESC, l.id DESC LIMIT ? OFFSET ?",
            [...$params, $limit, $offset]
        );
    }

    public function countSearch(array $f, ?int $scope): int
    {
        [$inner, $where, $params] = $this->build($f, $scope);
        return (int)$this->db->fetchColumn("SELECT COUNT(*) FROM ($inner) agg JOIN leads l ON l.id = agg.rep_id WHERE $where", $params);
    }

    /** All requests (leads) of one customer, newest first. */
    public function leadsOf(string $phone, ?int $scope): array
    {
        $sql = 'SELECT l.*, s.title_fa AS stage_title, s.stage_key, s.is_final, u.full_name AS assignee_name
                FROM leads l JOIN pipeline_stages s ON s.id = l.pipeline_stage_id AND s.tenant_id = l.tenant_id
                LEFT JOIN users u ON u.id = l.assigned_to AND u.tenant_id = l.tenant_id WHERE l.tenant_id = ? AND l.phone = ?';
        $params = [TenantContext::id(), $phone];
        if ($scope !== null) {
            $sql .= ' AND l.assigned_to = ?';
            $params[] = $scope;
        }
        return $this->db->fetchAll($sql . ' ORDER BY l.created_at DESC, l.id DESC', $params);
    }
}
