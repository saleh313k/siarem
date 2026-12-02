<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Tenant;
use App\Services\BusinessException;
use App\Services\PlatformAuthService;
use App\Services\TenantService;
use Core\Controller;
use Core\PlatformAuth;
use Core\Session;
use Core\View;

/** پنل مدیریت پلتفرم SaaS: فقط وقتی DEPLOYMENT_MODE=saas (middleware)؛ بدون زمینه‌ی مستأجر. */
final class PlatformController extends Controller
{
    private function page(string $view, array $data): string
    {
        View::share(['platformAdmin' => PlatformAuth::user()]);
        return View::render($view, $data, 'platform');
    }

    public function showLogin(): string
    {
        return View::render('platform/login', ['title' => 'ورود مدیر پلتفرم'], 'auth');
    }

    public function login(): never
    {
        $d = $this->validated(['username' => 'required|max:50', 'password' => 'required|max:200'], ['username' => 'نام کاربری', 'password' => 'رمز عبور'], $this->route('platform.login'));
        $r = (new PlatformAuthService())->attempt($d['username'], $d['password'], $this->request->ip());
        if (!$r['ok']) {
            $this->failWith($this->route('platform.login'), ['username' => $r['message']], ['username' => $d['username']]);
        }
        $this->flash('success', 'به پنل پلتفرم خوش آمدید.');
        $this->redirect($this->route('platform.index'));
    }

    public function logout(): never
    {
        \App\Services\AuditService::logPlatform('platform.logout', null, [], PlatformAuth::user());
        PlatformAuth::logout();
        $this->flash('success', 'از پنل پلتفرم خارج شدید.');
        $this->redirect($this->route('platform.login'));
    }

    public function index(): string
    {
        $tenants = new Tenant();
        return $this->page('platform/index', ['title' => 'پنل پلتفرم', 'totals' => $tenants->totals(), 'tenants' => $tenants->listWithStats()]);
    }

    public function create(): string
    {
        return $this->page('platform/create', ['title' => 'ایجاد مستأجر جدید']);
    }

    public function store(): never
    {
        $back = $this->route('platform.tenants.create');
        $d = $this->validated([
            'name' => 'required|min:2|max:150', 'slug' => 'required|max:40',
            'admin_name' => 'required|min:3|max:120', 'admin_username' => 'required|username',
            'admin_email' => 'nullable|email|max:190', 'admin_password' => 'required|strong_password|confirmed',
        ], [
            'name' => 'نام شرکت', 'slug' => 'کد شرکت', 'admin_name' => 'نام مدیر', 'admin_username' => 'نام کاربری مدیر',
            'admin_email' => 'ایمیل مدیر', 'admin_password' => 'رمز عبور مدیر',
        ], $back);
        try {
            (new TenantService())->create($d, PlatformAuth::user());
        } catch (BusinessException $e) {
            $this->failWith($back, [$e->field ?? 'slug' => $e->getMessage()]);
        }
        $this->flash('success', 'مستأجر جدید با مدیر اولیه ساخته شد.');
        $this->redirect($this->route('platform.index'));
    }

    public function setStatus(int $id): never
    {
        $status = $this->request->input('status') === 'suspended' ? 'suspended' : 'active';
        try {
            (new TenantService())->setStatus($id, $status, PlatformAuth::user());
        } catch (BusinessException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect($this->route('platform.index'));
        }
        $this->flash('success', $status === 'active' ? 'مستأجر فعال شد.' : 'مستأجر معلق شد؛ کاربران آن دیگر نمی‌توانند وارد شوند.');
        $this->redirect($this->route('platform.index'));
    }
}
