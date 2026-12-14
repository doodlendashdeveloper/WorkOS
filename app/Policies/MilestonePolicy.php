<?php

namespace App\Policies;

use App\Models\Projects\Milestone;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MilestonePolicy
{
    use HandlesAuthorization;

    /** Project managers/members and department peers may update milestones on their projects. */
    private function managesProject(User $user, Milestone $milestone): bool
    {
        $project = $milestone->project;
        $profileId = $user->employeeProfile?->id;

        if (! $project || ! $profileId) {
            return false;
        }

        return $project->manager_id === $profileId
            || $project->members()->where('employee_id', $profileId)->exists()
            || ($user->employeeProfile?->department_id && $project->department_id === $user->employeeProfile->department_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->can('milestones.view');
    }

    public function view(User $user, Milestone $milestone): bool
    {
        return $user->can('milestones.view');
    }

    public function create(User $user): bool
    {
        return $user->can('milestones.create');
    }

    public function update(User $user, Milestone $milestone): bool
    {
        if (! $user->can('milestones.update')) {
            return false;
        }

        return $user->canAny(['projects.manage-members', 'milestones.delete']) || $this->managesProject($user, $milestone);
    }

    public function delete(User $user, Milestone $milestone): bool
    {
        if (! $user->can('milestones.delete')) {
            return false;
        }

        return $user->canAny(['projects.manage-members', 'projects.delete']) || $this->managesProject($user, $milestone);
    }
}
