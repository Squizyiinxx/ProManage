<?php

use App\Models\Client;
use App\Models\Projects;
use App\Models\Tasks;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('dashboard returns accurate total counts beyond pagination limits and respects permissions', function () {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $tim = User::factory()->create();
    $tim->assignRole('tim');

    $client = Client::create([
        'name' => 'Dashboard Client',
        'email' => 'dash@example.com',
        'phone' => '+62 811-1111-2222',
        'company' => 'Dash Co',
        'address' => 'Jl. Merdeka No. 1, Jakarta',
        'is_active' => true,
    ]);

    $firstProject = null;
    for ($i = 1; $i <= 7; $i++) {
        $proj = Projects::create([
            'name' => "Project {$i}",
            'client_id' => $client->id,
            'manager_id' => $admin->id,
            'status' => $i <= 2 ? 'completed' : 'in_progress',
            'started_at' => now()->subDays(10),
        ]);
        $firstProject ??= $proj;
    }

    for ($i = 1; $i <= 7; $i++) {
        Tasks::create([
            'title' => "Task {$i}",
            'created_by' => $admin->id,
            'project_id' => $firstProject->id,
            'assigned_to' => $tim->id,
            'status' => $i <= 2 ? 'pending' : 'completed',
            'priority' => $i === 1 ? 'high' : 'low',
            'due_date' => $i <= 2 ? now()->subDays(2) : now()->addDays(5),
        ]);
    }

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.totalProjects', 7)
            ->where('stats.totalTasks', 7)
            ->where('stats.overdueTasks', 2)
            ->where('stats.totalClients', 1)
            ->where('stats.totalUsers', 2)
            ->has('recentProjects', 5)
            ->has('recentTasks', 5)
        );

    $this->actingAs($tim)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.totalProjects', 7)
            ->where('stats.totalTasks', 7)
            ->where('stats.totalClients', null)
            ->where('stats.totalUsers', null)
        );
});
