<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Core\Controller;
use Core\Response;

/**
 * Admin: manages everyone. Manager: manages SALES users only
 * (cannot create / edit / disable admins or other managers).
 */
final class UserController extends Controller
{
    private User $users;

    public function __construct(\Core\Request $request)
    {
        parent::__construct($request);
        $this->users = new User();
    }

    private const LABELS = [
        'full_name' => 'نام و نام خانوادگی', 'username' => 'نام کاربری', 'email' => 'ایمیل', 'phone' => 'شماره موبایل',
        'role' => 'نقش', 'password' => 'رمز عبور', 'is_active' => 'وضعیت',
    ];

    public function index(): string
    {
        $this->authorize('users.view');
        $role = (string)$this->request->query('role', '');
        return $this->view('users/index', [
            'title' => 'کاربران',
            'users' => $this->users->listAll(trim((string)$this->request->query('q', '')), array_key_exists($role, labels('roles')) ? $role : null),
            'q' => $this->request->queryAll(),
        ]);
    }

    public function create(): string
    {
        $this->authorize('users.view');
        return $this->view('users/create', ['title' => 'کاربر جدید', 'user' => [], 'roles' => $this->allowedRoles()]);
    }

    public function store(): never
    {
        $this->authorize('users.view');
        $back = $this->route('users.create');
        $d = $this->validated($this->rules(null), self::LABELS, $back);
        $this->assertRole($d['role'], $back);
        $id = $this->users->create([
            'full_name' => $d['full_name'], 'username' => $d['username'], 'email' => $d['email'], 'phone' => $d['phone'],
            'role' => $d['role'], 'is_active' => (int)($d['is_active'] ?? 1), 'password' => password_hash($d['password'], PASSWORD_DEFAULT),
        ]);
        AuditService::log('user.created', 'user', $id, ['username' => $d['username'], 'role' => $d['role']]);
        $this->flash('success', 'کاربر جدید ایجاد شد.');
        $this->redirect($this->route('users.index'));
    }

    public function edit(int $id): string
    {
        $user = $this->target($id);
        return $this->view('users/edit', ['title' => 'ویرایش کاربر', 'user' => $user, 'roles' => $this->allowedRoles(), 'isSelf' => $id === (int)\Core\Auth::id()]);
    }

    public function update(int $id): never
    {
        $target = $this->target($id);
        $back = $this->route('users.edit', ['id' => $id]);
        $d = $this->validated($this->rules($id), self::LABELS, $back);
        $this->assertRole($d['role'], $back);

        $active = (int)($d['is_active'] ?? 1);
        if ($id === (int)\Core\Auth::id() && ($active !== 1 || $d['role'] !== $target['role'])) {
            $this->failWith($back, ['role' => 'نمی‌توانید نقش یا وضعیت حساب خودتان را تغییر دهید.']);
        }
        $this->guardLastAdmin($target, $d['role'], $active, $back);

        $fields = ['full_name' => $d['full_name'], 'username' => $d['username'], 'email' => $d['email'], 'phone' => $d['phone'], 'role' => $d['role'], 'is_active' => $active];
        if (!empty($d['password'])) {
            $fields['password'] = password_hash($d['password'], PASSWORD_DEFAULT);
        }
        $this->users->update($id, $fields);
        AuditService::log('user.updated', 'user', $id, ['username' => $d['username'], 'role' => $d['role'], 'active' => $active, 'password_changed' => !empty($d['password'])]);
        $this->flash('success', 'اطلاعات کاربر ذخیره شد.');
        $this->redirect($this->route('users.index'));
    }

    public function toggle(int $id): never
    {
        $target = $this->target($id);
        $back = $this->route('users.index');
        if ($id === (int)\Core\Auth::id()) {
            $this->flash('danger', 'نمی‌توانید حساب خودتان را غیرفعال کنید.');
            $this->redirect($back);
        }
        $new = (int)$target['is_active'] === 1 ? 0 : 1;
        if ($new === 0 && $target['role'] === 'admin' && $this->users->countActiveAdmins($id) === 0) {
            $this->flash('danger', 'حداقل یک مدیر کل فعال باید باقی بماند.');
            $this->redirect($back);
        }
        $this->users->update($id, ['is_active' => $new]);
        AuditService::log('user.toggled', 'user', $id, ['username' => $target['username'], 'active' => $new]);
        $this->flash('success', $new ? 'حساب کاربر فعال شد.' : 'حساب کاربر غیرفعال شد.');
        $this->redirect($back);
    }

    public function destroy(int $id): never
    {
        if (!\Core\Auth::hasRole('admin')) {
            Response::abort(403);
        }
        $target = $this->target($id);
        $back = $this->route('users.index');
        if ($id === (int)\Core\Auth::id()) {
            $this->flash('danger', 'نمی‌توانید حساب خودتان را حذف کنید.');
            $this->redirect($back);
        }
        if ($target['role'] === 'admin' && (int)$target['is_active'] === 1 && $this->users->countActiveAdmins($id) === 0) {
            $this->flash('danger', 'حداقل یک مدیر کل فعال باید باقی بماند.');
            $this->redirect($back);
        }
        AuditService::log('user.deleted', 'user', $id, ['username' => $target['username'], 'role' => $target['role']]);
        $this->users->delete($id); // leads/follow-ups of this user become unassigned (ON DELETE SET NULL)
        $this->flash('success', 'کاربر حذف شد؛ سرنخ‌های او بدون مسئول شدند.');
        $this->redirect($back);
    }

    // ----------------------------------------------------------------- helpers
    /** Load a user the current actor is allowed to manage, otherwise 403/404. */
    private function target(int $id): array
    {
        $this->authorize('users.view');
        $user = $this->users->find($id) ?? Response::abort(404);
        $isSelf = $id === (int)\Core\Auth::id();
        if (\Core\Auth::hasRole('manager') && $user['role'] !== 'sales' && !$isSelf) {
            Response::abort(403);
        }
        if (\Core\Auth::hasRole('manager') && $isSelf) {
            Response::abort(403); // managers edit their own profile in Settings
        }
        unset($user['password']);
        return $user;
    }

    private function allowedRoles(): array
    {
        return \Core\Auth::hasRole('admin') ? labels('roles') : ['sales' => labels('roles')['sales']];
    }

    private function assertRole(string $role, string $back): void
    {
        if (!array_key_exists($role, $this->allowedRoles())) {
            $this->failWith($back, ['role' => 'شما اجازه تعیین این نقش را ندارید.']);
        }
    }

    private function guardLastAdmin(array $target, string $newRole, int $active, string $back): void
    {
        if ($target['role'] === 'admin' && ($newRole !== 'admin' || $active !== 1) && $this->users->countActiveAdmins((int)$target['id']) === 0) {
            $this->failWith($back, ['role' => 'حداقل یک مدیر کل فعال باید باقی بماند.']);
        }
    }

    private function rules(?int $id): array
    {
        $except = $id !== null ? ",$id" : '';
        return [
            'full_name' => 'required|min:3|max:120',
            'username'  => 'required|username|unique:users,username' . $except,
            'email'     => 'nullable|email|max:190|unique:users,email' . $except,
            'phone'     => 'nullable|phone',
            'role'      => 'required|in:admin,manager,sales',
            'is_active' => 'nullable|boolean',
            'password'  => ($id === null ? 'required|' : 'nullable|') . 'strong_password|confirmed',
        ];
    }
}
