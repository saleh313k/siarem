<div class="auth-wrap">
    <div class="auth-card shadow-lg">
        <div class="auth-brand">
            <div class="brand-mark mb-3"><i class="bi bi-people-fill"></i></div>
            <h1 class="h4 fw-bold mb-1"><?= e(config('app.name')) ?></h1>
            <p class="mb-0 opacity-75"><?= e(config('app.company')) ?></p>
            <ul class="list-unstyled mt-4 mb-0 small auth-features">
                <li><i class="bi bi-check2-circle"></i> مدیریت سرنخ‌ها و مشتریان</li>
                <li><i class="bi bi-check2-circle"></i> قیف فروش بصری</li>
                <li><i class="bi bi-check2-circle"></i> پیگیری‌های هوشمند و تقویم شمسی</li>
            </ul>
        </div>
        <div class="auth-form">
            <h2 class="h5 fw-bold mb-1">ورود به حساب کاربری</h2>
            <p class="text-muted small mb-4">نام کاربری و رمز عبور خود را وارد کنید.</p>

            <?php if ($m = toast('success')): ?><div class="alert alert-success py-2"><?= e($m) ?></div><?php endif; ?>
            <?php if ($m = toast('error')): ?><div class="alert alert-warning py-2"><?= e($m) ?></div><?php endif; ?>
            <?php if ($m = error_for('username')): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle ms-1"></i><?= e($m) ?></div><?php endif; ?>

            <form method="post" action="<?= e(route('login.attempt')) ?>" autocomplete="on" novalidate>
                <?= csrf_field() ?>
                <?php if (is_saas()): ?>
                <div class="mb-3">
                    <label for="tenant" class="form-label">کد شرکت</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-building"></i></span>
                        <input type="text" class="form-control" id="tenant" name="tenant" dir="ltr" value="<?= e(old('tenant')) ?>" autocomplete="organization" required>
                    </div>
                    <?= field_error('tenant') ?>
                </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label for="username" class="form-label">نام کاربری</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username" dir="ltr" value="<?= e(old('username')) ?>" autocomplete="username" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">رمز عبور</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" dir="ltr" autocomplete="current-password" required>
                        <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password" aria-label="نمایش رمز"><i class="bi bi-eye"></i></button>
                    </div>
                    <?= field_error('password') ?>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2"><i class="bi bi-box-arrow-in-left ms-1"></i> ورود</button>
            </form>
            <?php if (is_saas() && config('app.registration_enabled')): ?>
                <div class="text-center mt-3 small">شرکت شما ثبت نشده است؟ <a href="<?= e(route('register')) ?>">ثبت‌نام شرکت</a></div>
            <?php endif; ?>
        </div>
    </div>
</div>
