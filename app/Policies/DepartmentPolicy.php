<?php

namespace App\Policies;

use App\Models\Organization\Department;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DepartmentPolicy
{
    use HandlesAuthorization;

    private function isScopedHead(User $user, Department $department): bool
    {
        // Department Head may only touch the department they lead or belong to.
        $profile = $user->employeeProfile;

        return $profile && ($department->head_id === $profile->id || $department->id === $profile->department_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->can('departments.view') || $user->can('employees.view') || $user->can('employees.view-own');
    }

    public function view(User $user, Department $department): bool
    {
        if (! $user->can('departments.view')) {
            return $this->isScopedHead($user, $department);
        }

        if ($user->hasRole('Department Head') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $this->isScopedHead($user, $department);
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('departments.create');
    }

    public function update(User $user, Department $department): bool
    {
        if (! $user->can('departments.update')) {
            return false;
        }

        if ($user->hasRole('Department Head') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $this->isScopedHead($user, $department);
        }

        return true;
    }

    public function delete(User $user, Department $department): bool
    {
        return $user->can('departments.delete');
    }

    public function assignHead(User $user, Department $department): bool
    {
        if (! $user->can('departments.assign-head')) {
            return false;
        }

        if ($user->hasRole('Department Head') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $this->isScopedHead($user, $department);
        }

        return true;
    }
}
