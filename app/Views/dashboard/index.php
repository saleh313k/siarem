<?php
$tiles = [
    ['total',     'کل سرنخ‌ها',            'bi-people',             'primary', route('leads.index')],
    ['new',       'سرنخ‌های جدید',          'bi-person-plus',        'info',    route('leads.index', ['stage_id' => $stageIds['NEW_LEAD'] ?? ''])],
    ['contacted', 'تماس گرفته شده',         'bi-telephone-outbound', 'secondary', route('leads.index', ['stage_id' => $stageIds['CONTACTED'] ?? ''])],
    ['qualified', 'واجد شرایط',             'bi-patch-check',        'warning', route('leads.index', ['stage_id' => $stageIds['QUALIFIED'] ?? ''])],
    ['proposal',  'پیشنهاد ارسال‌شده',      'bi-file-earmark-text',  'accent',  route('leads.index', ['stage_id' => $stageIds['PROPOSAL_SENT'] ?? ''])],
    ['won',       'معاملات برنده',          'bi-trophy',             'success', route('leads.index', ['status' => 'won'])],
    ['lost',      'معاملات از دست رفته',    'bi-x-octagon',          'danger',  route('leads.index', ['status' => 'lost'])],
    ['overdue',   'پیگیری عقب‌افتاده',      'bi-alarm',              'danger',  route('followups.index', ['tab' => 'overdue'])],
    ['today',     'پیگیری‌های امروز',       'bi-calendar-check',     'primary', route('followups.index', ['tab' => 'today'])],
];
?>
<div class="row g-3 mb-3">
    <?php foreach ($tiles as [$key, $text, $icon, $color, $href]): ?>
        <div class="col-6 col-md-4 col-xl">
            <a href="<?= e($href) ?>" class="stat-card text-decoration-none">
                <span class="stat-icon bg-<?= e($color) ?>-subtle text-<?= e($color) ?>-emphasis"><i class="bi <?= e($icon) ?>"></i></span>
                <span class="stat-body">
                    <span class="stat-value"><?= e(fa_num($cards[$key] ?? 0)) ?></span>
                    <span class="stat-label"><?= e($text) ?></span>
                </span>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6"><div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
        <span class="stat-icon bg-success-subtle text-success-emphasis"><i class="bi bi-cash-coin"></i></span>
        <div><div class="text-muted small">ارزش معاملات برنده</div><div class="fs-5 fw-bold"><?= e(money_short($values['won'])) ?></div></div>
    </div></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
        <span class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i></span>
        <div><div class="text-muted small">ارزش تخمینی فرصت‌های فعال در قیف</div><div class="fs-5 fw-bold"><?= e(money_short($values['pipeline'])) ?></div></div>
    </div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">سرنخ‌ها بر اساس مرحله فروش</div>
        <div class="card-body"><div class="chart-box"><canvas id="chartStages"></canvas></div></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">سرنخ‌ها بر اساس منبع</div>
        <div class="card-body"><div class="chart-box"><canvas id="chartSources"></canvas></div></div></div></div>
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">سرنخ‌های ثبت‌شده در ۱۲ ماه اخیر (ماه شمسی)</div>
        <div class="card-body"><div class="chart-box"><canvas id="chartMonthly"></canvas></div></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">برنده در برابر از دست رفته</div>
        <div class="card-body"><div class="chart-box"><canvas id="chartWonLost"></canvas></div></div></div></div>
</div>

<script type="application/json" id="dashboard-data"><?= json_data($charts) ?></script>

<div class="row g-3">
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">آخرین سرنخ‌ها
                <a href="<?= e(route('leads.index')) ?>" class="small text-decoration-none">مشاهده همه</a></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>مشتری</th><th>منبع</th><th>مرحله</th><th>ثبت</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $l): ?>
                        <tr>
                            <td><a class="fw-bold text-decoration-none" href="<?= e(route('leads.show', ['id' => $l['id']])) ?>"><?= e($l['customer_name']) ?></a>
                                <div class="small text-muted"><?= e($l['company_name'] ?: '—') ?></div></td>
                            <td><?= e(label('lead_sources', $l['lead_source'])) ?></td>
                            <td><?php include __DIR__ . '/../partials/stage_badge.php'; ?></td>
                            <td class="text-muted small"><?= e(jdate($l['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recent): ?><tr><td colspan="4" class="text-center text-muted py-4">هنوز سرنخی ثبت نشده است.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">پیگیری‌های نزدیک
                <a href="<?= e(route('followups.index')) ?>" class="small text-decoration-none">همه پیگیری‌ها</a></div>
            <ul class="list-group list-group-flush">
                <?php foreach ($upcoming as $f): $isOver = $f['follow_up_at'] < $now; ?>
                    <li class="list-group-item d-flex gap-3 align-items-start <?= $isOver ? 'bg-danger-subtle' : '' ?>">
                        <span class="stat-icon sm <?= $isOver ? 'bg-danger-subtle text-danger-emphasis' : 'bg-primary-subtle text-primary-emphasis' ?>"><i class="bi <?= $isOver ? 'bi-alarm' : 'bi-clock' ?>"></i></span>
                        <div class="flex-grow-1">
                            <a class="fw-bold text-decoration-none" href="<?= e(route('leads.show', ['id' => $f['lead_id']])) ?>"><?= e($f['customer_name']) ?></a>
                            <div class="small text-muted"><?= e($f['description'] ?: 'بدون توضیح') ?></div>
                            <div class="small <?= $isOver ? 'text-danger fw-bold' : 'text-muted' ?>"><?= e(jdatetime($f['follow_up_at'])) ?><?= $isOver ? ' — عقب‌افتاده' : '' ?>
                                · <?= e($f['assignee_name'] ?? '—') ?></div>
                        </div>
                    </li>
                <?php endforeach; ?>
                <?php if (!$upcoming): ?><li class="list-group-item text-center text-muted py-4">پیگیری در انتظاری وجود ندارد.</li><?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php \Core\View::start('scripts'); ?>
<script src="<?= e(asset('vendor/chartjs/chart.umd.js')) ?>"></script>
<script src="<?= e(asset('js/dashboard.js')) ?>"></script>
<?php \Core\View::stop(); ?>
