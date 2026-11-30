<?php
$isClosed = $lead['status'] !== 'active';
$returnInputs = '<input type="hidden" name="return_lead" value="' . e($lead['id']) . '">';
$finalIds = array_values(array_map(fn($s) => (int)$s['id'], array_filter($stages, fn($s) => (int)$s['is_final'] === 1)));
$overdue = !$isClosed && $lead['next_follow_up_at'] && $lead['next_follow_up_at'] < date('Y-m-d H:i:s');
$borderClass = $lead['status'] === 'won' ? 'border-success' : ($lead['status'] === 'lost' ? 'border-danger' : '');
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <h2 class="h4 mb-0"><?= e($lead['customer_name']) ?></h2>
            <?php $l = $lead; include __DIR__ . '/../partials/stage_badge.php'; ?>
            <?= badge('priorities', $lead['priority']) ?>
        </div>
        <div class="text-muted"><?= e($lead['company_name'] ?: 'بدون شرکت') ?> · ثبت‌شده در <?= e(jdate_long($lead['created_at'])) ?></div>
    </div>
    <div class="d-flex gap-2">
        <?php if (can('leads.edit')): ?><a href="<?= e(route('leads.edit', ['id' => $lead['id']])) ?>" class="btn btn-outline-primary"><i class="bi bi-pencil ms-1"></i> ویرایش</a><?php endif; ?>
        <?php if (can('leads.delete')): ?>
            <form method="post" action="<?= e(route('leads.destroy', ['id' => $lead['id']])) ?>" data-confirm="این سرنخ همراه با پیگیری‌ها و تاریخچه‌اش برای همیشه حذف شود؟">
                <?= csrf_field() ?><?= method_field('DELETE') ?><button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash ms-1"></i> حذف</button></form>
        <?php endif; ?>
        <a href="<?= e(route('customers.show', ['id' => $lead['id']])) ?>" class="btn btn-light"><i class="bi bi-person-vcard ms-1"></i> پروفایل مشتری</a>
    </div>
</div>

<?php if ($lead['status'] === 'won'): ?>
    <div class="alert alert-success d-flex align-items-center"><i class="bi bi-trophy fs-4 ms-3"></i><div><strong>معامله با موفقیت بسته شد.</strong>
        <?php if ($lead['closed_at']): ?> تاریخ بستن: <?= e(jdate($lead['closed_at'])) ?><?php endif; ?></div></div>
