<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceCorrectionRequest;
use App\Models\Attendance\AttendanceCorrectionRequest as CorrectionRequest;
use App\Models\Attendance\AttendanceSession;
use App\Models\Organization\Department;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $query = $this->attendance->sessionsQuery($user)
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($request->query('q'))).'%';
                $q->whereHas('employee', function ($e) use ($term) {
                    $e->where('employee_code', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                });
            })
            ->when($request->filled('employee'), fn ($q) => $q->where('employee_id', $request->query('employee')))
            ->when($request->filled('department'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->query('department'))))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('work_date', $request->query('date')))
            ->when($request->filled('status'), function ($q) use ($request) {
                match ($request->query('status')) {
                    'checked_in' => $q->whereNull('check_out_at'),
                    'present' => $q->whereNotNull('check_out_at')->where('late_minutes', 0),
                    'late' => $q->where('late_minutes', '>', 0),
                    default => null,
                };
            })
            ->when($request->filled('sort'), function ($q) use ($request) {
                match ($request->query('sort')) {
                    'date_asc' => $q->orderBy('work_date')->orderBy('check_in_at'),
                    'employee' => $q->orderBy('employee_id'),
                    default => $q->orderByDesc('work_date')->orderByDesc('check_in_at'),
                };
            }, fn ($q) => $q->orderByDesc('work_date')->orderByDesc('check_in_at'))
            ->paginate(15)->withQueryString();

        $today = today();
        $monthStart = $today->copy()->startOfMonth();

        return view('attendance.index', [
            'title' => 'Attendance',
            'breadcrumbs' => [['label' => 'People Management'], ['label' => 'Attendance']],
            'records' => $query,
            'myToday' => $this->attendance->myToday($user),
            'summary' => $this->attendance->todayStats($user, $today),
            'calendarDays' => $this->attendance->calendarMonth($user, $monthStart->year, $monthStart->month),
            'employeeOptions' => $this->attendance->scopedEmployeeQuery($user)
                ->with('user')->orderBy('employee_code')->get(),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['q', 'employee', 'department', 'date', 'status', 'sort']),
            'pendingCorrections' => $user->can('attendance.adjust')
                ? CorrectionRequest::with(['employee.user', 'attendanceSession'])->where('status', 'pending')->latest()->limit(10)->get()
                : collect(),
        ]);
    }

    public function action(Request $request)
    {
        $data = $request->validate(['action' => ['required', Rule::in(['check_in', 'check_out', 'break'])]]);

        try {
            match ($data['action']) {
                'check_in' => $this->attendance->checkIn($request->user()),
                'check_out' => $this->attendance->checkOut($request->user()),
                'break' => $this->attendance->toggleBreak($request->user()),
            };
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', match ($data['action']) {
            'check_in' => 'Checked in successfully.',
            'check_out' => 'Checked out successfully.',
            'break' => 'Break updated.',
        });
    }

    public function show(Request $request, AttendanceSession $session)
    {
        abort_unless($this->attendance->canViewSession($request->user(), $session), 403);

        $session->load(['employee.user', 'employee.department', 'employee.team', 'breaks', 'correctionRequests.reviewer', 'timeAdjustments']);

        $employee = $session->employee;
        $canAdjust = $request->user()->can('attendance.adjust')
            && $this->attendance->canViewSession($request->user(), $session);
        $isOwner = $employee->user_id === $request->user()->id;

        return view('attendance.show', [
            'title' => 'Attendance — '.$employee->user?->name,
            'breadcrumbs' => [
                ['label' => 'People Management'],
                ['label' => 'Attendance', 'href' => '/attendance'],
                ['label' => $employee->user?->name ?? $employee->employee_code],
            ],
            'session' => $session,
            'employee' => $employee,
            'canAdjust' => $canAdjust,
            'isOwner' => $isOwner,
            'recentSessions' => AttendanceSession::where('employee_id', $employee->id)
                ->where('id', '!=', $session->id)
                ->orderByDesc('work_date')->limit(10)->get(),
        ]);
    }

    public function requestCorrection(StoreAttendanceCorrectionRequest $request, AttendanceSession $session)
    {
        $employee = $request->user()->employeeProfile;
        abort_unless($employee && $employee->id === $session->employee_id, 403);

        $this->attendance->requestCorrection($employee, [
            'attendance_session_id' => $session->id,
            ...$request->validated(),
        ]);

        return back()->with('success', 'Correction request submitted for review.');
    }

    public function reviewCorrection(Request $request, CorrectionRequest $correction)
    {
        $user = $request->user();
        $reviewer = $user->employeeProfile;

        abort_unless($reviewer && $user->can('attendance.adjust'), 403);
        abort_if($correction->status !== 'pending', 422, 'This request was already reviewed.');
        abort_unless($correction->attendanceSession && $this->attendance->canViewSession($user, $correction->attendanceSession), 403);

        $decision = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])]])['decision'];

        try {
            $decision === 'approve'
                ? $this->attendance->approveCorrection($correction, $reviewer)
                : $this->attendance->rejectCorrection($correction, $reviewer);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Correction '.($decision === 'approve' ? 'approved' : 'rejected').'.');
    }
}
