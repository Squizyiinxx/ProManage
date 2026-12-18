<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\HandleDownload;
use App\Http\Controllers\ProjectsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TasksController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', EnsureUserIsActive::class])->group(function () {
    Route::post('/create/project', [ProjectsController::class, 'store'])
        ->middleware(['permission:project.create'])
        ->name('projects.store');
    Route::put('/edit/project/{id}', [ProjectsController::class, 'update'])
        ->middleware(['permission:project.update'])
        ->name('projects.update');
    Route::post('projects/{projectId}/upload-attachment', [ProjectsController::class, 'uploadAttachments'])
        ->middleware(['permission:project.update'])
        ->name('projects.upload-attachment');
    Route::delete('/projects/{projectId}/attachments/{index}', [ProjectsController::class, 'deleteAttachment'])
        ->whereNumber('index')
        ->middleware(['permission:project.update'])
        ->name('projects.delete-attachment');
    Route::delete('/delete/project/{id}', [ProjectsController::class, 'destroy'])
        ->middleware(['permission:project.delete'])
        ->name('projects.destroy');
    Route::post('/restore/project/{id}', [ProjectsController::class, 'restore'])
        ->middleware(['permission:project.delete'])
        ->name('projects.restore');

    Route::get('/excel/download/{id}', [HandleDownload::class, 'downloadExport'])->name('download.export');

    Route::post('/create/role', [RoleController::class, 'store'])
        ->middleware(['permission:role.create'])
        ->name('role.store');
    Route::post('/roles/{roleId}/sync-permissions', [RoleController::class, 'assignPermissions'])
        ->middleware(['permission:manage.permissions'])
        ->name('roles.sync-permissions');
    Route::put('/update/role/{uuid}', [RoleController::class, 'update'])
        ->middleware(['permission:role.update'])
        ->name('role.update');
    Route::delete('/delete/role/{uuid}', [RoleController::class, 'destroy'])
        ->middleware(['permission:role.delete'])
        ->name('role.destroy');

    Route::post('/create/tasks', [TasksController::class, 'store'])
        ->middleware(['permission:task.create'])
        ->name('task.store');
    Route::post('/tasks/{taskId}/upload-attachment', [TasksController::class, 'uploadAttachment'])
        ->middleware(['permission:task.update'])
        ->name('task.upload-attachment');
    Route::delete('/tasks/{taskId}/attachments/{index}', [TasksController::class, 'deleteAttachment'])
        ->whereNumber('index')
        ->middleware(['permission:task.update'])
        ->name('task.delete-attachment');
    Route::put('/update/tasks/{id}', [TasksController::class, 'update'])
        ->middleware(['permission:task.update'])
        ->name('task.update');
    Route::delete('/delete/tasks/{id}', [TasksController::class, 'destroy'])
        ->middleware(['permission:task.delete'])
        ->name('task.destroy');
    Route::post('/restore/tasks/{id}', [TasksController::class, 'restore'])
        ->middleware(['permission:task.delete'])
        ->name('task.restore');

    Route::post('/create/client', [ClientController::class, 'store'])
        ->middleware(['permission:client.create'])
        ->name('clients.store');
    Route::put('/update/client/{id}', [ClientController::class, 'update'])
        ->middleware(['permission:client.update'])
        ->name('clients.update');
    Route::delete('/delete/client/{id}', [ClientController::class, 'destroy'])
        ->middleware(['permission:client.delete'])
        ->name('clients.destroy');
    Route::post('/restore/client/{id}', [ClientController::class, 'restore'])
        ->middleware(['permission:client.delete'])
        ->name('clients.restore');
    Route::delete('/force-delete/client/{id}', [ClientController::class, 'forceDelete'])
        ->middleware(['permission:client.delete'])
        ->name('clients.force-delete');

    Route::post('/create/user', [UserController::class, 'store'])
        ->middleware(['permission:user.create'])
        ->name('user.store');
    Route::put('/update/user/{id}', [UserController::class, 'update'])
        ->middleware(['permission:user.update'])
        ->name('user.update');
    Route::delete('/destroy/user/{id}', [UserController::class, 'destroy'])
        ->middleware(['permission:user.delete'])
        ->name('user.destroy');
    Route::post('/restore/user/{id}', [UserController::class, 'restore'])
        ->middleware(['permission:user.delete'])
        ->name('user.restore');
});
