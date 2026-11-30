<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\DashboardService;
use Core\Controller;

final class DashboardController extends Controller
{
    public function home(): never
    {
        $this->redirect($this->route('dashboard'));
    }

    public function index(): string
    {
        $this->authorize('dashboard.view');
        $data = (new DashboardService())->build($this->user());
        return $this->view('dashboard/index', ['title' => 'داشبورد'] + $data);
    }
}
