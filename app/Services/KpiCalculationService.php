<?php

namespace App\Services;

use App\Models\KPI\KpiIndicator;
use App\Models\KPI\KpiPeriod;
use App\Models\KPI\KpiTemplate;
use App\Models\Organization\EmployeeProfile;
use Illuminate\Support\Facades\DB;

/**
 * Computes real KPI actuals from WorksOS data (tasks, attendance).
 * Auto methods: tasks_completed, on_time_rate, attendance_rate.
 * Everything else is manual — actual stays null until a reviewer enters it.
 */
class KpiCalculationService
{
    public const AUTO_METHODS = ['tasks_completed', 'on_time_rate', 'attendance_rate'];

    /**
     * @return array{indicators: array, score: float, max_score: float, achievement_pct: ?float}
     */
    public function calculate(KpiTemplate $template, KpiPeriod $period, EmployeeProfile $employee): array
    {
        $indicators = $template->indicators()->orderBy('position')->get();
        $start = $period->start_date;
        $end = $period->end_date;

        // Pre-fetch task aggregates once per employee+period
        $taskStats = $this->taskStats($employee->id, $start, $end);
        $attendanceRate = $this->attendanceRate($employee->id, $start, $end);

        $rows = [];
        $score = 0.0;
        $maxScore = 0.0;
        $weightedAchieved = 0.0;
        $weightedTotal = 0.0;

        foreach ($indicators as $ind) {
            $method = strtolower((string) $ind->measurement_method);
            $target = (float) ($ind->target_value ?? 0);
            $weight = (float) ($ind->weight ?? 0);
            [$actual, $auto] = $this->actualFor($method, $ind, $taskStats, $attendanceRate);

            $achievement = null;
            $indScore = 0.0;
            if ($actual !== null && $target > 0) {
                $achievement = $method === 'on_time_rate' || str_contains($method, 'rate')
                    ? min(100.0, ($actual / $target) * 100)
                    : ($actual >= $target ? 100.0 : ($actual / $target) * 100);
                $indScore = ($achievement / 100) * $weight;
                $weightedAchieved += $indScore;
                $weightedTotal += $weight;
            }
            $score += $indScore;
            $maxScore += $weight;

            $rows[] = [
                'indicator_id' => $ind->id,
                'name' => $ind->name,
                'method' => $ind->measurement_method,
                'unit' => $ind->unit,
                'weight' => $weight,
                'target' => $target,
                'actual' => $actual,
                'achievement_pct' => $achievement !== null ? round($achievement, 1) : null,
                'auto' => $auto,
            ];
        }

        $achievementPct = $weightedTotal > 0 ? round(($weightedAchieved / $weightedTotal) * 100, 1) : null;

        return [
            'indicators' => $rows,
            'score' => round($score, 2),
            'max_score' => round($maxScore, 2),
            'achievement_pct' => $achievementPct,
        ];
    }

    /** Task aggregates for the employee within the period. */
    private function taskStats(int $employeeProfileId, $start, $end): array
    {
        $completedStatusIds = DB::table('task_statuses')->where('name', 'Completed')->pluck('id');
        $cancelledStatusIds = DB::table('task_statuses')->where('name', 'Cancelled')->pluck('id');

        $base = DB::table('task_assignments as ta')
            ->join('tasks as t', 'ta.task_id', '=', 't.id')
            ->where('ta.employee_id', $employeeProfileId)
            ->whereNull('t.deleted_at')
            ->whereDate('t.created_at', '>=', $start)
            ->whereDate('t.created_at', '<=', $end);

        $total = (clone $base)->whereNotIn('t.status_id', $cancelledStatusIds)->count();
        $completed = (clone $base)->whereIn('t.status_id', $completedStatusIds)->count();
        $onTime = (clone $base)
            ->whereIn('t.status_id', $completedStatusIds)
            ->whereNotNull('t.due_date')
            ->whereNotNull('t.completed_at')
            ->whereColumn('t.completed_at', '<=', 't.due_date')
            ->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'on_time' => $onTime,
            'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 1) : null,
            'on_time_rate' => $completed > 0 ? round(($onTime / $completed) * 100, 1) : null,
        ];
    }

    /** Attendance rate = present days / scheduled workdays in period. */
    private function attendanceRate(int $employeeProfileId, $start, $end): ?float
    {
        $days = DB::table('attendance_sessions')
            ->where('employee_id', $employeeProfileId)
            ->whereBetween('work_date', [$start, $end])
            ->whereIn('status', ['present', 'late'])
            ->distinct()
            ->count('work_date');

        // Weekdays in period as denominator
        $weekdays = 0;
        for ($d = \Carbon\Carbon::parse($start); $d->lte(\Carbon\Carbon::parse($end)); $d->addDay()) {
            if ($d->isWeekday()) {
                $weekdays++;
            }
        }

        return $weekdays > 0 ? round(($days / $weekdays) * 100, 1) : null;
    }

    /** Resolve [actual, isAuto] for one indicator. */
    private function actualFor(string $method, KpiIndicator $ind, array $taskStats, ?float $attendanceRate): array
    {
        return match ($method) {
            'tasks_completed', 'task_count', 'count' => [$taskStats['completed'], true],
            'completion_rate' => [$taskStats['completion_rate'], true],
            'on_time_rate', 'ontime_rate' => [$taskStats['on_time_rate'], true],
            'attendance_rate' => [$attendanceRate, true],
            default => [null, false], // manual
        };
    }
}
