<?php
declare(strict_types=1);

use App\Controllers\AuditController;
use App\Controllers\AuthController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\FollowUpController;
use App\Controllers\LeadController;
use App\Controllers\PipelineController;
use App\Controllers\SettingsController;
use App\Controllers\UserController;
use Core\Response;
use Core\Router;

/**
 * Route table. Method spoofing: forms send POST + _method=PUT|DELETE.
 * CSRF is verified for every non-GET route by the Router.
 */
return static function (Router $r): void {
    // --- guests -------------------------------------------------------------
    $r->get('/login', [AuthController::class, 'showLogin'], 'login', ['guest']);
    $r->post('/login', [AuthController::class, 'login'], 'login.attempt', ['guest']);

    // --- authenticated ------------------------------------------------------
    $r->group(['middleware' => ['auth']], static function (Router $r): void {
        $r->post('/logout', [AuthController::class, 'logout'], 'logout');
        $r->get('/', [DashboardController::class, 'home'], 'home');
        $r->get('/dashboard', [DashboardController::class, 'index'], 'dashboard');

        // leads
        $r->get('/leads', [LeadController::class, 'index'], 'leads.index');
        $r->get('/leads/create', [LeadController::class, 'create'], 'leads.create');
        $r->post('/leads', [LeadController::class, 'store'], 'leads.store');
        $r->get('/leads/{id}', [LeadController::class, 'show'], 'leads.show');
        $r->get('/leads/{id}/edit', [LeadController::class, 'edit'], 'leads.edit');
        $r->put('/leads/{id}', [LeadController::class, 'update'], 'leads.update');
        $r->delete('/leads/{id}', [LeadController::class, 'destroy'], 'leads.destroy');
        $r->post('/leads/{id}/stage', [LeadController::class, 'changeStage'], 'leads.stage');
        $r->post('/leads/{id}/activities', [LeadController::class, 'addActivity'], 'leads.activities.store');

        // customers (derived from leads)
        $r->get('/customers', [CustomerController::class, 'index'], 'customers.index');
        $r->get('/customers/{id}', [CustomerController::class, 'show'], 'customers.show');

        // pipeline
        $r->get('/pipeline', [PipelineController::class, 'index'], 'pipeline.index');
        $r->post('/pipeline/move', [PipelineController::class, 'move'], 'pipeline.move');

        // follow-ups
        $r->get('/followups', [FollowUpController::class, 'index'], 'followups.index');
        $r->post('/followups', [FollowUpController::class, 'store'], 'followups.store');
        $r->post('/followups/{id}/complete', [FollowUpController::class, 'complete'], 'followups.complete');
        $r->post('/followups/{id}/cancel', [FollowUpController::class, 'cancel'], 'followups.cancel');
        $r->put('/followups/{id}', [FollowUpController::class, 'update'], 'followups.update');
        $r->delete('/followups/{id}', [FollowUpController::class, 'destroy'], 'followups.destroy');

        // settings (own profile; stage titles for admins)
        $r->get('/settings', [SettingsController::class, 'index'], 'settings.index');
        $r->put('/settings/profile', [SettingsController::class, 'updateProfile'], 'settings.profile');
        $r->put('/settings/password', [SettingsController::class, 'updatePassword'], 'settings.password');
        $r->put('/settings/stages', [SettingsController::class, 'updateStages'], 'settings.stages', ['role:admin']);

        // گزارش رویدادها (فقط مدیر کل)
        $r->get('/audit', [AuditController::class, 'index'], 'audit.index', ['role:admin']);

        // users (admin + manager; managers are limited to sales users in the controller)
        $r->group(['prefix' => '/users', 'middleware' => ['role:admin,manager']], static function (Router $r): void {
            $r->get('', [UserController::class, 'index'], 'users.index');
            $r->get('/create', [UserController::class, 'create'], 'users.create');
            $r->post('', [UserController::class, 'store'], 'users.store');
            $r->get('/{id}/edit', [UserController::class, 'edit'], 'users.edit');
            $r->put('/{id}', [UserController::class, 'update'], 'users.update');
            $r->post('/{id}/toggle', [UserController::class, 'toggle'], 'users.toggle');
            $r->delete('/{id}', [UserController::class, 'destroy'], 'users.destroy');
        });
    });
};
