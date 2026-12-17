<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Milestone;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MilestoneService
{
    public function create(array $data, User $actor): Milestone
    {
        $milestone = Milestone::create([
            'project_id' => $data['project_id'],
            'owner_id' => $data['owner_id'] ?? $actor->employeeProfile?->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'status' => 'In Progress',
            'position' => ((int) Milestone::where('project_id', $data['project_id'])->max('position')) + 1,
        ]);

        ActivityLog::create([
            'actor_id' => $actor->id,
            'event_type' => 'milestone.created',
            'subject_type' => Milestone::class,
            'subject_id' => $milestone->id,
            'description' => 'Added milestone "'.$milestone->title.'" to '.$milestone->project?->code,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);

        return $milestone;
    }

    public function update(Milestone $milestone, array $data, User $actor): Milestone
    {
        return DB::transaction(function () use ($milestone, $data, $actor) {
            $milestone->fill(collect($data)->only([
                'title', 'owner_id', 'description', 'start_date', 'due_date', 'status',
            ])->all());
            $milestone->completed_at = $milestone->status === 'Completed'
                ? ($milestone->completed_at ?? now())
                : null;
            $milestone->save();

            ActivityLog::create([
                'actor_id' => $actor->id,
                'event_type' => 'milestone.updated',
                'subject_type' => Milestone::class,
                'subject_id' => $milestone->id,
                'description' => 'Updated milestone "'.$milestone->title.'"',
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $milestone;
        });
    }

    public function delete(Milestone $milestone, User $actor): void
    {
        DB::transaction(function () use ($milestone, $actor) {
            ActivityLog::create([
                'actor_id' => $actor->id,
                'event_type' => 'milestone.deleted',
                'subject_type' => Milestone::class,
                'subject_id' => $milestone->id,
                'description' => 'Deleted milestone "'.$milestone->title.'"',
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            $milestone->delete();
        });
    }

    public function toggle(Milestone $milestone, User $actor): Milestone
    {
        return DB::transaction(function () use ($milestone, $actor) {
            $completed = $milestone->status !== 'Completed';

            $milestone->update([
                'status' => $completed ? 'Completed' : 'In Progress',
                'completed_at' => $completed ? now() : null,
            ]);

            ActivityLog::create([
                'actor_id' => $actor->id,
                'event_type' => $completed ? 'milestone.completed' : 'milestone.reopened',
                'subject_type' => Milestone::class,
                'subject_id' => $milestone->id,
                'description' => 'Marked milestone "'.$milestone->title.'" as '.$milestone->status,
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $milestone;
        });
    }
}
