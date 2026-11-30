<form method="get" action="<?= e(route('customers.index')) ?>" class="card mb-3"><div class="card-body">
    <div class="row g-2 align-items-center">
        <div class="col-md-5"><div class="input-group"><span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control" placeholder="جستجو: نام، شرکت، تلفن، ایمیل" value="<?= e($filters['q']) ?>"></div></div>
        <div class="col-md-4">
            <select name="type" class="form-select"><?= options(['customers' => 'مشتریان (دارای معامله برنده)', 'prospects' => 'مشتریان بالقوه (بدون معامله برنده)', 'all' => 'همه'], $filters['type']) ?></select></div>
        <div class="col-md-3"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-funnel ms-1"></i> اعمال</button></div>
    </div>
</div></form>

<div class="card">
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>مشتری</th><th>تلفن</th><th>تعداد درخواست</th><th>معاملات برنده</th><th>ارزش معاملات برنده</th><th>آخرین ثبت</th><th class="text-end">پروفایل</th></tr></thead>
        <tbody>
        <?php foreach ($customers as $c): ?>
            <tr>
                <td><a class="fw-bold text-decoration-none" href="<?= e(route('customers.show', ['id' => $c['id']])) ?>"><?= e($c['customer_name']) ?></a>
                    <div class="small text-muted"><?= e($c['company_name'] ?: '—') ?></div></td>
                <td dir="ltr" class="text-end"><?= e(fa_num($c['phone'])) ?></td>
                <td><?= e(fa_num($c['leads_count'])) ?></td>
                <td><?= (int)$c['won_count'] > 0 ? '<span class="badge text-bg-success">' . e(fa_num($c['won_count'])) . '</span>' : '<span class="text-muted">—</span>' ?></td>
                <td><?= e(money_short($c['won_value'])) ?></td>
                <td class="text-muted small"><?= e(jdate($c['last_created'])) ?></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(route('customers.show', ['id' => $c['id']])) ?>"><i class="bi bi-person-vcard"></i></a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$customers): ?><tr><td colspan="7" class="text-center text-muted py-5">موردی پیدا نشد.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php if ($pager->pages > 1): ?><div class="card-footer"><?php include __DIR__ . '/../partials/pagination.php'; ?></div><?php endif; ?>
</div>
