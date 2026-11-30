<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use App\Services\BusinessException;
use App\Services\FollowUpService;
use App\Services\LeadService;
use Core\Controller;
use Core\Paginator;
use Core\Response;

final class FollowUpController extends Controller
{
    private FollowUpService $service;

    public function __construct(\Core\Request $request)
    {
        parent::__construct($request);
        $this->service = new FollowUpService();
    }

    private const LABELS = [
        'lead_id' => 'سرنخ', 'follow_up_at' => 'زمان پیگیری', 'description' => 'توضیحات', 'assigned_to' => 'مسئول پیگیری', 'note' => 'نتیجه پیگیری',
    ];

    public function index(): string
    {
        $this->authorize('followups.view');
        $dates = \dates();
        $tab = in_array($this->request->query('tab'), ['today', 'upcoming', 'overdue', 'completed', 'cancelled'], true) ? $this->request->query('tab') : 'today';
        $assigned = (string)$this->request->query('assigned_to', '');
        $filters = [
            'tab' => $tab, 'q' => trim((string)$this->request->query('q', '')),
            'assigned_to' => $this->can('followups.all') && ctype_digit($assigned) ? $assigned : '',
            'now' => $dates->nowString(), 'today_end' => $dates->endOfTodayString(),
        ];
        $scope = $this->scopeUserId();
        $model = new FollowUp();
        $pager = new Paginator($model->countSearch($filters, $scope), (int)config('app.per_page', 15), (int)$this->request->query('page', 1));

        return $this->view('followups/index', [
            'title' => 'پیگیری‌ها', 'tab' => $tab, 'filters' => $filters, 'pager' => $pager,
            'followUps' => $model->search($filters, $scope, $pager->perPage, $pager->offset()),
            'counts' => $model->counts($scope, $filters['now'], $filters['today_end']),
            'users' => (new User())->assignable(), 'leadOptions' => (new Lead())->activeOptions($scope),
            'now' => $filters['now'],
        ]);
    }

    public function store(): never
    {
        $this->authorize('followups.manage');
        $back = $this->returnUrl();
        $data = $this->validated([
            'lead_id' => 'required|integer|exists:leads,id', 'follow_up_at' => 'required|jdatetime',
            'description' => 'nullable|max:2000', 'assigned_to' => 'nullable|integer|exists:users,id',
        ], self::LABELS, $back);

        $lead = (new Lead())->find((int)$data['lead_id']) ?? Response::abort(404);
        if (!(new LeadService())->canAccess($lead, $this->user())) {
            Response::abort(403);
        }
        try {
            $this->service->create([
                'lead_id' => (int)$data['lead_id'], 'follow_up_at' => \dates()->parseJalaliInput($data['follow_up_at'], true),
                'description' => $data['description'], 'assigned_to' => $data['assigned_to'] ? (int)$data['assigned_to'] : null,
            ], $this->user());
        } catch (BusinessException $e) {
            $this->failWith($back, [$e->field ?? 'follow_up_at' => $e->getMessage()]);
        }
        $this->flash('success', 'پیگیری جدید ثبت شد.');
        $this->redirect($back);
    }

    public function complete(int $id): never
    {
        $this->authorize('followups.manage');
        $back = $this->returnUrl();
        $data = $this->validated(['note' => 'nullable|max:1000'], self::LABELS, $back);
        $this->run(fn() => $this->service->complete($id, $this->user(), $data['note']), $back);
        $this->flash('success', 'پیگیری به‌عنوان انجام‌شده ثبت شد.');
        $this->redirect($back);
    }

    public function cancel(int $id): never
    {
        $this->authorize('followups.manage');
        $back = $this->returnUrl();
        $this->run(fn() => $this->service->cancel($id, $this->user()), $back);
        $this->flash('success', 'پیگیری لغو شد.');
        $this->redirect($back);
    }

    public function update(int $id): never
    {
        $this->authorize('followups.manage');
        $back = $this->returnUrl();
        $data = $this->validated([
            'follow_up_at' => 'required|jdatetime', 'description' => 'nullable|max:2000', 'assigned_to' => 'nullable|integer|exists:users,id',
        ], self::LABELS, $back);
        $this->run(fn() => $this->service->reschedule(
            $id, \dates()->parseJalaliInput($data['follow_up_at'], true), $data['description'],
            $data['assigned_to'] ? (int)$data['assigned_to'] : null, $this->user()
        ), $back);
        $this->flash('success', 'پیگیری به‌روزرسانی شد.');
        $this->redirect($back);
    }

    public function destroy(int $id): never
    {
        $this->authorize('followups.delete');
        $back = $this->returnUrl();
        $this->run(fn() => $this->service->delete($id, $this->user()), $back);
        $this->flash('success', 'پیگیری حذف شد.');
        $this->redirect($back);
    }

    private function run(callable $fn, string $back): void
    {
        try {
            $fn();
        } catch (BusinessException $e) {
            $this->flash('danger', $e->getMessage());
            $this->redirect($back);
        }
    }

    /** Where to return after an action: the lead page or the follow-up list (whitelisted). */
    private function returnUrl(): string
    {
        $leadId = (int)$this->request->input('return_lead', 0);
        if ($leadId > 0) {
            return $this->route('leads.show', ['id' => $leadId]) . '#followups';
        }
        $tab = $this->request->input('return_tab');
        return $this->route('followups.index', in_array($tab, ['today', 'upcoming', 'overdue', 'completed', 'cancelled'], true) ? ['tab' => $tab] : []);
    }
}
