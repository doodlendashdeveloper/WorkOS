<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

class UserPolicy
{
    use HandlesAuthorization;

    private function profile(User $user): ?\App\Models\Organization\EmployeeProfile
    {
        return $user->employeeProfile;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('users.view') || $user->can('employees.view');
    }

    public function view(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return true;
        }

        return $user->can('users.view') || $user->can('employees.view');
    }

    public function create(User $user): bool
    {
        return $user->can('users.create');
    }

    public function update(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return $user->can('users.update');
        }

        return $user->can('users.update');
    }

    public function activate(User $user, User $model): bool
    {
        return $user->can('users.activate');
    }

    public function deactivate(User $user, User $model): bool
    {
        return $user->can('users.deactivate') && $user->id !== $model->id;
    }

    public function impersonate(User $actor, User $model): bool
    {
        return $actor->hasRole('Super Admin')
            && $actor->id !== $model->id
            && $model->is_active;
    }

    public function delete(User $user, User $model): bool
    {
        // Users with historical records are deactivated, not deleted.
        return false;
    }

    public function assignRole(User $actor, User $model): bool
    {
        if (! $actor->can('users.assign-role')) {
            return false;
        }

        // Only a Super Admin may modify a Super Admin account's roles.
        if ($model->hasRole('Super Admin') && ! $actor->hasRole('Super Admin')) {
            return false;
        }

        return true;
    }
}
