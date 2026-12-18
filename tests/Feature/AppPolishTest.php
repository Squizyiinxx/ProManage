<?php

use App\Models\Client;
use App\Models\Projects;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('application defaults to Asia/Jakarta timezone', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');
});

test('404 and 403 render custom Inertia Error page for web and preserve JSON responses', function () {
    $this->get('/this-route-definitely-does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404)
        );

    $this->getJson('/this-route-definitely-does-not-exist')
        ->assertNotFound();

    Route::middleware('web')->get('/_test-forbidden', fn () => abort(403));

    $this->get('/_test-forbidden')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 403)
        );
});

test('500 renders custom Inertia Error page when debug mode is disabled', function () {
    config()->set('app.debug', false);

    Route::middleware('web')->get('/_test-server-error', fn () => abort(500));

    $this->get('/_test-server-error')
        ->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 500)
        );
});

test('landing page shares mail reset flag and optional support email', function () {
    config()->set('mail.default', 'log');
    config()->set('app.support_email', null);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('canResetPassword', false)
            ->where('supportEmail', null)
        );

    config()->set('app.support_email', 'help@example.org');

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('supportEmail', 'help@example.org')
        );
});

test('index pages omit unused relations, support partial reloads, and filter clients by range', function () {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $todayClient = Client::create([
        'name' => 'Today Client',
        'email' => 'today@example.com',
        'phone' => '+62 811-1111-1111',
        'company' => 'Today Co',
        'address' => 'Jl. Jakarta No. 1',
        'is_active' => true,
    ]);

    $oldClient = Client::create([
        'name' => 'Old Client',
        'email' => 'old@example.com',
        'phone' => '+62 811-2222-2222',
        'company' => 'Old Co',
        'address' => 'Jl. Bandung No. 2',
        'is_active' => true,
    ]);
    $oldClient->forceFill(['created_at' => now()->subYears(2)])->saveQuietly();

    Projects::create([
        'name' => 'Lean Project',
        'client_id' => $todayClient->id,
        'manager_id' => $admin->id,
        'status' => 'planned',
        'started_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('projects'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Projects')
            ->has('projects.data', 1)
            ->missing('projects.data.0.tasks')
            ->missing('projects.data.0.attachments')
            ->reloadOnly('projects', fn (Assert $reload) => $reload
                ->has('projects.data', 1)
                ->missing('clients')
                ->missing('managers')
            )
        );

    $this->actingAs($admin)
        ->get(route('clients', ['datePreset' => 'today']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Clients')
            ->has('clients.data', 1)
            ->where('clients.data.0.id', $todayClient->id)
            ->missing('clients.data.0.projects')
        );

    $this->actingAs($admin)
        ->get(route('users'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Users')
            ->missing('users.data.0.projects')
        );
});

test('batched CSV import validation avoids per-row queries and rejects malformed UUIDs', function () {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    Client::create([
        'name' => 'Existing Client',
        'email' => 'existing@example.com',
        'phone' => '+62 812-0000-1111',
        'company' => 'Existing Co',
        'address' => 'Jl. Sudirman No. 1',
        'is_active' => true,
    ]);

    // 25 rows with 1 duplicate email in DB should trigger only 1 batched SELECT on clients
    $lines = ['name,email'];
    for ($i = 1; $i <= 24; $i++) {
        $lines[] = "User {$i},batch{$i}@example.com";
    }
    $lines[] = 'Dup User,existing@example.com';

    $csv = UploadedFile::fake()->createWithContent('batch.csv', implode("\n", $lines)."\n");

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($admin)
        ->post(route('clients.import'), ['file' => $csv])
        ->assertRedirect(route('clients'))
        ->assertSessionHas('error', 'Row 26: The email has already been taken.');

    $clientQueries = collect(DB::getQueryLog())
        ->filter(fn (array $entry) => str_contains(strtolower($entry['query']), 'from "clients"'));
    DB::disableQueryLog();

    expect($clientQueries->count())->toBe(1);

    // Malformed UUID in project import returns clean validation error flash (not SQL 500)
    $badUuidCsv = UploadedFile::fake()->createWithContent(
        'bad-projects.csv',
        "name,client_id,manager_id,status\nBad Project,not-a-uuid,{$admin->id},planned\n"
    );

    $this->actingAs($admin)
        ->post(route('projects.import'), ['file' => $badUuidCsv])
        ->assertRedirect(route('projects'))
        ->assertSessionHas('error');
});
