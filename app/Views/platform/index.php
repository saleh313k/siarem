<div class="row g-3 mb-3">
    <?php foreach ([['مستأجران', $totals['tenants'] ?? 0, 'bi-buildings', 'primary'], ['فعال', $totals['active'] ?? 0, 'bi-check-circle', 'success'],
                    ['معلق', $totals['suspended'] ?? 0, 'bi-pause-circle', 'warning'], ['کاربران', $totals['users'] ?? 0, 'bi-people', 'info'], ['سرنخ‌ها', $totals['leads'] ?? 0, 'bi-person-lines-fill', 'secondary']] as [$t, $n, $i, $c]): ?>
        <div class="col-6 col-md"><div class="stat-card"><span class="stat-icon bg-<?= $c ?>-subtle text-<?= $c ?>-emphasis"><i class="bi <?= $i ?>"></i></span>
            <span class="stat-body"><span class="stat-value"><?= e(fa_num($n)) ?></span><span class="stat-label"><?= e($t) ?></span></span></div></div>
    <?php endforeach; ?>
</div>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">مستأجران
        <a href="<?= e(route('platform.tenants.create')) ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg ms-1"></i>مستأجر جدید</a></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>شرکت</th><th>کد</th><th>کاربران</th><th>سرنخ‌ها</th><th>وضعیت</th><th>ساخت</th><th class="text-end">عملیات</th></tr></thead>
        <tbody>
        <?php foreach ($tenants as $t): $active = $t['status'] === 'active'; ?>
            <tr>
                <td class="fw-bold"><?= e($t['name']) ?></td>
                <td dir="ltr" class="text-end"><code><?= e($t['slug']) ?></code></td>
                <td><?= e(fa_num($t['users_count'])) ?></td><td><?= e(fa_num($t['leads_count'])) ?></td>
                <td><?= $active ? '<span class="badge text-bg-success">فعال</span>' : '<span class="badge text-bg-warning">معلق</span>' ?></td>
                <td class="small text-muted"><?= e(jdate($t['created_at'])) ?></td>
                <td class="text-end">
                    <form method="post" class="d-inline" action="<?= e(route('platform.tenants.status', ['id' => $t['id']])) ?>"
                          data-confirm="<?= $active ? 'مستأجر «' . e($t['name']) . '» معلق شود؟ کاربرانش دیگر نمی‌توانند وارد شوند.' : 'مستأجر «' . e($t['name']) . '» دوباره فعال شود؟' ?>">
                        <?= csrf_field() ?><input type="hidden" name="status" value="<?= $active ? 'suspended' : 'active' ?>">
                        <button class="btn btn-sm <?= $active ? 'btn-outline-warning' : 'btn-outline-success' ?>"><?= $active ? 'تعلیق' : 'فعال‌سازی' ?></button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
</div>
