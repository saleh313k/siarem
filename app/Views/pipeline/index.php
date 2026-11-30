<?php $stagesList = array_column($columns, 'stage'); ?>
<form method="get" action="<?= e(route('pipeline.index')) ?>" class="card mb-3"><div class="card-body">
    <div class="row g-2">
        <div class="col-md-4"><div class="input-group"><span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control" placeholder="جستجو در سرنخ‌ها" value="<?= e($q['q'] ?? '') ?>"></div></div>
        <?php if (can('leads.assign')): ?>
            <div class="col-md-3"><select name="assigned_to" class="form-select"><?= options(['none' => 'بدون مسئول'] + $users, $q['assigned_to'] ?? '', 'همه مسئولان') ?></select></div>
        <?php endif; ?>
        <div class="col-md-3"><select name="priority" class="form-select"><?= options(labels('priorities'), $q['priority'] ?? '', 'همه اولویت‌ها') ?></select></div>
        <div class="col-md d-flex gap-2"><button class="btn btn-primary flex-grow-1">فیلتر</button><a class="btn btn-outline-secondary" href="<?= e(route('pipeline.index')) ?>"><i class="bi bi-x-lg"></i></a></div>
    </div>
</div></form>

<?php if ($canMove): ?><div class="text-muted small mb-2"><i class="bi bi-info-circle ms-1"></i>کارت‌ها را بکشید و در ستون مرحله بعد رها کنید، یا از دکمه <i class="bi bi-arrow-left-right"></i> روی هر کارت استفاده کنید. انتقال به «برنده / از دست رفته» نیازمند تعیین نتیجه است.</div><?php endif; ?>

<div class="pipeline-board" id="pipelineBoard" data-move-url="<?= e(route('pipeline.move')) ?>" data-can-move="<?= $canMove ? '1' : '0' ?>">
    <?php foreach ($columns as $col): $s = $col['stage']; $final = (int)$s['is_final'] === 1; ?>
        <section class="pipeline-col <?= $final ? 'is-final' : '' ?>">
            <header class="pipeline-col-head">
                <span><?= e($s['title_fa']) ?></span>
                <span class="badge rounded-pill bg-white text-dark border" data-count><?= e(fa_num($col['count'])) ?></span>
            </header>
            <div class="pipeline-dropzone" data-stage-id="<?= e($s['id']) ?>" data-final="<?= $final ? '1' : '0' ?>" data-stage-title="<?= e($s['title_fa']) ?>">
                <?php foreach ($col['leads'] as $lead): $stages = $stagesList; include __DIR__ . '/_card.php'; endforeach; ?>
                <?php if (!$col['leads']): ?><div class="pipeline-empty text-muted small text-center">سرنخی وجود ندارد</div><?php endif; ?>
            </div>
            <?php if ($col['count'] > count($col['leads'])): ?>
                <div class="small text-center text-muted p-2">نمایش <?= e(fa_num(count($col['leads']))) ?> از <?= e(fa_num($col['count'])) ?> —
                    <a href="<?= e(route('leads.index', ['stage_id' => $s['id']])) ?>">مشاهده همه</a></div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>

<!-- Won / lost chooser, shown when a card enters the final stage -->
<div class="modal fade" id="outcomeModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">نتیجه نهایی سرنخ</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div>
    <div class="modal-body">
        <p class="mb-3">نتیجه سرنخ «<strong id="outcomeLeadName"></strong>» را مشخص کنید:</p>
        <div class="btn-group w-100 mb-3" role="group">
            <input type="radio" class="btn-check" name="pl_outcome" id="pl_won" value="won" checked><label class="btn btn-outline-success" for="pl_won"><i class="bi bi-trophy ms-1"></i>برنده</label>
            <input type="radio" class="btn-check" name="pl_outcome" id="pl_lost" value="lost"><label class="btn btn-outline-danger" for="pl_lost"><i class="bi bi-x-circle ms-1"></i>از دست رفته</label>
        </div>
        <div id="plLossBox" hidden><label class="form-label small" for="pl_reason">دلیل از دست رفتن (اختیاری)</label><input type="text" id="pl_reason" class="form-control" maxlength="255"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button><button type="button" class="btn btn-primary" id="outcomeConfirm">تأیید و انتقال</button></div>
</div></div></div>

<?php \Core\View::start('scripts'); ?><script src="<?= e(asset('js/pipeline.js')) ?>"></script><?php \Core\View::stop(); ?>
