<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\BusinessException;
use App\Services\LoginThrottle;
use App\Services\TenantService;
use Core\Controller;
use Core\Response;
use Core\View;

/** ثبت‌نام عمومی شرکت (فقط SaaS و فقط با REGISTRATION_ENABLED=true). */
final class RegisterController extends Controller
{
    private function guard(): void
    {
        if (!config('app.registration_enabled')) {
            Response::abort(404);
        }
    }

    public function show(): string
    {
        $this->guard();
        return View::render('auth/register', ['title' => 'ثبت‌نام شرکت'], 'auth');
    }

    public function store(): never
    {
        $this->guard();
        $back = $this->route('register');
        $throttle = new LoginThrottle(5, 3600, 'register');   // حداکثر ۵ ثبت‌نام در ساعت برای هر IP
        $key = $throttle->file($this->request->ip());
        if ($throttle->isLocked($key)) {
            $this->failWith($back, ['name' => 'تعداد درخواست‌های ثبت‌نام از این آدرس زیاد است؛ بعداً تلاش کنید.']);
        }
        $d = $this->validated([
            'name' => 'required|min:2|max:150', 'slug' => 'required|max:40',
            'admin_name' => 'required|min:3|max:120', 'admin_username' => 'required|username',
            'admin_email' => 'nullable|email|max:190', 'admin_password' => 'required|strong_password|confirmed',
        ], [
            'name' => 'نام شرکت', 'slug' => 'کد شرکت', 'admin_name' => 'نام و نام خانوادگی', 'admin_username' => 'نام کاربری',
            'admin_email' => 'ایمیل', 'admin_password' => 'رمز عبور',
        ], $back);
        $throttle->hit($key);
        try {
            (new TenantService())->create($d, null);
        } catch (BusinessException $e) {
            $this->failWith($back, [$e->field ?? 'slug' => $e->getMessage()]);
        }
        $this->flash('success', 'شرکت شما ساخته شد. با کد شرکت «' . mb_strtolower($d['slug']) . '» وارد شوید.');
        $this->redirect($this->route('login'));
    }
}
