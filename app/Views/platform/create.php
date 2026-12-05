<form method="post" action="<?= e(route('platform.tenants.store')) ?>" class="card" style="max-width:760px" novalidate>
    <?= csrf_field() ?>
    <div class="card-body row g-3">
        <div class="col-md-7"><label class="form-label">نام شرکت <span class="text-danger">*</span></label>
            <input class="form-control<?= invalid_class('name') ?>" name="name" value="<?= e(old('name')) ?>" required><?= field_error('name') ?></div>
        <div class="col-md-5"><label class="form-label">کد شرکت <span class="text-danger">*</span></label>
            <input class="form-control<?= invalid_class('slug') ?>" name="slug" dir="ltr" value="<?= e(old('slug')) ?>" required><?= field_error('slug') ?></div>
        <div class="col-12"><hr class="my-1"><div class="small text-muted">مدیر اولیه‌ی شرکت</div></div>
        <div class="col-md-6"><label class="form-label">نام و نام خانوادگی <span class="text-danger">*</span></label>
            <input class="form-control<?= invalid_class('admin_name') ?>" name="admin_name" value="<?= e(old('admin_name')) ?>" required><?= field_error('admin_name') ?></div>
        <div class="col-md-6"><label class="form-label">نام کاربری <span class="text-danger">*</span></label>
            <input class="form-control<?= invalid_class('admin_username') ?>" name="admin_username" dir="ltr" value="<?= e(old('admin_username')) ?>" required><?= field_error('admin_username') ?></div>
        <div class="col-md-12"><label class="form-label">ایمیل</label>
            <input type="email" class="form-control<?= invalid_class('admin_email') ?>" name="admin_email" dir="ltr" value="<?= e(old('admin_email')) ?>"><?= field_error('admin_email') ?></div>
        <div class="col-md-6"><label class="form-label">رمز عبور <span class="text-danger">*</span></label>
            <input type="password" class="form-control<?= invalid_class('admin_password') ?>" name="admin_password" dir="ltr" autocomplete="new-password" required><?= field_error('admin_password') ?></div>
        <div class="col-md-6"><label class="form-label">تکرار رمز عبور</label>
            <input type="password" class="form-control" name="admin_password_confirmation" dir="ltr" autocomplete="new-password"></div>
    </div>
    <div class="card-footer d-flex gap-2"><button class="btn btn-primary px-4">ساخت مستأجر</button><a class="btn btn-light" href="<?= e(route('platform.index')) ?>">انصراف</a></div>
</form>
