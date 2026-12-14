<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Spatie\Permission\Models\Permission;

class PermissionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('permissions.view') || $user->can('roles.view');
    }

    public function view(User $user, Permission $permission): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('permissions.assign');
    }

    public function update(User $user, Permission $permission): bool
    {
        return $user->can('permissions.assign');
    }

    public function delete(User $user, Permission $permission): bool
    {
        return $user->can('permissions.assign');
    }
}
