<?php
declare(strict_types=1);

namespace Core;

use App\Services\FollowUpService;

abstract class Controller
{
    public function __construct(protected Request $request)
    {
    }

    /** Render a view inside a layout. Shares auth data used by the layout. */
    protected function view(string $view, array $data = [], string $layout = 'main'): string
    {
        if (Auth::check()) {
            $settings = (new \App\Models\TenantSetting())->all();
            if (!empty($settings['currency'])) {
                App::setRuntime('currency', $settings['currency']);
            }
            View::share([
                'tenant'         => Auth::tenant(),
                'tenantSettings' => $settings,
                'companyName'    => $settings['company_name'] ?? (Auth::tenant()['name'] ?? config('app.company')),
                'authUser'     => Auth::user(),
                'overdueCount' => (new FollowUpService())->overdueCountFor(Auth::user()),
            ]);
        }
        return View::render($view, $data, $layout);
    }

    protected function redirect(string $url): never { Response::redirect($url); }
    protected function route(string $name, array $params = []): string { return Router::url($name, $params); }
    protected function flash(string $type, string $message): void { Session::flash('toast_' . $type, $message); }
    protected function json(array $data, int $status = 200): never { Response::json($data, $status); }
    protected function user(): array { return Auth::user() ?? Response::abort(401); }

    protected function can(string $permission): bool { return Auth::can($permission); }

    protected function authorize(string $permission): void
    {
        if (!Auth::can($permission)) {
            Response::abort(403);
        }
    }

    /** Sales users only see their own records: returns their id, others null (= no restriction). */
    protected function scopeUserId(): ?int
    {
        return Auth::hasRole('sales') ? Auth::id() : null;
    }

    /** Validate request input; on failure flash errors + old input and go back to $failUrl. */
    protected function validated(array $rules, array $labels, string $failUrl, ?array $input = null): array
    {
        $input = $input ?? $this->request->all();
        $v = Validator::make($input, $rules, $labels);
        if ($v->fails()) {
            $this->failWith($failUrl, $v->errors(), $input);
        }
        return $v->validated();
    }

    protected function failWith(string $url, array $errors, ?array $input = null): never
    {
        if ($this->request->wantsJson()) {
            Response::json(['ok' => false, 'message' => reset($errors) ?: 'داده‌های ارسالی نامعتبر است.', 'errors' => $errors], 422);
        }
        $old = $input ?? $this->request->all();
        foreach (['password', 'password_confirmation', 'current_password', '_token', '_method'] as $secret) {
            unset($old[$secret]);
        }
        Session::flash('_errors', $errors);
        Session::flash('_old', $old);
        Response::redirect($url);
    }
}
