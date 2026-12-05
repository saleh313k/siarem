<div class="auth-wrap">
    <div class="auth-card single shadow-lg" style="max-width:640px">
        <div class="auth-form">
            <h2 class="h5 fw-bold mb-1">ثبت‌نام شرکت</h2>
            <p class="text-muted small mb-4">یک فضای کاری مستقل برای شرکت خود بسازید. مدیر اولیه‌ی شرکت همین حساب خواهد بود.</p>
            <form method="post" action="<?= e(route('register.store')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-7"><label class="form-label">نام شرکت <span class="text-danger">*</span></label>
                        <input class="form-control<?= invalid_class('name') ?>" name="name" value="<?= e(old('name')) ?>" required><?= field_error('name') ?></div>
                    <div class="col-md-5"><label class="form-label">کد شرکت (انگلیسی) <span class="text-danger">*</span></label>
                        <input class="form-control<?= invalid_class('slug') ?>" name="slug" dir="ltr" value="<?= e(old('slug')) ?>" placeholder="my-company" required><?= field_error('slug') ?>
                        <div class="form-text">هنگام ورود لازم است.</div></div>
                    <div class="col-md-6"><label class="form-label">نام و نام خانوادگی <span class="text-danger">*</span></label>
                        <input class="form-control<?= invalid_class('admin_name') ?>" name="admin_name" value="<?= e(old('admin_name')) ?>" required><?= field_error('admin_name') ?></div>
                    <div class="col-md-6"><label class="form-label">نام کاربری <span class="text-danger">*</span></label>
                        <input class="form-control<?= invalid_class('admin_username') ?>" name="admin_username" dir="ltr" value="<?= e(old('admin_username')) ?>" autocomplete="username" required><?= field_error('admin_username') ?></div>
                    <div class="col-12"><label class="form-label">ایمیل</label>
                        <input type="email" class="form-control<?= invalid_class('admin_email') ?>" name="admin_email" dir="ltr" value="<?= e(old('admin_email')) ?>"><?= field_error('admin_email') ?></div>
                    <div class="col-md-6"><label class="form-label">رمز عبور <span class="text-danger">*</span></label>
                        <input type="password" class="form-control<?= invalid_class('admin_password') ?>" name="admin_password" dir="ltr" autocomplete="new-password" required><?= field_error('admin_password') ?></div>
                    <div class="col-md-6"><label class="form-label">تکرار رمز عبور</label>
                        <input type="password" class="form-control" name="admin_password_confirmation" dir="ltr" autocomplete="new-password"></div>
                    <div class="col-12"><button class="btn btn-primary w-100 py-2">ساخت شرکت</button></div>
                </div>
            </form>
            <div class="text-center mt-3 small"><a href="<?= e(route('login')) ?>">بازگشت به ورود</a></div>
        </div>
    </div>
</div>
