<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

final class Activity extends Model
{
    protected string $table = 'activities';
    protected array $fillable = ['lead_id', 'user_id', 'activity_type', 'description', 'created_at'];

    public function forLead(int $leadId): array
    {
        return $this->db->fetchAll(
            'SELECT a.*, u.full_name AS user_name FROM activities a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE a.lead_id = ? ORDER BY a.created_at DESC, a.id DESC',
            [$leadId]
        );
    }

    public function add(int $leadId, ?int $userId, string $type, string $description): int
    {
        return $this->create(['lead_id' => $leadId, 'user_id' => $userId, 'activity_type' => $type, 'description' => $description]);
    }
}
