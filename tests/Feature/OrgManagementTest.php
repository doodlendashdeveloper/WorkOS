<?php

use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Team;
use App\Models\Organization\TeamMember;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('Super Admin');
    $this->dept = Department::create(['name' => 'Engineering', 'status' => 'active']);
    $this->deptB = Department::create(['name' => 'Sales', 'status' => 'active']);
});

function orgEmployee(User $user, ?int $deptId = null): EmployeeProfile
{
    return EmployeeProfile::create([
        'user_id' => $user->id,
        'employee_code' => 'EMP-'.strtoupper(uniqid()),
        'department_id' => $deptId ?? test()->dept->id,
        'employment_status' => 'active',
    ]);
}

it('creates a department', function () {
    $head = orgEmployee(User::factory()->create());

    $this->actingAs($this->admin)->post('/departments', [
        'name' => 'Finance',
        'code' => 'FIN',
        'description' => 'Money people',
        'head_id' => $head->id,
        'status' => 'active',
    ])->assertRedirect();

    $dept = Department::where('name', 'Finance')->first();
    expect($dept)->not->toBeNull()
        ->and($dept->head_id)->toBe($head->id)
        ->and($dept->code)->toBe('FIN');
});

it('lists departments with counts and filters', function () {
    orgEmployee(User::factory()->create());
    Team::create(['name' => 'Core', 'department_id' => $this->dept->id, 'status' => 'active']);

    $this->actingAs($this->admin)->get('/departments')
        ->assertOk()->assertSee('Engineering')->assertSee('Sales');

    $this->actingAs($this->admin)->get('/departments?status=inactive')
        ->assertDontSee('>Engineering<');

    $this->actingAs($this->admin)->get('/departments?q=Sales')->assertSee('Sales');
});

it('shows department details with employees and teams', function () {
    $emp = orgEmployee(User::factory()->create(['name' => 'Dept Person']));
    Team::create(['name' => 'Alpha', 'department_id' => $this->dept->id, 'status' => 'active']);

    $this->actingAs($this->admin)->get("/departments/{$this->dept->id}")
        ->assertOk()->assertSee('Dept Person')->assertSee('Alpha')->assertSee('Engineering');
});

it('edits a department and logs head change', function () {
    $head = orgEmployee(User::factory()->create());

    $this->actingAs($this->admin)->put("/departments/{$this->dept->id}", [
        'name' => 'Engineering',
        'head_id' => $head->id,
        'status' => 'active',
    ])->assertRedirect();

    $dept = $this->dept->fresh();
    expect($dept->head_id)->toBe($head->id);
    expect(\App\Models\ActivityTimeline\ActivityLog::where('event_type', 'department.head_changed')->exists())->toBeTrue();
});

it('rejects duplicate department names', function () {
    $this->actingAs($this->admin)->post('/departments', [
        'name' => 'Engineering', 'status' => 'active',
    ])->assertSessionHasErrors('name');
});

it('creates a team with department, lead and members', function () {
    $lead = orgEmployee(User::factory()->create());
    $m1 = orgEmployee(User::factory()->create());
    $m2 = orgEmployee(User::factory()->create());

    $this->actingAs($this->admin)->post('/teams', [
        'name' => 'Platform',
        'code' => 'PLT',
        'department_id' => $this->dept->id,
        'lead_id' => $lead->id,
        'status' => 'active',
        'members' => [$m1->id, $m2->id],
    ])->assertRedirect();

    $team = Team::where('name', 'Platform')->first();
    expect($team)->not->toBeNull()
        ->and($team->department_id)->toBe($this->dept->id)
        ->and($team->lead_id)->toBe($lead->id);

    expect($team->members()->count())->toBe(3) // lead auto-added + 2 members
        ->and(TeamMember::where('team_id', $team->id)->where('employee_id', $lead->id)->where('role', 'lead')->exists())->toBeTrue();
});

