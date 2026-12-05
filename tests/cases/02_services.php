<?php
declare(strict_types=1);

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\BusinessException;
use App\Services\FollowUpService;
use App\Services\LeadService;
use Core\Auth;
use Core\Database;

/** ساخت کاربر تست و ورود شبیه‌سازی‌شده (نشست). */
function t_user(string $role, string $name): array
{
    $id = (new User())->create(['full_name' => $name, 'username' => $name . random_int(1000, 99999), 'password' => password_hash('x', PASSWORD_DEFAULT), 'role' => $role, 'is_active' => 1]);
    return (new User())->find($id);
}
function t_login(array $u): void { $_SESSION['auth_user_id'] = (int)$u['id']; $_SESSION['auth_tenant_id'] = (int)$u['tenant_id']; Auth::reset(); }
function t_lead_data(array $over = []): array
{
    return $over + ['customer_name' => 'مشتری تست', 'phone' => '09120000000', 'email' => null, 'company_name' => null, 'lead_source' => 'Website',
        'request_type' => 'Other', 'description' => null, 'pipeline_stage_id' => 1, 'assigned_to' => null, 'next_follow_up_at' => null,
        'estimated_value' => 1000, 'priority' => 'medium', 'outcome' => null, 'loss_reason' => null];
}
function t_future(string $mod = '+2 days'): string { return (new DateTimeImmutable('now'))->modify($mod)->format('Y-m-d H:i:00'); }

