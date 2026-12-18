<?php

use App\Models\Client;
use App\Models\Projects;
use App\Models\Tasks;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('tasks can be created, filtered, sorted, soft deleted, restored, and viewed in audit trail', function () {
    $this->seed(PermissionSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole('manager');

    $member = User::factory()->create();
    $member->assignRole('tim');

    $client = Client::create([
        'name' => 'Task Client',
        'email' => 'taskclient@example.com',
        'phone' => '+62 813-1111-2222',
        'company' => 'Task Co',
        'address' => 'Jl. Gatot Subroto No. 5, Jakarta',
        'is_active' => true,
    ]);

    $project = Projects::create([
        'name' => 'Task Suite Project',
        'client_id' => $client->id,
        'manager_id' => $manager->id,
        'status' => 'in_progress',
        'started_at' => now(),
    ]);

    $this->actingAs($manager)
        ->post(route('task.store'), [
            'title' => 'Build Audit Report',
            'description' => 'Generate PDF export',
            'assigned_to' => $member->id,
            'project_id' => $project->id,
            'status' => 'pending',
            'priority' => 'high',
            'due_date' => '2026-12-25 12:00:00',
        ])
        ->assertRedirect(route('tasks'));

    $task = Tasks::where('title', 'Build Audit Report')->firstOrFail();

    $this->actingAs($manager)
        ->get(route('tasks', [
            'search' => 'Audit',
            'status' => 'pending',
            'priority' => 'high',
            'project_id' => $project->id,
            'assigned_to' => $member->id,
            'sortBy' => 'priority',
            'sortOrder' => 'asc',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tasks')
            ->has('tasks.data', 1)
        );

    $this->actingAs($manager)
        ->get(route('tasks.history'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Task/History')
            ->where('auditTrail.data.0.description', 'Build Audit Report')
        );

    $this->actingAs($manager)
        ->delete(route('task.destroy', $task->id))
        ->assertRedirect(route('tasks'));

    expect(Tasks::withTrashed()->find($task->id)?->trashed())->toBeTrue();

    $this->actingAs($manager)
        ->post(route('task.restore', $task->id))
        ->assertRedirect(route('tasks'));

    expect(Tasks::find($task->id)?->trashed())->toBeFalse();
});

test('multiple PDF attachments append, download, and delete properly on tasks', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole('manager');

    $client = Client::create([
        'name' => 'Attach Client',
        'email' => 'attach@example.com',
        'phone' => '+62 813-4444-5555',
        'company' => 'Attach Co',
        'address' => 'Jl. Asia Afrika No. 10, Bandung',
        'is_active' => true,
    ]);

    $project = Projects::create([
        'name' => 'Task Attach Project',
        'client_id' => $client->id,
        'manager_id' => $manager->id,
        'status' => 'planned',
        'started_at' => now(),
    ]);

    $task = Tasks::create([
        'title' => 'Review Contract',
        'created_by' => $manager->id,
        'project_id' => $project->id,
        'assigned_to' => $manager->id,
        'status' => 'pending',
        'priority' => 'medium',
        'due_date' => now()->addDays(3),
    ]);

    $file1 = UploadedFile::fake()->create('contract-1.pdf', 40, 'application/pdf');
    $file2 = UploadedFile::fake()->create('contract-2.pdf', 60, 'application/pdf');

    $this->actingAs($manager)
        ->post(route('task.upload-attachment', $task->id), ['attachment' => $file1])
        ->assertRedirect(route('tasks.show', $task->id));

    $this->actingAs($manager)
        ->post(route('task.upload-attachment', $task->id), ['attachment' => $file2])
        ->assertRedirect(route('tasks.show', $task->id));

    expect($task->fresh()->attachments)->toHaveCount(2);

    $this->actingAs($manager)
        ->get(route('task.download-attachment', [$task->id, 1]))
        ->assertOk();

    $this->actingAs($manager)
        ->delete(route('task.delete-attachment', [$task->id, 0]))
        ->assertRedirect(route('tasks.show', $task->id));

    expect($task->fresh()->attachments)->toHaveCount(1);
});
