<?php

namespace App\Policies;

use App\Models\Organization\Department;
use App\Models\Projects\Project;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProjectPolicy
{
    use HandlesAuthorization;

    /** Project managers only manage projects they own or belong to. */
    private function managesProject(User $user, Project $project): bool
    {
        $profileId = $user->employeeProfile?->id;

        return $profileId && (
            $project->manager_id === $profileId
            || $project->members()->where('employee_id', $profileId)->exists()
        );
    }

    private function inProjectDepartment(User $user, Project $project): bool
    {
        $profile = $user->employeeProfile;

        return $profile && $project->department_id === $profile->department_id;
    }

    private function inProjectTeam(User $user, Project $project): bool
    {
        $profile = $user->employeeProfile;

        return $profile && $project->teams()->where('teams.id', $profile->team_id)->exists();
    }

    /** Employee is assigned at least one task inside this project. */
    private function hasAssignedTask(User $user, Project $project): bool
    {
        $profileId = $user->employeeProfile?->id;

        return $profileId && $project->tasks()
            ->whereHas('assignees', fn ($q) => $q->where('employee_profiles.id', $profileId))
            ->exists();
    }

    public function viewAny(User $user): bool
    {
        return $user->can('projects.view') || $user->can('employees.view');
    }

    public function view(User $user, Project $project): bool
    {
        if (! $user->can('projects.view')) {
            return $this->managesProject($user, $project) || $this->inProjectTeam($user, $project);
        }

        if ($user->hasRole('Project Manager') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head'])) {
            return $this->managesProject($user, $project);
        }

        if ($user->hasRole('Department Head') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $this->inProjectDepartment($user, $project);
        }

        if ($user->hasRole('Team Lead') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head', 'Project Manager'])) {
            return $this->inProjectTeam($user, $project) || $this->managesProject($user, $project);
        }

        // Plain employees: only projects they manage/belong to or have assigned tasks in.
        if ($user->hasRole('Employee') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head', 'Project Manager', 'Team Lead'])) {
            return $this->managesProject($user, $project) || $this->hasAssignedTask($user, $project);
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('projects.create');
    }

    public function update(User $user, Project $project): bool
    {
        if (! $user->can('projects.update')) {
            return false;
        }

        if ($user->hasRole('Project Manager') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head'])) {
            return $this->managesProject($user, $project);
        }

        if ($user->hasRole('Department Head') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR'])) {
            return $this->inProjectDepartment($user, $project);
        }

        return true;
    }

    public function delete(User $user, Project $project): bool
    {
        if (! $user->can('projects.delete')) {
            return false;
        }

        if ($user->hasRole('Project Manager') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head'])) {
            return $project->manager_id === $user->employeeProfile?->id;
        }

        return true;
    }

    public function manageMembers(User $user, Project $project): bool
    {
        if (! $user->can('projects.manage-members') && ! $user->can('projects.assign-members')) {
            return false;
        }

        if ($user->hasRole('Project Manager') && ! $user->hasAnyRole(['Super Admin', 'Management', 'HR', 'Department Head'])) {
            return $this->managesProject($user, $project);
        }

        return true;
    }

    public function viewReports(User $user, Project $project): bool
    {
        return $this->view($user, $project) && $user->can('projects.view-reports');
    }
}
