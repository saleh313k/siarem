<?php
$canCreate = can('leads.create');
$canDelete = can('leads.delete');
$hasFilter = array_filter(array_diff_key($q, array_flip(['sort', 'dir', 'page']))) !== [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="text-muted"><?= e(fa_num($pager->total)) ?> سرنخ پیدا شد</div>
    <?php if ($canCreate): ?><a href="<?= e(route('leads.create')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg ms-1"></i> سرنخ جدید</a><?php endif; ?>
</div>

<form method="get" action="<?= e(route('leads.index')) ?>" class="card mb-3">
    <div class="card-body">
        <div class="row g-2">
            <div class="col-12 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" name="q" class="form-control" placeholder="جستجو: نام، شرکت، تلفن، ایمیل" value="<?= e($q['q'] ?? '') ?>">
                </div>
            </div>
            <div class="col-6 col-lg-2"><select name="lead_source" class="form-select"><?= options(labels('lead_sources'), $q['lead_source'] ?? '', 'همه منابع') ?></select></div>
            <div class="col-6 col-lg-2"><select name="request_type" class="form-select"><?= options(labels('request_types'), $q['request_type'] ?? '', 'همه انواع درخواست') ?></select></div>
            <div class="col-6 col-lg-2"><select name="stage_id" class="form-select"><?= options(array_column($stages, 'title_fa', 'id'), $q['stage_id'] ?? '', 'همه مراحل') ?></select></div>
            <?php if (can('leads.assign')): ?>
                <div class="col-6 col-lg-2"><select name="assigned_to" class="form-select"><?= options(['none' => 'بدون مسئول'] + $users, $q['assigned_to'] ?? '', 'همه مسئولان') ?></select></div>
            <?php endif; ?>
            <div class="col-6 col-lg-2"><select name="priority" class="form-select"><?= options(labels('priorities'), $q['priority'] ?? '', 'همه اولویت‌ها') ?></select></div>
            <div class="col-6 col-lg-2"><select name="status" class="form-select"><?= options(labels('lead_statuses'), $q['status'] ?? '', 'همه وضعیت‌ها') ?></select></div>
            <div class="col-6 col-lg-2"><input type="text" name="follow_from" class="form-control" data-jdate placeholder="پیگیری از تاریخ" autocomplete="off" value="<?= e($q['follow_from'] ?? '') ?>"></div>
            <div class="col-6 col-lg-2"><input type="text" name="follow_to" class="form-control" data-jdate placeholder="پیگیری تا تاریخ" autocomplete="off" value="<?= e($q['follow_to'] ?? '') ?>"></div>
            <div class="col-12 col-lg-2"><select name="follow_quick" class="form-select"><?= options(['overdue' => 'پیگیری عقب‌افتاده', 'today' => 'پیگیری امروز', 'none' => 'بدون پیگیری'], $q['follow_quick'] ?? '', 'پیگیری: همه') ?></select></div>
            <div class="col-12 col-lg d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-funnel ms-1"></i> اعمال فیلتر</button>
                <?php if ($hasFilter): ?><a class="btn btn-outline-secondary" href="<?= e(route('leads.index')) ?>" title="پاک کردن فیلترها"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </div>
        </div>
        <?php if (!empty($q['sort'])): ?><input type="hidden" name="sort" value="<?= e($q['sort']) ?>"><input type="hidden" name="dir" value="<?= e($q['dir'] ?? 'desc') ?>"><?php endif; ?>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th><?= sort_link('customer_name', 'مشتری', $sort, $dir) ?></th>
                <th>تلفن</th>
                <th>منبع / نوع درخواست</th>
                <th><?= sort_link('stage', 'مرحله', $sort, $dir) ?></th>
                <th><?= sort_link('priority', 'اولویت', $sort, $dir) ?></th>
                <th><?= sort_link('estimated_value', 'ارزش', $sort, $dir) ?></th>
                <th>مسئول</th>
                <th><?= sort_link('next_follow_up_at', 'پیگیری بعدی', $sort, $dir) ?></th>
                <th><?= sort_link('created_at', 'ثبت', $sort, $dir) ?></th>
                <th class="text-end">عملیات</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($leads as $l):
                $overdue = $l['status'] === 'active' && $l['next_follow_up_at'] && $l['next_follow_up_at'] < $filters['now']; ?>
                <tr>
                    <td><a class="fw-bold text-decoration-none" href="<?= e(route('leads.show', ['id' => $l['id']])) ?>"><?= e($l['customer_name']) ?></a>
                        <div class="small text-muted"><?= e($l['company_name'] ?: '—') ?></div></td>
                    <td dir="ltr" class="text-end text-nowrap"><?= e(fa_num($l['phone'])) ?></td>
                    <td><div><?= e(label('lead_sources', $l['lead_source'])) ?></div><div class="small text-muted"><?= e(label('request_types', $l['request_type'])) ?></div></td>
                    <td><?php include __DIR__ . '/../partials/stage_badge.php'; ?></td>
                    <td><?= badge('priorities', $l['priority']) ?></td>
                    <td class="text-nowrap"><?= e(money_short($l['estimated_value'])) ?></td>
                    <td class="text-nowrap"><?= e($l['assignee_name'] ?? '—') ?></td>
                    <td class="text-nowrap <?= $overdue ? 'text-danger fw-bold' : '' ?>">
                        <?= $l['next_follow_up_at'] ? e(jdatetime($l['next_follow_up_at'])) : '<span class="text-muted">—</span>' ?>
                        <?php if ($overdue): ?><i class="bi bi-alarm" title="عقب‌افتاده"></i><?php endif; ?></td>
                    <td class="text-muted small text-nowrap"><?= e(jdate($l['created_at'])) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(route('leads.show', ['id' => $l['id']])) ?>" title="مشاهده"><i class="bi bi-eye"></i></a>
                        <?php if (can('leads.edit')): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(route('leads.edit', ['id' => $l['id']])) ?>" title="ویرایش"><i class="bi bi-pencil"></i></a><?php endif; ?>
                        <?php if ($canDelete): ?>
                            <form method="post" action="<?= e(route('leads.destroy', ['id' => $l['id']])) ?>" class="d-inline" data-confirm="سرنخ «<?= e($l['customer_name']) ?>» همراه با پیگیری‌ها و تاریخچه‌اش برای همیشه حذف شود؟">
                                <?= csrf_field() ?><?= method_field('DELETE') ?>
                                <button class="btn btn-sm btn-outline-danger" type="submit" title="حذف"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$leads): ?><tr><td colspan="10" class="text-center text-muted py-5"><i class="bi bi-inbox fs-1 d-block mb-2"></i>سرنخی با این شرایط پیدا نشد.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pager->pages > 1): ?>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">نمایش <?= e(fa_num($pager->from())) ?> تا <?= e(fa_num($pager->to())) ?> از <?= e(fa_num($pager->total)) ?></small>
            <?php include __DIR__ . '/../partials/pagination.php'; ?>
        </div>
    <?php endif; ?>
</div>
