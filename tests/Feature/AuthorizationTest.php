<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('database seeder is idempotent and grants admin all permissions', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@promanage.test')->firstOrFail();
    $manager = User::where('email', 'manager@promanage.test')->firstOrFail();
    $tim = User::where('email', 'tim@promanage.test')->firstOrFail();

    expect($admin->hasRole('admin'))->toBeTrue();
    expect($admin->can('user.create'))->toBeTrue();
    expect($admin->can('client.create'))->toBeTrue();
    expect($admin->can('manage.permissions'))->toBeTrue();

    expect($manager->can('client.create'))->toBeTrue();
    expect($manager->can('user.view'))->toBeFalse();

    expect($tim->can('project.view'))->toBeTrue();
    expect($tim->can('task.update'))->toBeTrue();
    expect($tim->can('role.view'))->toBeFalse();
});

test('tim user cannot access admin or manager restricted routes or mutate projects', function () {
    $this->seed(DatabaseSeeder::class);
    $tim = User::where('email', 'tim@promanage.test')->firstOrFail();

    $this->actingAs($tim)->get('/users')->assertRedirect(route('dashboard'));
    $this->actingAs($tim)->get('/clients')->assertRedirect(route('dashboard'));
    $this->actingAs($tim)->get('/roles')->assertRedirect(route('dashboard'));

    $this->actingAs($tim)->post('/create/project', [
        'name' => 'Unauthorized Project',
    ])->assertRedirect(route('dashboard'));

    $this->actingAs($tim)->post('/create/role', [
        'name' => 'hacker',
    ])->assertRedirect(route('dashboard'));
});

test('authenticated user cannot access guest register endpoint to escalate privileges', function () {
    $this->seed(DatabaseSeeder::class);
    $tim = User::where('email', 'tim@promanage.test')->firstOrFail();
    $adminRole = Role::where('name', 'admin')->firstOrFail();

    $response = $this->actingAs($tim)->post('/register', [
        'name' => 'Rogue Admin',
        'email' => 'rogue@promanage.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'role' => $adminRole->uuid,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));
    expect(User::where('email', 'rogue@promanage.test')->exists())->toBeFalse();
});

test('guest registration assigns tim role when seeded and ignores supplied role', function () {
    $this->seed(DatabaseSeeder::class);
    $adminRole = Role::where('name', 'admin')->firstOrFail();

    $response = $this->post('/register', [
        'name' => 'Self Registered',
        'email' => 'newmember@promanage.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'role' => $adminRole->uuid,
    ]);

    $response->assertRedirect(route('login', absolute: false));

    $user = User::where('email', 'newmember@promanage.test')->firstOrFail();
    expect($user->hasRole('tim'))->toBeTrue();
    expect($user->hasRole('admin'))->toBeFalse();
});

test('inactive user cannot log in and deactivated active user is logged out', function () {
    $inactiveUser = User::factory()->create(['is_active' => false]);

    $this->post('/login', [
        'email' => $inactiveUser->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    $activeUser = User::factory()->create(['is_active' => true]);
    $this->actingAs($activeUser)->get('/dashboard')->assertOk();

    $activeUser->update(['is_active' => false]);

    $this->actingAs($activeUser)->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});
