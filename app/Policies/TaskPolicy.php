<?php

namespace App\Policies;

use App\Models\Tasks\Task;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TaskPolicy
{
    use HandlesAuthorization;

    /** Users involved with the task: creator, assignee, reviewer, or project manager/member. */
    private function involved(User $user, Task $task): bool
    {
        $profileId = $user->employeeProfile?->id;
        if (! $profileId) {
            return false;
        }

        if (in_array($profileId, [$task->creator_id, $task->reviewer_id], true)) {
            return true;
        }

        if ($task->assignees()->where('employee_profiles.id', $profileId)->exists()) {
            return true;
        }

        $project = $task->project;

        return $project && (
            $project->manager_id === $profileId
            || $project->members()->where('employee_id', $profileId)->exists()
        );
    }

    public function viewAny(User $user): bool
    {
        return $user->can('tasks.view') || $user->can('tasks.view-all');
    }

    public function view(User $user, Task $task): bool
    {
        if ($user->can('tasks.view-all')) {
            return true;
        }

        return $user->can('tasks.view') && $this->involved($user, $task);
    }

    public function create(User $user): bool
    {
        return $user->can('tasks.create');
    }

    public function update(User $user, Task $task): bool
    {
        if (! $user->can('tasks.update')) {
            return false;
        }

        return $user->can('tasks.view-all') || $this->involved($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        if (! $user->can('tasks.delete')) {
            return false;
        }

        return $user->can('tasks.view-all')
            || $task->creator_id === $user->employeeProfile?->id
            || $this->involved($user, $task);
    }

    public function assign(User $user, Task $task): bool
    {
        return $user->can('tasks.assign') && ($user->can('tasks.view-all') || $this->involved($user, $task));
    }
}
