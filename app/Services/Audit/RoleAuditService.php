<?php

namespace App\Services\Audit;

use App\Models\Permission;
use App\Models\Role;

class RoleAuditService
{
    public function logPermissionChange(Role $role, array $before, array $after): void
    {
        $added = array_diff($after, $before);
        $removed = array_diff($before, $after);

        $addedNames = Permission::whereIn('uuid', $added)->pluck('name')->toArray();
        $removedNames = Permission::whereIn('uuid', $removed)->pluck('name')->toArray();

        $description = 'Updated permissions for Role "'.$role->name.'"';
        if (! empty($addedNames)) {
            $description .= ': added ['.implode(', ', $addedNames).']';
        }
        if (! empty($removedNames)) {
            $description .= (! empty($addedNames) ? ', ' : ': ').'removed ['.implode(', ', $removedNames).']';
        }

        activity('Role')
            ->performedOn($role)
            ->causedBy(auth()->user())
            ->event('updated')
            ->withProperties([
                'note' => $description,
                'added' => $addedNames,
                'removed' => $removedNames,
            ])
            ->log('Updated role permissions');
    }
}
