<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Activity;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\User;
use App\Services\BusinessException;
use App\Services\LeadService;
use Core\Controller;
use Core\Paginator;
use Core\Response;

final class LeadController extends Controller
{
    private LeadService $service;

    public function __construct(\Core\Request $request)
    {
        parent::__construct($request);
        $this->service = new LeadService();
    }

    private const LABELS = [
        'customer_name' => 'نام مشتری', 'phone' => 'شماره تماس', 'email' => 'ایمیل', 'company_name' => 'نام شرکت',
        'lead_source' => 'منبع سرنخ', 'request_type' => 'نوع درخواست', 'description' => 'توضیحات',
        'pipeline_stage_id' => 'مرحله فروش', 'assigned_to' => 'مسئول پیگیری', 'next_follow_up_at' => 'تاریخ پیگیری بعدی',
        'estimated_value' => 'ارزش تخمینی معامله', 'priority' => 'اولویت', 'outcome' => 'نتیجه', 'loss_reason' => 'دلیل از دست رفتن',
    ];

    public function index(): string
    {
        $this->authorize('leads.view');
        $q = $this->request->queryAll();
        $filters = $this->service->filtersFromQuery($q);
        $sort = in_array($q['sort'] ?? '', Lead::sortKeys(), true) ? $q['sort'] : 'created_at';
        $dir = ($q['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $model = new Lead();
        $scope = $this->scopeUserId();
        $pager = new Paginator($model->countSearch($filters, $scope), (int)config('app.per_page', 15), (int)($q['page'] ?? 1));

        return $this->view('leads/index', [
            'title' => 'سرنخ‌ها', 'leads' => $model->search($filters, $scope, $sort, $dir, $pager->perPage, $pager->offset()),
            'pager' => $pager, 'sort' => $sort, 'dir' => $dir, 'q' => $q, 'filters' => $filters,
            'stages' => (new PipelineStage())->ordered(), 'users' => (new User())->assignable(),
        ]);
    }

    public function create(): string
    {
        $this->authorize('leads.create');
        return $this->view('leads/create', ['title' => 'ثبت سرنخ جدید'] + $this->formData([]));
    }

    public function store(): never
    {
        $this->authorize('leads.create');
        $data = $this->validated($this->rules(), self::LABELS, $this->route('leads.create'));
        $data = $this->prepare($data);
        try {
            $id = $this->service->create($data, $this->user());
        } catch (BusinessException $e) {
            $this->failWith($this->route('leads.create'), [$this->formField($e) => $e->getMessage()]);
        }
        $this->flash('success', 'سرنخ جدید با موفقیت ثبت شد.');
        $this->redirect($this->route('leads.show', ['id' => $id]));
    }

    public function show(int $id): string
    {
        $this->authorize('leads.view');
        $lead = $this->findAccessible($id);
        $scope = $this->scopeUserId();
        return $this->view('leads/show', [
            'title' => $lead['customer_name'], 'lead' => $lead,
            'activities' => (new Activity())->forLead($id), 'followUps' => (new FollowUp())->forLead($id),
            'related' => (new Lead())->sameCustomer($lead['phone'], $id, $scope),
            'stages' => (new PipelineStage())->ordered(), 'users' => (new User())->assignable(),
        ]);
    }

    public function edit(int $id): string
    {
        $this->authorize('leads.edit');
        $lead = $this->findAccessible($id);
        return $this->view('leads/edit', ['title' => 'ویرایش سرنخ', 'lead' => $lead] + $this->formData($lead));
    }

    public function update(int $id): never
    {
        $this->authorize('leads.edit');
        $this->findAccessible($id);
        $back = $this->route('leads.edit', ['id' => $id]);
        $data = $this->prepare($this->validated($this->rules(), self::LABELS, $back));
        try {
            $this->service->update($id, $data, $this->user());
        } catch (BusinessException $e) {
            $this->failWith($back, [$this->formField($e) => $e->getMessage()]);
        }
        $this->flash('success', 'تغییرات سرنخ ذخیره شد.');
        $this->redirect($this->route('leads.show', ['id' => $id]));
    }

    public function destroy(int $id): never
    {
        $this->authorize('leads.delete');
        $this->findAccessible($id);
        $this->service->delete($id, $this->user());
        $this->flash('success', 'سرنخ و تمام پیگیری‌ها و فعالیت‌های آن حذف شد.');
        $this->redirect($this->route('leads.index'));
    }

    /** Stage change from the lead page (server-rendered fallback of the pipeline board). */
    public function changeStage(int $id): never
    {
        $this->authorize('pipeline.move');
        $this->findAccessible($id);
        $back = $this->route('leads.show', ['id' => $id]);
        $data = $this->validated(
            ['stage_id' => 'required|integer|exists:pipeline_stages,id', 'outcome' => 'nullable|in:won,lost', 'loss_reason' => 'nullable|max:255'],
            self::LABELS + ['stage_id' => 'مرحله'], $back
        );
        try {
            $this->service->moveStage($id, (int)$data['stage_id'], $data['outcome'], $data['loss_reason'], $this->user());
        } catch (BusinessException $e) {
            $this->failWith($back, [$e->field ?? 'stage_id' => $e->getMessage()]);
        }
        $this->flash('success', 'مرحله سرنخ به‌روزرسانی شد.');
        $this->redirect($back);
    }

    public function addActivity(int $id): never
    {
        $this->authorize('leads.view');
        $this->findAccessible($id);
        $back = $this->route('leads.show', ['id' => $id]) . '#timeline';
        $data = $this->validated(
            ['activity_type' => 'required|in:note,call,email,meeting', 'description' => 'required|min:2|max:2000'],
            ['activity_type' => 'نوع فعالیت', 'description' => 'شرح فعالیت'], $back
        );
        try {
            $this->service->addActivity($id, $data['activity_type'], $data['description'], $this->user());
        } catch (BusinessException $e) {
            $this->failWith($back, [$e->field ?? 'description' => $e->getMessage()]);
        }
        $this->flash('success', 'فعالیت در تاریخچه ثبت شد.');
        $this->redirect($back);
    }

    // ----------------------------------------------------------------- helpers
    /** Map a service-level error field to the lead form field that shows it. */
    private function formField(BusinessException $e): string
    {
        return $e->field === 'follow_up_at' ? 'next_follow_up_at' : ($e->field ?? 'customer_name');
    }

    private function findAccessible(int $id): array
    {
        $lead = (new Lead())->findDetailed($id) ?? Response::abort(404);
        if (!$this->service->canAccess($lead, $this->user())) {
            Response::abort(403);
        }
        return $lead;
    }

    private function rules(): array
    {
        return [
            'customer_name'     => 'required|min:2|max:150',
            'phone'             => 'required|phone',
            'email'             => 'nullable|email|max:190',
            'company_name'      => 'nullable|max:150',
            'lead_source'       => 'required|in:' . implode(',', array_keys(labels('lead_sources'))),
            'request_type'      => 'required|in:' . implode(',', array_keys(labels('request_types'))),
            'description'       => 'nullable|max:5000',
            'pipeline_stage_id' => 'required|integer|exists:pipeline_stages,id',
            'assigned_to'       => 'nullable|integer|exists:users,id',
            'next_follow_up_at' => 'nullable|jdatetime',
            'estimated_value'   => 'nullable|numeric|min:0|max:999999999999',
            'priority'          => 'required|in:low,medium,high',
            'outcome'           => 'nullable|in:won,lost',
            'loss_reason'       => 'nullable|max:255',
        ];
    }

    /** Convert validated form values to storage values (Jalali -> Gregorian etc.). */
    private function prepare(array $d): array
    {
        $d['next_follow_up_at'] = \dates()->parseJalaliInput($d['next_follow_up_at'] ?? null, true);
        $d['estimated_value'] = $d['estimated_value'] ?? 0;
        $d['pipeline_stage_id'] = (int)$d['pipeline_stage_id'];
        $d['assigned_to'] = $d['assigned_to'] ? (int)$d['assigned_to'] : null;
        return $d;
    }

    private function formData(array $lead): array
    {
        $stages = (new PipelineStage())->ordered();
        return [
            'lead' => $lead, 'stages' => $stages, 'users' => (new User())->assignable(),
            'finalStageIds' => array_values(array_map(fn($s) => (int)$s['id'], array_filter($stages, fn($s) => (int)$s['is_final'] === 1))),
            'canAssign' => $this->can('leads.assign'),
        ];
    }
}
