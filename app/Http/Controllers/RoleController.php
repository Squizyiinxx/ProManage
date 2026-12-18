<?php

namespace App\Http\Controllers;

use App\Models\CustomActivity;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Audit\RoleAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    private const PROTECTED_ROLES = ['admin', 'manager', 'tim'];

    public function index(Request $request): Response
    {
        $roles = Role::with('permissions')
            ->withCount('users')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->input('search').'%';

                return $query->whereLike('name', $search);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Roles', [
            'roles' => $roles,
            'permissions' => fn () => Permission::orderBy('name')->get(['uuid', 'name', 'guard_name']),
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
        ]);

        Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        return redirect()->back()->with('success', 'Role created successfully.');
    }

    public function update(Request $request, string $uuid): RedirectResponse
    {
        $role = Role::findOrFail($uuid);

        if (in_array($role->name, self::PROTECTED_ROLES, true)) {
            return redirect()->route('roles')->with('error', 'Default system roles cannot be renamed.');
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->ignore($role->uuid, 'uuid'),
            ],
        ]);

        $role->update([
            'name' => $validated['name'],
        ]);

        return redirect()->route('roles')->with('success', 'Role updated successfully.');
    }

    public function assignPermissions(Request $request, string $roleId): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['uuid', 'exists:permissions,uuid'],
        ]);

        $role = Role::findOrFail($roleId);
        $permissionUuids = $validated['permissions'] ?? [];

        $previousPermissions = $role->permissions->pluck('uuid')->toArray();
        $permissionModels = Permission::whereIn('uuid', $permissionUuids)->get();
        $role->syncPermissions($permissionModels);

        app(RoleAuditService::class)->logPermissionChange($role, $previousPermissions, $permissionUuids);

        return redirect()->back()->with('success', 'Permissions updated successfully.');
    }

    public function auditTrail(Request $request): Response
    {
        $activities = CustomActivity::with(['causer:id,name', 'subject'])
            ->where(function ($query) {
                $query->where('subject_type', Role::class)
                    ->orWhereIn('log_name', ['Role', 'role']);
            })
            ->latest()
            ->paginate(10)
            ->through(function ($activity) {
                return [
                    'event' => ucfirst(str_replace('_', ' ', (string) $activity->description)),
                    'user' => optional($activity->causer)->name ?? 'System',
                    'description' => $activity->properties['note']
                        ?? optional($activity->subject)->name
                        ?? '-',
                    'date' => $activity->created_at->format('Y-m-d H:i:s'),
                ];
            })
            ->withQueryString();

        return Inertia::render('Role/History', [
            'auditTrail' => $activities,
        ]);
    }

    public function destroy(Request $request, string $uuid): RedirectResponse
    {
        $role = Role::findOrFail($uuid);

        if (in_array($role->name, self::PROTECTED_ROLES, true)) {
            return redirect()->route('roles')->with('error', 'Default system roles cannot be deleted.');
        }

        if ($role->users()->exists()) {
            return redirect()->route('roles')->with('error', 'Cannot delete a role that is still assigned to users.');
        }

        $role->delete();

        return redirect()->route('roles')->with('success', 'Role deleted successfully.');
    }
}
