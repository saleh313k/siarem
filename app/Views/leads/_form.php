<?php
/** expects: $lead (array, may be empty), $stages, $users, $finalStageIds, $canAssign, $action, $method */
$v = static fn(string $k, mixed $d = '') => old($k, $lead[$k] ?? $d);
$curStage = (int)$v('pipeline_stage_id', $stages[0]['id'] ?? 0);
$curOutcome = old('outcome', in_array($lead['status'] ?? '', ['won', 'lost'], true) ? $lead['status'] : 'won');
$nextVal = old('next_follow_up_at', jinput($lead['next_follow_up_at'] ?? null, true));
$isFinalNow = in_array($curStage, $finalStageIds, true);
$isEdit = !empty($lead['id']);
?>
<form method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?><?= $method === 'PUT' ? method_field('PUT') : '' ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">اطلاعات مشتری</div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="customer_name">نام مشتری <span class="text-danger">*</span></label>
                        <input type="text" class="form-control<?= invalid_class('customer_name') ?>" id="customer_name" name="customer_name" value="<?= e($v('customer_name')) ?>" maxlength="150" required>
                        <?= field_error('customer_name') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">شماره تماس <span class="text-danger">*</span></label>
                        <input type="text" class="form-control<?= invalid_class('phone') ?>" id="phone" name="phone" dir="ltr" inputmode="tel" placeholder="09121234567" value="<?= e(fa_num($v('phone'))) ?>" required>
                        <?= field_error('phone') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">ایمیل</label>
                        <input type="email" class="form-control<?= invalid_class('email') ?>" id="email" name="email" dir="ltr" value="<?= e($v('email')) ?>">
                        <?= field_error('email') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="company_name">نام شرکت</label>
                        <input type="text" class="form-control<?= invalid_class('company_name') ?>" id="company_name" name="company_name" value="<?= e($v('company_name')) ?>" maxlength="150">
                        <?= field_error('company_name') ?>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header">جزئیات درخواست</div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="lead_source">منبع سرنخ <span class="text-danger">*</span></label>
                        <select class="form-select<?= invalid_class('lead_source') ?>" id="lead_source" name="lead_source" required><?= options(labels('lead_sources'), $v('lead_source'), 'انتخاب کنید') ?></select>
                        <?= field_error('lead_source') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="request_type">نوع درخواست <span class="text-danger">*</span></label>
                        <select class="form-select<?= invalid_class('request_type') ?>" id="request_type" name="request_type" required><?= options(labels('request_types'), $v('request_type'), 'انتخاب کنید') ?></select>
                        <?= field_error('request_type') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">توضیحات</label>
                        <textarea class="form-control<?= invalid_class('description') ?>" id="description" name="description" rows="4"><?= e($v('description')) ?></textarea>
                        <?= field_error('description') ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">فروش و پیگیری</div>
                <div class="card-body row g-3">
                    <div class="col-12">
                        <label class="form-label" for="pipeline_stage_id">مرحله فروش</label>
                        <select class="form-select<?= invalid_class('pipeline_stage_id') ?>" id="pipeline_stage_id" name="pipeline_stage_id" data-final-ids="<?= e(implode(',', $finalStageIds)) ?>"><?= options(array_column($stages, 'title_fa', 'id'), $curStage) ?></select>
                        <?= field_error('pipeline_stage_id') ?>
                    </div>
                    <div class="col-12" id="outcomeBox"<?= $isFinalNow ? '' : ' hidden' ?>>
                        <div class="border rounded p-2 bg-light">
                            <div class="form-label mb-1">نتیجه نهایی <span class="text-danger">*</span></div>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="outcome" id="outcome_won" value="won" <?= $curOutcome === 'won' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-success" for="outcome_won"><i class="bi bi-trophy ms-1"></i>برنده</label>
                                <input type="radio" class="btn-check" name="outcome" id="outcome_lost" value="lost" <?= $curOutcome === 'lost' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-danger" for="outcome_lost"><i class="bi bi-x-circle ms-1"></i>از دست رفته</label>
                            </div>
                            <?= field_error('outcome') ?>
                            <div id="lossBox" class="mt-2"<?= $curOutcome === 'lost' ? '' : ' hidden' ?>>
                                <label class="form-label small" for="loss_reason">دلیل از دست رفتن (اختیاری)</label>
                                <input type="text" class="form-control form-control-sm" id="loss_reason" name="loss_reason" maxlength="255" value="<?= e($v('loss_reason')) ?>">
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="assigned_to">مسئول پیگیری</label>
                        <?php if ($canAssign): ?>
                            <select class="form-select<?= invalid_class('assigned_to') ?>" id="assigned_to" name="assigned_to"><?= options($users, $v('assigned_to', $isEdit ? '' : (auth_user()['id'] ?? '')), 'بدون مسئول') ?></select>
                        <?php else: ?>
                            <input type="text" class="form-control" disabled value="<?= e($isEdit ? ($lead['assignee_name'] ?? '—') : (auth_user()['full_name'] ?? '')) ?>">
                            <div class="form-text">سرنخ‌های شما به‌طور خودکار به خودتان تخصیص می‌یابد.</div>
                        <?php endif; ?>
                        <?= field_error('assigned_to') ?>
                    </div>
                    <div class="col-12" id="nextFollowBox"<?= $isFinalNow ? ' hidden' : '' ?>>
                        <label class="form-label" for="next_follow_up_at">تاریخ پیگیری بعدی</label>
                        <input type="text" class="form-control<?= invalid_class('next_follow_up_at') ?>" id="next_follow_up_at" name="next_follow_up_at" data-jdatetime autocomplete="off" placeholder="۱۴۰۵/۰۹/۱۰ ۱۰:۳۰" value="<?= e($nextVal) ?>">
                        <?= field_error('next_follow_up_at') ?>
                        <div class="form-text">با ثبت یا تغییر این تاریخ، یک پیگیری در بخش «پیگیری‌ها» ساخته یا به‌روز می‌شود.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="estimated_value">ارزش تخمینی معامله (<?= e(config('app.currency')) ?>)</label>
                        <input type="text" class="form-control<?= invalid_class('estimated_value') ?>" id="estimated_value" name="estimated_value" dir="ltr" inputmode="numeric" data-money value="<?= e(old('estimated_value', isset($lead['estimated_value']) ? (string)(int)$lead['estimated_value'] : '')) ?>">
                        <?= field_error('estimated_value') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="priority">اولویت</label>
                        <select class="form-select<?= invalid_class('priority') ?>" id="priority" name="priority"><?= options(labels('priorities'), $v('priority', 'medium')) ?></select>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2 ms-1"></i> <?= $isEdit ? 'ذخیره تغییرات' : 'ثبت سرنخ' ?></button>
        <a href="<?= e($isEdit ? route('leads.show', ['id' => $lead['id']]) : route('leads.index')) ?>" class="btn btn-light">انصراف</a>
    </div>
</form>
