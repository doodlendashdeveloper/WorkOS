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
