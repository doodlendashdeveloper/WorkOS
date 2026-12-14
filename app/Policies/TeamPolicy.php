<?php

namespace App\Policies;

use App\Models\Organization\Department;
use App\Models\Organization\Team;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TeamPolicy
{
    use HandlesAuthorization;

    private function isTeamLeadOf(User $user, Team $team): bool
    {
        return $user->employeeProfile?->id === $team->lead_id;
    }

    private function inTeamDepartment(User $user, Team $team): bool
    {
        $profile = $user->employeeProfile;

        return $profile && $team->department_id === $profile->department_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('teams.view') || $user->can('employees.view') || $user->can('employees.view-own');
    }

    public function view(User $user, Team $team): bool
    {
        if (! $user->can('teams.view')) {
            return $this->isTeamLeadOf($user, $team) || $this->inTeamDepartment($user, $team);
        }

        if ($user->hasRole('Team Lead') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head'])) {
            return $this->isTeamLeadOf($user, $team);
        }

        if ($user->hasRole('Department Head') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $this->inTeamDepartment($user, $team);
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('teams.create');
    }

    public function update(User $user, Team $team): bool
    {
        if (! $user->can('teams.update')) {
            return false;
        }

        if ($user->hasRole('Team Lead') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head'])) {
            return $this->isTeamLeadOf($user, $team);
        }

        if ($user->hasRole('Department Head') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $this->inTeamDepartment($user, $team);
        }

        return true;
    }

    public function delete(User $user, Team $team): bool
    {
        return $user->can('teams.delete');
    }

    public function manageMembers(User $user, Team $team): bool
    {
        if (! $user->can('teams.manage-members')) {
            return false;
        }

        if ($user->hasRole('Team Lead') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head'])) {
            return $this->isTeamLeadOf($user, $team);
        }

        if ($user->hasRole('Department Head') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $this->inTeamDepartment($user, $team);
        }

        return true;
    }

    public function assignLead(User $user, Team $team): bool
    {
        return $user->can('teams.assign-lead');
    }
}
