<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mb-3"><div class="card-header">پروفایل من</div>
            <form method="post" action="<?= e(route('settings.profile')) ?>" class="card-body row g-3" novalidate>
                <?= csrf_field() ?><?= method_field('PUT') ?>
                <div class="col-12"><label class="form-label">نام و نام خانوادگی</label>
                    <input class="form-control<?= invalid_class('full_name') ?>" name="full_name" value="<?= e(old('full_name', $me['full_name'])) ?>" required><?= field_error('full_name') ?></div>
                <div class="col-md-6"><label class="form-label">ایمیل</label>
                    <input type="email" dir="ltr" class="form-control<?= invalid_class('email') ?>" name="email" value="<?= e(old('email', $me['email'])) ?>"><?= field_error('email') ?></div>
                <div class="col-md-6"><label class="form-label">موبایل</label>
                    <input dir="ltr" class="form-control<?= invalid_class('phone') ?>" name="phone" value="<?= e(fa_num(old('phone', $me['phone']))) ?>"><?= field_error('phone') ?></div>
                <div class="col-12 small text-muted">نام کاربری: <span dir="ltr"><?= e($me['username']) ?></span> · نقش: <?= e(label('roles', $me['role'])) ?></div>
                <div class="col-12"><button class="btn btn-primary">ذخیره پروفایل</button></div>
            </form></div>

        <div class="card" id="password"><div class="card-header">تغییر رمز عبور</div>
            <form method="post" action="<?= e(route('settings.password')) ?>" class="card-body row g-3" novalidate>
                <?= csrf_field() ?><?= method_field('PUT') ?>
                <div class="col-12"><label class="form-label">رمز عبور فعلی</label>
                    <input type="password" dir="ltr" class="form-control<?= invalid_class('current_password') ?>" name="current_password" autocomplete="current-password"><?= field_error('current_password') ?></div>
                <div class="col-md-6"><label class="form-label">رمز عبور جدید</label>
                    <input type="password" dir="ltr" class="form-control<?= invalid_class('password') ?>" name="password" autocomplete="new-password"><?= field_error('password') ?></div>
                <div class="col-md-6"><label class="form-label">تکرار رمز جدید</label>
                    <input type="password" dir="ltr" class="form-control" name="password_confirmation" autocomplete="new-password"></div>
                <div class="col-12 form-text">حداقل ۸ کاراکتر، شامل حرف و عدد.</div>
                <div class="col-12"><button class="btn btn-primary">تغییر رمز عبور</button></div>
            </form></div>
    </div>

    <div class="col-lg-6">
        <?php if ($canEditStages): ?>
        <div class="card mb-3" id="company"><div class="card-header">اطلاعات شرکت</div>
            <form method="post" action="<?= e(route('settings.company')) ?>" class="card-body row g-3" novalidate>
                <?= csrf_field() ?><?= method_field('PUT') ?>
                <div class="col-md-8"><label class="form-label">نام نمایشی شرکت</label>
                    <input class="form-control<?= invalid_class('company_name') ?>" name="company_name" value="<?= e(old('company_name', $tenantSettings['company_name'] ?? '')) ?>"><?= field_error('company_name') ?></div>
                <div class="col-md-4"><label class="form-label">واحد پول</label>
                    <input class="form-control<?= invalid_class('currency') ?>" name="currency" value="<?= e(old('currency', $tenantSettings['currency'] ?? config('app.currency'))) ?>"><?= field_error('currency') ?></div>
                <div class="col-12"><button class="btn btn-primary">ذخیره اطلاعات شرکت</button></div>
            </form></div>
        <?php endif; ?>
        <div class="card mb-3" id="stages"><div class="card-header">مراحل قیف فروش</div>
            <?php if ($canEditStages): ?>
            <form method="post" action="<?= e(route('settings.stages')) ?>" class="card-body" novalidate>
                <?= csrf_field() ?><?= method_field('PUT') ?>
                <?php foreach ($stages as $s): ?>
                    <div class="mb-3"><label class="form-label small text-muted d-flex justify-content-between"><span>مرحله <?= e(fa_num($s['sort_order'])) ?><?= (int)$s['is_final'] ? ' (نهایی)' : '' ?></span><code dir="ltr"><?= e($s['stage_key']) ?></code></label>
                        <input class="form-control<?= invalid_class('title_' . $s['id']) ?>" name="titles[<?= e($s['id']) ?>]" value="<?= e(old('titles', [])[$s['id']] ?? $s['title_fa']) ?>"><?= field_error('title_' . $s['id']) ?></div>
                <?php endforeach; ?>
                <div class="form-text mb-3">فقط عنوان فارسی قابل تغییر است؛ کلیدهای انگلیسی مراحل ثابت می‌مانند.</div>
                <button class="btn btn-primary">ذخیره عناوین</button>
            </form>
            <?php else: ?>
            <ul class="list-group list-group-flush"><?php foreach ($stages as $s): ?>
                <li class="list-group-item d-flex justify-content-between"><span><?= e($s['title_fa']) ?></span><code dir="ltr"><?= e($s['stage_key']) ?></code></li><?php endforeach; ?></ul>
            <?php endif; ?>
        </div>
        <div class="card"><div class="card-header">اطلاعات سامانه</div>
            <ul class="list-group list-group-flush detail-list">
                <li class="list-group-item"><span>نام سامانه</span><strong><?= e($system['app']) ?></strong></li>
                <li class="list-group-item"><span>شرکت</span><strong><?= e($system['company']) ?></strong></li>
                <li class="list-group-item"><span>منطقه زمانی</span><strong dir="ltr"><?= e($system['timezone']) ?></strong></li>
                <li class="list-group-item"><span>نسخه PHP</span><strong dir="ltr"><?= e($system['php']) ?></strong></li>
            </ul>
            <div class="card-footer small text-muted">برای شخصی‌سازی نام شرکت، ارز و منطقه زمانی فایل config/app.php را ویرایش کنید.</div>
        </div>
    </div>
</div>
