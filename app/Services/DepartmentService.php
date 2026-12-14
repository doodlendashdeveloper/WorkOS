<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DepartmentService
{
    public function create(array $data, User $actor): Department
    {
        return DB::transaction(function () use ($data, $actor) {
            $dept = Department::create([
                'name' => $data['name'],
                'code' => $data['code'] ?? null,
                'description' => $data['description'] ?? null,
                'head_id' => $data['head_id'] ?? null,
                'status' => $data['status'] ?? 'active',
            ]);

            $this->log($actor, 'department.created', $dept, 'Created department '.$dept->name);

            return $dept;
        });
    }

    public function update(Department $dept, array $data, User $actor): Department
    {
        return DB::transaction(function () use ($dept, $data, $actor) {
            $changes = [];
            foreach (['name', 'code', 'description', 'head_id', 'status'] as $f) {
                if (array_key_exists($f, $data) && $dept->{$f} != $data[$f]) {
                    $changes[$f] = ['from' => $dept->{$f}, 'to' => $data[$f]];
                }
            }

            $dept->fill([
                'name' => $data['name'],
                'code' => $data['code'] ?? null,
                'description' => $data['description'] ?? null,
                'head_id' => $data['head_id'] ?? null,
                'status' => $data['status'] ?? 'active',
            ])->save();

            $event = isset($changes['head_id']) && count($changes) === 1
                ? 'department.head_changed'
                : (isset($changes['status']) && count($changes) === 1 ? 'department.status_changed' : 'department.updated');

            $this->log($actor, $event, $dept, 'Updated department '.$dept->name, $changes ?: null);

            return $dept;
        });
    }

    private function log(User $actor, string $event, Department $dept, string $description, ?array $meta = null): void
    {
        ActivityLog::create([
            'actor_id' => $actor->id,
            'event_type' => $event,
            'subject_type' => Department::class,
            'subject_id' => $dept->id,
            'description' => $description,
            'metadata' => $meta,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
