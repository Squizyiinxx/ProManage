<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    protected array $permissions = [
        // Project
        'project.view', 'project.create', 'project.update', 'project.delete', 'project.export',
        // Task
        'task.view', 'task.create', 'task.update', 'task.delete', 'task.assign',
        // Client
        'client.view', 'client.create', 'client.update', 'client.delete',
        // User
        'user.view', 'user.create', 'user.update', 'user.delete', 'user.assign_role',
        // Role & Permission
        'role.view', 'role.create', 'role.update', 'role.delete', 'manage.permissions',
        // Audit
        'audit.view', 'audit.export',
        // Excel
        'export.excel', 'import.excel',
    ];

    protected array $rolesPermissions = [
        'admin' => [
            'project.view', 'project.create', 'project.update', 'project.delete', 'project.export',
            'task.view', 'task.create', 'task.update', 'task.delete', 'task.assign',
            'client.view', 'client.create', 'client.update', 'client.delete',
            'user.view', 'user.create', 'user.update', 'user.delete', 'user.assign_role',
            'role.view', 'role.create', 'role.update', 'role.delete', 'manage.permissions',
            'audit.view', 'audit.export',
            'export.excel', 'import.excel',
        ],
        'manager' => [
            'project.view', 'project.create', 'project.update', 'project.delete', 'project.export',
            'client.view', 'client.create', 'client.update', 'client.delete',
            'task.view', 'task.create', 'task.update', 'task.delete', 'task.assign',
            'audit.view',
            'export.excel', 'import.excel',
        ],
        'tim' => [
            'project.view',
            'task.view',
            'task.update',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->permissions as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        foreach ($this->rolesPermissions as $roleName => $permissionList) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($permissionList);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
