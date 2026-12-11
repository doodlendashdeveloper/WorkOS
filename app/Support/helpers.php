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
        ];

        return $map[$status] ?? 'wo-badge-neutral';
    }
}

if (! function_exists('getEmployeeById')) {
    function getEmployeeById(?string $id): ?array
    {
        return woStore()->employee($id);
    }
}

if (! function_exists('getProjectById')) {
    function getProjectById(?string $id): ?array
    {
        return woStore()->project($id);
    }
}

if (! function_exists('canAccess')) {
    function canAccess(string $permission): bool
    {
        return woStore()->canAccess($permission);
    }
}
