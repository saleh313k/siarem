<div class="<?= isset($authUser) ? 'text-center py-5' : 'auth-wrap' ?>">
    <div class="<?= isset($authUser) ? '' : 'auth-card single shadow-lg' ?>">
        <div class="<?= isset($authUser) ? '' : 'p-5 text-center' ?>">
            <div class="display-1 fw-bold text-primary"><?= e(fa_num($status)) ?></div>
            <h1 class="h4 mb-3"><?= e($title) ?></h1>
            <p class="text-muted"><?= e($text) ?></p>
            <?php if (!empty($debug)): ?><pre class="text-start small text-danger" dir="ltr"><?= e($debug) ?></pre><?php endif; ?>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary"><i class="bi bi-house ms-1"></i> بازگشت به صفحه اصلی</a>
        </div>
    </div>
</div>
