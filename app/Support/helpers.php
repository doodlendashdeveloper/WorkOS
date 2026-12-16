<?php

use App\Support\WorkOSStore;

if (! function_exists('woStore')) {
    function woStore(): WorkOSStore
    {
        return app(WorkOSStore::class);
    }
}

if (! function_exists('formatDuration')) {
    function formatDuration(int $seconds): string
    {
        $hrs = intdiv($seconds, 3600);
        $mins = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return implode(':', array_map(fn ($n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT), [$hrs, $mins, $secs]));
    }
}

if (! function_exists('statusBadgeClass')) {
    function statusBadgeClass(?string $status): string
    {
        $map = [
            'Active' => 'wo-badge-success',
            'Completed' => 'wo-badge-success',
            'Exceeded' => 'wo-badge-success',
            'Present' => 'wo-badge-success',
            'Checked In' => 'wo-badge-primary',
            'On Track' => 'wo-badge-success',
            'Approved' => 'wo-badge-success',
            'In Progress' => 'wo-badge-primary',
            'In Review' => 'wo-badge-info',
            'Remote' => 'wo-badge-info',
            'Planning' => 'wo-badge-neutral',
            'To Do' => 'wo-badge-neutral',
            'Backlog' => 'wo-badge-neutral',
            'Pending' => 'wo-badge-warning',
            'Pending Self-Assessment' => 'wo-badge-warning',
            'Late' => 'wo-badge-warning',
            'On Leave' => 'wo-badge-warning',
            'At Risk' => 'wo-badge-danger',
            'Blocked' => 'wo-badge-danger',
            'Rejected' => 'wo-badge-danger',
            'Critical' => 'wo-badge-danger',
            'High' => 'wo-badge-warning',
            'Medium' => 'wo-badge-primary',
            'Low' => 'wo-badge-neutral',
            'Not Started' => 'wo-badge-neutral',
            'On Hold' => 'wo-badge-warning',
            'Under Review' => 'wo-badge-info',
            'Cancelled' => 'wo-badge-danger',
            'Canceled' => 'wo-badge-danger',
        ];

        return $map[$status] ?? 'wo-badge-neutral';
    }
}

if (! function_exists('getEmployeeById')) {
    /**
     * DB-backed employee lookup returning the array shape the Blade views
     * expect (id, name, initials, color, department, ...). Cached per request.
     */
    function getEmployeeById($id): ?array
    {
        static $cache = [];
        if ($id === null || $id === '' ) {
            return null;
        }
        if (! array_key_exists($id, $cache)) {
            $e = \App\Models\Organization\EmployeeProfile::with('user', 'department', 'designation', 'team')
                ->find($id);
            // Fall back to the legacy JSON store for non-numeric demo ids.
            if (! $e && ! is_numeric($id)) {
                return $cache[$id] = woStore()->employee((string) $id);
            }
            $cache[$id] = $e ? [
                'id' => $e->id,
                'name' => $e->name,
                'email' => $e->user?->email,
                'initials' => $e->initials,
                'color' => $e->color,
                'employeeCode' => $e->employee_code,
                'department' => $e->department?->name,
                'departmentId' => $e->department_id,
                'jobTitle' => $e->designation?->name,
                'designation' => $e->designation?->name,
                'team' => $e->team?->name,
                'status' => $e->employment_status,
                'role' => $e->user?->roles->first()?->name,
                'joiningDate' => optional($e->joining_date)->toDateString(),
            ] : null;
        }

        return $cache[$id];
    }
}

if (! function_exists('getProjectById')) {
    function getProjectById($id): ?array
    {
        static $cache = [];
        if ($id === null || $id === '' ) {
            return null;
        }
        if (! array_key_exists($id, $cache)) {
            $p = \App\Models\Projects\Project::find($id);
            if (! $p && ! is_numeric($id)) {
                return $cache[$id] = woStore()->project((string) $id);
            }
            $cache[$id] = $p ? [
                'id' => $p->id,
                'name' => $p->name,
                'code' => $p->code,
                'description' => $p->description,
                'managerId' => $p->manager_id,
                'departmentId' => $p->department_id,
                'startDate' => optional($p->start_date)->toDateString(),
                'dueDate' => optional($p->target_date)->toDateString(),
                'progress' => $p->progress,
                'status' => $p->status,
                'priority' => $p->priority,
                'budget' => $p->budget,
            ] : null;
        }

        return $cache[$id];
    }
}

if (! function_exists('canAccess')) {
    function canAccess(string $permission): bool
    {
        $user = request()->user();
        if ($user) {
            return $user->can($permission);
        }

        return woStore()->canAccess($permission);
    }
}
