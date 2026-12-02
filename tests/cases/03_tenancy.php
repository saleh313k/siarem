<?php
declare(strict_types=1);

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\BusinessException;
use App\Services\DashboardService;
use App\Services\FollowUpService;
use App\Services\LeadService;
use App\Services\TenantService;
use Core\App;
use Core\Auth;
use Core\Database;
use Core\HttpException;
use Core\TenantContext;
use Core\Validator;

/** ساخت مستأجر B با مدیر؛ برمی‌گرداند [tenantId, adminUser]. شناسه‌ی مستأجر ۱ = A. */
function tn_make_b(string $slug = 'bco'): array
{
    $tid = (new TenantService())->create([
        'name' => 'شرکت B', 'slug' => $slug, 'admin_name' => 'مدیر B', 'admin_username' => 'admin_b', 'admin_password' => 'Passw0rdB1', 'admin_email' => null,
    ], null);
    $admin = TenantContext::run($tid, fn() => (new User())->findByUsername('admin_b'));
    return [$tid, $admin];
}
/** در زمینه‌ی مستأجر داده‌شده یک سرنخ با تلفن مشترک می‌سازد. */
function tn_lead(int $tid, array $admin, string $name, string $phone = '09121112233', ?string $follow = null): int
{
    return TenantContext::run($tid, function () use ($admin, $name, $phone, $follow) {
        $stage = (new PipelineStage())->findByKey('NEW_LEAD');
        return (new LeadService())->create(t_lead_data([
            'customer_name' => $name, 'phone' => $phone, 'pipeline_stage_id' => (int)$stage['id'], 'assigned_to' => (int)$admin['id'], 'next_follow_up_at' => $follow,
        ]), $admin);
    });
}

