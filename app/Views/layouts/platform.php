<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? '') ?> | پلتفرم <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.rtl.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<nav class="navbar bg-white border-bottom px-3">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= e(route('platform.index')) ?>"><span class="brand-mark" style="width:34px;height:34px;font-size:1rem"><i class="bi bi-diagram-3"></i></span> پلتفرم <?= e(config('app.name')) ?></a>
    <div class="d-flex align-items-center gap-3">
        <span class="small text-muted"><i class="bi bi-person-badge ms-1"></i><?= e($platformAdmin['full_name'] ?? '') ?></span>
        <form method="post" action="<?= e(route('platform.logout')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-right ms-1"></i>خروج</button></form>
    </div>
</nav>
<main class="container-xl py-4">
    <h1 class="h4 mb-3"><?= e($title ?? '') ?></h1>
    <?php foreach (['success' => 'success', 'danger' => 'danger'] as $type => $cls): if ($m = toast($type)): ?>
        <div class="alert alert-<?= $cls ?> alert-dismissible fade show"><?= e($m) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button></div>
    <?php endif; endforeach; ?>
    <?= $content ?>
</main>
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header border-0"><h5 class="modal-title">تأیید عملیات</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div>
    <div class="modal-body" id="confirmModalText"></div>
    <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button><button type="button" class="btn btn-danger" id="confirmModalOk">بله</button></div>
</div></div></div>
<div class="toast-container position-fixed bottom-0 start-0 p-3" id="toastContainer"></div>
<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
