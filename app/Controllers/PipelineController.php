<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\User;
use App\Services\BusinessException;
use App\Services\LeadService;
use Core\Controller;
use Core\Response;
use Core\View;

final class PipelineController extends Controller
{
    public function index(): string
    {
        $this->authorize('pipeline.view');
        $service = new LeadService();
        $filters = $service->filtersFromQuery($this->request->queryAll());
        $scope = $this->scopeUserId();
        $model = new Lead();

        $columns = [];
        foreach ((new PipelineStage())->ordered() as $stage) {
            $final = (int)$stage['is_final'] === 1;
            $leads = $model->boardLeads((int)$stage['id'], $final, $scope, $filters, $final ? 40 : 60);
            $count = $model->countSearch(['stage_id' => $stage['id']] + $filters, $scope);
            $columns[] = ['stage' => $stage, 'leads' => $leads, 'count' => $count];
        }
        return $this->view('pipeline/index', [
            'title' => 'قیف فروش', 'columns' => $columns, 'filters' => $filters, 'q' => $this->request->queryAll(),
            'users' => (new User())->assignable(), 'canMove' => $this->can('pipeline.move'),
        ]);
    }

    /** AJAX: persist a stage change (drag & drop). Always validated on the server. */
    public function move(): never
    {
        $this->authorize('pipeline.move');
        $data = $this->validated(
            ['lead_id' => 'required|integer|exists:leads,id', 'stage_id' => 'required|integer|exists:pipeline_stages,id',
             'outcome' => 'nullable|in:won,lost', 'loss_reason' => 'nullable|max:255'],
            ['lead_id' => 'سرنخ', 'stage_id' => 'مرحله', 'outcome' => 'نتیجه', 'loss_reason' => 'دلیل از دست رفتن'],
            $this->route('pipeline.index')
        );
        try {
            $res = (new LeadService())->moveStage((int)$data['lead_id'], (int)$data['stage_id'], $data['outcome'], $data['loss_reason'], $this->user());
        } catch (BusinessException $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage(), 'requires_outcome' => $e->reason === 'requires_outcome'], 422);
        }
        $lead = $res['lead'];
        Response::json([
            'ok' => true, 'changed' => $res['changed'],
            'message' => $res['changed'] ? 'سرنخ «' . $lead['customer_name'] . '» به مرحله «' . $lead['stage_title'] . '» منتقل شد.' : 'تغییری ایجاد نشد.',
            'html' => View::partial('pipeline/_card', ['lead' => $lead, 'canMove' => true, 'stages' => (new PipelineStage())->ordered()]),
            'lead_id' => (int)$lead['id'], 'stage_id' => (int)$lead['pipeline_stage_id'], 'status' => $lead['status'],
        ]);
    }
}
