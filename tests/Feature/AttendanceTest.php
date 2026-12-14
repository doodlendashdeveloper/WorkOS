<?php

use App\Models\Attendance\AttendanceCorrectionRequest;
use App\Models\Attendance\AttendanceSession;
use App\Models\Attendance\BreakSession;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\WorkSchedule;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->dept = Department::create(['name' => 'Engineering', 'status' => 'active']);
});

function attEmployee(User $user, array $attrs = []): EmployeeProfile
{
    return EmployeeProfile::create(array_merge([
        'user_id' => $user->id,
        'employee_code' => 'EMP-'.strtoupper(uniqid()),
        'department_id' => test()->dept->id,
        'employment_status' => 'active',
    ], $attrs));
}

function attUser(string $role = 'Employee', array $empAttrs = []): array
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);
    $emp = attEmployee($user, $empAttrs);

    return [$user, $emp];
}

it('checks in an employee and prevents duplicates', function () {
    [$user, $emp] = attUser();
    $this->travelTo(Carbon::parse('2026-01-05 09:05:00')); // Monday

    $this->actingAs($user)->post('/attendance/action', ['action' => 'check_in'])->assertRedirect();

    $session = AttendanceSession::where('employee_id', $emp->id)->sole();
    expect($session->check_in_at->format('H:i'))->toBe('09:05')
        ->and($session->status)->toBe('present')
        ->and($session->late_minutes)->toBe(0);

    $this->actingAs($user)->post('/attendance/action', ['action' => 'check_in'])
        ->assertSessionHasErrors();
    expect(AttendanceSession::where('employee_id', $emp->id)->count())->toBe(1);
});

it('marks late arrivals using schedule and grace period', function () {
    WorkSchedule::create([
        'name' => 'Standard', 'is_default' => true,
        'working_days' => [1, 2, 3, 4, 5], 'work_start' => '09:00', 'work_end' => '17:00',
    ]);
    [$user, $emp] = attUser();
    $this->travelTo(Carbon::parse('2026-01-05 10:30:00')); // Monday, 75m past 09:15 grace

    $this->actingAs($user)->post('/attendance/action', ['action' => 'check_in'])->assertRedirect();

    $session = AttendanceSession::where('employee_id', $emp->id)->sole();
    expect($session->status)->toBe('late')->and($session->late_minutes)->toBe(75);
});

it('rejects check-in for inactive employees and users without profiles', function () {
    [$inactive, $empI] = attUser('Employee', ['employment_status' => 'inactive']);
    $this->actingAs($inactive)->post('/attendance/action', ['action' => 'check_in'])
        ->assertSessionHasErrors();

    $noProfile = User::factory()->create(['is_active' => true]);
    $noProfile->assignRole('Employee');
    $this->actingAs($noProfile)->post('/attendance/action', ['action' => 'check_in'])->assertForbidden();
});

it('checks out and computes durations, early departure and overtime', function () {
    WorkSchedule::create([
        'name' => 'Standard', 'is_default' => true,
        'working_days' => [1, 2, 3, 4, 5], 'work_start' => '09:00', 'work_end' => '17:00',
    ]);
    [$user, $emp] = attUser();

    $this->travelTo(Carbon::parse('2026-01-05 09:00:00'));
    $this->actingAs($user)->post('/attendance/action', ['action' => 'check_in']);

    // 30-minute break in the middle.
    $this->travelTo(Carbon::parse('2026-01-05 12:00:00'));
    $this->actingAs($user)->post('/attendance/action', ['action' => 'break']);
    $this->travelTo(Carbon::parse('2026-01-05 12:30:00'));
    $this->actingAs($user)->post('/attendance/action', ['action' => 'break']);

    $this->travelTo(Carbon::parse('2026-01-05 18:00:00'));
    $this->actingAs($user)->post('/attendance/action', ['action' => 'check_out'])->assertRedirect();

    $session = AttendanceSession::where('employee_id', $emp->id)->sole();
    expect($session->check_out_at->format('H:i'))->toBe('18:00')
        ->and($session->total_minutes)->toBe(540)
        ->and($session->break_minutes)->toBe(30)
        ->and($session->overtime_minutes)->toBe(60)
        ->and($session->early_departure_minutes)->toBe(0);
});

