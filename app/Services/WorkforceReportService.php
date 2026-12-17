<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Generates real workforce reports from the database. Every report returns
 * ['title','columns','rows','summary'] — rows are plain arrays for CSV/view use.
 */
class WorkforceReportService
{
    public const TYPES = [
        'employees' => 'Employee Directory',
        'employee_activity' => 'Employee Activity',
        'task_completion' => 'Task Completion',
        'pending_tasks' => 'Pending Tasks',
        'overdue_tasks' => 'Overdue Tasks',
        'employee_tasks' => 'Tasks by Employee',
        'on_time_completion' => 'On-Time Completion',
        'project_progress' => 'Project Progress',
        'delayed_projects' => 'Delayed Projects',
        'kpi_scores' => 'KPI Scores',
        'review_summary' => 'Review Summary',
        'activity_log' => 'Activity Log',
    ];

    public function report(string $type, array $f = []): array
    {
        return match ($type) {
            'employees' => $this->employees($f),
            'employee_activity' => $this->employeeActivity($f),
            'task_completion' => $this->taskReport($f, 'completed'),
            'pending_tasks' => $this->taskReport($f, 'pending'),
            'overdue_tasks' => $this->taskReport($f, 'overdue'),
            'employee_tasks' => $this->tasksByEmployee($f),
            'on_time_completion' => $this->onTime($f),
            'project_progress' => $this->projectProgress($f),
            'delayed_projects' => $this->delayedProjects($f),
            'kpi_scores' => $this->kpiScores($f),
            'review_summary' => $this->reviewSummary($f),
            'activity_log' => $this->activityLog($f),
            default => ['title' => 'Unknown', 'columns' => [], 'rows' => [], 'summary' => []],
        };
    }

    private function dateRange(array $f): array
    {
        return [$f['from'] ?? now()->subDays(30)->toDateString(), $f['to'] ?? now()->toDateString()];
    }

    private function employees(array $f): array
    {
        $rows = DB::table('employee_profiles as ep')
            ->leftJoin('users as u', 'ep.user_id', '=', 'u.id')
            ->leftJoin('departments as d', 'ep.department_id', '=', 'd.id')
            ->leftJoin('designations as ds', 'ep.designation_id', '=', 'ds.id')
            ->when($f['department'] ?? null, fn ($q, $v) => $q->where('d.name', $v)->orWhere('ep.department_id', $v))
            ->select('ep.employee_code', 'u.name', 'u.email', 'd.name as department', 'ds.name as designation',
                'ep.employment_status', 'ep.joining_date')
            ->orderBy('u.name')->get()
            ->map(fn ($r) => (array) $r)->all();

        return ['title' => 'Employee Directory', 'columns' => ['Code', 'Name', 'Email', 'Department', 'Designation', 'Status', 'Joined'],
            'rows' => array_map(fn ($r) => [$r['employee_code'], $r['name'], $r['email'], $r['department'], $r['designation'], $r['employment_status'], $r['joining_date']], $rows),
            'summary' => ['Total' => count($rows)]];
    }

