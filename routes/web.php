<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HandleDownload;
use App\Http\Controllers\ProjectsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TasksController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::middleware(['auth', 'verified', EnsureUserIsActive::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/import-templates/{type}', [HandleDownload::class, 'downloadImportTemplate'])
        ->whereIn('type', ['projects', 'tasks', 'clients', 'users'])
        ->middleware(['permission:import.excel'])
        ->name('import.template');

    Route::middleware(['permission:project.view'])->group(function () {
        Route::get('/projects', [ProjectsController::class, 'index'])->name('projects');
        Route::get('/projects/show/{id}', [ProjectsController::class, 'show'])->name('projects.show');
        Route::get('/projects/{projectId}/attachments/{index}', [ProjectsController::class, 'downloadAttachment'])
            ->whereNumber('index')
            ->name('projects.download-attachment');
    });
    Route::get('/projects/history', [ProjectsController::class, 'auditTrail'])
        ->middleware(['permission:audit.view'])
        ->name('projects.history');
    Route::post('/projects/export', [ProjectsController::class, 'export'])
        ->middleware(['permission:export.excel|project.export'])
        ->name('projects.export');
    Route::post('/projects/import', [ProjectsController::class, 'importExcel'])
        ->middleware(['permission:import.excel'])
        ->name('projects.import');
    Route::post('/projects/{id}/mark-as-completed', [ProjectsController::class, 'markAscompleted'])
        ->middleware(['permission:project.update'])
        ->name('projects.mark-as-completed');

    Route::middleware(['permission:task.view'])->group(function () {
        Route::get('/tasks', [TasksController::class, 'index'])->name('tasks');
        Route::get('/tasks/show/{id}', [TasksController::class, 'show'])->name('tasks.show');
        Route::get('/tasks/{taskId}/attachments/{index}', [TasksController::class, 'downloadAttachment'])
            ->whereNumber('index')
            ->name('task.download-attachment');
    });
    Route::get('/tasks/history', [TasksController::class, 'auditTrail'])
        ->middleware(['permission:audit.view'])
        ->name('tasks.history');
    Route::post('/tasks/export', [TasksController::class, 'export'])
        ->middleware(['permission:export.excel'])
        ->name('tasks.export');
    Route::post('/tasks/import', [TasksController::class, 'importExcel'])
        ->middleware(['permission:import.excel'])
        ->name('tasks.import');

    Route::get('/roles', [RoleController::class, 'index'])
        ->middleware(['permission:role.view'])
        ->name('roles');
    Route::get('/roles/history', [RoleController::class, 'auditTrail'])
        ->middleware(['permission:audit.view'])
        ->name('roles.history');

    Route::middleware(['permission:client.view'])->group(function () {
        Route::get('/clients', [ClientController::class, 'index'])->name('clients');
        Route::get('/clients/show/{id}', [ClientController::class, 'show'])->name('clients.show');
    });
    Route::get('/clients/history', [ClientController::class, 'auditTrail'])
        ->middleware(['permission:audit.view'])
        ->name('clients.history');
    Route::post('/clients/export', [ClientController::class, 'export'])
        ->middleware(['permission:export.excel'])
        ->name('clients.export');
    Route::post('/clients/import', [ClientController::class, 'importExcel'])
        ->middleware(['permission:import.excel'])
        ->name('clients.import');

    Route::middleware(['permission:user.view'])->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users');
        Route::get('/users/show/{id}', [UserController::class, 'show'])->name('users.show');
    });
    Route::get('/users/history', [UserController::class, 'auditTrail'])
        ->middleware(['permission:audit.view'])
        ->name('users.history');
    Route::post('/users/export', [UserController::class, 'export'])
        ->middleware(['permission:export.excel'])
        ->name('users.export');
    Route::post('/users/import', [UserController::class, 'importExcel'])
        ->middleware(['permission:import.excel'])
        ->name('users.import');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/api.php';