it('blocks checkout while a break is active and prevents break without check-in', function () {
    [$user, $emp] = attUser();

    // Break before check-in → error.
    $this->actingAs($user)->post('/attendance/action', ['action' => 'break'])->assertSessionHasErrors();

    $this->travelTo(Carbon::parse('2026-01-05 09:00:00'));
    $this->actingAs($user)->post('/attendance/action', ['action' => 'check_in']);
    $this->actingAs($user)->post('/attendance/action', ['action' => 'break'])->assertRedirect();

    expect(BreakSession::whereNull('ended_at')->count())->toBe(1);

    // Check-out blocked while break open.
    $this->travelTo(Carbon::parse('2026-01-05 17:00:00'));
    $this->actingAs($user)->post('/attendance/action', ['action' => 'check_out'])->assertSessionHasErrors();
    expect(AttendanceSession::sole()->check_out_at)->toBeNull();

    // End break then check out works.
    $this->actingAs($user)->post('/attendance/action', ['action' => 'break'])->assertRedirect();
    $this->actingAs($user)->post('/attendance/action', ['action' => 'check_out'])->assertRedirect();
    expect(AttendanceSession::sole()->check_out_at)->not->toBeNull();
});

it('lists attendance records with filters and pagination', function () {
    [$userA, $empA] = attUser();
    [$userB, $empB] = attUser();
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    AttendanceSession::create([
        'employee_id' => $empA->id, 'work_date' => '2026-01-05',
        'check_in_at' => '2026-01-05 09:00', 'check_out_at' => '2026-01-05 17:00',
        'total_minutes' => 480, 'status' => 'present',
    ]);
    AttendanceSession::create([
        'employee_id' => $empB->id, 'work_date' => '2026-01-05',
        'check_in_at' => '2026-01-05 10:00', 'check_out_at' => '2026-01-05 18:00',
        'total_minutes' => 480, 'late_minutes' => 45, 'status' => 'late',
    ]);

    $this->actingAs($admin)->get('/attendance')
        ->assertOk()
        ->assertSee($empA->user->name)->assertSee($empB->user->name)
        ->assertSee('Late 45m');

    $this->actingAs($admin)->get('/attendance?status=late')
        ->assertViewHas('records', fn ($r) => $r->total() === 1
            && $r->items()[0]->employee_id === $empB->id);

    $this->actingAs($admin)->get('/attendance?date=2026-01-05&q='.urlencode($empA->employee_code))
        ->assertViewHas('records', fn ($r) => $r->total() === 1
            && $r->items()[0]->employee_id === $empA->id);
});

it('scopes attendance visibility for employees to their own records', function () {
    [$userA, $empA] = attUser();
    [$userB, $empB] = attUser();

    AttendanceSession::create([
        'employee_id' => $empA->id, 'work_date' => '2026-01-05',
        'check_in_at' => '2026-01-05 09:00', 'check_out_at' => '2026-01-05 17:00',
        'total_minutes' => 480, 'status' => 'present',
    ]);

    $this->actingAs($userB)->get('/attendance')
        ->assertOk()
        ->assertViewHas('records', fn ($r) => $r->total() === 0);

    // Employee cannot open another employee's session detail.
    $session = AttendanceSession::sole();
    $this->actingAs($userB)->get("/attendance/{$session->id}")->assertForbidden();
    $this->actingAs($userA)->get("/attendance/{$session->id}")->assertOk();
});

it('handles correction request and approval workflow', function () {
    [$empUser, $emp] = attUser();
    $hrUser = User::factory()->create();
    $hrUser->assignRole('HR');
    attEmployee($hrUser, ['employee_code' => 'HR-1']);

    $session = AttendanceSession::create([
        'employee_id' => $emp->id, 'work_date' => '2026-01-05',
        'check_in_at' => '2026-01-05 09:00', 'check_out_at' => '2026-01-05 17:00',
        'total_minutes' => 480, 'status' => 'present',
    ]);

    // Employee submits a correction on their own session.
    $this->actingAs($empUser)->post("/attendance/{$session->id}/corrections", [
        'requested_check_in' => '2026-01-05T08:30',
        'reason' => 'Forgot to check in on time',
    ])->assertRedirect();

    $correction = AttendanceCorrectionRequest::sole();
    expect($correction->status)->toBe('pending');

    // Employee cannot review corrections.
    $this->actingAs($empUser)->post("/attendance/corrections/{$correction->id}/review", ['decision' => 'approve'])
        ->assertForbidden();

    // HR approves → session updated, history preserved.
    $this->actingAs($hrUser)->post("/attendance/corrections/{$correction->id}/review", ['decision' => 'approve'])
        ->assertRedirect();

    expect($correction->fresh()->status)->toBe('approved')
        ->and($session->fresh()->check_in_at->format('H:i'))->toBe('08:30')
        ->and($session->fresh()->total_minutes)->toBe(510);
});

it('shows dashboard stats from real records', function () {
    [$user, $emp] = attUser();
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    $this->travelTo(Carbon::parse('2026-01-05 10:00:00'));
    AttendanceSession::create([
        'employee_id' => $emp->id, 'work_date' => '2026-01-05',
        'check_in_at' => '2026-01-05 09:00', 'status' => 'present',
    ]);

    $this->actingAs($admin)->get('/attendance')
        ->assertOk()
        ->assertSee('Checked In')
        ->assertSee('Monthly View');
});
