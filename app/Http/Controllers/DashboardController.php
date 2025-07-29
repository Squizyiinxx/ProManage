<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Projects;
use App\Models\Tasks;
use App\Models\Client;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;
class DashboardController extends Controller
{
    public function index(): Response
    {
        $projects = Projects::with(['client', 'manager'])->latest()->paginate(5);
        $tasks = Tasks::with(['creator', 'project', 'assigned'])->latest()->paginate(5);
        $users = User::query()
            ->with(['roles' => function ($query) {
                $query->select('uuid', 'name');
            }])->latest()->paginate(10);
        $clients = Client::latest()->paginate(10);

        return Inertia::render('Dashboard', [
            'projects' => $projects,
            'tasks' => $tasks,
            'users' => $users,
            'clients' => $clients,
        ]);
    }
}

