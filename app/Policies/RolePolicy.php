<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    use HandlesAuthorization;

    private function isProtectedRole(Role $role): bool
    {
        return in_array($role->name, ['Super Admin'], true);
    }

    public function viewAny(User $user): bool
    {
        return $user->can('roles.view') || $user->can('permissions.view');
    }

    public function view(User $user, Role $role): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        if (! $user->can('roles.update')) {
            return false;
        }

        // The Super Admin role can only be modified by a Super Admin.
        if ($this->isProtectedRole($role) && ! $user->hasRole('Super Admin')) {
            return false;
        }

        return true;
    }

    public function delete(User $user, Role $role): bool
    {
        if (! $user->can('roles.delete')) {
            return false;
        }

        if ($this->isProtectedRole($role)) {
            return $user->hasRole('Super Admin');
        }

        // Cannot delete a role you're assigned (prevents lockout).
        return ! $user->hasRole($role->name);
    }
}
