<?php
$u = $authUser ?? [];
$nav = static fn(bool $on): string => $on ? ' active' : '';
$leadsOpen = is_path('/leads', '/customers');
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? '') ?> | <?= e(config('app.name')) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23276351'/%3E%3Cpath d='M9 16l5 5 9-10' stroke='%23E3B23C' stroke-width='3' fill='none'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.rtl.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<div class="app-shell">

    <!-- Sidebar (right side in RTL; off-canvas on mobile) -->
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
        <div class="sidebar-head">
            <a href="<?= e(route('dashboard')) ?>" class="sidebar-brand text-decoration-none" id="sidebarLabel">
                <span class="brand-mark"><i class="bi bi-people-fill"></i></span>
                <span>
                    <strong class="d-block">سامانه CRM</strong>
                    <small class="opacity-75"><?= e($companyName ?? config('app.company')) ?></small>
                </span>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="بستن"></button>
        </div>

        <nav class="sidebar-nav">
            <a class="nav-item-link<?= $nav(is_path('/dashboard')) ?>" href="<?= e(route('dashboard')) ?>"><i class="bi bi-speedometer2"></i> داشبورد</a>

            <a class="nav-item-link d-flex<?= $nav($leadsOpen) ?>" data-bs-toggle="collapse" href="#navLeads" role="button" aria-expanded="<?= $leadsOpen ? 'true' : 'false' ?>" aria-controls="navLeads">
                <span><i class="bi bi-person-lines-fill"></i> سرنخ‌ها و مشتریان</span>
                <i class="bi bi-chevron-down ms-auto small"></i>
            </a>
            <div class="collapse<?= $leadsOpen ? ' show' : '' ?>" id="navLeads">
                <a class="nav-sub-link<?= $nav(is_path('/leads')) ?>" href="<?= e(route('leads.index')) ?>">همه سرنخ‌ها</a>
                <?php if (can('leads.create')): ?><a class="nav-sub-link" href="<?= e(route('leads.create')) ?>">ثبت سرنخ جدید</a><?php endif; ?>
                <a class="nav-sub-link<?= $nav(is_path('/customers')) ?>" href="<?= e(route('customers.index')) ?>">مشتریان</a>
            </div>

            <a class="nav-item-link<?= $nav(is_path('/pipeline')) ?>" href="<?= e(route('pipeline.index')) ?>"><i class="bi bi-kanban"></i> قیف فروش</a>
            <a class="nav-item-link d-flex<?= $nav(is_path('/followups')) ?>" href="<?= e(route('followups.index')) ?>">
                <span><i class="bi bi-bell"></i> پیگیری‌ها</span>
                <?php if (($overdueCount ?? 0) > 0): ?><span class="badge bg-danger rounded-pill ms-auto" title="پیگیری عقب‌افتاده"><?= e(fa_num($overdueCount)) ?></span><?php endif; ?>
            </a>
            <?php if (can('users.view')): ?>
                <a class="nav-item-link<?= $nav(is_path('/users')) ?>" href="<?= e(route('users.index')) ?>"><i class="bi bi-person-gear"></i> کاربران</a>
            <?php endif; ?>
            <?php if (($u['role'] ?? '') === 'admin'): ?>
                <a class="nav-item-link<?= $nav(is_path('/audit')) ?>" href="<?= e(route('audit.index')) ?>"><i class="bi bi-shield-check"></i> گزارش رویدادها</a>
            <?php endif; ?>
            <a class="nav-item-link<?= $nav(is_path('/settings')) ?>" href="<?= e(route('settings.index')) ?>"><i class="bi bi-gear"></i> تنظیمات</a>
        </nav>

        <form method="post" action="<?= e(route('logout')) ?>" class="sidebar-foot">
            <?= csrf_field() ?>
            <button type="submit" class="nav-item-link w-100 text-start border-0 bg-transparent"><i class="bi bi-box-arrow-right"></i> خروج</button>
        </form>
    </aside>

    <div class="main-col">
        <!-- Top bar -->
        <header class="topbar">
            <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="منو"><i class="bi bi-list fs-5"></i></button>
            <h1 class="topbar-title"><?= e($title ?? '') ?></h1>
            <div class="topbar-tools">
                <span class="text-muted small d-none d-md-inline"><i class="bi bi-calendar3 ms-1"></i><?= e(jdate_long(date('Y-m-d'), true)) ?></span>
                <a href="<?= e(route('followups.index', ['tab' => 'overdue'])) ?>" class="btn btn-light position-relative" title="پیگیری‌های عقب‌افتاده">
                    <i class="bi bi-bell"></i>
                    <?php if (($overdueCount ?? 0) > 0): ?><span class="position-absolute top-0 start-0 translate-middle badge rounded-pill bg-danger"><?= e(fa_num($overdueCount)) ?></span><?php endif; ?>
                </a>
                <div class="dropdown">
                    <button class="btn btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar"><?= e(initials($u['full_name'] ?? '')) ?></span>
                        <span class="d-none d-sm-block text-start lh-sm">
                            <span class="d-block small fw-bold"><?= e($u['full_name'] ?? '') ?></span>
                            <span class="d-block text-muted" style="font-size:.72rem"><?= e(label('roles', $u['role'] ?? '')) ?></span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="<?= e(route('settings.index')) ?>"><i class="bi bi-person ms-2"></i>پروفایل و تنظیمات</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= e(route('logout')) ?>"><?= csrf_field() ?>
                                <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right ms-2"></i>خروج</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="content">
            <?php foreach (['success' => 'success', 'danger' => 'danger', 'error' => 'warning'] as $type => $cls): ?>
                <?php if ($m = toast($type)): ?>
                    <div class="alert alert-<?= $cls ?> alert-dismissible fade show auto-dismiss" role="alert">
                        <i class="bi bi-<?= $cls === 'success' ? 'check-circle' : 'exclamation-triangle' ?> ms-2"></i><?= e($m) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?= $content ?>
        </main>

        <footer class="app-footer">© <?= e(fa_num(substr(dates()->format(date('Y-m-d'), false, false), 0, 4))) ?> <?= e($companyName ?? config('app.company')) ?> — نسخه نمایشی</footer>
    </div>
</div>

<!-- Generic delete / dangerous-action confirmation -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0"><h5 class="modal-title"><i class="bi bi-exclamation-triangle text-warning ms-2"></i>تأیید عملیات</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button></div>
            <div class="modal-body" id="confirmModalText">آیا مطمئن هستید؟</div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                <button type="button" class="btn btn-danger" id="confirmModalOk">بله، انجام شود</button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 start-0 p-3" id="toastContainer"></div>

<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/jalali-datepicker.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?= \Core\View::section('scripts') ?>
</body>
</html>