it('lists teams with member counts and department filter', function () {
    Team::create(['name' => 'Core', 'department_id' => $this->dept->id, 'status' => 'active']);
    Team::create(['name' => 'Deals', 'department_id' => $this->deptB->id, 'status' => 'inactive']);

    $this->actingAs($this->admin)->get('/teams')->assertOk()->assertSee('Core')->assertSee('Deals');
    $this->actingAs($this->admin)->get('/teams?department_id='.$this->deptB->id)
        ->assertSee('Deals')->assertDontSee('>Core<');
    $this->actingAs($this->admin)->get('/teams?status=inactive')->assertSee('Deals');
});

it('shows team details with members', function () {
    $emp = orgEmployee(User::factory()->create(['name' => 'Team Member Person']));
    $team = Team::create(['name' => 'Show Team', 'department_id' => $this->dept->id, 'status' => 'active']);
    TeamMember::create(['team_id' => $team->id, 'employee_id' => $emp->id, 'role' => 'member']);

    $this->actingAs($this->admin)->get("/teams/{$team->id}")
        ->assertOk()->assertSee('Team Member Person')->assertSee('Show Team');
});

it('adds and removes team members without duplicates', function () {
    $emp = orgEmployee(User::factory()->create());
    $team = Team::create(['name' => 'T', 'department_id' => $this->dept->id, 'status' => 'active']);

    $this->actingAs($this->admin)->post("/teams/{$team->id}/members", ['employee_id' => $emp->id])->assertRedirect();
    $this->actingAs($this->admin)->post("/teams/{$team->id}/members", ['employee_id' => $emp->id])->assertRedirect();
    expect(TeamMember::where('team_id', $team->id)->where('employee_id', $emp->id)->count())->toBe(1);

    $this->actingAs($this->admin)->delete("/teams/{$team->id}/members/{$emp->id}")->assertRedirect();
    expect(TeamMember::where('team_id', $team->id)->where('employee_id', $emp->id)->exists())->toBeFalse();
});

it('rejects team lead from another department', function () {
    $outsider = orgEmployee(User::factory()->create(), $this->deptB->id);

    $this->actingAs($this->admin)->post('/teams', [
        'name' => 'Bad Team', 'department_id' => $this->dept->id,
        'lead_id' => $outsider->id, 'status' => 'active',
    ])->assertSessionHasErrors('lead_id');
});

it('blocks department move when members are in another department', function () {
    $emp = orgEmployee(User::factory()->create()); // member stays in dept A
    $team = Team::create(['name' => 'MoveMe', 'department_id' => $this->dept->id, 'status' => 'active']);
    TeamMember::create(['team_id' => $team->id, 'employee_id' => $emp->id, 'role' => 'member']);

    $this->actingAs($this->admin)->put("/teams/{$team->id}", [
        'name' => 'MoveMe', 'department_id' => $this->deptB->id, 'status' => 'active',
        'members' => [], 'remove_members' => [],
    ])->assertSessionHasErrors('department_id');
});

it('enforces RBAC on org pages', function () {
    $emp = User::factory()->create();
    $emp->assignRole('Employee');

    $this->actingAs($emp)->get('/departments')->assertOk(); // employees.view grants viewAny
    $this->actingAs($emp)->get('/departments/create')->assertForbidden();
    $this->actingAs($emp)->post('/departments', ['name' => 'X', 'status' => 'active'])->assertForbidden();
    $this->actingAs($emp)->get('/teams/create')->assertForbidden();
});

it('scopes department head to own department', function () {
    $headUser = User::factory()->create();
    $headUser->assignRole('Department Head');
    $head = orgEmployee($headUser, $this->dept->id);
    $this->dept->update(['head_id' => $head->id]);
    $other = Department::create(['name' => 'Other', 'status' => 'active']);

    // Head can view own dept, not the unrelated one.
    $this->actingAs($headUser)->get("/departments/{$this->dept->id}")->assertOk();
    $this->actingAs($headUser)->get("/departments/{$other->id}")->assertForbidden();
});
