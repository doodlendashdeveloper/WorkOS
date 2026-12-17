<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    public function create(array $data, User $actor): Project
    {
        return DB::transaction(function () use ($data, $actor) {
            $profile = $actor->employeeProfile;

            $project = Project::create([
                'name' => $data['name'],
                'code' => $data['code'] ?? $this->nextCode(),
                'description' => $data['description'] ?? null,
                'manager_id' => $data['manager_id'] ?? $profile?->id,
                'department_id' => $data['department_id'] ?? $profile?->department_id,
                'start_date' => $data['start_date'] ?? null,
                'target_date' => $data['target_date'] ?? $data['due_date'] ?? null,
                'priority' => $data['priority'] ?? 'Medium',
                'status' => $data['status'] ?? 'Planning',
                'budget' => $data['budget'] ?? null,
            ]);

            $this->syncMembers($project, $data['member_ids'] ?? []);

            ActivityLog::create([
                'actor_id' => $actor->id,
                'event_type' => 'project.created',
                'subject_type' => Project::class,
                'subject_id' => $project->id,
                'description' => 'Created project '.$project->code.' — '.$project->name,
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $project;
        });
    }

    public function update(Project $project, array $data, User $actor): Project
    {
        return DB::transaction(function () use ($project, $data, $actor) {
            $changes = [];
            foreach (['name', 'code', 'description', 'manager_id', 'department_id', 'start_date', 'target_date', 'priority', 'status', 'progress', 'budget'] as $f) {
                if (array_key_exists($f, $data) && $project->{$f} != $data[$f]) {
                    $changes[$f] = ['from' => $project->{$f}, 'to' => $data[$f]];
                }
            }

            $project->fill(collect($data)->only([
                'name', 'code', 'description', 'manager_id', 'department_id',
                'start_date', 'target_date', 'priority', 'status', 'progress', 'budget',
            ])->all())->save();

            if (array_key_exists('member_ids', $data) || array_key_exists('manager_id', $data)) {
                $memberIds = $data['member_ids']
                    ?? $project->employees()->pluck('employee_profiles.id')->all();
                $this->syncMembers($project, $memberIds);
                if (array_key_exists('member_ids', $data)) {
                    $changes['members'] = ['to' => $data['member_ids']];
                }
            }

            if ($changes !== []) {
                ActivityLog::create([
                    'actor_id' => $actor->id,
                    'event_type' => 'project.updated',
                    'subject_type' => Project::class,
                    'subject_id' => $project->id,
                    'description' => 'Updated project '.$project->code,
                    'metadata' => $changes,
                    'ip_address' => request()->ip(),
                    'created_at' => now(),
                ]);
            }

            return $project;
        });
    }

    public function syncMembers(Project $project, array $employeeIds): void
    {
        $ids = collect($employeeIds)->map(fn ($v) => (int) $v)->filter()->unique()->values();
        $currentMembers = $project->members()->get()->keyBy('employee_id');

        // Keep the manager on the roster.
        if ($project->manager_id && ! $ids->contains($project->manager_id)) {
            $ids->push($project->manager_id);
        }

        $project->members()->whereNotIn('employee_id', $ids)->delete();

        foreach ($ids as $employeeId) {
            $project->members()->updateOrCreate(
                ['employee_id' => $employeeId],
                [
                    'role' => $employeeId === $project->manager_id ? 'manager' : 'member',
                    'joined_at' => $currentMembers->get($employeeId)?->joined_at ?? now(),
                ]
            );
        }
    }

    private function nextCode(): string
    {
        $max = (int) Project::where('code', 'like', 'WOS-%')
            ->max(DB::raw("CAST(SUBSTRING(code, 5) AS UNSIGNED)"));

        return 'WOS-'.str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}
