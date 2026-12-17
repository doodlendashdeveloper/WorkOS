<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Workforce analytics — every metric is a live database aggregate. */
class WorkforceAnalyticsService
{
    public function overview(): array
    {
        return [
            'employees_total' => DB::table('employee_profiles')->count(),
            'employees_active' => DB::table('employee_profiles')->where('employment_status', 'active')->count(),
            'employees_inactive' => DB::table('employee_profiles')->where('employment_status', '!=', 'active')->count(),
            'departments' => DB::table('departments')->count(),
            'teams' => DB::table('teams')->count(),
            'projects' => DB::table('projects')->count(),
            'projects_active' => DB::table('projects')->whereNotIn('status', ['Completed', 'Cancelled'])->count(),
            'tasks_total' => DB::table('tasks')->whereNull('deleted_at')->count(),
            'tasks_completed' => DB::table('tasks')->whereNull('deleted_at')
                ->whereIn('status_id', DB::table('task_statuses')->where('name', 'Completed')->pluck('id'))->count(),
            'tasks_pending' => DB::table('tasks')->whereNull('deleted_at')
                ->whereNotIn('status_id', DB::table('task_statuses')->whereIn('name', ['Completed', 'Cancelled'])->pluck('id'))->count(),
            'tasks_overdue' => DB::table('tasks')->whereNull('deleted_at')
                ->whereNotIn('status_id', DB::table('task_statuses')->whereIn('name', ['Completed', 'Cancelled'])->pluck('id'))
                ->whereNotNull('due_date')->where('due_date', '<', now()->toDateString())->count(),
        ];
    }

    /** Weekly completed/on-time/overdue counts for the last N weeks. */
    public function productivity(int $weeks = 12): array
    {
        $completedIds = DB::table('task_statuses')->where('name', 'Completed')->pluck('id');
        $openIds = DB::table('task_statuses')->whereNotIn('name', ['Completed', 'Cancelled'])->pluck('id');
        $from = now()->subWeeks($weeks)->startOfWeek();

        $completed = DB::table('tasks')->whereNull('deleted_at')->whereIn('status_id', $completedIds)
            ->where('completed_at', '>=', $from)
            ->selectRaw('YEARWEEK(completed_at,1) as wk, count(*) as n')->groupBy('wk')->pluck('n', 'wk');
        $ontime = DB::table('tasks')->whereNull('deleted_at')->whereIn('status_id', $completedIds)
            ->where('completed_at', '>=', $from)->whereColumn('completed_at', '<=', 'due_date')
            ->selectRaw('YEARWEEK(completed_at,1) as wk, count(*) as n')->groupBy('wk')->pluck('n', 'wk');
        $overdue = DB::table('tasks')->whereNull('deleted_at')->whereIn('status_id', $openIds)
            ->where('due_date', '<', now()->toDateString())->where('due_date', '>=', $from->toDateString())
            ->selectRaw('YEARWEEK(due_date,1) as wk, count(*) as n')->groupBy('wk')->pluck('n', 'wk');

        $labels = [];
        $c = [];
        $o = [];
        $od = [];
        for ($i = $weeks - 1; $i >= 0; $i--) {
            $d = now()->subWeeks($i)->startOfWeek();
            $labels[] = $d->format('M j');
            $wk = (int) $d->format('oW');
            $c[] = (int) ($completed[$wk] ?? 0);
            $o[] = (int) ($ontime[$wk] ?? 0);
            $od[] = (int) ($overdue[$wk] ?? 0);
        }

        return ['labels' => $labels, 'completed' => $c, 'on_time' => $o, 'overdue' => $od];
    }

    /** KPI score distribution + average achievement from snapshots. */
    public function kpiAnalytics(): array
    {
        $scores = DB::table('employee_kpi_scores')->get(['score', 'max_score', 'status', 'snapshot']);
        $achievements = [];
        $statusCounts = [];
        foreach ($scores as $s) {
            $statusCounts[$s->status] = ($statusCounts[$s->status] ?? 0) + 1;
            $snap = json_decode($s->snapshot ?? '[]', true);
            foreach ($snap as $ind) {
                if ($ind['achievement_pct'] !== null) {
                    $achievements[] = $ind['achievement_pct'];
                }
            }
        }
        $avg = $achievements ? round(array_sum($achievements) / count($achievements), 1) : null;

        return [
            'total_scores' => $scores->count(),
            'avg_achievement' => $avg,
            'achieved_100' => count(array_filter($achievements, fn ($a) => $a >= 100)),
            'mid_80' => count(array_filter($achievements, fn ($a) => $a >= 80 && $a < 100)),
            'below_80' => count(array_filter($achievements, fn ($a) => $a < 80)),
            'status_counts' => $statusCounts,
        ];
    }

    /** Performance review rating distribution + averages. */
    public function performanceAnalytics(): array
    {
        $distribution = DB::table('performance_reviews')->whereNotNull('rating')
            ->selectRaw('FLOOR(rating) as bucket, count(*) as n')
            ->groupBy('bucket')->pluck('n', 'bucket');
        $avg = DB::table('performance_reviews')->whereNotNull('rating')->avg('rating');
        $statusCounts = DB::table('performance_reviews')->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');
        $cycles = DB::table('performance_review_cycles')->select('name', DB::raw('count(*) as n'))
            ->join('performance_reviews', 'performance_reviews.cycle_id', '=', 'performance_review_cycles.id')
            ->groupBy('name')->pluck('n', 'name');

        return [
            'avg_rating' => $avg ? round($avg, 2) : null,
            'distribution' => $distribution,
            'status_counts' => $statusCounts,
            'reviews_per_cycle' => $cycles,
        ];
    }

    /** Open task workload per employee. */
    public function workload(int $limit = 10): array
    {
        $openIds = DB::table('task_statuses')->whereNotIn('name', ['Completed', 'Cancelled'])->pluck('id');

        return DB::table('task_assignments as ta')
            ->join('tasks as t', 'ta.task_id', '=', 't.id')
            ->join('employee_profiles as ep', 'ta.employee_id', '=', 'ep.id')
            ->leftJoin('users as u', 'ep.user_id', '=', 'u.id')
            ->whereNull('t.deleted_at')->whereIn('t.status_id', $openIds)
            ->select('u.name', DB::raw('count(*) as open_tasks'),
                DB::raw('sum(case when t.due_date < curdate() then 1 else 0 end) as overdue'))
            ->groupBy('u.name')->orderByDesc('open_tasks')->limit($limit)->get()
            ->map(fn ($r) => ['name' => $r->name ?? 'Unassigned', 'open' => (int) $r->open_tasks, 'overdue' => (int) $r->overdue])->all();
    }

    /** Daily activity volume for last N days + top modules. */
    public function activityAnalytics(int $days = 30): array
    {
        $from = now()->subDays($days)->toDateString();
        $daily = DB::table('activity_logs')->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, count(*) as n')->groupBy('d')->pluck('n', 'd');
        $labels = [];
        $values = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $labels[] = \Carbon\Carbon::parse($d)->format('M j');
            $values[] = (int) ($daily[$d] ?? 0);
        }
        $modules = DB::table('activity_logs')->where('created_at', '>=', $from)
            ->selectRaw("SUBSTRING_INDEX(event_type,'.',1) as module, count(*) as n")
            ->groupBy('module')->orderByDesc('n')->limit(8)->pluck('n', 'module');

        return ['labels' => $labels, 'values' => $values, 'modules' => $modules->toArray()];
    }
}
