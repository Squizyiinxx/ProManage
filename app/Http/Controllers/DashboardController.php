<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CustomActivity;
use App\Models\Projects;
use App\Models\Tasks;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $canViewProjects = $user->can('project.view');
        $canViewTasks = $user->can('task.view');
        $canViewClients = $user->can('client.view');
        $canViewUsers = $user->can('user.view');
        $canViewAudit = $user->can('audit.view');

        $projectsByStatus = [
            'planned' => 0,
            'in_progress' => 0,
            'completed' => 0,
        ];
        $recentProjects = [];

        if ($canViewProjects) {
            $statusCounts = Projects::query()
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status')
                ->toArray();

            foreach ($projectsByStatus as $key => $value) {
                $projectsByStatus[$key] = (int) ($statusCounts[$key] ?? 0);
            }

            $recentProjects = Projects::query()
                ->with(['client:id,name', 'manager:id,name'])
                ->select(['id', 'name', 'status', 'deadline', 'client_id', 'manager_id', 'created_at'])
                ->latest()
                ->limit(5)
                ->get();
        }

        $tasksByStatus = [
            'pending' => 0,
            'in_progress' => 0,
            'completed' => 0,
        ];
        $tasksByPriority = [
            'low' => 0,
            'medium' => 0,
            'high' => 0,
        ];
        $overdueTasks = 0;
        $recentTasks = [];

        if ($canViewTasks) {
            $taskAggregates = Tasks::query()
                ->selectRaw("
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as status_pending,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as status_in_progress,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as status_completed,
                    SUM(CASE WHEN priority = 'low' THEN 1 ELSE 0 END) as priority_low,
                    SUM(CASE WHEN priority = 'medium' THEN 1 ELSE 0 END) as priority_medium,
                    SUM(CASE WHEN priority = 'high' THEN 1 ELSE 0 END) as priority_high,
                    SUM(CASE WHEN status <> 'completed' AND due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) as overdue_count
                ", [now()])
                ->first();

            $tasksByStatus['pending'] = (int) ($taskAggregates?->status_pending ?? 0);
            $tasksByStatus['in_progress'] = (int) ($taskAggregates?->status_in_progress ?? 0);
            $tasksByStatus['completed'] = (int) ($taskAggregates?->status_completed ?? 0);
            $tasksByPriority['low'] = (int) ($taskAggregates?->priority_low ?? 0);
            $tasksByPriority['medium'] = (int) ($taskAggregates?->priority_medium ?? 0);
            $tasksByPriority['high'] = (int) ($taskAggregates?->priority_high ?? 0);
            $overdueTasks = (int) ($taskAggregates?->overdue_count ?? 0);

            $recentTasks = Tasks::query()
                ->with(['project:id,name', 'assigned:id,name'])
                ->select(['id', 'title', 'status', 'priority', 'due_date', 'project_id', 'assigned_to', 'created_at'])
                ->latest()
                ->limit(5)
                ->get();
        }

        $totalUsers = null;
        $activeUsers = null;
        if ($canViewUsers) {
            $userAggregates = User::query()
                ->selectRaw('COUNT(*) as total_count, SUM(CASE WHEN is_active = ? THEN 1 ELSE 0 END) as active_count', [true])
                ->first();
            $totalUsers = (int) ($userAggregates?->total_count ?? 0);
            $activeUsers = (int) ($userAggregates?->active_count ?? 0);
        }

        $recentActivities = [];
        if ($canViewAudit) {
            $recentActivities = CustomActivity::query()
                ->with('causer:id,name')
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (CustomActivity $activity) => [
                    'id' => $activity->id,
                    'event' => ucfirst(str_replace('_', ' ', (string) $activity->description)),
                    'description' => $activity->properties['note'] ?? '-',
                    'user' => $activity->causer?->name ?? 'System',
                    'date' => $activity->created_at?->format('Y-m-d H:i:s'),
                ]);
        }

        return Inertia::render('Dashboard', [
            'stats' => [
                'totalProjects' => $canViewProjects ? array_sum($projectsByStatus) : null,
                'totalTasks' => $canViewTasks ? array_sum($tasksByStatus) : null,
                'overdueTasks' => $canViewTasks ? $overdueTasks : null,
                'totalClients' => $canViewClients ? Client::count() : null,
                'totalUsers' => $totalUsers,
                'activeUsers' => $activeUsers,
                'projectsByStatus' => $canViewProjects ? $projectsByStatus : null,
                'tasksByStatus' => $canViewTasks ? $tasksByStatus : null,
                'tasksByPriority' => $canViewTasks ? $tasksByPriority : null,
            ],
            'recentProjects' => $recentProjects,
            'recentTasks' => $recentTasks,
            'recentActivities' => $recentActivities,
        ]);
    }
}
