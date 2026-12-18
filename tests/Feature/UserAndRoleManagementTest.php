<?php

use App\Models\CustomActivity;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('admin can create, update, soft delete, and restore users without logging password hashes', function () {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $timRole = Role::where('name', 'tim')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('user.store'), [
            'name' => 'Created Member',
            'email' => 'created@promanage.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => $timRole->uuid,
            'is_active' => true,
        ])
        ->assertRedirect(route('users'))
        ->assertSessionHas('success');

    $createdUser = User::where('email', 'created@promanage.test')->firstOrFail();
    expect($createdUser->hasVerifiedEmail())->toBeTrue();
    expect($createdUser->hasRole('tim'))->toBeTrue();

    // Password must never appear in activity log properties
    $activities = CustomActivity::forSubject($createdUser)->get();
    foreach ($activities as $activity) {
        $props = $activity->properties->toArray();
        expect($props['attributes'] ?? [])->not->toHaveKey('password');
        expect($props['old'] ?? [])->not->toHaveKey('password');
    }

    // Admin cannot delete, deactivate, or demote self
    $this->actingAs($admin)
        ->delete(route('user.destroy', $admin->id))
        ->assertSessionHas('error');
    expect($admin->fresh()->trashed())->toBeFalse();

    $this->actingAs($admin)
        ->put(route('user.update', $admin->id), [
            'name' => $admin->name,
            'email' => $admin->email,
            'is_active' => false,
        ])
        ->assertSessionHas('error');
    expect($admin->fresh()->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->put(route('user.update', $admin->id), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $timRole->uuid,
            'is_active' => true,
        ])
        ->assertSessionHas('error');
    expect($admin->fresh()->hasRole('admin'))->toBeTrue();

    // Soft-delete & restore preserves role
    $this->actingAs($admin)
        ->delete(route('user.destroy', $createdUser->id))
        ->assertRedirect(route('users'));

    expect(User::withTrashed()->find($createdUser->id)?->trashed())->toBeTrue();

    $this->actingAs($admin)
        ->post(route('user.restore', $createdUser->id))
        ->assertRedirect(route('users'));

    expect($createdUser->fresh()->hasRole('tim'))->toBeTrue();
});

test('system roles are protected and custom role permissions sync by UUID', function () {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $timRole = Role::where('name', 'tim')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('role.update', $timRole->uuid), ['name' => 'renamed-tim'])
        ->assertSessionHas('error');

    $this->actingAs($admin)
        ->delete(route('role.destroy', $timRole->uuid))
        ->assertSessionHas('error');

    // Create custom role
    $this->actingAs($admin)
        ->post(route('role.store'), ['name' => 'auditor'])
        ->assertSessionHas('success');

    $auditorRole = Role::where('name', 'auditor')->firstOrFail();
    $auditPerm = Permission::where('name', 'audit.view')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('roles.sync-permissions', $auditorRole->uuid), [
            'permissions' => [$auditPerm->uuid],
        ])
        ->assertSessionHas('success');

    expect($auditorRole->fresh()->hasPermissionTo('audit.view'))->toBeTrue();

    // Assign to user -> deletion blocked
    $member = User::factory()->create();
    $member->assignRole($auditorRole);

    $this->actingAs($admin)
        ->delete(route('role.destroy', $auditorRole->uuid))
        ->assertSessionHas('error');

    $member->syncRoles([]);

    $this->actingAs($admin)
        ->delete(route('role.destroy', $auditorRole->uuid))
        ->assertRedirect(route('roles'))
        ->assertSessionHas('success');
});

test('admin can optionally reset a user password without exposing secrets in audit log', function () {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $member = User::factory()->create([
        'password' => Hash::make('OldPassword123!'),
        'remember_token' => 'initial-remember-token',
    ]);
    $member->assignRole('tim');
    $originalHash = $member->password;

    // Leaving password blank keeps existing password unchanged
    $this->actingAs($admin)
        ->put(route('user.update', $member->id), [
            'name' => 'Updated Member Name',
            'email' => $member->email,
            'is_active' => true,
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('users'))
        ->assertSessionHas('success', 'User updated successfully.');

    expect($member->fresh()->password)->toBe($originalHash);

    // Mismatched confirmation fails validation and keeps old password
    $this->actingAs($admin)
        ->put(route('user.update', $member->id), [
            'name' => 'Updated Member Name',
            'email' => $member->email,
            'is_active' => true,
            'password' => 'NewSecret123!',
            'password_confirmation' => 'Different123!',
        ])
        ->assertSessionHasErrors('password');

    expect($member->fresh()->password)->toBe($originalHash);

    // Seed an active DB session for member to verify invalidation on reset
    config()->set('session.driver', 'database');
    DB::table('sessions')->insert([
        'id' => 'member-session-1',
        'user_id' => $member->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => base64_encode('test'),
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)
        ->put(route('user.update', $member->id), [
            'name' => 'Updated Member Name',
            'email' => $member->email,
            'is_active' => true,
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])
        ->assertRedirect(route('users'))
        ->assertSessionHas('success', 'User updated and password reset successfully.');

    $refreshed = $member->fresh();
    expect(Hash::check('NewSecret123!', $refreshed->password))->toBeTrue();
    expect(Hash::check('OldPassword123!', $refreshed->password))->toBeFalse();
    expect($refreshed->remember_token)->not->toBe('initial-remember-token');
    expect(DB::table('sessions')->where('user_id', $member->id)->exists())->toBeFalse();

    $activities = CustomActivity::forSubject($member)->get();
    expect($activities->pluck('description')->contains(fn ($desc) => str_contains((string) $desc, 'reset password')))->toBeTrue();

    foreach ($activities as $activity) {
        $serialized = json_encode($activity->toArray());
        expect($serialized)->not->toContain('NewSecret123!');
        expect($serialized)->not->toContain($refreshed->password);
        $props = $activity->properties->toArray();
        expect($props['attributes'] ?? [])->not->toHaveKey('password');
        expect($props['attributes'] ?? [])->not->toHaveKey('remember_token');
    }

    // Non-admin without user.update cannot reset admin's password
    $adminHash = $admin->password;
    $this->actingAs($refreshed)
        ->put(route('user.update', $admin->id), [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => 'HackedPass123!',
            'password_confirmation' => 'HackedPass123!',
        ])
        ->assertRedirect(route('dashboard'));

    expect($admin->fresh()->password)->toBe($adminHash);
});
