<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Customer;
use App\Models\Lead;
use App\Services\LeadService;
use Core\Controller;
use Core\Paginator;
use Core\Response;

/** Customers = distinct phone numbers found in leads, with their full request history. */
final class CustomerController extends Controller
{
    public function index(): string
    {
        $this->authorize('customers.view');
        $type = in_array($this->request->query('type'), ['all', 'customers', 'prospects'], true) ? $this->request->query('type') : 'customers';
        $filters = ['q' => trim((string)$this->request->query('q', '')), 'type' => $type];
        if (preg_match('/^[\d۰-۹٠-٩\s+\-]+$/u', $filters['q'])) {
            $filters['q'] = \dates()->latinDigits($filters['q']);
        }
        $model = new Customer();
        $scope = $this->scopeUserId();
        $pager = new Paginator($model->countSearch($filters, $scope), (int)config('app.per_page', 15), (int)$this->request->query('page', 1));
        return $this->view('customers/index', [
            'title' => 'مشتریان', 'filters' => $filters, 'pager' => $pager,
            'customers' => $model->search($filters, $scope, $pager->perPage, $pager->offset()),
        ]);
    }

    /** {id} is the id of any lead of the customer. */
    public function show(int $id): string
    {
        $this->authorize('customers.view');
        $lead = (new Lead())->find($id) ?? Response::abort(404);
        if (!(new LeadService())->canAccess($lead, $this->user())) {
            Response::abort(403);
        }
        $leads = (new Customer())->leadsOf($lead['phone'], $this->scopeUserId());
        $won = array_filter($leads, fn($l) => $l['status'] === 'won');
        return $this->view('customers/show', [
            'title' => $lead['customer_name'], 'lead' => $lead, 'leads' => $leads,
            'stats' => [
                'count' => count($leads), 'won' => count($won),
                'wonValue' => array_sum(array_column($won, 'estimated_value')),
                'active' => count(array_filter($leads, fn($l) => $l['status'] === 'active')),
            ],
        ]);
    }
}