return function (TestRunner $t): void {
    $leads = new Lead();
    $fus = new FollowUp();

    $t->group('LeadService — قوانین مرحله/وضعیت');
    $t->test('مرحله‌ی نهایی بدون نتیجه رد می‌شود', function (TestRunner $t) {
        $admin = t_user('admin', 'a'); t_login($admin);
        $t->assertThrows(BusinessException::class, fn() => (new LeadService())->create(t_lead_data(['pipeline_stage_id' => 5]), $admin), 'requires_outcome');
    }, true);
    $t->test('ایجاد سرنخ فعال با پیگیری: ساخت follow_up و همگام‌سازی next_follow_up_at', function (TestRunner $t) use ($leads, $fus) {
        $admin = t_user('admin', 'a'); t_login($admin);
        $at = t_future();
        $id = (new LeadService())->create(t_lead_data(['assigned_to' => $admin['id'], 'next_follow_up_at' => $at]), $admin);
        $lead = $leads->find($id);
        $t->assertSame('active', $lead['status']);
        $t->assertSame($at, $lead['next_follow_up_at']);
        $t->assertSame(1, count($fus->forLead($id)));
        $t->assertTrue(count((new Activity())->forLead($id)) >= 2);
    }, true);
    $t->test('ویرایش تاریخ پیگیری، پیگیری موجود را جابه‌جا می‌کند (نه تکراری)', function (TestRunner $t) use ($leads, $fus) {
        $admin = t_user('admin', 'a'); t_login($admin); $svc = new LeadService();
        $id = $svc->create(t_lead_data(['assigned_to' => $admin['id'], 'next_follow_up_at' => t_future('+2 days')]), $admin);
        $new = t_future('+5 days');
        $svc->update($id, t_lead_data(['assigned_to' => $admin['id'], 'next_follow_up_at' => $new]), $admin);
        $t->assertSame($new, $leads->find($id)['next_follow_up_at']);
        $all = $fus->forLead($id);
        $t->assertSame(1, count($all));
        $t->assertSame($new, $all[0]['follow_up_at']);
    }, true);
    $t->test('پاک‌کردن تاریخ پیگیری، پیگیری را لغو می‌کند', function (TestRunner $t) use ($leads, $fus) {
        $admin = t_user('admin', 'a'); t_login($admin); $svc = new LeadService();
        $id = $svc->create(t_lead_data(['assigned_to' => $admin['id'], 'next_follow_up_at' => t_future()]), $admin);
        $svc->update($id, t_lead_data(['assigned_to' => $admin['id'], 'next_follow_up_at' => null]), $admin);
        $t->assertSame(null, $leads->find($id)['next_follow_up_at']);
        $t->assertSame('cancelled', $fus->forLead($id)[0]['status']);
    }, true);
    $t->test('تاریخ گذشته برای پیگیری رد می‌شود', function (TestRunner $t) {
        $admin = t_user('admin', 'a'); t_login($admin);
        $t->assertThrows(BusinessException::class, fn() => (new LeadService())->create(t_lead_data(['assigned_to' => $admin['id'], 'next_follow_up_at' => t_future('-3 days')]), $admin));
    }, true);
    $t->test('برنده‌شدن: لغو پیگیری‌ها، status=won، closed_at؛ بازگشایی: active', function (TestRunner $t) use ($leads, $fus) {
        $admin = t_user('admin', 'a'); t_login($admin); $svc = new LeadService();
        $id = $svc->create(t_lead_data(['assigned_to' => $admin['id'], 'next_follow_up_at' => t_future()]), $admin);
        $svc->moveStage($id, 5, 'won', null, $admin);
        $l = $leads->find($id);
        $t->assertSame('won', $l['status']);
        $t->assertTrue($l['closed_at'] !== null);
        $t->assertSame(null, $l['next_follow_up_at']);
        $t->assertSame('cancelled', $fus->forLead($id)[0]['status']);
        $svc->moveStage($id, 3, null, null, $admin);
        $l = $leads->find($id);
        $t->assertSame('active', $l['status']);
        $t->assertSame(null, $l['closed_at']);
    }, true);
    $t->test('از دست رفتن: دلیل ذخیره می‌شود', function (TestRunner $t) use ($leads) {
        $admin = t_user('admin', 'a'); t_login($admin); $svc = new LeadService();
        $id = $svc->create(t_lead_data(['assigned_to' => $admin['id']]), $admin);
        $svc->moveStage($id, 5, 'lost', 'گران بود', $admin);
        $t->assertSame('lost', $leads->find($id)['status']);
        $t->assertSame('گران بود', $leads->find($id)['lost_reason']);
    }, true);
    $t->test('کارشناس فروش: سرنخ خودکار به خودش تخصیص می‌یابد و به سرنخ دیگران دسترسی ندارد', function (TestRunner $t) use ($leads) {
        $s1 = t_user('sales', 's1'); $s2 = t_user('sales', 's2'); t_login($s1); $svc = new LeadService();
        $id = $svc->create(t_lead_data(['assigned_to' => $s2['id']]), $s1);
        $t->assertSame((int)$s1['id'], (int)$leads->find($id)['assigned_to']);
        $t->assertTrue($svc->canAccess($leads->find($id), $s1));
        $t->assertSame(false, $svc->canAccess($leads->find($id), $s2));
    }, true);
    $t->test('تغییر مسئول، پیگیری‌های در انتظار را منتقل می‌کند', function (TestRunner $t) use ($fus) {
        $admin = t_user('admin', 'a'); $s2 = t_user('sales', 's2'); t_login($admin); $svc = new LeadService();
        $id = $svc->create(t_lead_data(['assigned_to' => $admin['id'], 'next_follow_up_at' => t_future()]), $admin);
        $svc->update($id, t_lead_data(['assigned_to' => $s2['id'], 'next_follow_up_at' => $fus->forLead($id)[0]['follow_up_at']]), $admin);
        $t->assertSame((int)$s2['id'], (int)$fus->forLead($id)[0]['assigned_to']);
    }, true);
    $t->test('حذف سرنخ: cascade روی پیگیری‌ها و فعالیت‌ها + لاگ ممیزی', function (TestRunner $t) use ($leads, $fus) {
        $admin = t_user('admin', 'a'); t_login($admin); $svc = new LeadService();
        $id = $svc->create(t_lead_data(['assigned_to' => $admin['id'], 'next_follow_up_at' => t_future()]), $admin);
        $svc->delete($id, $admin);
        $t->assertSame(null, $leads->find($id));
        $t->assertSame([], $fus->forLead($id));
        $t->assertSame([], (new Activity())->forLead($id));
        $logs = (new AuditLog())->search(['action' => 'lead.deleted'], 5, 0);
        $t->assertSame($id, (int)$logs[0]['entity_id']);
    }, true);
    $t->test('کارشناس فروش نمی‌تواند سرنخ حذف کند', function (TestRunner $t) {
        $s1 = t_user('sales', 's1'); t_login($s1); $svc = new LeadService();
        $id = $svc->create(t_lead_data(), $s1);
        $t->assertThrows(\Core\HttpException::class, fn() => $svc->delete($id, $s1));
    }, true);

    $t->group('FollowUpService');
    $t->test('ایجاد/انجام/لغو و همگام‌سازی lead', function (TestRunner $t) use ($leads, $fus) {
        $admin = t_user('admin', 'a'); t_login($admin);
        $id = (new LeadService())->create(t_lead_data(['assigned_to' => $admin['id']]), $admin);
        $svc = new FollowUpService();
        $a = $svc->create(['lead_id' => $id, 'follow_up_at' => t_future('+1 day'), 'description' => 'الف', 'assigned_to' => null], $admin);
        $b = $svc->create(['lead_id' => $id, 'follow_up_at' => t_future('+3 days'), 'description' => 'ب', 'assigned_to' => null], $admin);
        $t->assertSame($fus->find($a)['follow_up_at'], $leads->find($id)['next_follow_up_at']);
        $svc->complete($a, $admin, 'ok');
        $t->assertSame($fus->find($b)['follow_up_at'], $leads->find($id)['next_follow_up_at']);
        $svc->cancel($b, $admin);
        $t->assertSame(null, $leads->find($id)['next_follow_up_at']);
        $t->assertThrows(BusinessException::class, fn() => $svc->complete($a, $admin)); // دیگر pending نیست
    }, true);
    $t->test('پیگیری برای سرنخ بسته ثبت نمی‌شود', function (TestRunner $t) {
        $admin = t_user('admin', 'a'); t_login($admin); $svc = new LeadService();
        $id = $svc->create(t_lead_data(['assigned_to' => $admin['id']]), $admin);
        $svc->moveStage($id, 5, 'won', null, $admin);
        $t->assertThrows(BusinessException::class, fn() => (new FollowUpService())->create(['lead_id' => $id, 'follow_up_at' => t_future(), 'description' => null, 'assigned_to' => null], $admin));
    }, true);
    $t->test('عقب‌افتاده/امروز/پیش‌رو انحصاری‌اند', function (TestRunner $t) use ($fus) {
        $admin = t_user('admin', 'a'); t_login($admin);
        $id = (new LeadService())->create(t_lead_data(['assigned_to' => $admin['id']]), $admin);
        foreach (['-2 days', '+1 day', '+6 days'] as $m) {
            $fus->create(['lead_id' => $id, 'assigned_to' => $admin['id'], 'follow_up_at' => t_future($m), 'status' => 'pending']);
        }
        $now = (new DateTimeImmutable())->format('Y-m-d H:i:s'); $end = (new DateTimeImmutable())->format('Y-m-d') . ' 23:59:59';
        $c = $fus->counts((int)$admin['id'], $now, $end);
        $t->assertSame(1, $c['overdue']);
        $t->assertSame(0, $c['today']);
        $t->assertSame(2, $c['upcoming']);
    }, true);

    $t->group('AuditService / AuthService');
    $t->test('ثبت رویداد با کاربر، IP و جزئیات', function (TestRunner $t) {
        $admin = t_user('admin', 'a'); t_login($admin);
        $_SERVER['REMOTE_ADDR'] = '203.0.113.9';
        AuditService::log('lead.updated', 'lead', 7, ['k' => 'مقدار']);
        $row = (new AuditLog())->search(['action' => 'lead.updated'], 1, 0)[0];
        $t->assertSame((int)$admin['id'], (int)$row['user_id']);
        $t->assertSame('203.0.113.9', $row['ip_address']);
        $t->assertSame(['k' => 'مقدار'], json_decode($row['details'], true));
    }, true);
    $t->test('ورود ناموفق ثبت می‌شود و پس از ۵ تلاش قفل می‌شود', function (TestRunner $t) {
        $_SERVER['REMOTE_ADDR'] = '198.51.100.' . random_int(1, 250);
        $svc = new AuthService(); $name = 'nouser' . random_int(1000, 99999);
        for ($i = 0; $i < 5; $i++) {
            $r = $svc->attempt($name, 'wrong', $_SERVER['REMOTE_ADDR']);
            $t->assertSame(false, $r['ok']);
        }
        $r = $svc->attempt($name, 'wrong', $_SERVER['REMOTE_ADDR']);
        $t->assertTrue(str_contains($r['message'], 'تلاش‌های ناموفق'));
        \Core\TenantContext::set(1);   // AuthService پس از ورود ناموفق زمینه را پاک می‌کند
        $actions = array_column((new AuditLog())->search(['action' => ''], 20, 0), 'action');
        $t->assertTrue(in_array('login.failed', $actions, true));
        $t->assertTrue(in_array('login.locked', $actions, true));
        foreach (glob(BASE_PATH . '/storage/cache/login_*.json') ?: [] as $f) { @unlink($f); }
    }, true);
    $t->test('کاربر غیرفعال نمی‌تواند وارد شود', function (TestRunner $t) {
        $u = (new User())->create(['full_name' => 'x', 'username' => 'inactive_t', 'password' => password_hash('Passw0rd1', PASSWORD_DEFAULT), 'role' => 'sales', 'is_active' => 0]);
        $r = (new AuthService())->attempt('inactive_t', 'Passw0rd1', '198.51.100.' . random_int(1, 250));
        $t->assertSame(false, $r['ok']);
        foreach (glob(BASE_PATH . '/storage/cache/login_*.json') ?: [] as $f) { @unlink($f); }
    }, true);
};
