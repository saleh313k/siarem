<div class="auth-wrap">
    <div class="auth-card single shadow-lg" style="max-width:440px">
        <div class="auth-form">
            <div class="brand-mark mb-3"><i class="bi bi-shield-lock"></i></div>
            <h2 class="h5 fw-bold mb-1">ورود مدیر پلتفرم</h2>
            <p class="text-muted small mb-4">مخصوص مدیران سیستم؛ کاربران شرکت‌ها از صفحه‌ی ورود عادی استفاده کنند.</p>
            <?php if ($m = toast('success')): ?><div class="alert alert-success py-2"><?= e($m) ?></div><?php endif; ?>
            <?php if ($m = error_for('username')): ?><div class="alert alert-danger py-2"><?= e($m) ?></div><?php endif; ?>
            <form method="post" action="<?= e(route('platform.login.attempt')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label" for="username">نام کاربری</label>
                    <input class="form-control" id="username" name="username" dir="ltr" value="<?= e(old('username')) ?>" autocomplete="username" required autofocus></div>
                <div class="mb-4"><label class="form-label" for="password">رمز عبور</label>
                    <input type="password" class="form-control" id="password" name="password" dir="ltr" autocomplete="current-password" required></div>
                <button class="btn btn-primary w-100 py-2">ورود</button>
            </form>
        </div>
    </div>
</div>
