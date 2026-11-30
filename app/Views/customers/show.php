<div class="d-flex align-items-center gap-3 mb-3">
    <span class="avatar lg"><?= e(initials($lead['customer_name'])) ?></span>
    <div><h2 class="h4 mb-0"><?= e($lead['customer_name']) ?></h2>
        <div class="text-muted"><?= e($lead['company_name'] ?: 'بدون شرکت') ?> · <span dir="ltr"><?= e(fa_num($lead['phone'])) ?></span><?= $lead['email'] ? ' · ' . e($lead['email']) : '' ?></div></div>
</div>
<div class="row g-3 mb-3">
    <?php foreach ([['کل درخواست‌ها', $stats['count'], 'bi-collection', 'primary'], ['درخواست‌های فعال', $stats['active'], 'bi-activity', 'info'],
                    ['معاملات برنده', $stats['won'], 'bi-trophy', 'success']] as [$t, $n, $i, $c]): ?>
        <div class="col-6 col-md-3"><div class="stat-card"><span class="stat-icon bg-<?= $c ?>-subtle text-<?= $c ?>-emphasis"><i class="bi <?= $i ?>"></i></span>
            <span class="stat-body"><span class="stat-value"><?= e(fa_num($n)) ?></span><span class="stat-label"><?= e($t) ?></span></span></div></div>
    <?php endforeach; ?>
    <div class="col-6 col-md-3"><div class="stat-card"><span class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-cash-coin"></i></span>
        <span class="stat-body"><span class="stat-value fs-6"><?= e(money_short($stats['wonValue'])) ?></span><span class="stat-label">ارزش معاملات برنده</span></span></div></div>
</div>
<div class="card">
    <div class="card-header">تاریخچه درخواست‌ها و معاملات</div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>نوع درخواست</th><th>منبع</th><th>مرحله / نتیجه</th><th>ارزش</th><th>مسئول</th><th>ثبت</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($leads as $l): ?>
            <tr>
                <td><?= e(label('request_types', $l['request_type'])) ?></td>
                <td><?= e(label('lead_sources', $l['lead_source'])) ?></td>
                <td><?php include __DIR__ . '/../partials/stage_badge.php'; ?></td>
                <td><?= e(money_short($l['estimated_value'])) ?></td>
                <td><?= e($l['assignee_name'] ?? '—') ?></td>
                <td class="text-muted small"><?= e(jdate($l['created_at'])) ?></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(route('leads.show', ['id' => $l['id']])) ?>">جزئیات</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
</div>
