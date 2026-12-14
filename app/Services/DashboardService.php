<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\Attendance\AttendanceCorrectionRequest;
use App\Models\Attendance\AttendanceSession;
use App\Models\Attendance\BreakSession;
use App\Models\Calendar\CalendarEvent;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Leave;
use App\Models\Organization\Team;
use App\Models\Projects\Milestone;
use App\Models\Projects\Project;
use App\Models\Tasks\Task;
use App\Models\Tasks\TaskStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /** Attendance statuses that count as "present" for rate calculations. */
    private const PRESENT_STATUSES = ['present', 'late', 'remote', 'checked_in'];

    public function data(User $user): array
    {
        $employee = $user->employeeProfile;
        $employeeId = $employee?->id;

        [$employeeQuery, $totalEmployees, $activeEmployees] = $this->employeeScope($user, $employeeId);
        $deptQuery = $user->can('departments.view') ? Department::query() : Department::query()->whereRaw('1 = 0');
        $teamQuery = $user->can('teams.view') ? Team::query() : Team::query()->whereRaw('1 = 0');

        $projectQuery = $this->projectScope($user, $employee);
        $taskQuery = $this->taskScope($user, $employee);
        $attendanceQuery = $this->attendanceScope($user, $employeeId);

        // ---------- KPI stats ----------
        $activeProjectStatuses = ['Active', 'At Risk', 'In Progress', 'On Track'];
        $stats = [
            'totalEmployees' => $activeEmployees,
            'activeProjects' => (clone $projectQuery)->whereIn('status', $activeProjectStatuses)->count(),
            'tasksInProgress' => (clone $taskQuery)->whereHas('status', fn ($q) => $q->whereIn('slug', ['in-progress', 'in-review']))->count(),
            'completedTasks' => (clone $taskQuery)->whereHas('status', fn ($q) => $q->where('slug', 'completed'))->count(),
            'pendingTasks' => (clone $taskQuery)->whereHas('status', fn ($q) => $q->whereIn('slug', ['backlog', 'to-do', 'blocked']))->count(),
        ];

        $today = now()->toDateString();
        $todaySessions = (clone $attendanceQuery)
            ->where('work_date', $today)
            ->whereIn('status', self::PRESENT_STATUSES)
            ->count();
        $checkedInNow = (clone $attendanceQuery)
            ->where('work_date', $today)
            ->whereNull('check_out_at')
            ->count();
        $onBreak = BreakSession::whereNull('ended_at')
            ->whereHas('attendanceSession', fn ($q) => $q->where('work_date', $today)
                ->whereIn('employee_id', (clone $attendanceQuery)->select('employee_id')))
            ->count();

        $stats['attendanceTodayCount'] = $todaySessions;
        $stats['checkedInNow'] = $checkedInNow;
        $stats['onBreak'] = $onBreak;
        $stats['attendanceRate'] = $activeEmployees ? (int) round(($todaySessions / max($activeEmployees, 1)) * 100) : 0;
        $stats['departmentsCount'] = (clone $deptQuery)->count();
        $stats['teamsCount'] = (clone $teamQuery)->count();
        $stats['totalProjects'] = (clone $projectQuery)->count();
        $stats['overdueTasks'] = (clone $taskQuery)->overdue()->count();
        $stats['overdueMilestones'] = Milestone::whereIn('project_id', (clone $projectQuery)->select('id'))
            ->where('status', '!=', 'completed')->whereDate('due_date', '<', today())->count();

        // ---------- Charts ----------
        $taskDistribution = $this->taskDistribution($taskQuery);
        $trends = $this->completionTrends($attendanceQuery, $activeEmployees);
        $departments = $this->departmentProductivity($deptQuery, $projectQuery, $taskQuery);

        // ---------- Widgets ----------
        $projects = $this->projectRows($projectQuery);
        $upcomingDeadlines = $this->deadlineRows($taskQuery);
        $approvals = $this->pendingApprovals($user, $employeeId);
        $recentActivity = $this->recentActivity();
        $teamPerformance = $this->teamPerformance($user, $employee);

        return [
            'stats' => $stats,
            'taskDistribution' => $taskDistribution,
            'trendLabels' => $trends['labels'],
            'tasksCompletedSeries' => $trends['tasksCompleted'],
            'attendanceSeries' => $trends['attendance'],
            'projects' => $projects,
            'departments' => $departments,
            'upcomingDeadlines' => $upcomingDeadlines,
            'approvals' => $approvals,
            'recentActivity' => $recentActivity,
            'teamPerformance' => $teamPerformance,
        ];
    }

    // ==================== Scoping ====================

    private function employeeScope(User $user, ?int $employeeId): array
    {
        $query = EmployeeProfile::query();
        if (! $user->can('employees.view')) {
            $query->whereKey($employeeId ?? 0);
        }

        return [$query, (clone $query)->count(), (clone $query)->where('employment_status', 'active')->count()];
    }

    private function projectScope(User $user, ?EmployeeProfile $employee)
    {
        $query = Project::query();

        if ($user->can('tasks.view-all') || $user->can('projects.view-reports')) {
            return $query;
        }
        if ($user->can('employees.manage-department') && $employee?->department_id) {
            return $query->where('department_id', $employee->department_id);
        }
        if ($user->can('teams.manage-members') && $employee) {
            $deptId = $employee->team?->department_id ?? $employee->department_id;
            if ($deptId) {
                return $query->where('department_id', $deptId);
            }
        }
        // Employees and anyone else: only projects they belong to or manage.
        return $query->where(function ($q) use ($employee) {
            $q->where('manager_id', $employee?->id ?? 0)
                ->orWhereHas('members', fn ($m) => $m->where('employee_id', $employee?->id ?? 0));
        });
    }

    private function taskScope(User $user, ?EmployeeProfile $employee)
    {
        $query = Task::query();

        if ($user->can('tasks.view-all')) {
            return $query;
        }

        $employeeIds = collect();
        if ($user->can('employees.manage-department') && $employee?->department_id) {
            $employeeIds = EmployeeProfile::where('department_id', $employee->department_id)->pluck('id');
        } elseif ($user->can('teams.manage-members') && $employee) {
            $teamIds = $employee->teams()->pluck('teams.id');
            $employeeIds = EmployeeProfile::whereHas('teamMemberships', fn ($q) => $q->whereIn('team_id', $teamIds))
                ->orWhereIn('team_id', $teamIds)->pluck('id');
        }
        $employeeIds->push($employee?->id)->filter()->unique();

        return $query->where(function ($q) use ($employeeIds) {
            $q->whereHas('assignees', fn ($a) => $a->whereIn('employee_profiles.id', $employeeIds))
                ->orWhere('creator_id', $employee?->id ?? 0);
        });
    }

    private function attendanceScope(User $user, ?int $employeeId)
    {
        $query = AttendanceSession::query();

        if ($user->can('attendance.view-all')) {
            return $query;
        }
        if ($user->can('attendance.view-department')) {
            $deptId = $user->employeeProfile?->department_id;
            if ($deptId) {
                return $query->whereHas('employee', fn ($q) => $q->where('department_id', $deptId));
            }
        }
        if ($user->can('attendance.view-team')) {
            $profile = $user->employeeProfile;
            $teamIds = $profile?->teams()->pluck('teams.id') ?? collect();
            if ($teamIds->isNotEmpty()) {
                return $query->whereHas('employee', fn ($q) => $q
                    ->whereIn('team_id', $teamIds)
                    ->orWhereHas('teamMemberships', fn ($t) => $t->whereIn('team_id', $teamIds)));
            }
        }

        return $query->where('employee_id', $employeeId ?? 0);
    }

    // ==================== Widgets ====================

    private function taskDistribution($taskQuery): array
    {
        $counts = (clone $taskQuery)
            ->join('task_statuses', 'tasks.status_id', '=', 'task_statuses.id')
            ->select('task_statuses.name', DB::raw('count(*) as total'))
            ->groupBy('task_statuses.name')
            ->pluck('total', 'name');

        $distribution = [];
        foreach (TaskStatus::orderBy('position')->pluck('name') as $name) {
            $distribution[$name] = (int) ($counts[$name] ?? 0);
        }

        return $distribution;
    }

    private function completionTrends($attendanceQuery, int $activeEmployees): array
    {
        $labels = [];
        $tasksCompleted = [];
        $attendance = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $labels[] = $day->format('M j');

            $completed = Task::whereHas('status', fn ($q) => $q->where('slug', 'completed'))
                ->whereDate('completed_at', $day->toDateString())
                ->count();
            $tasksCompleted[] = $completed;

            $present = (clone $attendanceQuery)
                ->where('work_date', $day->toDateString())
                ->whereIn('status', self::PRESENT_STATUSES)
                ->count();
            $attendance[] = $activeEmployees ? (int) round(($present / $activeEmployees) * 100) : 0;
        }

        return ['labels' => $labels, 'tasksCompleted' => $tasksCompleted, 'attendance' => $attendance];
    }

    private function departmentProductivity($deptQuery, $projectQuery, $taskQuery): array
    {
        return (clone $deptQuery)->withCount([
            'employees',
        ])->get()->map(function (Department $dept) use ($projectQuery, $taskQuery) {
            $avgProgress = (clone $projectQuery)->where('department_id', $dept->id)->avg('progress');
            $completed = (clone $taskQuery)
                ->whereHas('assignees', fn ($q) => $q->where('department_id', $dept->id))
                ->whereHas('status', fn ($q) => $q->where('slug', 'completed'))
                ->count();

            return [
                'id' => $dept->id,
                'name' => $dept->name,
                'productivity' => $avgProgress !== null ? (int) round($avgProgress) : min(100, $completed * 10),
                'employees' => $dept->employees_count,
            ];
        })->values()->all();
    }

    private function projectRows($projectQuery): array
    {
        return (clone $projectQuery)
            ->with('manager.user')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Project $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'code' => $p->code,
                'managerId' => $p->manager_id,
                'progress' => (int) ($p->progress ?? 0),
                'status' => $p->status,
                'dueDate' => optional($p->target_date)->toDateString(),
            ])->all();
    }

    private function deadlineRows($taskQuery): array
    {
        return (clone $taskQuery)
            ->with('status', 'assignees')
            ->whereHas('status', fn ($q) => $q->where('slug', '!=', 'completed'))
            ->whereNotNull('due_date')
            ->orderBy('due_date')
            ->limit(6)
            ->get()
            ->map(fn (Task $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'code' => $t->reference,
                'priority' => $t->priority,
                'status' => $t->status?->name,
                'assigneeId' => $t->assignees->first()?->id,
                'dueDate' => optional($t->due_date)->toDateString(),
            ])->all();
    }

    private function pendingApprovals(User $user, ?int $employeeId): array
    {
        $rows = [];

        if ($user->can('attendance.adjust') || $user->can('attendance.view-all')) {
            $corrections = AttendanceCorrectionRequest::with('employee.user')
                ->where('status', 'pending')
                ->latest()->limit(5)->get();
            foreach ($corrections as $c) {
                $rows[] = [
                    'id' => 'cr-'.$c->id,
                    'employeeId' => $c->employee_id,
                    'type' => 'Attendance Correction',
                    'detail' => \Illuminate\Support\Str::limit($c->reason, 80),
                    'status' => 'Pending',
                    'rawStatus' => 'pending',
                ];
            }
        }

        if ($user->can('attendance.manage') || $user->can('attendance.view-all')) {
            $leaves = Leave::with('employee.user')->where('status', 'pending')
                ->latest()->limit(5)->get();
            foreach ($leaves as $l) {
                $rows[] = [
                    'id' => 'lv-'.$l->id,
                    'employeeId' => $l->employee_id,
                    'type' => 'Leave Request',
                    'detail' => ucfirst($l->type).' · '.optional($l->start_date)->toDateString().' → '.optional($l->end_date)->toDateString(),
                    'status' => 'Pending',
                    'rawStatus' => 'pending',
                ];
            }
        }

        return $rows;
    }

    private function recentActivity(): array
    {
        return ActivityLog::with('actor')
            ->latest('created_at')->limit(6)->get()
            ->map(fn (ActivityLog $log) => [
                'actorId' => $log->actor_id,
                'actorName' => $log->actor?->employeeProfile?->name ?? $log->actor?->name ?? 'System',
                'actorInitials' => $log->actor?->employeeProfile?->initials ?? '?',
                'actorColor' => $log->actor?->employeeProfile?->color ?? '#6366F1',
                'action' => $log->description ?: $log->event_type,
                'module' => class_basename($log->subject_type ?? ''),
                'timestamp' => optional($log->created_at)->format('M j, H:i'),
            ])->all();
    }

    private function teamPerformance(User $user, ?EmployeeProfile $employee): array
    {
        $query = EmployeeProfile::with('user')->where('employment_status', 'active');

        if (! $user->can('employees.view')) {
            $query->whereKey($employee?->id ?? 0);
        } elseif ($user->can('employees.manage-department') && ! $user->can('employees.view-sensitive') && $employee?->department_id) {
            $query->where('department_id', $employee->department_id);
        }

        $since = now()->subDays(30);

        return $query->limit(5)->get()->map(function (EmployeeProfile $e) use ($since) {
            $seconds = DB::table('task_time_entries')
                ->where('employee_id', $e->id)->where('is_manual', false)
                ->where('started_at', '>=', $since)
                ->sum('duration_seconds');
            $hours = $seconds / 3600;
            // ~160 productive hours per month → utilization percentage.
            $utilization = min(100, (int) round(($hours / 160) * 100));

            return [
                'id' => $e->id,
                'name' => $e->name ?? 'Employee',
                'initials' => $e->initials,
                'color' => $e->color,
                'utilization' => $utilization,
            ];
        })->values()->all();
    }
}
