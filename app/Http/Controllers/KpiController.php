<?php

namespace App\Http\Controllers;

use App\Models\KPI\KpiCategory;
use App\Models\KPI\KpiPeriod;
use App\Models\KPI\KpiTemplate;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Services\ActivityLogService;
use App\Services\KpiCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KpiController extends Controller
{
    public function index(Request $request, KpiCalculationService $calc)
    {
        $templates = KpiTemplate::with(['category', 'department', 'indicators'])->latest()->get();
        $periods = KpiPeriod::orderByDesc('start_date')->get();
        $categories = KpiCategory::where('is_active', true)->get();
        $departments = Department::orderBy('name')->get();
        $employees = EmployeeProfile::with('user')->orderBy('id')->get();

        // Recent calculated scores with employee/template/period names
        $scores = DB::table('employee_kpi_scores as s')
            ->join('employee_profiles as ep', 's.employee_id', '=', 'ep.id')
            ->leftJoin('users as u', 'ep.user_id', '=', 'u.id')
            ->leftJoin('kpi_templates as t', 's.template_id', '=', 't.id')
            ->leftJoin('kpi_periods as p', 's.period_id', '=', 'p.id')
            ->select('s.*', 'u.name as employee_name', 't.name as template_name', 'p.name as period_name')
            ->orderByDesc('s.calculated_at')->limit(50)->get();

        return view('performance.kpis', [
            'title' => 'KPI Management',
            'breadcrumbs' => [['label' => 'Performance'], ['label' => 'KPI Management']],
            'templates' => $templates,
            'periods' => $periods,
            'categories' => $categories,
            'departments' => $departments,
            'employees' => $employees,
            'scores' => $scores,
            'autoMethods' => KpiCalculationService::AUTO_METHODS,
        ]);
    }

    public function storeTemplate(Request $request, ActivityLogService $logs)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'kpi_category_id' => 'required|exists:kpi_categories,id',
            'department_id' => 'nullable|exists:departments,id',
            'description' => 'nullable|string',
            'reporting_frequency' => 'nullable|string|max:50',
            'effective_from' => 'nullable|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'indicators' => 'required|array|min:1',
            'indicators.*.name' => 'required|string|max:255',
            'indicators.*.measurement_method' => 'required|string|max:50',
            'indicators.*.target_value' => 'nullable|numeric',
            'indicators.*.unit' => 'nullable|string|max:30',
            'indicators.*.weight' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($data, $request, $logs) {
            $template = KpiTemplate::create([
                'name' => $data['name'],
                'kpi_category_id' => $data['kpi_category_id'],
                'department_id' => $data['department_id'] ?? null,
                'description' => $data['description'] ?? null,
                'reporting_frequency' => $data['reporting_frequency'] ?? 'monthly',
                'effective_from' => $data['effective_from'] ?? null,
                'effective_to' => $data['effective_to'] ?? null,
                'status' => 'active',
                'created_by' => $request->user()?->employeeProfile?->id,
            ]);
            foreach ($data['indicators'] as $i => $ind) {
                $template->indicators()->create([
                    'name' => $ind['name'],
                    'measurement_method' => $ind['measurement_method'],
                    'target_value' => $ind['target_value'] ?? null,
                    'unit' => $ind['unit'] ?? null,
                    'weight' => $ind['weight'] ?? 1,
                    'position' => $i,
                ]);
            }
            $logs->record('kpi.template_created', $template, "Created KPI template \"{$template->name}\"", [
                'indicators' => count($data['indicators']),
            ]);
        });

        return back()->with('success', 'KPI template created.');
    }

    public function storePeriod(Request $request, ActivityLogService $logs)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:monthly,quarterly,half_yearly,annual,custom',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        $period = KpiPeriod::create($data + ['status' => 'open']);
        $logs->record('kpi.period_created', $period, "Created KPI period \"{$period->name}\"");

        return back()->with('success', 'KPI period created.');
    }

    /** Calculate (or recalculate) a score snapshot for employee+template+period. */
    public function calculate(Request $request, KpiCalculationService $calc, ActivityLogService $logs)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employee_profiles,id',
            'template_id' => 'required|exists:kpi_templates,id',
            'period_id' => 'required|exists:kpi_periods,id',
        ]);

        $employee = EmployeeProfile::findOrFail($data['employee_id']);
        $template = KpiTemplate::with('indicators')->findOrFail($data['template_id']);
        $period = KpiPeriod::findOrFail($data['period_id']);

        $result = $calc->calculate($template, $period, $employee);

        $score = DB::table('employee_kpi_scores')->updateOrInsert(
            [
                'employee_id' => $employee->id,
                'template_id' => $template->id,
                'period_id' => $period->id,
            ],
            [
                'score' => $result['score'],
                'max_score' => $result['max_score'],
                'status' => 'calculated',
                'snapshot' => json_encode($result['indicators']),
                'calculated_at' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        $logs->record('kpi.score_calculated', $employee, "Calculated KPI score for {$employee->name} ({$template->name} / {$period->name})", [
            'score' => $result['score'],
            'achievement_pct' => $result['achievement_pct'],
        ]);

        return back()->with('success', 'KPI score calculated.');
    }

    /** Manual override of an indicator's actual — audited via kpi_adjustments. */
    public function updateActual(Request $request, ActivityLogService $logs)
    {
        $data = $request->validate([
            'score_id' => 'required|exists:employee_kpi_scores,id',
            'indicator_id' => 'required|integer',
            'actual' => 'required|numeric',
            'reason' => 'nullable|string|max:500',
        ]);

        $scoreRow = DB::table('employee_kpi_scores')->findOrFail($data['score_id']);
        $snapshot = json_decode($scoreRow->snapshot ?? '[]', true) ?: [];

        foreach ($snapshot as &$row) {
            if ((int) $row['indicator_id'] === (int) $data['indicator_id']) {
                DB::table('kpi_adjustments')->insert([
                    'employee_kpi_score_id' => $scoreRow->id,
                    'indicator_id' => $data['indicator_id'],
                    'adjusted_by' => $request->user()?->employeeProfile?->id,
                    'reason' => $data['reason'] ?? 'Manual adjustment',
                    'old_value' => $row['actual'],
                    'new_value' => $data['actual'],
                    'created_at' => now(),
                ]);
                $row['actual'] = (float) $data['actual'];
                $row['auto'] = false;
                // Recompute achievement for this row
                if ($row['target'] > 0) {
                    $row['achievement_pct'] = round(min(100, ($row['actual'] / $row['target']) * 100), 1);
                }
            }
        }
        unset($row);

        // Recompute totals
        $score = 0;
        $max = 0;
        $wa = 0;
        $wt = 0;
        foreach ($snapshot as $row) {
            $score += ($row['achievement_pct'] ?? 0) / 100 * $row['weight'];
            $max += $row['weight'];
            if ($row['achievement_pct'] !== null) {
                $wa += ($row['achievement_pct'] / 100) * $row['weight'];
                $wt += $row['weight'];
            }
        }

        DB::table('employee_kpi_scores')->where('id', $scoreRow->id)->update([
            'snapshot' => json_encode($snapshot),
            'score' => round($score, 2),
            'max_score' => round($max, 2),
            'updated_at' => now(),
        ]);

        $logs->record('kpi.actual_adjusted', null, "Manual KPI adjustment on score #{$scoreRow->id}", [
            'indicator_id' => $data['indicator_id'], 'new_value' => $data['actual'],
        ]);

        return back()->with('success', 'KPI actual updated.');
    }

    public function approve(Request $request, ActivityLogService $logs)
    {
        $data = $request->validate(['score_id' => 'required|exists:employee_kpi_scores,id']);
        $row = DB::table('employee_kpi_scores')->findOrFail($data['score_id']);

        DB::table('employee_kpi_scores')->where('id', $row->id)->update([
            'status' => 'approved',
            'approved_by' => $request->user()?->employeeProfile?->id,
            'approved_at' => now(),
            'updated_at' => now(),
        ]);
        $logs->record('kpi.score_approved', null, "Approved KPI score #{$row->id}");

        return back()->with('success', 'KPI score approved.');
    }
}
