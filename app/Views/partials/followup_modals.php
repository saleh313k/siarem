<?php /** expects $returnInputs; optional: $leadId (fixed lead), $leadOptions, $users */
$assignable = can('leads.assign') && !empty($users); ?>
<!-- Add follow-up -->
<div class="modal fade" id="addFollowUpModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" action="<?= e(route('followups.store')) ?>">
    <?= csrf_field() ?><?= $returnInputs ?>
    <div class="modal-header"><h5 class="modal-title">ثبت پیگیری جدید</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div>
    <div class="modal-body">
        <?php if (!empty($leadId)): ?>
            <input type="hidden" name="lead_id" value="<?= e($leadId) ?>">
        <?php else: ?>
            <div class="mb-3"><label class="form-label">سرنخ <span class="text-danger">*</span></label>
                <select name="lead_id" class="form-select" required>
                    <option value="">انتخاب سرنخ فعال…</option>
                    <?php foreach ($leadOptions as $o): ?><option value="<?= e($o['id']) ?>"><?= e($o['customer_name'] . ($o['company_name'] ? ' — ' . $o['company_name'] : '')) ?></option><?php endforeach; ?>
                </select></div>
        <?php endif; ?>
        <div class="mb-3"><label class="form-label">زمان پیگیری <span class="text-danger">*</span></label>
            <input type="text" name="follow_up_at" class="form-control" data-jdatetime autocomplete="off" required placeholder="۱۴۰۵/۰۹/۱۰ ۱۰:۳۰"></div>
        <?php if ($assignable): ?>
            <div class="mb-3"><label class="form-label">مسئول پیگیری</label>
                <select name="assigned_to" class="form-select"><?= options($users, auth_user()['id'] ?? null, 'مسئول سرنخ') ?></select></div>
        <?php endif; ?>
        <div class="mb-0"><label class="form-label">توضیحات</label><textarea name="description" class="form-control" rows="3" maxlength="2000"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button><button class="btn btn-primary" type="submit">ثبت پیگیری</button></div>
</form></div></div>

<!-- Complete follow-up -->
<div class="modal fade" id="completeModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-dynamic>
    <?= csrf_field() ?><?= $returnInputs ?>
    <div class="modal-header"><h5 class="modal-title">انجام پیگیری</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div>
    <div class="modal-body"><label class="form-label">نتیجه پیگیری (اختیاری)</label>
        <textarea name="note" class="form-control" rows="3" maxlength="1000" placeholder="مثلاً: مشتری پیشنهاد را بررسی می‌کند"></textarea>
        <div class="form-text">این متن در تاریخچه فعالیت‌های سرنخ ثبت می‌شود.</div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button><button class="btn btn-success" type="submit"><i class="bi bi-check2-circle ms-1"></i>ثبت انجام</button></div>
</form></div></div>

<!-- Reschedule follow-up -->
<div class="modal fade" id="rescheduleModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" data-dynamic>
    <?= csrf_field() ?><?= method_field('PUT') ?><?= $returnInputs ?>
    <div class="modal-header"><h5 class="modal-title">ویرایش / تغییر زمان پیگیری</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label">زمان پیگیری <span class="text-danger">*</span></label>
            <input type="text" name="follow_up_at" class="form-control" data-jdatetime autocomplete="off" required></div>
        <?php if ($assignable): ?>
            <div class="mb-3"><label class="form-label">مسئول پیگیری</label><select name="assigned_to" class="form-select"><?= options($users, null, 'بدون تغییر') ?></select></div>
        <?php endif; ?>
        <div class="mb-0"><label class="form-label">توضیحات</label><textarea name="description" class="form-control" rows="3" maxlength="2000"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button><button class="btn btn-primary" type="submit">ذخیره</button></div>
</form></div></div>
