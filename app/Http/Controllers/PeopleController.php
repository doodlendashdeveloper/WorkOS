<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class PeopleController extends Controller
{
    public function employeesIndex(Request $request, WorkOSStore $store)
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $department = $request->query('department', 'All');
        $status = $request->query('status', 'All');
        $viewMode = $request->query('view') === 'grid' ? 'grid' : 'table';

        $filtered = array_values(array_filter($store->data['employees'] ?? [], function ($e) use ($q, $department, $status) {
            $matchQ = $q === ''
                || str_contains(mb_strtolower($e['name'] ?? ''), $q)
                || str_contains(mb_strtolower($e['designation'] ?? ''), $q)
                || str_contains(mb_strtolower($e['email'] ?? ''), $q);

            return $matchQ
                && ($department === 'All' || ($e['department'] ?? null) === $department)
                && ($status === 'All' || ($e['status'] ?? null) === $status);
        }));

        return view('employees.index', [
            'title' => 'Employees',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Employees']],
            'employees' => $filtered,
            'departments' => $store->data['departments'] ?? [],
            'filters' => [
                'q' => $request->query('q', ''),
                'department' => $department,
                'status' => $status,
                'view' => $viewMode,
            ],
        ]);
    }

    public function storeEmployee(Request $request, WorkOSStore $store)
    {
        $name = trim((string) $request->input('name', ''));
        if ($name !== '') {
            $parts = preg_split('/\s+/', $name);
            $initials = strtoupper(
                mb_substr($parts[0] ?? '', 0, 1)
                .mb_substr($parts[1] ?? mb_substr($parts[0] ?? '', 1, 1), 0, 1)
            );
            $department = $request->input('department') ?: 'Engineering';
            $deptId = null;
            foreach ($store->data['departments'] ?? [] as $d) {
                if (($d['name'] ?? null) === $department) {
                    $deptId = $d['id'];
                    break;
                }
            }

            $store->data['employees'][] = [
                'id' => 'emp-'.(int) (microtime(true) * 1000),
                'name' => $name,
                'email' => $request->input('email') ?: mb_strtolower($parts[0]).'@workos.io',
                'initials' => $initials,
                'color' => '#6366F1',
                'designation' => $request->input('designation') ?: 'Team Member',
                'department' => $department,
                'departmentId' => $deptId ?: 'dept-eng',
                'team' => $request->input('team') ?: 'Platform Core',
                'role' => 'Employee',
                'joiningDate' => $store->today(),
                'status' => $request->input('status') ?: 'Active',
                'location' => $request->input('location') ?: 'Remote',
                'phone' => '+1 (415) 555-0199',
                'utilization' => 85,
                'skills' => ['Collaboration'],
            ];
            $store->logActivity($store->data['currentUserId'] ?? null, "Added employee {$name}", 'Employees');
            $store->save();
        }

        return redirect('/employees');
    }

    public function showEmployee(Request $request, WorkOSStore $store, string $id)
    {
        $employee = $store->employee($id);
        if (! $employee) {
            return response()->view('errors.404', [
                'title' => 'Employee Not Found',
                'breadcrumbs' => [['label' => 'Employees'], ['label' => 'Not Found']],
            ], 404);
        }

        $tab = $request->query('tab', 'overview');

        return view('employees.show', [
            'title' => $employee['name'],
            'breadcrumbs' => [['label' => 'Employees', 'href' => '/employees'], ['label' => $employee['name']]],
            'employee' => $employee,
            'tab' => $tab,
            'empTasks' => array_values(array_filter($store->data['tasks'] ?? [], fn ($t) => ($t['assigneeId'] ?? null) === $employee['id'])),
            'empAttendance' => array_values(array_filter($store->data['attendanceRecords'] ?? [], fn ($a) => ($a['employeeId'] ?? null) === $employee['id'])),
            'empTimeLogs' => array_values(array_filter($store->data['timeLogs'] ?? [], fn ($l) => ($l['employeeId'] ?? null) === $employee['id'])),
            'empKpis' => array_values(array_filter($store->data['kpis'] ?? [], fn ($k) => ($k['ownerId'] ?? null) === $employee['id'])),
            'empFiles' => array_values(array_filter($store->data['files'] ?? [], fn ($f) => ($f['ownerId'] ?? null) === $employee['id'])),
            'empNotes' => array_values(array_filter($store->data['notes'] ?? [], fn ($n) => ($n['authorId'] ?? null) === $employee['id'])),
            'empMessages' => array_values(array_filter($store->data['messages'] ?? [], fn ($m) => ($m['senderId'] ?? null) === $employee['id'])),
            'empActivity' => array_values(array_filter($store->data['activityLogs'] ?? [], fn ($l) => ($l['actorId'] ?? null) === $employee['id'])),
        ]);
    }

    public function departments(WorkOSStore $store)
    {
        return view('employees.departments', [
            'title' => 'Departments & Teams',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Departments & Teams']],
            'departments' => $store->data['departments'] ?? [],
        ]);
    }

    public function timeline(WorkOSStore $store)
    {
        $events = [];
        foreach ($store->data['employees'] ?? [] as $e) {
            $events[] = [
                'date' => $e['joiningDate'] ?? '',
                'type' => 'Onboarding',
                'title' => ($e['name'] ?? '').' joined as '.($e['designation'] ?? ''),
                'subtitle' => ($e['department'] ?? '').' • '.($e['team'] ?? ''),
                'employeeId' => $e['id'] ?? null,
            ];
        }
        foreach ($store->data['reviews'] ?? [] as $r) {
            $empName = $store->employee($r['employeeId'] ?? null)['name'] ?? 'Employee';
            $events[] = [
                'date' => '2026-12-08',
                'type' => 'Performance',
                'title' => $empName.' '.($r['cycle'] ?? '').' Review — '.($r['rating'] ?? ''),
                'subtitle' => $r['summary'] ?? '',
                'employeeId' => $r['employeeId'] ?? null,
            ];
        }
        usort($events, fn ($a, $b) => strcmp($b['date'], $a['date']));

        return view('employees.timeline', [
            'title' => 'Employee Timeline',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Employee Timeline']],
            'timelineEvents' => $events,
        ]);
    }

    public function attendanceIndex(Request $request, WorkOSStore $store)
    {
        $employeeFilter = $request->query('employee', 'All');
        $statusFilter = $request->query('status', 'All');
        $today = $store->today();

        $myToday = null;
        foreach ($store->data['attendanceRecords'] ?? [] as $a) {
            if (($a['employeeId'] ?? null) === ($store->data['currentUserId'] ?? null) && ($a['date'] ?? null) === $today) {
                $myToday = $a;
                break;
            }
        }

        $filtered = array_values(array_filter($store->data['attendanceRecords'] ?? [], fn ($a) =>
            ($employeeFilter === 'All' || ($a['employeeId'] ?? null) === $employeeFilter)
            && ($statusFilter === 'All' || ($a['status'] ?? null) === $statusFilter)
        ));

        $todayAll = array_values(array_filter($store->data['attendanceRecords'] ?? [], fn ($a) => ($a['date'] ?? null) === $today));
        $summary = [
            'present' => count(array_filter($todayAll, fn ($a) => ($a['status'] ?? null) === 'Present')),
            'remote' => count(array_filter($todayAll, fn ($a) => ($a['status'] ?? null) === 'Remote')),
            'late' => count(array_filter($todayAll, fn ($a) => ! empty($a['late']))),
            'onLeave' => count(array_filter($todayAll, fn ($a) => ($a['status'] ?? null) === 'On Leave')),
        ];

        return view('attendance.index', [
            'title' => 'Attendance',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Attendance']],
            'records' => $filtered,
            'myToday' => $myToday,
            'summary' => $summary,
            'filters' => ['employee' => $employeeFilter, 'status' => $statusFilter],
        ]);
    }

    public function attendanceAction(Request $request, WorkOSStore $store)
    {
        $today = $store->today();
        $nowStr = now()->format('H:i');
        $action = $request->input('action');

        $rec = null;
        foreach ($store->data['attendanceRecords'] ?? [] as $a) {
            if (($a['employeeId'] ?? null) === ($store->data['currentUserId'] ?? null) && ($a['date'] ?? null) === $today) {
                $rec = $a;
                break;
            }
        }

        if ($action === 'check_in') {
            if (! $rec) {
                array_unshift($store->data['attendanceRecords'], [
                    'id' => 'att-'.(int) (microtime(true) * 1000),
                    'employeeId' => $store->data['currentUserId'] ?? null,
                    'date' => $today,
                    'checkIn' => $nowStr,
                    'checkOut' => null,
                    'breakMinutes' => 0,
                    'workHours' => 0.1,
                    'status' => 'Present',
                    'late' => false,
                    'earlyDeparture' => false,
                ]);
            } else {
                $ref = &$store->findRef('attendanceRecords', $rec['id']);
                if (($ref['checkIn'] ?? '-') === '-' || empty($ref['checkIn'])) {
                    $ref['checkIn'] = $nowStr;
                    $ref['status'] = 'Present';
                }
                unset($ref);
            }
            $store->logActivity($store->data['currentUserId'] ?? null, "Checked in at {$nowStr}", 'Attendance');
        } elseif ($action === 'break' && $rec) {
            $ref = &$store->findRef('attendanceRecords', $rec['id']);
            $ref['breakMinutes'] = ($ref['breakMinutes'] ?? 0) + 15;
            unset($ref);
            $store->logActivity($store->data['currentUserId'] ?? null, 'Logged a 15-minute break', 'Attendance');
        } elseif ($action === 'check_out' && $rec) {
            $ref = &$store->findRef('attendanceRecords', $rec['id']);
            $ref['checkOut'] = $nowStr;
            $ref['workHours'] = round(($ref['workHours'] ?? 0) + 4.0, 1);
            unset($ref);
            $store->logActivity($store->data['currentUserId'] ?? null, "Checked out at {$nowStr}", 'Attendance');
        }

        $store->save();

        return redirect('/attendance');
    }

    public function timeIndex(WorkOSStore $store)
    {
        $myLogs = array_values(array_filter($store->data['timeLogs'] ?? [], fn ($l) => ($l['employeeId'] ?? null) === ($store->data['currentUserId'] ?? null)));
        $today = $store->today();
        $todayMinutes = array_sum(array_map(
            fn ($l) => ($l['date'] ?? null) === $today ? (int) ($l['durationMinutes'] ?? 0) : 0,
            $store->data['timeLogs'] ?? []
        ));
        $weekMinutes = array_sum(array_map(fn ($l) => (int) ($l['durationMinutes'] ?? 0), $store->data['timeLogs'] ?? []));

        return view('time.index', [
            'title' => 'Time Tracking',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Time Tracking']],
            'timeLogs' => $store->data['timeLogs'] ?? [],
            'myLogsCount' => count($myLogs),
            'todayHours' => number_format($todayMinutes / 60, 1),
            'weekHours' => number_format($weekMinutes / 60, 1),
        ]);
    }

    public function storeTimeLog(Request $request, WorkOSStore $store)
    {
        $taskId = $request->input('taskId');
        $task = null;
        foreach ($store->data['tasks'] ?? [] as $t) {
            if (($t['id'] ?? null) === $taskId) {
                $task = $t;
                break;
            }
        }
        $task = $task ?: ($store->data['tasks'][0] ?? null);

        if ($task) {
            $mins = max(5, (int) ($request->input('durationMinutes') ?: 30));
            array_unshift($store->data['timeLogs'], [
                'id' => 'tl-'.(int) (microtime(true) * 1000),
                'employeeId' => $store->data['currentUserId'] ?? null,
                'taskId' => $task['id'],
                'projectId' => $task['projectId'] ?? null,
                'date' => $request->input('date') ?: $store->today(),
                'durationMinutes' => $mins,
                'description' => $request->input('description') ?: "Work logged on {$task['code']}",
                'billable' => true,
            ]);

            $taskRef = &$store->findRef('tasks', $task['id']);
            $taskRef['loggedHours'] = round(($taskRef['loggedHours'] ?? 0) + $mins / 60, 1);
            unset($taskRef);

            $store->logActivity($store->data['currentUserId'] ?? null, "Logged {$mins}m on {$task['code']}", 'Time Tracking');
            $store->save();
        }

        return redirect('/time-tracking');
    }
}
