<?php /** expects $f (follow-up row), $returnInputs (hidden inputs html) */
if ($f['status'] === 'pending' && can('followups.manage')): ?>
    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#completeModal"
            data-action="<?= e(route('followups.complete', ['id' => $f['id']])) ?>" title="انجام شد"><i class="bi bi-check2-circle"></i></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#rescheduleModal"
            data-action="<?= e(route('followups.update', ['id' => $f['id']])) ?>"
            data-fill="<?= e(json_data(['follow_up_at' => jinput($f['follow_up_at'], true), 'description' => $f['description'], 'assigned_to' => (string)$f['assigned_to']])) ?>"
            title="تغییر زمان"><i class="bi bi-calendar2-event"></i></button>
    <form method="post" class="d-inline" action="<?= e(route('followups.cancel', ['id' => $f['id']])) ?>" data-confirm="این پیگیری لغو شود؟">
        <?= csrf_field() ?><?= $returnInputs ?>
        <button type="submit" class="btn btn-sm btn-outline-warning" title="لغو"><i class="bi bi-slash-circle"></i></button>
    </form>
<?php endif; ?>
<?php if (can('followups.delete')): ?>
    <form method="post" class="d-inline" action="<?= e(route('followups.destroy', ['id' => $f['id']])) ?>" data-confirm="این پیگیری برای همیشه حذف شود؟">
        <?= csrf_field() ?><?= method_field('DELETE') ?><?= $returnInputs ?>
        <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف"><i class="bi bi-trash"></i></button>
    </form>
<?php endif; ?>
