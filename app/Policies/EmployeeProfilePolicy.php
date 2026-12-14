<?php

namespace App\Policies;

use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeProfilePolicy
{
    use HandlesAuthorization;

    /** Same department scope check used across policies. */
    private function inSameDepartment(User $user, ?Department $department): bool
    {
        $profile = $user->employeeProfile;

        return $profile && $department && $profile->department_id === $department->id;
    }

    private function inSameTeam(User $user, EmployeeProfile $employee): bool
    {
        $profile = $user->employeeProfile;

        if (! $profile) {
            return false;
        }

        return $profile->teams()
            ->whereHas('members', fn ($q) => $q->where('employee_id', $employee->id))
            ->exists();
    }

    private function isHeadOf(User $user, Department $department): bool
    {
        return $user->employeeProfile?->id === $department->head_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('employees.view') || $user->can('employees.view-own');
    }

    public function view(User $user, EmployeeProfile $employee): bool
    {
        $own = $user->employeeProfile?->id === $employee->id;
        if ($own) {
            return true;
        }

        if (! $user->can('employees.view')) {
            // Employees may see colleagues minimally only through explicit share — deny by default.
            return false;
        }

        // Department Head: restricted to own department.
        if ($user->hasRole('Department Head') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $this->inSameDepartment($user, $employee->department)
                || $this->isHeadOf($user, $employee->department);
        }

        // Team Lead: restricted to own team(s).
        if ($user->hasRole('Team Lead') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head'])) {
            return $this->inSameTeam($user, $employee);
        }

        // Project Manager: may view members of projects they manage.
        if ($user->hasRole('Project Manager') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head', 'Team Lead'])) {
            return $employee->projects()
                ->whereHas('projects', fn ($q) => $q->where('manager_id', $user->employeeProfile?->id))
                ->exists();
        }

        return true;
    }

    public function viewSensitive(User $user, EmployeeProfile $employee): bool
    {
        return $user->can('employees.view-sensitive')
            || $user->employeeProfile?->id === $employee->id;
    }

    public function create(User $user): bool
    {
        return $user->can('employees.create');
    }

    public function update(User $user, EmployeeProfile $employee): bool
    {
        $own = $user->employeeProfile?->id === $employee->id;

        if ($own) {
            // Employees may update their own limited profile fields.
            return $user->can('employees.update') || $user->can('employees.view-own');
        }

        if (! $user->can('employees.update')) {
            return false;
        }

        if ($user->hasRole('Department Head') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $this->inSameDepartment($user, $employee->department);
        }

        return true;
    }

    public function delete(User $user, EmployeeProfile $employee): bool
    {
        return $user->can('employees.delete')
            && $user->employeeProfile?->id !== $employee->id;
    }
}
