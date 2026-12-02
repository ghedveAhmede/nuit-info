<?php

/**
 * All application routes.
 *
 * To add a module: create its controller in app/Controllers, its views in
 * app/Views/<module>, then declare its routes here (see docs/ADDING_A_MODULE.md).
 *
 * @var App\Core\Router $router
 */

use App\Controllers\AuthController;
use App\Controllers\ComponentController;
use App\Controllers\DashboardController;
use App\Controllers\IncidentController;
use App\Controllers\LogController;
use App\Controllers\ReportController;

// Authentication
$router->get('/login', [AuthController::class, 'showLogin'], ['guest' => true]);
$router->post('/login', [AuthController::class, 'login'], ['guest' => true]);
$router->post('/logout', [AuthController::class, 'logout']);

// Module 1: Dashboard
$router->get('/', [DashboardController::class, 'index']);

// Module 2: Logs
$router->get('/logs', [LogController::class, 'index']);
$router->get('/logs/create', [LogController::class, 'create']);
$router->post('/logs', [LogController::class, 'store']);
$router->get('/logs/export', [LogController::class, 'export']);
$router->get('/logs/{id}', [LogController::class, 'show']);
$router->post('/logs/{id}/status', [LogController::class, 'updateStatus']);
$router->post('/logs/{id}/attach', [LogController::class, 'attachToIncident']);
$router->post('/logs/{id}/delete', [LogController::class, 'destroy']);

// Module 3: Components
$router->get('/components', [ComponentController::class, 'index']);
$router->get('/components/create', [ComponentController::class, 'create']);
$router->post('/components', [ComponentController::class, 'store']);
$router->get('/components/{id}', [ComponentController::class, 'show']);
$router->get('/components/{id}/edit', [ComponentController::class, 'edit']);
$router->post('/components/{id}', [ComponentController::class, 'update']);
$router->post('/components/{id}/status', [ComponentController::class, 'updateStatus']);
$router->post('/components/{id}/delete', [ComponentController::class, 'destroy']);

// Module 4: Incidents
$router->get('/incidents', [IncidentController::class, 'index']);
$router->get('/incidents/create', [IncidentController::class, 'create']);
$router->post('/incidents', [IncidentController::class, 'store']);
$router->get('/incidents/{id}', [IncidentController::class, 'show']);
$router->get('/incidents/{id}/edit', [IncidentController::class, 'edit']);
$router->post('/incidents/{id}', [IncidentController::class, 'update']);
$router->post('/incidents/{id}/status', [IncidentController::class, 'updateStatus']);
$router->post('/incidents/{id}/assign', [IncidentController::class, 'assign']);
$router->post('/incidents/{id}/actions', [IncidentController::class, 'addAction']);
$router->post('/incidents/{id}/logs', [IncidentController::class, 'linkLogs']);
$router->post('/incidents/{id}/logs/{logId}/unlink', [IncidentController::class, 'unlinkLog']);

// Module 5: Analysis and reports
$router->get('/reports', [ReportController::class, 'index']);
$router->get('/reports/export/logs', [ReportController::class, 'exportLogs']);
$router->get('/reports/export/incidents', [ReportController::class, 'exportIncidents']);
