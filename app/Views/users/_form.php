<?php /** expects $user, $roles, $action, $method */
$isEdit = !empty($user['id']); $v = static fn(string $k, mixed $d = '') => old($k, $user[$k] ?? $d); $isSelf = $isSelf ?? false; ?>
<form method="post" action="<?= e($action) ?>" novalidate class="card" style="max-width:820px">
    <?= csrf_field() ?><?= $method === 'PUT' ? method_field('PUT') : '' ?>
    <div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label" for="full_name">نام و نام خانوادگی <span class="text-danger">*</span></label>
            <input class="form-control<?= invalid_class('full_name') ?>" id="full_name" name="full_name" value="<?= e($v('full_name')) ?>" required><?= field_error('full_name') ?></div>
        <div class="col-md-6"><label class="form-label" for="username">نام کاربری <span class="text-danger">*</span></label>
            <input class="form-control<?= invalid_class('username') ?>" id="username" name="username" dir="ltr" value="<?= e($v('username')) ?>" required autocomplete="off"><?= field_error('username') ?></div>
        <div class="col-md-6"><label class="form-label" for="email">ایمیل</label>
            <input type="email" class="form-control<?= invalid_class('email') ?>" id="email" name="email" dir="ltr" value="<?= e($v('email')) ?>"><?= field_error('email') ?></div>
        <div class="col-md-6"><label class="form-label" for="phone">شماره موبایل</label>
            <input class="form-control<?= invalid_class('phone') ?>" id="phone" name="phone" dir="ltr" value="<?= e(fa_num($v('phone'))) ?>"><?= field_error('phone') ?></div>
        <div class="col-md-6"><label class="form-label" for="role">نقش <span class="text-danger">*</span></label>
            <select class="form-select<?= invalid_class('role') ?>" id="role" name="role" <?= $isSelf ? 'disabled' : '' ?>><?= options($roles, $v('role', 'sales')) ?></select>
            <?php if ($isSelf): ?><input type="hidden" name="role" value="<?= e($user['role']) ?>"><?php endif; ?><?= field_error('role') ?>
            <div class="form-text">مدیر کل: دسترسی کامل · مدیر فروش: مدیریت سرنخ‌ها و کارشناسان · کارشناس فروش: فقط سرنخ‌های خودش.</div></div>
        <div class="col-md-6"><label class="form-label" for="is_active">وضعیت حساب</label>
            <select class="form-select" id="is_active" name="is_active" <?= $isSelf ? 'disabled' : '' ?>><?= options(['1' => 'فعال', '0' => 'غیرفعال'], (string)(int)$v('is_active', 1)) ?></select>
            <?php if ($isSelf): ?><input type="hidden" name="is_active" value="1"><?php endif; ?></div>
        <div class="col-md-6"><label class="form-label" for="password"><?= $isEdit ? 'رمز عبور جدید (اختیاری)' : 'رمز عبور' ?><?= $isEdit ? '' : ' <span class="text-danger">*</span>' ?></label>
            <input type="password" class="form-control<?= invalid_class('password') ?>" id="password" name="password" dir="ltr" autocomplete="new-password"><?= field_error('password') ?></div>
        <div class="col-md-6"><label class="form-label" for="password_confirmation">تکرار رمز عبور</label>
            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" dir="ltr" autocomplete="new-password"></div>
    </div>
    <div class="card-footer d-flex gap-2"><button class="btn btn-primary px-4"><i class="bi bi-check2 ms-1"></i> ذخیره</button><a href="<?= e(route('users.index')) ?>" class="btn btn-light">انصراف</a></div>
</form>
