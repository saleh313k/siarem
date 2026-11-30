<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

final class PipelineStage extends Model
{
    protected string $table = 'pipeline_stages';
    protected array $fillable = ['title_fa'];

    /** All stages in pipeline order. */
    public function ordered(): array
    {
        return $this->db->fetchAll('SELECT * FROM pipeline_stages ORDER BY sort_order ASC, id ASC');
    }

    public function findByKey(string $key): ?array
    {
        return $this->db->fetch('SELECT * FROM pipeline_stages WHERE stage_key = ? LIMIT 1', [$key]);
    }
}