    private function employeeActivity(array $f): array
    {
        [$from, $to] = $this->dateRange($f);
        $rows = DB::table('activity_logs as al')
            ->leftJoin('employee_profiles as ep', 'al.actor_id', '=', 'ep.id')
            ->leftJoin('users as u', 'ep.user_id', '=', 'u.id')
            ->when($f['employee'] ?? null, fn ($q, $v) => $q->where('al.actor_id', $v))
            ->whereBetween('al.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->orderByDesc('al.created_at')->limit(2000)
            ->get(['al.created_at', 'u.name as actor', 'al.event_type', 'al.description', 'al.ip_address'])
            ->map(fn ($r) => [$r->created_at, $r->actor ?? 'System', $r->event_type, $r->description, $r->ip_address])->all();

        return ['title' => 'Employee Activity Report', 'columns' => ['Date/Time', 'User', 'Event', 'Description', 'IP'],
            'rows' => $rows, 'summary' => ['Events' => count($rows), 'Period' => "$from to $to"]];
    }

    private function taskReport(array $f, string $kind): array
    {
        $completedIds = DB::table('task_statuses')->where('name', 'Completed')->pluck('id');
        $cancelledIds = DB::table('task_statuses')->where('name', 'Cancelled')->pluck('id');
        [$from, $to] = $this->dateRange($f);

        $q = DB::table('tasks as t')
            ->leftJoin('task_statuses as ts', 't.status_id', '=', 'ts.id')
            ->leftJoin('projects as p', 't.project_id', '=', 'p.id')
            ->leftJoin('users as c', 't.creator_id', '=', 'c.id')
            ->whereNull('t.deleted_at')
            ->when($f['project'] ?? null, fn ($x, $v) => $x->where('t.project_id', $v))
            ->when($f['employee'] ?? null, fn ($x, $v) => $x->whereExists(
                fn ($s) => $s->select(DB::raw(1))->from('task_assignments')->whereColumn('task_assignments.task_id', 't.id')->where('employee_id', $v)
            ))
            ->select('t.reference', 't.title', 'ts.name as status', 'p.name as project', 'c.name as creator',
                't.priority', 't.due_date', 't.completed_at', 't.created_at');

        match ($kind) {
            'completed' => $q->whereIn('t.status_id', $completedIds)->whereBetween('t.completed_at', [$from, $to.' 23:59:59']),
            'pending' => $q->whereNotIn('t.status_id', $completedIds->merge($cancelledIds)->all())->where('t.due_date', '>=', $from),
            'overdue' => $q->whereNotIn('t.status_id', $completedIds->merge($cancelledIds)->all())->where('t.due_date', '<', now()->toDateString()),
        };

        $rows = $q->orderByDesc('t.due_date')->limit(2000)->get()
            ->map(fn ($r) => [$r->reference, $r->title, $r->status, $r->project, $r->creator, $r->priority, $r->due_date, $r->completed_at])->all();

        $titles = ['completed' => 'Task Completion Report', 'pending' => 'Pending Tasks Report', 'overdue' => 'Overdue Tasks Report'];
        $cols = ['Ref', 'Title', 'Status', 'Project', 'Creator', 'Priority', 'Due', 'Completed'];

        return ['title' => $titles[$kind], 'columns' => $cols, 'rows' => $rows,
            'summary' => ['Records' => count($rows), 'Period' => "$from to $to"]];
    }

    private function tasksByEmployee(array $f): array
    {
        [$from, $to] = $this->dateRange($f);
        $rows = DB::table('task_assignments as ta')
            ->join('tasks as t', 'ta.task_id', '=', 't.id')
            ->join('employee_profiles as ep', 'ta.employee_id', '=', 'ep.id')
            ->leftJoin('users as u', 'ep.user_id', '=', 'u.id')
            ->leftJoin('task_statuses as ts', 't.status_id', '=', 'ts.id')
            ->whereNull('t.deleted_at')
            ->whereBetween('ta.created_at', [$from, $to.' 23:59:59'])
            ->select('u.name', 'ts.name as status', DB::raw('count(*) as n'))
            ->groupBy('u.name', 'ts.name')->orderByDesc('n')->get()
            ->map(fn ($r) => [$r->name ?? 'Unassigned', $r->status ?? 'Unknown', $r->n])->all();

        return ['title' => 'Tasks by Employee', 'columns' => ['Employee', 'Status', 'Count'], 'rows' => $rows,
            'summary' => ['Total assignments' => array_sum(array_column($rows, 2))]];
    }

    private function onTime(array $f): array
    {
        [$from, $to] = $this->dateRange($f);
        $completedIds = DB::table('task_statuses')->where('name', 'Completed')->pluck('id');
        $stats = DB::table('tasks')
            ->whereIn('status_id', $completedIds)->whereNull('deleted_at')
            ->whereBetween('completed_at', [$from, $to.' 23:59:59'])
            ->selectRaw('count(*) as total, sum(case when completed_at <= due_date then 1 else 0 end) as ontime')
            ->first();

        $rows = DB::table('tasks as t')
            ->leftJoin('task_statuses as ts', 't.status_id', '=', 'ts.id')
            ->leftJoin('users as c', 't.creator_id', '=', 'c.id')
            ->whereIn('t.status_id', $completedIds)->whereNull('t.deleted_at')
            ->whereBetween('t.completed_at', [$from, $to.' 23:59:59'])
            ->select('t.reference', 't.title', 'c.name as creator', 't.due_date', 't.completed_at',
                DB::raw('case when t.completed_at <= t.due_date then "On Time" else "Late" end as timeliness'))
            ->orderBy('t.completed_at')->limit(2000)->get()
            ->map(fn ($r) => [$r->reference, $r->title, $r->creator, $r->due_date, $r->completed_at, $r->timeliness])->all();

        return ['title' => 'On-Time Completion Report', 'columns' => ['Ref', 'Title', 'Creator', 'Due', 'Completed', 'Timeliness'],
            'rows' => $rows,
            'summary' => ['Completed' => (int) ($stats->total ?? 0), 'On-time' => (int) ($stats->ontime ?? 0),
                'On-time %' => $stats->total ? round($stats->ontime / $stats->total * 100, 1).'%' : '—',
                'Period' => "$from to $to"]];
    }

    private function projectProgress(array $f): array
    {
        $rows = DB::table('projects as p')
            ->leftJoin('departments as d', 'p.department_id', '=', 'd.id')
            ->when($f['department'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('d.name', $v)->orWhere('p.department_id', $v)))
            ->select('p.code', 'p.name', 'p.status', 'p.progress', 'p.start_date', 'p.target_date', 'd.name as department')
            ->orderBy('p.name')->get()
            ->map(fn ($r) => [$r->code, $r->name, $r->department, $r->status, $r->progress.'%', $r->start_date, $r->target_date])->all();

        return ['title' => 'Project Progress Report', 'columns' => ['Code', 'Project', 'Department', 'Status', 'Progress', 'Start', 'Due'],
            'rows' => $rows, 'summary' => ['Projects' => count($rows)]];
    }

    private function delayedProjects(array $f): array
    {
        $rows = DB::table('projects')
            ->whereNotIn('status', ['Completed', 'Cancelled'])
            ->whereNotNull('target_date')->where('target_date', '<', now()->toDateString())
            ->select('code', 'name', 'status', 'progress', 'target_date')
            ->orderBy('target_date')->get()
            ->map(fn ($r) => [$r->code, $r->name, $r->status, $r->progress.'%', $r->target_date])->all();

        return ['title' => 'Delayed Projects Report', 'columns' => ['Code', 'Project', 'Status', 'Progress', 'Due'],
            'rows' => $rows, 'summary' => ['Delayed' => count($rows)]];
    }

    private function kpiScores(array $f): array
    {
        $rows = DB::table('employee_kpi_scores as s')
            ->join('employee_profiles as ep', 's.employee_id', '=', 'ep.id')
            ->leftJoin('users as u', 'ep.user_id', '=', 'u.id')
            ->leftJoin('kpi_templates as t', 's.template_id', '=', 't.id')
            ->leftJoin('kpi_periods as p', 's.period_id', '=', 'p.id')
            ->select('u.name as employee', 't.name as template', 'p.name as period', 's.score', 's.max_score', 's.status', 's.calculated_at')
            ->orderByDesc('s.calculated_at')->limit(2000)->get()
            ->map(fn ($r) => [$r->employee, $r->template, $r->period, $r->score, $r->max_score, $r->status, $r->calculated_at])->all();

        return ['title' => 'KPI Scores Report', 'columns' => ['Employee', 'Template', 'Period', 'Score', 'Max', 'Status', 'Calculated'],
            'rows' => $rows, 'summary' => ['Scores' => count($rows)]];
    }

    private function reviewSummary(array $f): array
    {
        $rows = DB::table('performance_reviews as r')
            ->join('employee_profiles as ep', 'r.employee_id', '=', 'ep.id')
            ->leftJoin('users as u', 'ep.user_id', '=', 'u.id')
            ->leftJoin('performance_review_cycles as c', 'r.cycle_id', '=', 'c.id')
            ->select('u.name as employee', 'c.name as cycle', 'r.rating', 'r.status', 'r.finalized_at')
            ->orderByDesc('r.updated_at')->limit(2000)->get()
            ->map(fn ($r) => [$r->employee, $r->cycle, $r->rating, $r->status, $r->finalized_at])->all();

        $avg = DB::table('performance_reviews')->whereNotNull('rating')->avg('rating');
        $byStatus = DB::table('performance_reviews')->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');

        return ['title' => 'Performance Review Summary', 'columns' => ['Employee', 'Cycle', 'Rating', 'Status', 'Finalized'],
            'rows' => $rows,
            'summary' => ['Reviews' => count($rows), 'Avg rating' => $avg ? round($avg, 2) : '—'] + $byStatus->toArray()];
    }

    private function activityLog(array $f): array
    {
        $rep = $this->employeeActivity($f);
        $rep['title'] = 'System Activity Report';

        return $rep;
    }
}