<?php elseif ($lead['status'] === 'lost'): ?>
    <div class="alert alert-danger d-flex align-items-center"><i class="bi bi-x-octagon fs-4 ms-3"></i><div><strong>این فرصت از دست رفته است.</strong>
        <?php if ($lead['closed_at']): ?> تاریخ: <?= e(jdate($lead['closed_at'])) ?><?php endif; ?>
        <?php if ($lead['lost_reason']): ?><div>دلیل: <?= e($lead['lost_reason']) ?></div><?php endif; ?></div></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3 <?= $borderClass ?>">
            <div class="card-header">مشخصات سرنخ</div>
            <ul class="list-group list-group-flush detail-list">
                <li class="list-group-item"><span>تلفن</span><strong dir="ltr"><a class="text-decoration-none" href="tel:<?= e($lead['phone']) ?>"><?= e(fa_num($lead['phone'])) ?></a></strong></li>
                <li class="list-group-item"><span>ایمیل</span><strong dir="ltr"><?= $lead['email'] ? '<a class="text-decoration-none" href="mailto:' . e($lead['email']) . '">' . e($lead['email']) . '</a>' : '—' ?></strong></li>
                <li class="list-group-item"><span>شرکت</span><strong><?= e($lead['company_name'] ?: '—') ?></strong></li>
                <li class="list-group-item"><span>منبع</span><strong><?= e(label('lead_sources', $lead['lead_source'])) ?></strong></li>
                <li class="list-group-item"><span>نوع درخواست</span><strong><?= e(label('request_types', $lead['request_type'])) ?></strong></li>
                <li class="list-group-item"><span>مرحله فعلی</span><strong><?= e($lead['stage_title']) ?></strong></li>
                <li class="list-group-item"><span>کارشناس مسئول</span><strong><?= e($lead['assignee_name'] ?? '—') ?></strong></li>
                <li class="list-group-item"><span>ارزش تخمینی</span><strong><?= e(money($lead['estimated_value'])) ?></strong></li>
                <li class="list-group-item"><span>پیگیری بعدی</span>
                    <strong class="<?= $overdue ? 'text-danger' : '' ?>"><?= $lead['next_follow_up_at'] ? e(jdatetime($lead['next_follow_up_at'])) : '—' ?><?= $overdue ? ' (عقب‌افتاده)' : '' ?></strong></li>
            </ul>
            <?php if ($lead['description']): ?><div class="card-body border-top"><div class="small text-muted mb-1">توضیحات</div><div class="text-pre"><?= e($lead['description']) ?></div></div><?php endif; ?>
        </div>

        <?php if (can('pipeline.move')): ?>
        <div class="card mb-3">
            <div class="card-header">تغییر مرحله فروش</div>
            <form method="post" action="<?= e(route('leads.stage', ['id' => $lead['id']])) ?>" class="card-body" novalidate>
                <?= csrf_field() ?>
                <select name="stage_id" class="form-select mb-2" data-final-ids="<?= e(implode(',', $finalIds)) ?>" id="pipeline_stage_id"><?= options(array_column($stages, 'title_fa', 'id'), $lead['pipeline_stage_id']) ?></select>
                <div id="outcomeBox"<?= in_array((int)$lead['pipeline_stage_id'], $finalIds, true) ? '' : ' hidden' ?>>
                    <div class="btn-group w-100 mb-2" role="group">
                        <input type="radio" class="btn-check" name="outcome" id="outcome_won" value="won" <?= $lead['status'] !== 'lost' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-success btn-sm" for="outcome_won">برنده</label>
                        <input type="radio" class="btn-check" name="outcome" id="outcome_lost" value="lost" <?= $lead['status'] === 'lost' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-danger btn-sm" for="outcome_lost">از دست رفته</label>
                    </div>
                    <div id="lossBox"<?= $lead['status'] === 'lost' ? '' : ' hidden' ?>><input type="text" name="loss_reason" class="form-control form-control-sm mb-2" maxlength="255" placeholder="دلیل از دست رفتن (اختیاری)" value="<?= e($lead['lost_reason']) ?>"></div>
                </div>
                <?= field_error('stage_id') ?><?= field_error('outcome') ?>
                <button class="btn btn-primary btn-sm w-100" type="submit">اعمال تغییر مرحله</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($related): ?>
        <div class="card">
            <div class="card-header">سایر درخواست‌های این مشتری</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($related as $r): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a class="text-decoration-none" href="<?= e(route('leads.show', ['id' => $r['id']])) ?>"><?= e(label('request_types', $r['request_type'])) ?></a>
                        <?php $l = $r; include __DIR__ . '/../partials/stage_badge.php'; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-8">
        <!-- Follow-ups -->
        <div class="card mb-3" id="followups">
            <div class="card-header d-flex justify-content-between align-items-center">پیگیری‌ها
                <?php if (!$isClosed && can('followups.manage')): ?><button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addFollowUpModal"><i class="bi bi-plus-lg ms-1"></i>پیگیری جدید</button><?php endif; ?></div>
            <?php if ($followUps): ?>
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>زمان</th><th>مسئول</th><th>توضیحات</th><th>وضعیت</th><th class="text-end">عملیات</th></tr></thead>
                <tbody>
                <?php foreach ($followUps as $f): $late = $f['status'] === 'pending' && $f['follow_up_at'] < date('Y-m-d H:i:s'); ?>
                    <tr class="<?= $late ? 'table-danger' : '' ?>">
                        <td class="text-nowrap"><?= e(jdatetime($f['follow_up_at'])) ?></td>
                        <td><?= e($f['assignee_name'] ?? '—') ?></td>
                        <td><?= e($f['description'] ?: '—') ?></td>
                        <td><?= badge('followup_statuses', $f['status']) ?><?= $late ? ' <span class="badge text-bg-danger">عقب‌افتاده</span>' : '' ?></td>
                        <td class="text-end text-nowrap"><?php include __DIR__ . '/../partials/followup_actions.php'; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table></div>
            <?php else: ?><div class="card-body text-center text-muted">هنوز پیگیری‌ای ثبت نشده است.</div><?php endif; ?>
        </div>

        <!-- Activity timeline -->
        <div class="card" id="timeline">
            <div class="card-header">تاریخچه فعالیت‌ها</div>
            <div class="card-body">
                <form method="post" action="<?= e(route('leads.activities.store', ['id' => $lead['id']])) ?>" class="activity-form mb-4" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-2">
                        <div class="col-sm-3"><select name="activity_type" class="form-select"><?= options(array_intersect_key(labels('activity_types'), array_flip(['note', 'call', 'email', 'meeting'])), old('activity_type', 'note')) ?></select></div>
                        <div class="col-sm-7"><input type="text" name="description" class="form-control<?= invalid_class('description') ?>" placeholder="یادداشت، خلاصه تماس، ایمیل یا جلسه…" maxlength="2000" value="<?= e(old('description')) ?>" required></div>
                        <div class="col-sm-2"><button class="btn btn-primary w-100" type="submit">ثبت</button></div>
                    </div>
                    <?= field_error('description') ?>
                </form>
                <?php if ($activities): ?>
                <ul class="timeline list-unstyled mb-0">
                    <?php foreach ($activities as $a): ?>
                        <li class="timeline-item type-<?= e($a['activity_type']) ?>">
                            <span class="timeline-dot"><i class="bi <?= e(config('labels.activity_icons.' . $a['activity_type'], 'bi-circle')) ?>"></i></span>
                            <div class="timeline-body">
                                <div class="d-flex flex-wrap justify-content-between gap-2">
                                    <strong><?= e(label('activity_types', $a['activity_type'])) ?></strong>
                                    <small class="text-muted"><?= e(jdatetime($a['created_at'])) ?> · <?= e($a['user_name'] ?? 'سیستم') ?></small>
                                </div>
                                <div class="text-pre"><?= e($a['description']) ?></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?><div class="text-center text-muted">فعالیتی ثبت نشده است.</div><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php $leadId = $lead['id']; include __DIR__ . '/../partials/followup_modals.php'; ?>
