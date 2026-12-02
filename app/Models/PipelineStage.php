<?php
declare(strict_types=1);

namespace App\Models;

use Core\TenantScopedModel;

final class PipelineStage extends TenantScopedModel
{
    protected string $table = 'pipeline_stages';
    protected array $fillable = ['stage_key', 'title_fa', 'sort_order', 'is_final'];

    /** All stages in pipeline order. */
    public function ordered(): array
    {
        return $this->db->fetchAll('SELECT * FROM pipeline_stages WHERE tenant_id = ? ORDER BY sort_order ASC, id ASC', [$this->tid()]);
    }

    public function findByKey(string $key): ?array
    {
        return $this->db->fetch('SELECT * FROM pipeline_stages WHERE tenant_id = ? AND stage_key = ? LIMIT 1', [$this->tid(), $key]);
    }
}
