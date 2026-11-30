<?php $me = auth_user(); $isAdmin = $me['role'] === 'admin'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" class="d-flex gap-2 flex-grow-1" style="max-width:560px">
        <input type="search" name="q" class="form-control" placeholder="جستجوی کاربر…" value="<?= e($q['q'] ?? '') ?>">
        <select name="role" class="form-select" style="max-width:170px"><?= options(labels('roles'), $q['role'] ?? '', 'همه نقش‌ها') ?></select>
        <button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
    </form>
    <a href="<?= e(route('users.create')) ?>" class="btn btn-primary"><i class="bi bi-person-plus ms-1"></i> کاربر جدید</a>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>کاربر</th><th>نام کاربری</th><th>تماس</th><th>نقش</th><th>سرنخ‌های فعال</th><th>آخرین ورود</th><th>وضعیت</th><th class="text-end">عملیات</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u):
        $self = (int)$u['id'] === (int)$me['id'];
        $manageable = $isAdmin || ($u['role'] === 'sales'); ?>
        <tr class="<?= (int)$u['is_active'] ? '' : 'text-muted' ?>">
            <td><div class="d-flex align-items-center gap-2"><span class="avatar"><?= e(initials($u['full_name'])) ?></span>
                <div><strong><?= e($u['full_name']) ?></strong><?= $self ? ' <span class="badge bg-secondary-subtle text-dark">شما</span>' : '' ?><div class="small text-muted" dir="ltr"><?= e($u['email'] ?? '') ?></div></div></div></td>
            <td dir="ltr" class="text-end"><?= e($u['username']) ?></td>
            <td dir="ltr" class="text-end"><?= e($u['phone'] ? fa_num($u['phone']) : '—') ?></td>
            <td><?= badge('roles', $u['role']) ?></td>
            <td><?= e(fa_num($u['active_leads'])) ?></td>
            <td class="small text-muted"><?= $u['last_login_at'] ? e(jdatetime($u['last_login_at'])) : '—' ?></td>
            <td><?= (int)$u['is_active'] ? '<span class="badge text-bg-success">فعال</span>' : '<span class="badge text-bg-secondary">غیرفعال</span>' ?></td>
            <td class="text-end text-nowrap">
                <?php if ($manageable && !($self && !$isAdmin)): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(route('users.edit', ['id' => $u['id']])) ?>" title="ویرایش"><i class="bi bi-pencil"></i></a>
                    <?php if (!$self): ?>
                        <form method="post" class="d-inline" action="<?= e(route('users.toggle', ['id' => $u['id']])) ?>" data-confirm="وضعیت حساب «<?= e($u['full_name']) ?>» تغییر کند؟">
                            <?= csrf_field() ?><button class="btn btn-sm btn-outline-warning" title="فعال/غیرفعال"><i class="bi bi-power"></i></button></form>
                    <?php endif; ?>
                    <?php if ($isAdmin && !$self): ?>
                        <form method="post" class="d-inline" action="<?= e(route('users.destroy', ['id' => $u['id']])) ?>" data-confirm="کاربر «<?= e($u['full_name']) ?>» حذف شود؟ سرنخ‌های او بدون مسئول می‌شوند.">
                            <?= csrf_field() ?><?= method_field('DELETE') ?><button class="btn btn-sm btn-outline-danger" title="حذف"><i class="bi bi-trash"></i></button></form>
                    <?php endif; ?>
                <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="8" class="text-center text-muted py-5">کاربری پیدا نشد.</td></tr><?php endif; ?>
    </tbody></table></div></div>
