<?php

use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Team;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectMember;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeEmployee(string $role, array $attrs = []): array
{
    $user = User::factory()->create($attrs);
    $user->assignRole($role);
    $profile = EmployeeProfile::create([
        'user_id' => $user->id,
        'employee_code' => 'EMP-'.strtoupper(uniqid()),
    ]);

    return [$user, $profile];
}

it('assigns roles and permissions via spatie', function () {
    [$user] = makeEmployee('Project Manager');

    expect($user->hasRole('Project Manager'))->toBeTrue()
        ->and($user->can('projects.view'))->toBeTrue()
        ->and($user->can('users.create'))->toBeFalse()
        ->and($user->can('roles.view'))->toBeFalse();
});

it('restricts admin user pages by role middleware', function (string $role, int $expected) {
    [$user] = makeEmployee($role);

    $this->actingAs($user)->get('/admin/users')->assertStatus($expected);
})->with([
    'Super Admin' => ['Super Admin', 200],
    'Management' => ['Management', 200],
    'HR' => ['HR', 200],
    'Project Manager' => ['Project Manager', 403],
    'Employee' => ['Employee', 403],
]);

it('denies permission-less access to roles admin', function () {
    [$user] = makeEmployee('Employee');

    $this->actingAs($user)->get('/admin/roles')->assertForbidden();
});

it('prevents non-super-admins from assigning the Super Admin role', function () {
    [$manager] = makeEmployee('Management');

    $this->actingAs($manager)->post('/admin/users', [
        'name' => 'Sneaky User',
        'email' => 'sneaky@workos.local',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'roles' => ['Super Admin'],
    ])->assertForbidden();

    expect(User::where('email', 'sneaky@workos.local')->exists())->toBeFalse();
});

it('prevents ordinary users from modifying roles', function () {
    [$user] = makeEmployee('Employee');
    $role = \Spatie\Permission\Models\Role::findByName('Employee');

    $this->actingAs($user)->put("/admin/roles/{$role->id}", [
        'name' => 'Employee',
        'permissions' => ['users.create'],
    ])->assertForbidden();
});

it('scopes project visibility for project managers', function () {
    [$pmUser, $pm] = makeEmployee('Project Manager');
    [, $other] = makeEmployee('Employee');

    $mine = Project::create(['name' => 'Mine', 'code' => 'PRJ-M1', 'manager_id' => $pm->id]);
    $theirs = Project::create(['name' => 'Theirs', 'code' => 'PRJ-T1', 'manager_id' => $other->id]);
    ProjectMember::create(['project_id' => $mine->id, 'employee_id' => $pm->id]);

    expect($pmUser->can('view', $mine))->toBeTrue()
        ->and($pmUser->can('view', $theirs))->toBeFalse()
        ->and($pmUser->can('delete', $theirs))->toBeFalse();
});

it('scopes department head visibility to own department', function () {
    $deptA = Department::create(['name' => 'Engineering']);
    $deptB = Department::create(['name' => 'Sales']);

    [, $headA] = makeEmployee('Department Head');
    $headA->department_id = $deptA->id;
    $headA->save();
    $deptA->update(['head_id' => $headA->id]);

    [, $empA] = makeEmployee('Employee');
    $empA->department_id = $deptA->id;
    $empA->save();
    [, $empB] = makeEmployee('Employee');
    $empB->department_id = $deptB->id;
    $empB->save();

    $headUser = $headA->user;

    expect($headUser->can('view', $empA))->toBeTrue()
        ->and($headUser->can('view', $empB))->toBeFalse()
        ->and($headUser->can('view', $deptA))->toBeTrue()
        ->and($headUser->can('view', $deptB))->toBeFalse();
});

it('scopes team lead visibility to own team', function () {
    $dept = Department::create(['name' => 'Engineering']);
    [, $lead] = makeEmployee('Team Lead');
    $lead->department_id = $dept->id;
    $lead->save();

    $team = Team::create(['name' => 'Core', 'department_id' => $dept->id, 'lead_id' => $lead->id]);
    \App\Models\Organization\TeamMember::create(['team_id' => $team->id, 'employee_id' => $lead->id, 'role' => 'lead']);

    [, $mate] = makeEmployee('Employee');
    $mate->department_id = $dept->id;
    $mate->save();
    \App\Models\Organization\TeamMember::create(['team_id' => $team->id, 'employee_id' => $mate->id]);

    [, $outsider] = makeEmployee('Employee');

    $leadUser = $lead->user;

    expect($leadUser->can('view', $mate))->toBeTrue()
        ->and($leadUser->can('view', $outsider))->toBeFalse()
        ->and($leadUser->can('manageMembers', $team))->toBeTrue();
});

it('prevents employees from viewing other employee profiles', function () {
    [$empUser, $emp] = makeEmployee('Employee');
    [, $other] = makeEmployee('Employee');

    expect($empUser->can('view', $emp))->toBeTrue()
        ->and($empUser->can('view', $other))->toBeFalse();
});

it('grants super admin full access', function () {
    [$admin] = makeEmployee('Super Admin');
    [, $other] = makeEmployee('Employee');

    expect($admin->can('view', $other))->toBeTrue()
        ->and($admin->can('delete', \Spatie\Permission\Models\Role::findByName('Employee')))->toBeTrue();
});

it('allows a super admin to impersonate an active user', function () {
    [$admin] = makeEmployee('Super Admin');
    [$target] = makeEmployee('Employee');

    $this->actingAs($admin)
        ->post("/admin/users/{$target->id}/impersonate")
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($target);
    expect(session()->get('impersonation_original_id'))->toBe($admin->id);
    $this->get('/')
        ->assertOk()
        ->assertSee('Impersonation active')
        ->assertSee($target->name)
        ->assertSee('Exit impersonation');
});

it('prevents impersonating inactive users or the current account', function () {
    [$admin] = makeEmployee('Super Admin');
    [$target] = makeEmployee('Employee', ['is_active' => false]);

    $this->actingAs($admin)
        ->post("/admin/users/{$target->id}/impersonate")
        ->assertForbidden();

    $this->actingAs($admin)
        ->post("/admin/users/{$admin->id}/impersonate")
        ->assertForbidden();
});

it('denies impersonation to non-super-admin users', function () {
    [$manager] = makeEmployee('Management');
    [$target] = makeEmployee('Employee');

    $this->actingAs($manager)
        ->post("/admin/users/{$target->id}/impersonate")
        ->assertForbidden();
});

it('restores the original administrator after leaving impersonation', function () {
    [$admin] = makeEmployee('Super Admin');
    [$target] = makeEmployee('Employee');

    $this->actingAs($admin)
        ->post("/admin/users/{$target->id}/impersonate")
        ->assertRedirect('/');

    $this->post('/impersonate/leave')
        ->assertRedirect('/admin/users');

    $this->assertAuthenticatedAs($admin);
    expect(session()->has('impersonation_original_id'))->toBeFalse();
});
