<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\Attendance\AttendanceCorrectionRequest;
use App\Models\Attendance\AttendanceSession;
use App\Models\Attendance\BreakSession;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Holiday;
use App\Models\Organization\Leave;
use App\Models\Organization\Team;
use App\Models\Organization\WorkSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /* ------------------------------------------------------------------ */
    /* Check-in / check-out / breaks                                       */
    /* ------------------------------------------------------------------ */

    public function profileFor(User $user): ?EmployeeProfile
    {
        return $user->employeeProfile;
    }

    public function openSession(EmployeeProfile $employee): ?AttendanceSession
    {
        return AttendanceSession::where('employee_id', $employee->id)
            ->whereNull('check_out_at')
            ->latest('id')
            ->first();
    }

    public function checkIn(User $user): AttendanceSession
    {
        $employee = $this->profileFor($user);
        abort_unless($employee, 403, 'No employee profile linked to this account.');

        if ($employee->employment_status !== 'active' || ! $user->is_active) {
            throw ValidationException::withMessages(['check_in' => 'Your employee account is not active.']);
        }

        return DB::transaction(function () use ($employee, $user) {
            // Serialise per-employee check-ins to prevent duplicates.
            EmployeeProfile::where('id', $employee->id)->lockForUpdate()->first();

            if ($this->openSession($employee)) {
                throw ValidationException::withMessages(['check_in' => 'You already have an open attendance session. Check out first.']);
            }

            $now = now();
            $schedule = $this->scheduleFor($employee);
            $lateMinutes = $this->lateMinutes($employee, $schedule, $now);

            $session = AttendanceSession::create([
                'employee_id' => $employee->id,
                'work_date' => $now->toDateString(),
                'check_in_at' => $now,
                'status' => $lateMinutes > 0 ? 'late' : 'present',
                'late_minutes' => $lateMinutes,
            ]);

            $this->log($user, 'attendance.checked_in', $session,
                "Checked in at {$now->format('H:i')}".($lateMinutes ? " ({$lateMinutes}m late)" : ''));

            return $session;
        });
    }

    public function checkOut(User $user): AttendanceSession
    {
        $employee = $this->profileFor($user);
        abort_unless($employee, 403);

        return DB::transaction(function () use ($employee, $user) {
            $session = AttendanceSession::where('employee_id', $employee->id)
                ->whereNull('check_out_at')
                ->lockForUpdate()
                ->latest('id')
                ->firstOrFail();

            if ($session->breaks()->whereNull('ended_at')->exists()) {
                throw ValidationException::withMessages(['check_out' => 'You have an active break. End it before checking out.']);
            }

            $now = now();
            abort_if($now->lte($session->check_in_at), 422, 'Check-out must be after check-in.');

            $schedule = $this->scheduleFor($employee);
            [$totalMinutes, $earlyDeparture, $overtime] = $this->checkoutMetrics($session, $schedule, $now);

            $session->update([
                'check_out_at' => $now,
                'total_minutes' => $totalMinutes,
                'break_minutes' => $this->breakMinutes($session),
                'early_departure_minutes' => $earlyDeparture,
                'overtime_minutes' => $overtime,
            ]);

            $this->log($user, 'attendance.checked_out', $session,
                "Checked out at {$now->format('H:i')} ({$totalMinutes}m worked)");

            return $session->fresh();
        });
    }

    /**
     * The existing UI exposes a single "break" button: toggle semantics —
     * start a break when none is open, end the open one otherwise.
     */
    public function toggleBreak(User $user): BreakSession
    {
        $employee = $this->profileFor($user);
        abort_unless($employee, 403);

        return DB::transaction(function () use ($employee, $user) {
            $session = AttendanceSession::where('employee_id', $employee->id)
                ->whereNull('check_out_at')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $session) {
                throw ValidationException::withMessages(['break' => 'You must check in before taking a break.']);
            }

            $open = $session->breaks()->whereNull('ended_at')->lockForUpdate()->first();

            if ($open) {
                $now = now();
                $open->update([
                    'ended_at' => $now,
                    'duration_minutes' => max(0, (int) $open->started_at->diffInMinutes($now)),
                ]);
                $this->log($user, 'attendance.break_ended', $session,
                    'Ended break at '.$now->format('H:i'));

                return $open->fresh();
            }

            $break = $session->breaks()->create([
                'started_at' => now(),
                'type' => 'break',
            ]);
            $this->log($user, 'attendance.break_started', $session, 'Started a break');

            return $break;
        });
    }

    public function myToday(User $user): ?AttendanceSession
    {
        $employee = $this->profileFor($user);
        if (! $employee) {
            return null;
        }

        return AttendanceSession::where('employee_id', $employee->id)
            ->whereDate('work_date', today())
            ->with('breaks')
            ->first();
    }

    /* ------------------------------------------------------------------ */
    /* Scoping                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * Attendance visibility mirrors EmployeeController::scopedQuery but is
     * driven by attendance.* permissions:
     *  - view-all          → every employee
     *  - view-department   → own department (+ departments the user heads)
     *  - view-team         → employees in teams the user leads + self
     *  - view-own          → self only
     * Super Admin / Management / HR pass via permissions (view-all/manage).
     */
    public function scopedEmployeeQuery(User $user): Builder
    {
        $q = EmployeeProfile::query();
        $profile = $user->employeeProfile;

        if ($user->can('attendance.view-all') || $user->can('attendance.manage')) {
            return $q;
        }

        if (! $profile) {
            return $q->whereRaw('1 = 0');
        }

        $scopes = [];

        if ($user->can('attendance.view-department')) {
            $deptIds = Department::where('head_id', $profile->id)->pluck('id')
                ->push($profile->department_id)->filter()->unique();
            $scopes[] = fn ($w) => $w->whereIn('department_id', $deptIds);
        }

        if ($user->can('attendance.view-team')) {
            $teamIds = Team::where('lead_id', $profile->id)->pluck('id');
            $memberTeamIds = $profile->teams()->pluck('teams.id');
            $allTeamIds = $teamIds->merge($memberTeamIds)->unique();
            $scopes[] = fn ($w) => $w->where(function ($x) use ($allTeamIds, $profile) {
                $x->whereIn('team_id', $allTeamIds)
                    ->orWhereHas('teams', fn ($t) => $t->whereIn('teams.id', $allTeamIds))
                    ->orWhere('employee_profiles.id', $profile->id);
            });
        }

        $hasAny = $user->can('attendance.view-department') || $user->can('attendance.view-team');

        if (! $hasAny) {
            // view-own only (or nothing): restrict to self.
            return $q->where('employee_profiles.id', $profile->id);
        }

        return $q->where(function ($outer) use ($scopes, $profile) {
            foreach ($scopes as $scope) {
                $outer->orWhere(function ($w) use ($scope) {
                    $scope($w);
                });
            }
            $outer->orWhere('employee_profiles.id', $profile->id);
        });
    }

    /** Can this user view the given attendance session? */
    public function canViewSession(User $user, AttendanceSession $session): bool
    {
        return $this->scopedEmployeeQuery($user)
            ->where('employee_profiles.id', $session->employee_id)
            ->exists();
    }

    /* ------------------------------------------------------------------ */
    /* Queries for the index page                                          */
    /* ------------------------------------------------------------------ */

    public function sessionsQuery(User $user)
    {
        return AttendanceSession::query()
            ->whereIn('employee_id', $this->scopedEmployeeQuery($user)->select('id'))
            ->with(['employee.user', 'employee.department', 'employee.team', 'breaks']);
    }

    public function todayStats(User $user, Carbon $date): array
    {
        $employeeIds = $this->scopedEmployeeQuery($user)->select('id');

        $sessions = AttendanceSession::whereIn('employee_id', $employeeIds)
            ->whereDate('work_date', $date->toDateString())
            ->get();

        $present = $sessions->whereNotNull('check_out_at')->count();
        $checkedIn = $sessions->whereNull('check_out_at')->count();
        $late = $sessions->where('late_minutes', '>', 0)->count();

        // Approved leave covering today among scheduled (active) employees.
        $onLeave = Leave::whereIn('employee_id', $employeeIds)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->count();

        return [
            'present' => $present,
            'checked_in' => $checkedIn,
            'late' => $late,
            'on_leave' => $onLeave,
        ];
    }

    /**
     * Calendar map for a month: date => ['type' => ...] where type is one of
     * holiday | leave | weekend | session | today. Scoped to the user.
     */
    public function calendarMonth(User $user, int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $employeeIds = $this->scopedEmployeeQuery($user)->pluck('id');
        $deptIds = EmployeeProfile::whereIn('id', $employeeIds)->whereNotNull('department_id')->pluck('department_id')->unique();

        $holidays = Holiday::whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->where(fn ($q) => $q->whereNull('department_id')->orWhereIn('department_id', $deptIds))
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $leaves = Leave::whereIn('employee_id', $employeeIds)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get(['start_date', 'end_date'])
            ->flatMap(fn ($l) => collect(Carbon::parse($l->start_date)->daysUntil(Carbon::parse($l->end_date)))
                ->map(fn ($d) => $d->toDateString()))
            ->flip();

        $sessions = AttendanceSession::whereIn('employee_id', $employeeIds)
            ->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $end->toDateString())
            ->pluck('work_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $days = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $key = $d->toDateString();
            $type = match (true) {
                $holidays->has($key) => 'holiday',
                $leaves->has($key) => 'leave',
                $d->isWeekend() => 'weekend',
                $sessions->has($key) => 'session',
                default => 'none',
            };
            $days[$d->day] = $type;
        }

        return $days;
    }

    /* ------------------------------------------------------------------ */
    /* Corrections                                                         */
    /* ------------------------------------------------------------------ */

    public function requestCorrection(EmployeeProfile $employee, array $data): AttendanceCorrectionRequest
    {
        return AttendanceCorrectionRequest::create([
            'employee_id' => $employee->id,
            'attendance_session_id' => $data['attendance_session_id'] ?? null,
            'requested_check_in' => $data['requested_check_in'] ?? null,
            'requested_check_out' => $data['requested_check_out'] ?? null,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);
    }

    /**
     * Approve a correction: apply requested times to the session, recompute
     * durations, and keep the request as audit history (never deleted).
     */
    public function approveCorrection(AttendanceCorrectionRequest $request, EmployeeProfile $reviewer): AttendanceCorrectionRequest
    {
        return DB::transaction(function () use ($request, $reviewer) {
            $session = $request->attendanceSession;
            if (! $session) {
                throw ValidationException::withMessages(['correction' => 'The linked attendance session no longer exists.']);
            }

            $updates = [];
            if ($request->requested_check_in) {
                $updates['check_in_at'] = $request->requested_check_in;
            }
            if ($request->requested_check_out) {
                $updates['check_out_at'] = $request->requested_check_out;
            }

            $checkIn = $updates['check_in_at'] ?? $session->check_in_at;
            $checkOut = $updates['check_out_at'] ?? $session->check_out_at;

            if ($checkOut && $checkIn && Carbon::parse($checkOut)->lte(Carbon::parse($checkIn))) {
                throw ValidationException::withMessages(['correction' => 'Check-out must be after check-in.']);
            }

            $session->update($updates);

            if ($session->check_out_at) {
                $schedule = $this->scheduleFor($session->employee);
                [$total, $early, $ot] = $this->checkoutMetrics($session->fresh(), $schedule, $session->check_out_at);
                $session->update([
                    'total_minutes' => $total,
                    'break_minutes' => $this->breakMinutes($session),
                    'early_departure_minutes' => $early,
                    'overtime_minutes' => $ot,
                ]);
            }

            $request->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $this->log($reviewer->user, 'attendance.correction_approved', $session,
                "Approved attendance correction #{$request->id}");

            return $request->fresh();
        });
    }

    public function rejectCorrection(AttendanceCorrectionRequest $request, EmployeeProfile $reviewer): AttendanceCorrectionRequest
    {
        $request->update([
            'status' => 'rejected',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        $this->log($reviewer->user, 'attendance.correction_rejected', $request->attendanceSession,
            "Rejected attendance correction #{$request->id}");

        return $request->fresh();
    }

    /* ------------------------------------------------------------------ */
    /* Schedule / status helpers                                           */
    /* ------------------------------------------------------------------ */

    public function scheduleFor(EmployeeProfile $employee): ?WorkSchedule
    {
        return $employee->workSchedule
            ?? WorkSchedule::where('is_default', true)->first();
    }

    public function isWorkingDay(EmployeeProfile $employee, Carbon $date): bool
    {
        $schedule = $this->scheduleFor($employee);
        $days = $schedule?->working_days;

        if (empty($days)) {
            $days = config('attendance.default_working_days');
        }

        $iso = $date->dayOfWeekIso; // 1 = Monday ... 7 = Sunday

        foreach ($days as $day) {
            if (is_numeric($day) && (int) $day === $iso) {
                return true;
            }
            if (is_string($day)) {
                $names = ['sun' => 7, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6];
                $key = strtolower(substr($day, 0, 3));
                if (($names[$key] ?? null) === $iso) {
                    return true;
                }
            }
        }

        return false;
    }

    public function isHoliday(EmployeeProfile $employee, Carbon $date): bool
    {
        return Holiday::whereDate('date', $date->toDateString())
            ->where(fn ($q) => $q->whereNull('department_id')
                ->orWhere('department_id', $employee->department_id))
            ->exists();
    }

    public function approvedLeaveOn(EmployeeProfile $employee, Carbon $date): bool
    {
        return Leave::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->exists();
    }

    /** Effective display status for a session row. */
    public function displayStatus(AttendanceSession $session): string
    {
        if ($session->check_out_at === null) {
            return 'Checked In';
        }

        return ucfirst($session->status);
    }

    public function workHours(AttendanceSession $session): float
    {
        $minutes = $session->check_out_at
            ? max(0, $session->total_minutes - $session->break_minutes)
            : 0;

        return round($minutes / 60, 1);
    }

    /* ------------------------------------------------------------------ */
    /* Internals                                                           */
    /* ------------------------------------------------------------------ */

    private function lateMinutes(EmployeeProfile $employee, ?WorkSchedule $schedule, Carbon $now): int
    {
        if (! $this->isWorkingDay($employee, $now)) {
            return 0;
        }

        $start = $schedule?->work_start
            ? Carbon::parse($schedule->work_start)
            : Carbon::parse(config('attendance.default_work_start'));

        $grace = (int) config('attendance.grace_minutes', 15);
        $lateAt = $now->copy()->startOfDay()->addSeconds($start->second + $start->minute * 60 + $start->hour * 3600)->addMinutes($grace);

        return $now->gt($lateAt) ? (int) $lateAt->diffInMinutes($now) : 0;
    }

    /** @return array{0:int,1:int,2:int} total, early departure, overtime */
    private function checkoutMetrics(AttendanceSession $session, ?WorkSchedule $schedule, Carbon $checkOut): array
    {
        $total = (int) $session->check_in_at->diffInMinutes($checkOut);
        $early = 0;
        $overtime = 0;

        $end = $schedule?->work_end
            ? Carbon::parse($schedule->work_end)
            : Carbon::parse(config('attendance.default_work_end'));
        $scheduledEnd = $checkOut->copy()->startOfDay()
            ->addSeconds($end->second + $end->minute * 60 + $end->hour * 3600);

        if (! $this->isWorkingDay($session->employee, $session->check_in_at)) {
            return [$total, 0, 0];
        }

        if ($checkOut->lt($scheduledEnd)) {
            $early = (int) $checkOut->diffInMinutes($scheduledEnd);
        } elseif ($checkOut->gt($scheduledEnd)) {
            $overtime = (int) $scheduledEnd->diffInMinutes($checkOut);
        }

        return [$total, $early, $overtime];
    }

    private function breakMinutes(AttendanceSession $session): int
    {
        return (int) $session->breaks()->whereNotNull('ended_at')->sum('duration_minutes');
    }

    private function log(User $actor, string $event, ?AttendanceSession $session, string $description): void
    {
        ActivityLog::create([
            'actor_id' => $actor->id,
            'event_type' => $event,
            'subject_type' => $session ? AttendanceSession::class : AttendanceCorrectionRequest::class,
            'subject_id' => $session?->id,
            'description' => $description,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
