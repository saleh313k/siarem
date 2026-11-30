<?php /** expects $lead (with stage_title,is_final,status,assignee_name), $canMove, $stages */
$cls = $lead['status'] === 'won' ? 'is-won' : ($lead['status'] === 'lost' ? 'is-lost' : '');
$late = $lead['status'] === 'active' && $lead['next_follow_up_at'] && $lead['next_follow_up_at'] < date('Y-m-d H:i:s'); ?>
<div class="pipeline-card <?= $cls ?> prio-<?= e($lead['priority']) ?>" data-lead-id="<?= e($lead['id']) ?>" data-stage-id="<?= e($lead['pipeline_stage_id']) ?>"
     data-name="<?= e($lead['customer_name']) ?>" <?= !empty($canMove) ? 'draggable="true"' : '' ?>>
    <div class="d-flex justify-content-between align-items-start gap-2">
        <a class="fw-bold text-decoration-none text-reset" href="<?= e(route('leads.show', ['id' => $lead['id']])) ?>"><?= e($lead['customer_name']) ?></a>
        <?php if ($lead['status'] === 'won'): ?><span class="badge text-bg-success"><i class="bi bi-trophy ms-1"></i>برنده</span>
        <?php elseif ($lead['status'] === 'lost'): ?><span class="badge text-bg-danger"><i class="bi bi-x-circle ms-1"></i>از دست رفته</span>
        <?php else: ?><?= badge('priorities', $lead['priority']) ?><?php endif; ?>
    </div>
    <?php if ($lead['company_name']): ?><div class="small text-muted"><i class="bi bi-building ms-1"></i><?= e($lead['company_name']) ?></div><?php endif; ?>
    <div class="small mt-2"><i class="bi bi-telephone ms-1 text-muted"></i><span dir="ltr"><?= e(fa_num($lead['phone'])) ?></span></div>
    <div class="small"><i class="bi bi-tag ms-1 text-muted"></i><?= e(label('request_types', $lead['request_type'])) ?></div>
    <div class="small"><i class="bi bi-person ms-1 text-muted"></i><?= e($lead['assignee_name'] ?? 'بدون مسئول') ?></div>
    <?php if ($lead['status'] === 'active'): ?>
        <div class="small <?= $late ? 'text-danger fw-bold' : 'text-muted' ?>"><i class="bi bi-alarm ms-1"></i><?= $lead['next_follow_up_at'] ? e(jdatetime($lead['next_follow_up_at'])) : 'بدون پیگیری' ?></div>
    <?php elseif ($lead['status'] === 'lost' && $lead['lost_reason']): ?>
        <div class="small text-danger mt-1"><?= e($lead['lost_reason']) ?></div>
    <?php endif; ?>
    <div class="d-flex justify-content-between align-items-center mt-2">
        <span class="small fw-bold text-primary"><?= e(money_short($lead['estimated_value'])) ?></span>
        <?php if (!empty($canMove)): ?>
        <div class="dropdown">
            <button class="btn btn-sm btn-light py-0" data-bs-toggle="dropdown" aria-label="انتقال به مرحله"><i class="bi bi-arrow-left-right"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><h6 class="dropdown-header">انتقال به…</h6></li>
                <?php foreach ($stages as $st): if ((int)$st['id'] === (int)$lead['pipeline_stage_id'] && (int)$st['is_final'] !== 1) continue; ?>
                    <li><button type="button" class="dropdown-item" data-move-to="<?= e($st['id']) ?>" data-final="<?= e($st['is_final']) ?>"><?= e($st['title_fa']) ?></button></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>
