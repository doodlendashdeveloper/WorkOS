<?php

namespace App\Http\Controllers;

use App\Models\Attendance\AttendanceCorrectionRequest;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Leave;
use App\Services\AttendanceService;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard)
    {
        $data = $dashboard->data($request->user());

        return view('dashboard.index', [
            'title' => 'Executive Dashboard',
            'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'Dashboard']],
            ...$data,
        ]);
    }

    /**
     * Decide a pending approval. IDs are prefixed: "cr-{id}" attendance
     * correction requests, "lv-{id}" leave requests.
     */
    public function decideApproval(Request $request, AttendanceService $attendance, string $id)
    {
        $decision = $request->input('decision');
        abort_unless(in_array($decision, ['Approved', 'Rejected'], true), 422);
        $approve = $decision === 'Approved';

        [$type, $rawId] = array_pad(explode('-', $id, 2), 2, null);
        $user = $request->user();
        $reviewer = $user->employeeProfile;
        abort_unless($reviewer, 403, 'No employee profile linked to this account.');

        if ($type === 'cr' && ctype_digit((string) $rawId)) {
            abort_unless($user->can('attendance.adjust') || $user->can('attendance.view-all'), 403);
            $correction = AttendanceCorrectionRequest::findOrFail($rawId);
            $session = $correction->attendanceSession;
            abort_unless($session && $attendance->canViewSession($user, $session), 403);
            abort_if($correction->status !== 'pending', 422, 'Already reviewed.');

            $approve
                ? $attendance->approveCorrection($correction, $reviewer)
                : $attendance->rejectCorrection($correction, $reviewer);
        } elseif ($type === 'lv' && ctype_digit((string) $rawId)) {
            abort_unless($user->can('attendance.manage') || $user->can('attendance.view-all'), 403);
            $leave = Leave::findOrFail($rawId);
            abort_if($leave->status !== 'pending', 422, 'Already reviewed.');

            $leave->update([
                'status' => $approve ? 'approved' : 'rejected',
                'approved_by' => $reviewer->id,
                'approved_at' => now(),
            ]);
        } else {
            abort(404);
        }

        return redirect('/');
    }
}
