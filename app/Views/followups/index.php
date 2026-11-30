<?php
$tabs = [
    'overdue'   => ['عقب‌افتاده', 'bi-alarm', 'danger'],
    'today'     => ['امروز', 'bi-calendar-check', 'primary'],
    'upcoming'  => ['پیش‌رو', 'bi-calendar-plus', 'info'],
    'completed' => ['انجام‌شده', 'bi-check2-circle', 'success'],
    'cancelled' => ['لغو‌شده', 'bi-slash-circle', 'secondary'],
];
$returnInputs = '<input type="hidden" name="return_tab" value="' . e($tab) . '">';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills fu-tabs">
        <?php foreach ($tabs as $key => [$text, $icon, $color]): ?>
            <li class="nav-item"><a class="nav-link<?= $tab === $key ? ' active' : '' ?>" href="<?= e(route('followups.index', ['tab' => $key])) ?>">
                <i class="bi <?= e($icon) ?> ms-1"></i><?= e($text) ?>
                <span class="badge rounded-pill <?= $key === 'overdue' && $counts[$key] > 0 ? 'bg-danger' : 'bg-secondary-subtle text-dark' ?> ms-1"><?= e(fa_num($counts[$key])) ?></span></a></li>
        <?php endforeach; ?>
    </ul>
    <?php if (can('followups.manage')): ?><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFollowUpModal"><i class="bi bi-plus-lg ms-1"></i>پیگیری جدید</button><?php endif; ?>
</div>

<?php if ($tab === 'overdue' && $counts['overdue'] > 0): ?>
    <div class="alert alert-danger d-flex align-items-center"><i class="bi bi-exclamation-octagon fs-4 ms-3"></i>
        <div><strong><?= e(fa_num($counts['overdue'])) ?> پیگیری از موعد خود گذشته است.</strong> لطفاً آن‌ها را انجام یا زمان‌شان را به‌روزرسانی کنید.</div></div>
<?php endif; ?>

<form method="get" action="<?= e(route('followups.index')) ?>" class="card mb-3"><div class="card-body">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="row g-2">
        <div class="col-md-5"><div class="input-group"><span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control" placeholder="جستجو: مشتری، تلفن، توضیحات" value="<?= e($filters['q']) ?>"></div></div>
        <?php if (can('followups.all')): ?>
            <div class="col-md-4"><select name="assigned_to" class="form-select"><?= options($users, $filters['assigned_to'], 'همه کارشناسان') ?></select></div>
        <?php endif; ?>
        <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-funnel ms-1"></i> اعمال</button></div>
    </div>
</div></form>

<div class="card">
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>مشتری</th><th>تلفن</th><th>زمان پیگیری</th><th>مسئول</th><th>توضیحات</th><th>وضعیت</th><th class="text-end">عملیات</th></tr></thead>
        <tbody>
        <?php foreach ($followUps as $f):
            $late = $f['status'] === 'pending' && $f['follow_up_at'] < $now; ?>
            <tr class="<?= $late ? 'table-danger' : '' ?>">
                <td><a class="fw-bold text-decoration-none" href="<?= e(route('leads.show', ['id' => $f['lead_id']])) ?>"><?= e($f['customer_name']) ?></a>
                    <div class="small text-muted"><?= e($f['company_name'] ?: '—') ?></div></td>
                <td dir="ltr" class="text-end text-nowrap"><?= e(fa_num($f['phone'])) ?></td>
                <td class="text-nowrap <?= $late ? 'text-danger fw-bold' : '' ?>"><?= e(jdatetime($f['follow_up_at'])) ?>
                    <?php if ($f['status'] === 'completed' && $f['completed_at']): ?><div class="small text-muted fw-normal">انجام: <?= e(jdatetime($f['completed_at'])) ?></div><?php endif; ?></td>
                <td class="text-nowrap"><?= e($f['assignee_name'] ?? '—') ?></td>
                <td style="min-width:180px"><?= e($f['description'] ?: '—') ?></td>
                <td><?= badge('followup_statuses', $f['status']) ?><?= $late ? ' <span class="badge text-bg-danger">عقب‌افتاده</span>' : '' ?></td>
                <td class="text-end text-nowrap"><?php include __DIR__ . '/../partials/followup_actions.php'; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$followUps): ?><tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-calendar-x fs-1 d-block mb-2"></i>پیگیری‌ای در این بخش وجود ندارد.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php if ($pager->pages > 1): ?><div class="card-footer"><?php include __DIR__ . '/../partials/pagination.php'; ?></div><?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/followup_modals.php'; ?>
