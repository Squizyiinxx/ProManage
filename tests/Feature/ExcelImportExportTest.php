<?php

use App\Models\Client;
use App\Models\ExportHistory;
use App\Models\Projects;
use App\Models\Tasks;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('export rejects disallowed fields like user password and scopes downloads to owner', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $otherAdmin = User::factory()->create();
    $otherAdmin->assignRole('admin');

    $this->actingAs($admin)
        ->post(route('users.export'), ['fields' => ['name', 'password']])
        ->assertSessionHasErrors('fields.1');

    $this->actingAs($admin)
        ->post(route('users.export'), ['fields' => ['name', 'email']])
        ->assertSessionHas('success');

    $export = ExportHistory::where('user_id', $admin->id)->where('type', 'users')->firstOrFail();
    expect($export->status)->toBe('completed');
    Storage::disk('local')->assertExists($export->file_path);

    $this->actingAs($admin)
        ->get(route('download.export', $export->id))
        ->assertOk();

    // Another user or nonexistent ID returns 404 (not 500)
    $this->actingAs($otherAdmin)
        ->get(route('download.export', $export->id))
        ->assertNotFound();

    $this->actingAs($admin)
        ->get(route('download.export', '00000000-0000-0000-0000-000000000000'))
        ->assertNotFound();
});

test('CSV import succeeds for projects, tasks, clients, and users and rejects missing columns', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $client = Client::create([
        'name' => 'Import Client',
        'email' => 'importclient@example.com',
        'phone' => '+62 812-9999-0000',
        'company' => 'Import Co',
        'address' => 'Jl. Kebon Sirih No. 1, Jakarta',
        'is_active' => true,
    ]);

    $project = Projects::create([
        'name' => 'Existing Project',
        'client_id' => $client->id,
        'manager_id' => $admin->id,
        'status' => 'planned',
        'started_at' => now(),
    ]);

    // Client CSV import (with is_active = 0)
    $clientCsv = UploadedFile::fake()->createWithContent(
        'clients.csv',
        "name,email,phone,company,address,is_active\nBudi Santoso,budi@example.com,+628123456789,PT Budi,Jl. Mawar No. 5,0\n"
    );

    $this->actingAs($admin)
        ->post(route('clients.import'), ['file' => $clientCsv])
        ->assertRedirect(route('clients'))
        ->assertSessionHas('success');

    $importedClient = Client::where('email', 'budi@example.com')->firstOrFail();
    expect($importedClient->is_active)->toBeFalse();

    // Project CSV import
    $projectCsv = UploadedFile::fake()->createWithContent(
        'projects.csv',
        "name,client_id,manager_id,status,description\nImported Alpha,{$client->id},{$admin->id},planned,Via CSV\n"
    );

    $this->actingAs($admin)
        ->post(route('projects.import'), ['file' => $projectCsv])
        ->assertRedirect(route('projects'))
        ->assertSessionHas('success');

    expect(Projects::where('name', 'Imported Alpha')->exists())->toBeTrue();

    // Task CSV import
    $taskCsv = UploadedFile::fake()->createWithContent(
        'tasks.csv',
        "title,project_id,assigned_to,status,priority\nImported Task,{$project->id},{$admin->id},pending,high\n"
    );

    $this->actingAs($admin)
        ->post(route('tasks.import'), ['file' => $taskCsv])
        ->assertRedirect(route('tasks'))
        ->assertSessionHas('success');

    expect(Tasks::where('title', 'Imported Task')->exists())->toBeTrue();

    // User CSV import
    $userCsv = UploadedFile::fake()->createWithContent(
        'users.csv',
        "name,email,password,is_active\nCsv User,csvuser@example.com,Password123!,1\n"
    );

    $this->actingAs($admin)
        ->post(route('users.import'), ['file' => $userCsv])
        ->assertRedirect(route('users'))
        ->assertSessionHas('success');

    expect(User::where('email', 'csvuser@example.com')->exists())->toBeTrue();

    // Missing required column returns friendly error flash
    $badCsv = UploadedFile::fake()->createWithContent('bad.csv', "name\nOnly Name\n");

    $this->actingAs($admin)
        ->post(route('clients.import'), ['file' => $badCsv])
        ->assertRedirect(route('clients'))
        ->assertSessionHas('error');
});

test('import CSV templates can be downloaded with matching headers and require import permission', function () {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $tim = User::factory()->create();
    $tim->assignRole('tim');

    $expectedHeaders = [
        'clients' => 'name,email,phone,company,address,is_active',
        'projects' => 'name,client_id,manager_id,status,started_at,deadline,description',
        'tasks' => 'title,project_id,status,description,assigned_to,priority,due_date',
        'users' => 'name,email,password,is_active',
    ];

    foreach ($expectedHeaders as $type => $headerLine) {
        $response = $this->actingAs($admin)
            ->get(route('import.template', $type))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = trim($response->streamedContent());
        $lines = preg_split('/\r\n|\r|\n/', $content);
        expect($lines[0] ?? '')->toBe($headerLine);
        expect(count($lines))->toBe(2);
    }

    $this->actingAs($admin)
        ->get('/import-templates/unknown')
        ->assertNotFound();

    $this->actingAs($tim)
        ->get(route('import.template', 'clients'))
        ->assertRedirect(route('dashboard'));
});
