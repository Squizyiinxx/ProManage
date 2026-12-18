<?php

use App\Models\Client;
use App\Models\Projects;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('client CRUD handles punctuation names, phone round-trip, restore, and force delete', function () {
    $this->seed(PermissionSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole('manager');

    $this->actingAs($manager)
        ->post(route('clients.store'), [
            'name' => 'Dr. Siti A.',
            'email' => 'siti@example.com',
            'phone' => '812-3456-7890',
            'company' => 'PT Sehat Jaya',
            'address' => 'Jl. Kesehatan No. 88, Surabaya',
        ])
        ->assertRedirect(route('clients'))
        ->assertSessionHas('success');

    $client = Client::where('email', 'siti@example.com')->firstOrFail();
    expect($client->phone)->toBe('+62 812-3456-7890');

    // Re-submitting formatted phone works cleanly without mangling +62
    $this->actingAs($manager)
        ->put(route('clients.update', $client->id), [
            'name' => 'Dr. Siti Aminah',
            'email' => 'siti@example.com',
            'phone' => $client->phone,
            'company' => 'PT Sehat Jaya',
            'address' => 'Jl. Kesehatan No. 88, Surabaya',
        ])
        ->assertRedirect(route('clients'));

    expect($client->fresh()->phone)->toBe('+62 812-3456-7890');

    $this->actingAs($manager)
        ->get(route('clients', ['datePreset' => 'today', 'sortBy' => 'company', 'sortOrder' => 'asc']))
        ->assertOk();

    // Soft delete & restore
    $this->actingAs($manager)
        ->delete(route('clients.destroy', $client->id))
        ->assertRedirect(route('clients'));

    expect(Client::withTrashed()->find($client->id)?->trashed())->toBeTrue();

    $this->actingAs($manager)
        ->post(route('clients.restore', $client->id))
        ->assertRedirect(route('clients'));

    expect(Client::find($client->id))->not->toBeNull();

    // Force delete blocked when client has project history
    $project = Projects::create([
        'name' => 'Clinic App',
        'client_id' => $client->id,
        'manager_id' => $manager->id,
        'status' => 'planned',
        'started_at' => now(),
    ]);

    $this->actingAs($manager)
        ->delete(route('clients.force-delete', $client->id))
        ->assertSessionHas('error');

    expect(Client::withTrashed()->find($client->id))->not->toBeNull();

    $project->forceDelete();

    $this->actingAs($manager)
        ->delete(route('clients.force-delete', $client->id))
        ->assertRedirect(route('clients'))
        ->assertSessionHas('success');

    expect(Client::withTrashed()->find($client->id))->toBeNull();
});