return function (TestRunner $t): void {
    $t->group('ایزوله‌سازی مستأجر — مدل‌ها و سرویس‌ها');

    $t->test('بدون زمینه‌ی مستأجر، دسترسی به داده متوقف می‌شود (fail closed)', function (TestRunner $t) {
        TenantContext::clear();
        $t->assertThrows(LogicException::class, fn() => (new Lead())->search([], null, 'created_at', 'desc', 10, 0));
        $t->assertThrows(LogicException::class, fn() => (new User())->find(1));
        $t->assertThrows(LogicException::class, fn() => (new FollowUp())->counts(null, 'a', 'b'));
        $t->assertThrows(LogicException::class, fn() => Validator::make(['x' => 1], ['x' => 'exists:users,id'])->fails());
    }, true);

    $t->test('ساخت مستأجر: ۵ مرحله، تنظیمات، مدیر اولیه — و رد slug رزرو/تکراری/رمز ضعیف', function (TestRunner $t) {
        [$tid, $adminB] = tn_make_b();
        $t->assertTrue($tid > 1);
        $t->assertSame(5, count(TenantContext::run($tid, fn() => (new PipelineStage())->ordered())));
        $t->assertSame('admin', $adminB['role']);
        $t->assertSame($tid, (int)$adminB['tenant_id']);
        $base = ['name' => 'x', 'admin_name' => 'مدیر', 'admin_username' => 'u1234', 'admin_password' => 'Passw0rd1', 'admin_email' => null];
        $t->assertThrows(BusinessException::class, fn() => (new TenantService())->create($base + ['slug' => 'bco'], null));       // تکراری
        $t->assertThrows(BusinessException::class, fn() => (new TenantService())->create($base + ['slug' => 'platform'], null));  // رزرو
        $t->assertThrows(BusinessException::class, fn() => (new TenantService())->create($base + ['slug' => 'Bad Slug!'], null)); // قالب
        $t->assertThrows(BusinessException::class, fn() => (new TenantService())->create(['admin_password' => 'weak'] + $base + ['slug' => 'okslug'], null));
        $t->assertSame(null, (new Tenant())->findBySlug('okslug'), 'ساخت ناقص نباید باقی بماند');
    }, true);

    $t->test('سرنخ/پیگیری/فعالیت مستأجر دیگر: find و findDetailed و forLead خالی', function (TestRunner $t) {
        $adminA = t_user('admin', 'a'); [$tidB, $adminB] = tn_make_b();
        $idB = tn_lead($tidB, $adminB, 'سرنخ B', '09121112233', t_future());
        $idA = tn_lead(1, $adminA, 'سرنخ A');
        $t->assertSame(null, (new Lead())->find($idB));
        $t->assertSame(null, (new Lead())->findDetailed($idB));
        $t->assertTrue((new Lead())->find($idA) !== null);
        $t->assertSame([], (new Activity())->forLead($idB));
        $t->assertSame([], (new FollowUp())->forLead($idB));
        $fuB = TenantContext::run($tidB, fn() => (new FollowUp())->forLead($idB)[0]['id']);
        $t->assertSame(null, (new FollowUp())->find((int)$fuB));
        $t->assertSame(null, (new FollowUp())->findDetailed((int)$fuB));
    }, true);

    $t->test('جست‌وجو/شمارش/آمار/نمودار/داشبورد فقط داده‌ی مستأجر جاری', function (TestRunner $t) {
        $adminA = t_user('admin', 'a'); [$tidB, $adminB] = tn_make_b();
        tn_lead(1, $adminA, 'فقط A'); tn_lead($tidB, $adminB, 'فقط B 1'); tn_lead($tidB, $adminB, 'فقط B 2', '09125556677');
        $leads = new Lead();
        $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');
        $f = ['now' => $now, 'today_end' => substr($now, 0, 10) . ' 23:59:59'];
        $names = array_column($leads->search($f, null, 'created_at', 'desc', 50, 0), 'customer_name');
        $t->assertSame(['فقط A'], $names);
        $t->assertSame(1, $leads->countSearch($f, null));
        $t->assertSame(0, $leads->countSearch(['q' => 'فقط B'] + $f, null));            // جست‌وجوی متنی هم نشت نمی‌کند
        $t->assertSame(1, array_sum(array_column($leads->countByStage(null), 'total')));
        $t->assertSame(1, array_sum(array_map(fn($r) => (int)$r['c'], $leads->countBySource(null))));
        $t->assertSame(1, array_sum($leads->dailyCreated('2000-01-01', null)));
        $t->assertSame(1, $leads->totalsByStatus(null)['active']['count']);
        $t->assertSame(1, count($leads->recent(null, 10)));
        $t->assertSame(1, count($leads->activeOptions(null)));
        $dash = (new DashboardService())->build($adminA);
        $t->assertSame(1, $dash['cards']['total']);
        $t->assertSame(1, count($dash['recent']));
        TenantContext::set($tidB);
        $t->assertSame(2, (new DashboardService())->build(TenantContext::run($tidB, fn() => (new User())->findByUsername('admin_b')))['cards']['total']);
    }, true);

    $t->test('مشتریان (گروه‌بندی تلفن) و سایر درخواست‌های مشتری با تلفن مشترک بین مستأجرها نشت نمی‌کنند', function (TestRunner $t) {
        $adminA = t_user('admin', 'a'); [$tidB, $adminB] = tn_make_b();
        $a1 = tn_lead(1, $adminA, 'مشتری A', '09129990000');
        $b1 = tn_lead($tidB, $adminB, 'مشتری B', '09129990000');
        tn_lead($tidB, $adminB, 'مشتری B دوم', '09129990000');
        $c = new Customer();
        $rows = $c->search(['type' => 'all', 'q' => ''], null, 20, 0);
        $t->assertSame(1, count($rows));
        $t->assertSame('مشتری A', $rows[0]['customer_name']);
        $t->assertSame(1, (int)$rows[0]['leads_count']);
        $t->assertSame(1, $c->countSearch(['type' => 'all', 'q' => ''], null));
        $t->assertSame(1, count($c->leadsOf('09129990000', null)));
        $t->assertSame(0, count((new Lead())->sameCustomer('09129990000', $a1, null)));
    }, true);

    $t->test('عملیات نوشتن روی داده‌ی مستأجر دیگر: update/delete مدل بی‌اثر؛ سرویس‌ها 404', function (TestRunner $t) {
        $adminA = t_user('admin', 'a'); t_login($adminA); [$tidB, $adminB] = tn_make_b();
        $idB = tn_lead($tidB, $adminB, 'قربانی', '09121112233', t_future());
        $leads = new Lead();
        $leads->update($idB, ['customer_name' => 'هک شد']);   // UPDATE ... AND tenant_id=A → هیچ ردیفی
        $leads->delete($idB);
        $row = TenantContext::run($tidB, fn() => (new Lead())->find($idB));
        $t->assertSame('قربانی', $row['customer_name']);
        $svc = new LeadService();
        $t->assertThrows(HttpException::class, fn() => $svc->moveStage($idB, 2, null, null, $adminA));
        $t->assertThrows(HttpException::class, fn() => $svc->update($idB, t_lead_data(['assigned_to' => $adminA['id']]), $adminA));
        $t->assertThrows(HttpException::class, fn() => $svc->delete($idB, $adminA));
        $t->assertThrows(HttpException::class, fn() => $svc->addActivity($idB, 'note', 'x', $adminA));
        $fuB = (int)TenantContext::run($tidB, fn() => (new FollowUp())->forLead($idB)[0]['id']);
        foreach (['complete', 'cancel', 'delete'] as $op) {
            $t->assertThrows(BusinessException::class, fn() => (new FollowUpService())->$op($fuB, $adminA));
        }
        $t->assertThrows(BusinessException::class, fn() => (new FollowUpService())->create(['lead_id' => $idB, 'follow_up_at' => t_future(), 'description' => null, 'assigned_to' => null], $adminA));
        // و داده‌ی B دست‌نخورده است
        $t->assertSame('pending', TenantContext::run($tidB, fn() => (new FollowUp())->forLead($idB)[0]['status']));
    }, true);

    $t->test('تخصیص سرنخ/پیگیری به کاربر مستأجر دیگر رد می‌شود', function (TestRunner $t) {
        $adminA = t_user('admin', 'a'); t_login($adminA); [$tidB, $adminB] = tn_make_b();
        $t->assertThrows(BusinessException::class, fn() => (new LeadService())->create(t_lead_data(['assigned_to' => (int)$adminB['id']]), $adminA), null);
        $idA = (new LeadService())->create(t_lead_data(['assigned_to' => $adminA['id']]), $adminA);
        $t->assertThrows(BusinessException::class, fn() => (new LeadService())->update($idA, t_lead_data(['assigned_to' => (int)$adminB['id']]), $adminA));
        $t->assertThrows(BusinessException::class, fn() => (new FollowUpService())->create(['lead_id' => $idA, 'follow_up_at' => t_future(), 'description' => null, 'assigned_to' => (int)$adminB['id']], $adminA));
        $u = (new User())->find((int)$adminB['id']);
        $t->assertSame(null, $u);
    }, true);

    $t->test('مرحله‌ی مستأجر دیگر برای سرنخ پذیرفته نمی‌شود', function (TestRunner $t) {
        $adminA = t_user('admin', 'a'); t_login($adminA); [$tidB] = tn_make_b();
        $stageB = (int)TenantContext::run($tidB, fn() => (new PipelineStage())->findByKey('QUALIFIED')['id']);
        $t->assertSame(null, (new PipelineStage())->find($stageB));
        $t->assertThrows(BusinessException::class, fn() => (new LeadService())->create(t_lead_data(['pipeline_stage_id' => $stageB]), $adminA));
    }, true);

    $t->test('Validator: unique/exists فقط در مستأجر جاری؛ نام کاربری مشترک بین مستأجرها مجاز', function (TestRunner $t) {
        $adminA = t_user('admin', 'a'); [$tidB, $adminB] = tn_make_b();
        // admin_b در B وجود دارد؛ در A می‌توان همان نام را ساخت
        $v = Validator::make(['u' => 'admin_b'], ['u' => 'unique:users,username']);
        $t->assertSame(false, $v->fails());
        $v = Validator::make(['u' => $adminA['username']], ['u' => 'unique:users,username']);
        $t->assertSame(true, $v->fails());
        $t->assertSame(true, Validator::make(['id' => (string)$adminB['id']], ['id' => 'exists:users,id'])->fails());
        $t->assertSame(false, Validator::make(['id' => (string)$adminA['id']], ['id' => 'exists:users,id'])->fails());
        TenantContext::run($tidB, function () use ($t) {
            (new User())->create(['full_name' => 'هم‌نام', 'username' => 'same_name', 'password' => 'x', 'role' => 'sales', 'is_active' => 1]);
        });
        (new User())->create(['full_name' => 'هم‌نام', 'username' => 'same_name', 'password' => 'x', 'role' => 'sales', 'is_active' => 1]);
        $t->assertTrue(true);
    }, true);

    $t->test('لاگ ممیزی: هر مستأجر فقط رویدادهای خودش؛ رویداد پلتفرم در رابط مستأجر دیده نمی‌شود', function (TestRunner $t) {
        $adminA = t_user('admin', 'a'); [$tidB, $adminB] = tn_make_b();
        AuditService::log('lead.updated', 'lead', 1, ['k' => 'A'], $adminA);
        TenantContext::run($tidB, fn() => AuditService::log('lead.updated', 'lead', 2, ['k' => 'B'], $adminB));
        $details = array_map(fn($r) => json_decode((string)$r['details'], true)['k'] ?? null, (new AuditLog())->search(['action' => 'lead.updated'], 20, 0));
        $t->assertSame(['A'], $details);
        $actionsA = (new AuditLog())->actions();
        $t->assertTrue(!in_array('tenant.created', $actionsA, true), 'tenant.created رویداد پلتفرم/مستأجر B است');
        $t->assertSame(0, (new AuditLog())->countSearch(['action' => 'tenant.created']));
    }, true);

    $t->group('ایزوله‌سازی مستأجر — ورود و پایگاه‌داده');

    $t->test('حالت SaaS: کد شرکت اشتباه، تعلیق، و اعتبار شرکت دیگر → ورود ناموفق با پیام یکسان', function (TestRunner $t) {
        App::setConfig('app.deployment', 'saas');
        $adminA = t_user('admin', 'a'); [$tidB, $adminB] = tn_make_b();
        (new User())->setPassword((int)$adminA['id'], password_hash('Passw0rdA1', PASSWORD_DEFAULT));
        $svc = new AuthService();
        $ip = '203.0.113.' . random_int(1, 250);
        $msgs = [];
        $msgs[] = $svc->attempt($adminA['username'], 'Passw0rdA1', $ip, 'no-such-company');   // شرکت ناموجود
        $msgs[] = $svc->attempt($adminA['username'], 'Passw0rdA1', $ip, 'bco');               // کاربرِ A با کد شرکت B
        $msgs[] = $svc->attempt($adminA['username'], 'Passw0rdA1', $ip, '');                  // کد شرکت خالی
        (new Tenant())->setStatus($tidB, 'suspended');
        $msgs[] = $svc->attempt('admin_b', 'Passw0rdB1', $ip, 'bco');                          // شرکت معلق، اعتبار درست
        foreach ($msgs as $m) {
            $t->assertSame(false, $m['ok']);
        }
        $t->assertSame(1, count(array_unique(array_column($msgs, 'message'))), 'پیام خطا برای همه‌ی حالت‌ها یکسان است (بدون افشای وجود شرکت/کاربر)');
        foreach (glob(BASE_PATH . '/storage/cache/login_*.json') ?: [] as $f) { @unlink($f); }
    }, true);

    $t->test('Auth::user: نشست متعلق به شرکت معلق یا شناسه‌ی کاربر مستأجر دیگر پذیرفته نمی‌شود', function (TestRunner $t) {
        $adminA = t_user('admin', 'a'); [$tidB, $adminB] = tn_make_b();
        // نشست جعلی: کاربر B با مستأجر A
        $_SESSION = ['auth_user_id' => (int)$adminB['id'], 'auth_tenant_id' => 1]; Auth::reset();
        $t->assertSame(false, Auth::check());
        // نشست درست
        $_SESSION = ['auth_user_id' => (int)$adminA['id'], 'auth_tenant_id' => 1]; Auth::reset();
        $t->assertSame(true, Auth::check());
        $t->assertSame(1, TenantContext::id());
        // تعلیق مستأجر → خروج اجباری
        (new Tenant())->setStatus(1, 'suspended'); Auth::reset();
        $t->assertSame(false, Auth::check());
    }, true);

    $t->test('پایگاه‌داده: کلیدهای خارجی مرکب ارجاع بین‌مستأجری را رد می‌کنند', function (TestRunner $t) {
        $adminA = t_user('admin', 'a'); [$tidB, $adminB] = tn_make_b();
        $idB = tn_lead($tidB, $adminB, 'B lead');
        $db = Database::getInstance();
        $stageB = (int)TenantContext::run($tidB, fn() => (new PipelineStage())->findByKey('NEW_LEAD')['id']);
        // پیگیری برای سرنخ B با tenant_id = A
        $t->assertThrows(\PDOException::class, fn() => $db->execute("INSERT INTO follow_ups (tenant_id, lead_id, follow_up_at, status) VALUES (1, ?, NOW(), 'pending')", [$idB]));
        // فعالیت برای سرنخ B با tenant_id = A
        $t->assertThrows(\PDOException::class, fn() => $db->execute("INSERT INTO activities (tenant_id, lead_id, activity_type, description) VALUES (1, ?, 'note', 'x')", [$idB]));
        // سرنخ A با مرحله‌ی B
        $t->assertThrows(\PDOException::class, fn() => $db->execute("INSERT INTO leads (tenant_id, customer_name, phone, pipeline_stage_id) VALUES (1, 'x', '09120000000', ?)", [$stageB]));
    }, true);
};
