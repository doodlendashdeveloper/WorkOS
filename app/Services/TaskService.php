<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\Organization\EmployeeProfile;
use App\Models\Tasks\Task;
use App\Models\Tasks\TaskActivity;
use App\Models\Tasks\TaskStatus;
use App\Models\Tasks\TaskSubtask;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TaskService
{
    /** Milestone must belong to the task's project (when both are set). */
    private function assertMilestoneMatchesProject(?int $projectId, ?int $milestoneId): void
    {
        if (! $milestoneId || ! $projectId) {
            return;
        }
        $milestoneProject = \App\Models\Projects\Milestone::whereKey($milestoneId)->value('project_id');
        abort_if($milestoneProject !== null && (int) $milestoneProject !== (int) $projectId,
            422, 'The selected milestone does not belong to this project.');
    }

    public function create(array $data, User $actor): Task
    {
        return DB::transaction(function () use ($data, $actor) {
            $profile = $actor->employeeProfile;
            $this->assertMilestoneMatchesProject($data['project_id'] ?? null, $data['milestone_id'] ?? null);

            $task = Task::create([
                'reference' => $this->nextReference(),
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'project_id' => $data['project_id'] ?? null,
                'milestone_id' => $data['milestone_id'] ?? null,
                'type' => $data['type'] ?? 'task',
                'priority' => $data['priority'] ?? 'Medium',
                'status_id' => $this->statusId($data['status'] ?? null),
                'creator_id' => $profile?->id,
                'start_date' => $data['start_date'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'estimated_hours' => $data['estimated_hours'] ?? null,
            ]);

            $assigneeIds = $data['assignee_ids'] ?? (isset($data['assignee_id']) ? [$data['assignee_id']] : [$profile?->id]);
            $this->syncAssignees($task, $assigneeIds, $profile?->id);
            $this->record($task, $profile?->id, 'created', 'Created task '.$task->reference);
            $this->log($actor, 'task.created', $task, 'Created task '.$task->reference.' — '.$task->title);

            return $task;
        });
    }

    public function update(Task $task, array $data, User $actor): Task
    {
        return DB::transaction(function () use ($task, $data, $actor) {
            $profile = $actor->employeeProfile;
            $effectiveProject = array_key_exists('project_id', $data) ? $data['project_id'] : $task->project_id;
            $effectiveMilestone = array_key_exists('milestone_id', $data) ? $data['milestone_id'] : $task->milestone_id;
            $this->assertMilestoneMatchesProject($effectiveProject, $effectiveMilestone);
            $changes = [];

            foreach (['title', 'description', 'project_id', 'milestone_id', 'priority', 'start_date', 'due_date', 'estimated_hours', 'completion_criteria'] as $f) {
                if (array_key_exists($f, $data) && $task->{$f} != $data[$f]) {
                    $changes[$f] = ['from' => $task->{$f}, 'to' => $data[$f]];
                }
            }

            if (array_key_exists('status', $data) && $data['status'] !== null) {
                $status = $this->resolveStatus($data['status']);
                if ($status && $task->status_id !== $status->id) {
                    $changes['status_id'] = ['from' => $task->status?->name, 'to' => $status->name];
                    $task->status_id = $status->id;
                    $task->completed_at = $status->is_closed ? ($task->completed_at ?? now()) : null;
                }
            }

            if (array_key_exists('assignee_ids', $data) || array_key_exists('assignee_id', $data)) {
                $assigneeIds = $data['assignee_ids'] ?? (isset($data['assignee_id']) ? [$data['assignee_id']] : []);
                $this->syncAssignees($task, $assigneeIds, $profile?->id);
                $changes['assignee_ids'] = ['to' => $assigneeIds];
            }

            $task->fill(collect($data)->only([
                'title', 'description', 'project_id', 'milestone_id', 'priority',
                'start_date', 'due_date', 'estimated_hours', 'completion_criteria',
            ])->all())->save();

            if ($changes !== []) {
                $this->record($task, $profile?->id, 'updated', 'Updated task '.$task->reference, $changes);
                $this->log($actor, 'task.updated', $task, 'Updated task '.$task->reference, $changes);
            }

            return $task;
        });
    }

    public function changeStatus(Task $task, string $statusName, User $actor): Task
    {
        $status = $this->resolveStatus($statusName);
        abort_unless($status, 422, 'Unknown task status.');

        return DB::transaction(function () use ($task, $status, $actor) {
            $profile = $actor->employeeProfile;
            $previous = $task->status?->name ?? 'None';

            $task->status_id = $status->id;
            $task->completed_at = $status->is_closed ? ($task->completed_at ?? now()) : null;
            $task->save();

            $this->record($task, $profile?->id, 'status_changed',
                "Moved from {$previous} to {$status->name}",
                ['status_id' => ['from' => $previous, 'to' => $status->name]]);
            $this->log($actor, 'task.status_changed', $task,
                "Moved {$task->reference} from {$previous} to {$status->name}");

            return $task;
        });
    }

    public function destroy(Task $task, User $actor): void
    {
        DB::transaction(function () use ($task, $actor) {
            $profile = $actor->employeeProfile;
            $this->record($task, $profile?->id, 'deleted', 'Deleted task '.$task->reference);
            $this->log($actor, 'task.deleted', $task, 'Deleted task '.$task->reference.' — '.$task->title);
            $task->delete();
        });
    }

    public function addSubtask(Task $task, string $title, ?int $assigneeId, User $actor): TaskSubtask
    {
        $subtask = $task->subtasks()->create([
            'title' => $title,
            'assignee_id' => $assigneeId,
            'position' => ((int) $task->subtasks()->max('position')) + 1,
        ]);

        $this->record($task, $actor->employeeProfile?->id, 'subtask_added', 'Added subtask "'.$title.'"');

        return $subtask;
    }

    public function toggleSubtask(TaskSubtask $subtask, User $actor): TaskSubtask
    {
        $subtask->update([
            'is_completed' => ! $subtask->is_completed,
            'completed_at' => ! $subtask->is_completed ? now() : null,
        ]);

        $this->record($subtask->task, $actor->employeeProfile?->id, 'subtask_toggled',
            ($subtask->is_completed ? 'Completed' : 'Reopened').' subtask "'.$subtask->title.'"');

        return $subtask;
    }

    public function addComment(Task $task, string $body, User $actor)
    {
        $comment = $task->comments()->create([
            'author_id' => $actor->employeeProfile?->id,
            'body' => $body,
        ]);

        $this->record($task, $actor->employeeProfile?->id, 'commented', 'Commented on '.$task->reference);
        $this->log($actor, 'task.commented', $task, 'Commented on '.$task->reference);

        return $comment;
    }

    private function syncAssignees(Task $task, array $assigneeIds, ?int $assignedBy): void
    {
        $sync = collect($assigneeIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $assignedBy]])
            ->all();

        $task->assignees()->sync($sync);
    }

    private function statusId(?string $status): int
    {
        return $this->resolveStatus($status)?->id
            ?? TaskStatus::default()->value('id')
            ?? TaskStatus::orderBy('position')->value('id');
    }

    private function resolveStatus(string|int|null $status): ?TaskStatus
    {
        if ($status === null || $status === '') {
            return null;
        }

        return is_numeric($status)
            ? TaskStatus::find($status)
            : TaskStatus::where('name', $status)->orWhere('slug', $status)->first();
    }

    private function nextReference(): string
    {
        $max = (int) Task::withTrashed()->where('reference', 'like', 'WOS-%')
            ->max(DB::raw("CAST(SUBSTRING(reference, 5) AS UNSIGNED)"));

        return 'WOS-'.str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    private function record(Task $task, ?int $actorId, string $event, string $description, ?array $meta = null): void
    {
        TaskActivity::create([
            'task_id' => $task->id,
            'actor_id' => $actorId,
            'event_type' => $event,
            'description' => $description,
            'metadata' => $meta,
            'created_at' => now(),
        ]);
    }

    private function log(User $actor, string $event, Task $task, string $description, ?array $meta = null): void
    {
        ActivityLog::create([
            'actor_id' => $actor->id,
            'event_type' => $event,
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'description' => $description,
            'metadata' => $meta,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
