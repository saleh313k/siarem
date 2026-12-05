<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\PipelineStage;
use App\Models\User;
use App\Services\AuditService;
use Core\Controller;
use Core\Validator;

final class SettingsController extends Controller
{
    public function index(): string
    {
        $this->authorize('settings.profile');
        return $this->view('settings/index', [
            'title' => 'تنظیمات', 'me' => $this->user(), 'stages' => (new PipelineStage())->ordered(),
            'canEditStages' => \Core\Auth::hasRole('admin'),
            'system' => [
                'php' => PHP_VERSION, 'timezone' => date_default_timezone_get(), 'app' => config('app.name'), 'company' => config('app.company'),
            ],
        ]);
    }

    public function updateProfile(): never
    {
        $this->authorize('settings.profile');
        $id = (int)$this->user()['id'];
        $back = $this->route('settings.index');
        $d = $this->validated([
            'full_name' => 'required|min:3|max:120', 'email' => 'nullable|email|max:190|unique:users,email,' . $id, 'phone' => 'nullable|phone',
        ], ['full_name' => 'نام و نام خانوادگی', 'email' => 'ایمیل', 'phone' => 'شماره موبایل'], $back);
        (new User())->update($id, ['full_name' => $d['full_name'], 'email' => $d['email'], 'phone' => $d['phone']]);
        AuditService::log('profile.updated', 'user', $id);
        $this->flash('success', 'پروفایل شما به‌روزرسانی شد.');
        $this->redirect($back);
    }

    public function updatePassword(): never
    {
        $this->authorize('settings.profile');
        $me = (new User())->find((int)$this->user()['id']);
        $back = $this->route('settings.index') . '#password';
        $d = $this->validated([
            'current_password' => 'required', 'password' => 'required|strong_password|confirmed',
        ], ['current_password' => 'رمز عبور فعلی', 'password' => 'رمز عبور جدید'], $back);
        if (!password_verify($d['current_password'], $me['password'])) {
            $this->failWith($back, ['current_password' => 'رمز عبور فعلی نادرست است.']);
        }
        (new User())->setPassword((int)$me['id'], password_hash($d['password'], PASSWORD_DEFAULT));
        AuditService::log('password.changed', 'user', (int)$me['id']);
        \Core\Session::regenerate();
        $this->flash('success', 'رمز عبور با موفقیت تغییر کرد.');
        $this->redirect($back);
    }

    /** Admin only (route middleware): rename the Persian titles of pipeline stages. Keys stay English. */
    public function updateStages(): never
    {
        $this->authorize('settings.profile');
        $back = $this->route('settings.index') . '#stages';
        $titles = $this->request->input('titles', []);
        $model = new PipelineStage();
        $errors = [];
        $clean = [];
        foreach ($model->ordered() as $stage) {
            $raw = is_array($titles) ? ($titles[$stage['id']] ?? '') : '';
            $v = Validator::make(['t' => $raw], ['t' => 'required|min:2|max:100'], ['t' => 'عنوان مرحله'])  ;
            if ($v->fails()) {
                $errors['title_' . $stage['id']] = $v->errors()['t'];
            } else {
                $clean[(int)$stage['id']] = $v->validated()['t'];
            }
        }
        if ($errors) {
            $this->failWith($back, $errors);
        }
        foreach ($clean as $sid => $title) {
            $model->update($sid, ['title_fa' => $title]);
        }
        AuditService::log('stages.updated', 'pipeline_stage', null, ['titles' => $clean]);
        $this->flash('success', 'عنوان مراحل قیف فروش ذخیره شد.');
        $this->redirect($back);
    }
}
