<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(WorkOSStore $store)
    {
        $today = $store->today();
        $todayAttendance = array_values(array_filter(
            $store->data['attendanceRecords'] ?? [],
            fn ($a) => ($a['date'] ?? null) === $today
        ));
        $presentToday = count(array_filter(
            $todayAttendance,
            fn ($a) => in_array($a['status'] ?? '', ['Present', 'Remote', 'Late'], true)
        ));
        $totalEmployees = count($store->data['employees'] ?? []);

        $stats = [
            'totalEmployees' => $totalEmployees,
            'activeProjects' => count(array_filter($store->data['projects'] ?? [], fn ($p) => in_array($p['status'] ?? '', ['Active', 'At Risk'], true))),
            'tasksInProgress' => count(array_filter($store->data['tasks'] ?? [], fn ($t) => in_array($t['status'] ?? '', ['In Progress', 'In Review'], true))),
            'completedTasks' => count(array_filter($store->data['tasks'] ?? [], fn ($t) => ($t['status'] ?? null) === 'Completed')),
            'pendingTasks' => count(array_filter($store->data['tasks'] ?? [], fn ($t) => in_array($t['status'] ?? '', ['Backlog', 'To Do', 'Blocked'], true))),
            'attendanceTodayCount' => $presentToday,
            'attendanceRate' => $totalEmployees ? (int) round(($presentToday / $totalEmployees) * 100) : 0,
        ];

        $statusOrder = ['Backlog', 'To Do', 'In Progress', 'In Review', 'Blocked', 'Completed'];
        $taskDistribution = [];
        foreach ($statusOrder as $s) {
            $taskDistribution[$s] = count(array_filter($store->data['tasks'] ?? [], fn ($t) => ($t['status'] ?? null) === $s));
        }

        $upcomingDeadlines = array_values(array_filter($store->data['tasks'] ?? [], fn ($t) => ($t['status'] ?? null) !== 'Completed'));
        usort($upcomingDeadlines, fn ($a, $b) => strcmp($a['dueDate'] ?? '', $b['dueDate'] ?? ''));
        $upcomingDeadlines = array_slice($upcomingDeadlines, 0, 5);

        return view('dashboard.index', [
            'title' => 'Executive Dashboard',
            'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'Dashboard']],
            'stats' => $stats,
            'taskDistribution' => $taskDistribution,
            'projects' => array_slice($store->data['projects'] ?? [], 0, 5),
            'departments' => $store->data['departments'] ?? [],
            'upcomingDeadlines' => $upcomingDeadlines,
            'approvals' => $store->data['approvals'] ?? [],
            'recentActivity' => array_slice($store->data['activityLogs'] ?? [], 0, 6),
            'teamPerformance' => array_slice($store->data['employees'] ?? [], 0, 5),
            'todayAttendance' => $todayAttendance,
        ]);
    }

    public function decideApproval(Request $request, WorkOSStore $store, string $id)
    {
        $item = &$store->findRef('approvals', $id);
        $decision = $request->input('decision');
        if ($item !== null && in_array($decision, ['Approved', 'Rejected'], true)) {
            $item['status'] = $decision;
            $empName = $store->employee($item['employeeId'] ?? null)['name'] ?? 'Employee';
            $store->logActivity($store->data['currentUserId'] ?? null, "{$decision} {$item['type']} for {$empName}", 'Dashboard');
            $store->save();
        }

        return redirect('/');
    }
}
