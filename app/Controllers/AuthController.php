<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use Core\Controller;
use Core\Session;

final class AuthController extends Controller
{
    public function showLogin(): string
    {
        return $this->view('auth/login', ['title' => 'ورود به سامانه'], 'auth');
    }

    public function login(): never
    {
        $data = $this->validated(
            ['username' => 'required|max:50', 'password' => 'required|max:200', 'tenant' => (is_saas() ? 'required' : 'nullable') . '|max:40'],
            ['username' => 'نام کاربری', 'password' => 'رمز عبور', 'tenant' => 'کد شرکت'],
            $this->route('login')
        );
        $result = (new AuthService())->attempt($data['username'], $data['password'], $this->request->ip(), $data['tenant'] ?? null);
        if (!$result['ok']) {
            $this->failWith($this->route('login'), ['username' => $result['message']], ['username' => $data['username'], 'tenant' => $data['tenant'] ?? '']);
        }
        // Only same-site paths may be used as the post-login target (no open redirect).
        $intended = Session::get('intended');
        Session::forget('intended');
        $target = (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//') && $intended !== '/login')
            ? url($intended) : $this->route('dashboard');
        $this->flash('success', 'خوش آمدید! با موفقیت وارد شدید.');
        $this->redirect($target);
    }

    public function logout(): never
    {
        (new AuthService())->logout();
        $this->flash('success', 'با موفقیت از سامانه خارج شدید.');
        $this->redirect($this->route('login'));
    }
}
