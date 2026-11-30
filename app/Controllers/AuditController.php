<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Core\Controller;
use Core\Paginator;

/** مشاهده‌ی لاگ ممیزی (فقط مدیر کل). */
final class AuditController extends Controller
{
    public function index(): string
    {
        $dates = \dates();
        $q = $this->request->queryAll();
        $filters = [
            'action'  => (string)($q['action'] ?? ''),
            'user_id' => ctype_digit((string)($q['user_id'] ?? '')) ? (string)$q['user_id'] : '',
            'from'    => (string)$dates->parseJalaliInput($q['from'] ?? null, false),
            'to'      => (string)$dates->parseJalaliInput($q['to'] ?? null, false),
        ];
        $model = new AuditLog();
        $pager = new Paginator($model->countSearch($filters), 25, (int)($q['page'] ?? 1));
        return $this->view('audit/index', [
            'title' => 'گزارش رویدادها', 'q' => $q, 'pager' => $pager,
            'logs' => $model->search($filters, $pager->perPage, $pager->offset()),
            'actions' => $model->actions(), 'users' => (new User())->assignable(),
        ]);
    }
}
