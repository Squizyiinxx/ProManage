<?php

use App\Models\Client;
use App\Models\Projects;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('manager can create, update, complete, delete, restore, and filter projects', function () {
    $this->seed(PermissionSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole('manager');

    $client = Client::create([
        'name' => 'Acme Contact',
        'email' => 'acme@example.com',
        'phone' => '+62 812-0000-1111',
        'company' => 'Acme Corp',
        'address' => 'Jl. Sudirman No. 1, Jakarta',
        'is_active' => true,
    ]);

    $this->actingAs($manager)
        ->post(route('projects.store'), [
            'name' => 'Website Migration',
            'client_id' => $client->id,
            'manager_id' => $manager->id,
            'started_at' => '2026-12-01 09:00:00',
        ])
        ->assertRedirect(route('projects'))
        ->assertSessionHas('success');

    $project = Projects::where('name', 'Website Migration')->firstOrFail();
    expect($project->status)->toBe('planned');
    expect($project->description)->toBeNull();

    $this->actingAs($manager)
        ->put(route('projects.update', $project->id), [
            'name' => 'Website Migration v2',
            'description' => 'Updated scope',
            'client_id' => $client->id,
            'manager_id' => $manager->id,
            'status' => 'in_progress',
            'started_at' => '2026-12-01 09:00:00',
            'deadline' => '2026-12-20 17:00:00',
        ])
        ->assertRedirect(route('projects'));

    expect($project->fresh()->status)->toBe('in_progress');

    $this->actingAs($manager)
        ->post(route('projects.mark-as-completed', $project->id))
        ->assertRedirect(route('projects.show', $project->id));

    expect($project->fresh()->status)->toBe('completed');

    $this->actingAs($manager)
        ->get(route('projects', ['search' => 'Migration', 'trashed' => 'false']))
        ->assertOk();

    $this->actingAs($manager)
        ->delete(route('projects.destroy', $project->id))
        ->assertRedirect(route('projects'));

    expect(Projects::withTrashed()->find($project->id)?->trashed())->toBeTrue();

    $this->actingAs($manager)
        ->post(route('projects.restore', $project->id))
        ->assertRedirect(route('projects'));

    expect(Projects::find($project->id)?->trashed())->toBeFalse();
});

test('multiple PDF attachments append, download, and delete properly on projects', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole('manager');

    $client = Client::create([
        'name' => 'Beta Contact',
        'email' => 'beta@example.com',
        'phone' => '+62 812-2222-3333',
        'company' => 'Beta Corp',
        'address' => 'Jl. Thamrin No. 2, Jakarta',
        'is_active' => true,
    ]);

    $project = Projects::create([
        'name' => 'Attachment Project',
        'client_id' => $client->id,
        'manager_id' => $manager->id,
        'status' => 'planned',
        'started_at' => now(),
    ]);

    $file1 = UploadedFile::fake()->create('spec-v1.pdf', 50, 'application/pdf');
    $file2 = UploadedFile::fake()->create('spec-v2.pdf', 80, 'application/pdf');

    $this->actingAs($manager)
        ->post(route('projects.upload-attachment', $project->id), ['attachment' => $file1])
        ->assertRedirect(route('projects.show', $project->id));

    $this->actingAs($manager)
        ->post(route('projects.upload-attachment', $project->id), ['attachment' => $file2])
        ->assertRedirect(route('projects.show', $project->id));

    $attachments = $project->fresh()->attachments;
    expect($attachments)->toHaveCount(2);
    expect($attachments[0]['original_name'])->toBe('spec-v1.pdf');
    expect($attachments[1]['original_name'])->toBe('spec-v2.pdf');

    $this->actingAs($manager)
        ->get(route('projects.download-attachment', [$project->id, 0]))
        ->assertOk();

    $this->actingAs($manager)
        ->delete(route('projects.delete-attachment', [$project->id, 0]))
        ->assertRedirect(route('projects.show', $project->id));

    $remaining = $project->fresh()->attachments;
    expect($remaining)->toHaveCount(1);
    expect($remaining[0]['original_name'])->toBe('spec-v2.pdf');
});
