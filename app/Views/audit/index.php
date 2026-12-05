<form method="get" action="<?= e(route('audit.index')) ?>" class="card mb-3"><div class="card-body">
    <div class="row g-2">
        <div class="col-md-3"><select name="action" class="form-select"><?php
            $opts = []; foreach ($actions as $a) { $opts[$a] = label('audit_actions', $a); } echo options($opts, $q['action'] ?? '', 'همه رویدادها'); ?></select></div>
        <div class="col-md-3"><select name="user_id" class="form-select"><?= options($users, $q['user_id'] ?? '', 'همه کاربران') ?></select></div>
        <div class="col-md-2"><input type="text" name="from" class="form-control" data-jdate placeholder="از تاریخ" value="<?= e($q['from'] ?? '') ?>" autocomplete="off"></div>
        <div class="col-md-2"><input type="text" name="to" class="form-control" data-jdate placeholder="تا تاریخ" value="<?= e($q['to'] ?? '') ?>" autocomplete="off"></div>
        <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1">فیلتر</button><a class="btn btn-outline-secondary" href="<?= e(route('audit.index')) ?>"><i class="bi bi-x-lg"></i></a></div>
    </div>
</div></form>
<div class="card">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>زمان</th><th>رویداد</th><th>کاربر</th><th>مورد</th><th>IP</th><th>جزئیات</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): $d = $l['details'] ? json_decode($l['details'], true) : null; ?>
            <tr>
                <td class="text-nowrap small"><?= e(jdatetime($l['created_at'])) ?></td>
                <td><span class="badge <?= str_contains($l['action'], 'failed') || str_contains($l['action'], 'locked') || str_contains($l['action'], 'deleted') ? 'text-bg-danger' : 'text-bg-secondary' ?>"><?= e(label('audit_actions', $l['action'])) ?></span>
                    <div class="small text-muted" dir="ltr"><?= e($l['action']) ?></div></td>
                <td><?= e($l['username'] ?? '—') ?></td>
                <td class="small"><?= $l['entity_type'] ? e($l['entity_type'] . ' #' . fa_num($l['entity_id'])) : '—' ?></td>
                <td dir="ltr" class="text-end small"><?= e($l['ip_address'] ?? '') ?></td>
                <td class="small" style="max-width:320px"><?php if (is_array($d)): foreach ($d as $k => $v): ?><div><span class="text-muted"><?= e($k) ?>:</span> <?= e(is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE)) ?></div><?php endforeach; endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$logs): ?><tr><td colspan="6" class="text-center text-muted py-5">رویدادی ثبت نشده است.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php if ($pager->pages > 1): ?><div class="card-footer"><?php include __DIR__ . '/../partials/pagination.php'; ?></div><?php endif; ?>
</div>
