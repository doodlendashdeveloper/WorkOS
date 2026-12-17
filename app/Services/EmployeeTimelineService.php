<?php

namespace App\Services;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Builds the employee timeline as a read-side aggregation over real system
 * records — no duplicate event table, nothing manually inserted per controller.
 * Sources: activity_logs, task_assignments, attendance_sessions, leaves,
 * employee_profiles, performance_reviews, employee_kpi_scores.
 */
class EmployeeTimelineService
{
    public const CATEGORIES = [
        'all' => 'All', 'task' => 'Tasks', 'project' => 'Projects',
        'attendance' => 'Attendance', 'employee' => 'Employee',
        'performance' => 'Performance', 'file' => 'Files', 'other' => 'Other',
    ];

    /**
     * @return Collection<int, array{occurred_at:\Carbon\Carbon, category:string, icon:string, title:string, description:?string, actor:string, subject:string, employee_id:?int, sort_ts:int}>
     */
    public function events(?int $employeeProfileId = null, array $filters = []): Collection
    {
        $events = collect();

        // 1. Profile created — "joined"
        $profiles = EmployeeProfile::query()
            ->when($employeeProfileId, fn ($q) => $q->where('id', $employeeProfileId));
        foreach ($profiles->get(['id', 'user_id', 'created_at', 'joining_date']) as $p) {
            $joined = $p->joining_date ?: $p->created_at;
            if ($joined) {
                $events->push($this->event($joined, 'employee', 'ti-user-plus',
                    $this->name($p).' joined the organization',
                    $p->joining_date ? 'Joining date' : 'Account created',
                    'System', 'Employee', $p->id));
            }
        }

        // 2. Activity logs — actions performed BY the employee
        $logs = DB::table('activity_logs')
            ->leftJoin('employee_profiles', 'activity_logs.actor_id', '=', 'employee_profiles.id')
            ->leftJoin('users', 'employee_profiles.user_id', '=', 'users.id')
            ->when($employeeProfileId, fn ($q) => $q->where('activity_logs.actor_id', $employeeProfileId))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('activity_logs.created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('activity_logs.created_at', '<=', $v))
            ->orderByDesc('activity_logs.created_at')->limit(500)
            ->get(['activity_logs.id', 'activity_logs.event_type', 'activity_logs.description',
                'activity_logs.created_at', 'activity_logs.actor_id', 'users.name as actor_name']);

        foreach ($logs as $l) {
            $events->push($this->event($l->created_at, $this->categoryForEvent($l->event_type),
                $this->iconForEvent($l->event_type), $l->description ?: $l->event_type,
                $l->event_type, $l->actor_name ?? 'System', class_basename($l->event_type), $l->actor_id));
        }

        // 3. Task assignments
        $assignments = DB::table('task_assignments as ta')
            ->join('tasks', 'ta.task_id', '=', 'tasks.id')
            ->when($employeeProfileId, fn ($q) => $q->where('ta.employee_id', $employeeProfileId))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('ta.created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('ta.created_at', '<=', $v))
            ->orderByDesc('ta.created_at')->limit(300)
            ->get(['ta.created_at', 'ta.employee_id', 'tasks.title', 'tasks.reference']);

        foreach ($assignments as $a) {
            $events->push($this->event($a->created_at, 'task', 'ti-list-check',
                'Assigned to task: '.($a->title ?: $a->reference),
                'Task assignment', 'System', $a->reference ?? 'Task', $a->employee_id));
        }

        // 4. Attendance sessions — check-in / check-out
        $sessions = DB::table('attendance_sessions')
            ->when($employeeProfileId, fn ($q) => $q->where('employee_id', $employeeProfileId))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('work_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('work_date', '<=', $v))
            ->orderByDesc('work_date')->limit(300)
            ->get(['employee_id', 'work_date', 'check_in_at', 'check_out_at', 'status', 'late_minutes']);

        foreach ($sessions as $s) {
            if ($s->check_in_at) {
                $late = $s->late_minutes ? " ({$s->late_minutes} min late)" : '';
                $events->push($this->event($s->check_in_at, 'attendance', 'ti-login',
                    'Checked in'.$late, 'Attendance', 'System', 'Attendance', $s->employee_id));
            }
            if ($s->check_out_at) {
                $events->push($this->event($s->check_out_at, 'attendance', 'ti-logout',
                    'Checked out', 'Attendance', 'System', 'Attendance', $s->employee_id));
            }
        }

        // 5. Leave requests
        $leaves = DB::table('leaves')
            ->when($employeeProfileId, fn ($q) => $q->where('employee_id', $employeeProfileId))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->orderByDesc('created_at')->limit(200)
            ->get(['employee_id', 'type', 'start_date', 'end_date', 'status', 'created_at', 'approved_at']);

        foreach ($leaves as $lv) {
            $events->push($this->event($lv->created_at, 'attendance', 'ti-calendar-off',
                ucfirst($lv->type ?? 'leave').' leave requested ('.$lv->start_date.' → '.$lv->end_date.')',
                'Leave', 'System', 'Leave', $lv->employee_id));
            if ($lv->approved_at) {
                $events->push($this->event($lv->approved_at, 'attendance', 'ti-circle-check',
                    'Leave '.strtolower($lv->status ?? 'approved'), 'Leave', 'System', 'Leave', $lv->employee_id));
            }
        }

        // 6. Performance reviews + KPI scores
        $reviews = DB::table('performance_reviews')
            ->when($employeeProfileId, fn ($q) => $q->where('employee_id', $employeeProfileId))
            ->orderByDesc('created_at')->limit(100)
            ->get(['employee_id', 'rating', 'status', 'created_at', 'finalized_at']);
        foreach ($reviews as $r) {
            $events->push($this->event($r->created_at, 'performance', 'ti-star',
                'Performance review '.strtolower($r->status ?? 'created'),
                $r->rating ? 'Rating: '.$r->rating : null, 'System', 'Review', $r->employee_id));
            if ($r->finalized_at) {
                $events->push($this->event($r->finalized_at, 'performance', 'ti-circle-check',
                    'Performance review finalized', null, 'System', 'Review', $r->employee_id));
            }
        }

        $scores = DB::table('employee_kpi_scores')
            ->when($employeeProfileId, fn ($q) => $q->where('employee_id', $employeeProfileId))
            ->orderByDesc('calculated_at')->limit(100)
            ->get(['employee_id', 'score', 'max_score', 'status', 'calculated_at', 'approved_at']);
        foreach ($scores as $sc) {
            $events->push($this->event($sc->calculated_at ?? now(), 'performance', 'ti-chart-bar',
                'KPI score calculated: '.($sc->score ?? 0).'/'.($sc->max_score ?? 0),
                'KPI', 'System', 'KPI Score', $sc->employee_id));
            if ($sc->approved_at) {
                $events->push($this->event($sc->approved_at, 'performance', 'ti-circle-check',
                    'KPI score approved', null, 'System', 'KPI Score', $sc->employee_id));
            }
        }

        // Filters: category, search, sort
        $category = $filters['category'] ?? 'all';
        $search = strtolower(trim($filters['q'] ?? ''));
        $events = $events->filter(function ($e) use ($category, $search, $employeeProfileId, $filters) {
            if ($category !== 'all' && $e['category'] !== $category) {
                return false;
            }
            if ($search !== '' && !str_contains(strtolower($e['title'].' '.$e['description']), $search)) {
                return false;
            }
            if (!empty($filters['employee']) && $filters['employee'] !== 'all'
                && (int) $e['employee_id'] !== (int) $filters['employee']) {
                return false;
            }
            $ts = strtotime($e['occurred_at']);
            if (!empty($filters['from']) && $ts < strtotime($filters['from'])) {
                return false;
            }
            if (!empty($filters['to']) && $ts > strtotime($filters['to'].' 23:59:59')) {
                return false;
            }

            return true;
        });

        $desc = ($filters['sort'] ?? 'desc') !== 'asc';

        return $events->sortBy('sort_ts', SORT_REGULAR, $desc)->values();
    }

    private function event($at, string $category, string $icon, string $title, ?string $desc, string $actor, string $subject, ?int $empId): array
    {
        return [
            'occurred_at' => \Carbon\Carbon::parse($at),
            'category' => $category,
            'icon' => $icon,
            'title' => $title,
            'description' => $desc,
            'actor' => $actor,
            'subject' => $subject,
            'employee_id' => $empId,
            'sort_ts' => strtotime($at),
        ];
    }

    private function categoryForEvent(string $eventType): string
    {
        return match (strtok($eventType, '.')) {
            'task', 'kanban' => 'task',
            'project', 'milestone' => 'project',
            'attendance', 'leave' => 'attendance',
            'employee' => 'employee',
            'kpi', 'review' => 'performance',
            'file', 'folder' => 'file',
            default => 'other',
        };
    }

    private function iconForEvent(string $eventType): string
    {
        return match (strtok($eventType, '.')) {
            'task', 'kanban' => 'ti-list-check',
            'project', 'milestone' => 'ti-briefcase',
            'attendance', 'leave' => 'ti-clock',
            'employee' => 'ti-id-badge',
            'kpi', 'review' => 'ti-star',
            'file', 'folder' => 'ti-file',
            'auth' => 'ti-lock',
            default => 'ti-bell',
        };
    }

    private function name(EmployeeProfile $p): string
    {
        return $p->name ?: ($p->user?->name ?? 'Employee #'.$p->id);
    }
}
