<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class PerformanceController extends Controller
{
    public function kpis(Request $request, WorkOSStore $store)
    {
        $deptFilter = $request->query('department', 'All');
        $filtered = array_values(array_filter(
            $store->data['kpis'] ?? [],
            fn ($k) => $deptFilter === 'All' || ($k['department'] ?? null) === $deptFilter
        ));
        $productivity = array_map(fn ($d) => (int) ($d['productivity'] ?? 0), $store->data['departments'] ?? []);
        $avgScore = $productivity ? (int) round(array_sum($productivity) / count($productivity)) : 0;

        return view('performance.kpis', [
            'title' => 'KPI Management',
            'breadcrumbs' => [['label' => 'Performance'], ['label' => 'KPI Management']],
            'kpis' => $filtered,
            'departments' => $store->data['departments'] ?? [],
            'avgScore' => $avgScore,
            'deptFilter' => $deptFilter,
        ]);
    }

    public function storeKpi(Request $request, WorkOSStore $store)
    {
        $name = trim((string) $request->input('name', ''));
        if ($name !== '') {
            $tNum = (float) ($request->input('target') ?: 100);
            $aNum = (float) ($request->input('actual') ?: 0);
            $status = $aNum >= $tNum ? 'Exceeded' : ($aNum >= $tNum * 0.8 ? 'On Track' : 'At Risk');
            array_unshift($store->data['kpis'], [
                'id' => 'kpi-'.(int) (microtime(true) * 1000),
                'name' => $name,
                'category' => $request->input('category') ?: 'Delivery',
                'department' => $request->input('department') ?: 'Engineering',
                'ownerId' => $request->input('ownerId') ?: ($store->data['currentUserId'] ?? null),
                'target' => $tNum,
                'actual' => $aNum,
                'unit' => $request->input('unit') ?: '%',
                'period' => 'Q4 2026',
                'status' => $status,
            ]);
            $store->logActivity($store->data['currentUserId'] ?? null, "Created KPI \"{$name}\"", 'Performance');
            $store->save();
        }

        return redirect('/kpis');
    }

    public function reviews(WorkOSStore $store)
    {
        return view('performance.reviews', [
            'title' => 'Performance Reviews',
            'breadcrumbs' => [['label' => 'Performance'], ['label' => 'Performance Reviews']],
            'reviews' => $store->data['reviews'] ?? [],
        ]);
    }

    public function storeReview(Request $request, WorkOSStore $store)
    {
        $employeeId = $request->input('employeeId');
        if ($employeeId) {
            $empName = $store->employee($employeeId)['name'] ?? 'Employee';
            array_unshift($store->data['reviews'], [
                'id' => 'rev-'.(int) (microtime(true) * 1000),
                'employeeId' => $employeeId,
                'reviewerId' => $store->data['currentUserId'] ?? null,
                'cycle' => 'Q4 2026',
                'score' => (float) ($request->input('score') ?: 4.0),
                'rating' => $request->input('rating') ?: 'Meets Expectations',
                'status' => 'Completed',
                'summary' => $request->input('summary') ?: 'Completed quarterly performance review.',
            ]);
            $store->logActivity($store->data['currentUserId'] ?? null, "Submitted performance review for {$empName}", 'Performance');
            $store->save();
        }

        return redirect('/reviews');
    }

    public function reports(Request $request, WorkOSStore $store)
    {
        $department = $request->query('department', 'All');
        $range = $request->query('range', '30d');

        return view('reports.index', [
            'title' => 'Reports & Analytics',
            'breadcrumbs' => [['label' => 'Performance'], ['label' => 'Reports & Analytics']],
            'departments' => $store->data['departments'] ?? [],
            'projects' => array_values(array_filter($store->data['projects'] ?? [], fn ($p) => $department === 'All' || ($p['department'] ?? null) === $department)),
            'kpis' => array_values(array_filter($store->data['kpis'] ?? [], fn ($k) => $department === 'All' || ($k['department'] ?? null) === $department)),
            'employees' => $store->data['employees'] ?? [],
            'filters' => ['department' => $department, 'range' => $range],
        ]);
    }

    public function exportReports(WorkOSStore $store)
    {
        $rows = [['Code', 'Project', 'Department', 'Status', 'Priority', 'Progress %', 'Due Date']];
        foreach ($store->data['projects'] ?? [] as $p) {
            $rows[] = [
                $p['code'] ?? '', $p['name'] ?? '', $p['department'] ?? '',
                $p['status'] ?? '', $p['priority'] ?? '', $p['progress'] ?? '', $p['dueDate'] ?? '',
            ];
        }
        $csv = implode("\n", array_map(
            fn ($r) => implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"', $r)),
            $rows
        ));

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="workos-analytics-report.csv"',
        ]);
    }
}
