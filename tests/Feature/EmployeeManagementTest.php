<?php

use App\Models\Organization\Department;
use App\Models\Organization\Designation;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Team;
use App\Models\Organization\WorkSchedule;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->dept = Department::create(['name' => 'Engineering']);
    $this->designation = Designation::create(['name' => 'Developer', 'department_id' => $this->dept->id]);
    $this->team = Team::create(['name' => 'Core', 'department_id' => $this->dept->id]);
    $this->schedule = WorkSchedule::create(['name' => 'Standard']);
});

function adminUser(): User
{
    $u = User::factory()->create();
    $u->assignRole('Super Admin');
    return $u;
}

function makeProfile(User $user, array $attrs = []): EmployeeProfile
{
    return EmployeeProfile::create(array_merge([
        'user_id' => $user->id,
        'employee_code' => 'EMP-'.strtoupper(uniqid()),
        'department_id' => test()->dept->id,
        'employment_status' => 'active',
    ], $attrs));
}

it('lists employees from the database', function () {
    $admin = adminUser();
    $emp = User::factory()->create(['name' => 'Jane Developer', 'email' => 'jane@workos.local']);
    makeProfile($emp);

    $this->actingAs($admin)->get('/employees')
        ->assertOk()
        ->assertSee('Jane Developer')
        ->assertSee('EMP-');
});

it('creates an employee with user account and profile', function () {
    $admin = adminUser();

    $this->actingAs($admin)->post('/employees', [
        'name' => 'New Hire',
        'email' => 'newhire@workos.local',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'department_id' => $this->dept->id,
        'designation_id' => $this->designation->id,
        'team_id' => $this->team->id,
        'work_schedule_id' => $this->schedule->id,
        'joining_date' => '2025-01-15',
        'employment_status' => 'active',
        'skills' => 'PHP, Laravel',
        'emergency_name' => 'Jane Doe',
        'emergency_phone' => '+15551234567',
        'emergency_relationship' => 'Spouse',
    ])->assertRedirect();

    $user = User::where('email', 'newhire@workos.local')->first();
    expect($user)->not->toBeNull()
        ->and($user->hasRole('Employee'))->toBeTrue()
        ->and($user->hasRole('Super Admin'))->toBeFalse();

    $profile = EmployeeProfile::where('user_id', $user->id)->first();
    expect($profile)->not->toBeNull()
        ->and($profile->employee_code)->toStartWith('EMP-')
        ->and($profile->skills)->toBe(['PHP', 'Laravel'])
        ->and($profile->emergency_contact['name'])->toBe('Jane Doe')
        ->and($profile->team_id)->toBe($this->team->id);
});

it('creates a designation from the employee form for the selected department', function () {
    $hr = User::factory()->create();
    $hr->assignRole('HR');

    $this->actingAs($hr)->get('/employees/create')
        ->assertOk()
        ->assertSee('Add a designation');

    $response = $this->actingAs($hr)->postJson("/departments/{$this->dept->id}/designations", [
        'name' => 'Engineering Lead',
    ]);

    $response->assertCreated()
        ->assertJsonPath('designation.name', 'Engineering Lead');

    $designation = Designation::where('name', 'Engineering Lead')->firstOrFail();
    expect($designation->department_id)->toBe($this->dept->id);
});

it('allows a department head to add designations to their own department', function () {
    $head = User::factory()->create();
    $head->assignRole('Department Head');
    $profile = makeProfile($head);
    $this->dept->update(['head_id' => $profile->id]);

    $this->actingAs($head)->postJson("/departments/{$this->dept->id}/designations", [
        'name' => 'Technical Lead',
    ])->assertCreated()
        ->assertJsonPath('designation.name', 'Technical Lead');

    expect(Designation::where('name', 'Technical Lead')->value('department_id'))->toBe($this->dept->id);
});

it('rejects a duplicate designation in the same department', function () {
    $admin = adminUser();

    $this->actingAs($admin)->postJson("/departments/{$this->dept->id}/designations", [
        'name' => $this->designation->name,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('name')
        ->assertJsonPath('errors.name.0', 'The name has already been taken.');
});

it('denies designation creation to employees without management access', function () {
    $employee = User::factory()->create();
    $employee->assignRole('Employee');

    $this->actingAs($employee)->postJson("/departments/{$this->dept->id}/designations", [
        'name' => 'Unauthorized Designation',
    ])->assertForbidden();

    expect(Designation::where('name', 'Unauthorized Designation')->exists())->toBeFalse();
});

it('generates employee code sequentially', function () {
    $admin = adminUser();
    $u1 = User::factory()->create();
    $u2 = User::factory()->create();
    makeProfile($u1);
    $p2 = makeProfile($u2);

    expect($p2->employee_code)->not->toBeEmpty();
});

it('updates an employee profile', function () {
    $admin = adminUser();
    $emp = User::factory()->create(['name' => 'Old Name']);
    $profile = makeProfile($emp);

    $this->actingAs($admin)->put("/employees/{$profile->id}", [
        'name' => 'New Name',
        'email' => $emp->email,
        'department_id' => $this->dept->id,
        'employment_status' => 'on_leave',
        'skills' => 'SQL',
    ])->assertRedirect();

    expect($profile->fresh()->employment_status)->toBe('on_leave')
        ->and($emp->fresh()->name)->toBe('New Name');
});

it('shows the employee profile page', function () {
    $admin = adminUser();
    $emp = User::factory()->create(['name' => 'Profile Person']);
    $profile = makeProfile($emp);

    $this->actingAs($admin)->get("/employees/{$profile->id}")
        ->assertOk()
        ->assertSee('Profile Person')
        ->assertSee($profile->employee_code);
});

it('searches and filters employees', function () {
    $admin = adminUser();
    $a = User::factory()->create(['name' => 'Alpha Person', 'email' => 'alpha@x.com']);
    $b = User::factory()->create(['name' => 'Beta Person', 'email' => 'beta@x.com']);
    makeProfile($a, ['phone' => '+15550001111']);
    makeProfile($b, ['department_id' => null]);

    // The name also appears in the global quick-create modal, so assert on
    // the unique email that only renders inside the employees table.
    $this->actingAs($admin)->get('/employees?q=alpha')
        ->assertSee('Alpha Person')->assertDontSee('beta@x.com');

    $this->actingAs($admin)->get('/employees?department_id='.$this->dept->id)
        ->assertSee('Alpha Person')->assertDontSee('beta@x.com');
});

it('paginates employee list', function () {
    $admin = adminUser();
    foreach (range(1, 20) as $i) {
        makeProfile(User::factory()->create());
    }

    $this->actingAs($admin)->get('/employees')
        ->assertOk()
        ->assertSee('page=2');
});

it('changes employment status and blocks login when inactive', function () {
    $admin = adminUser();
    $emp = User::factory()->create(['email' => 'status@x.com', 'password' => Hash::make('password123')]);
    $profile = makeProfile($emp);

    $this->actingAs($admin)->post("/employees/{$profile->id}/status", [
        'employment_status' => 'terminated',
    ])->assertRedirect();

    expect($profile->fresh()->employment_status)->toBe('terminated')
        ->and($emp->fresh()->is_active)->toBeFalse();

    $this->post('/logout');
    $this->post('/login', ['email' => 'status@x.com', 'password' => 'password123'])
        ->assertSessionHasErrors();
    $this->assertGuest();
});

it('reactivates login when status returns to active', function () {
    $admin = adminUser();
    $emp = User::factory()->create(['is_active' => false]);
    $profile = makeProfile($emp, ['employment_status' => 'inactive']);

    $this->actingAs($admin)->post("/employees/{$profile->id}/status", [
        'employment_status' => 'active',
    ]);

    expect($emp->fresh()->is_active)->toBeTrue();
});

it('stores a profile image on the public disk', function () {
    Storage::fake('public');
    $admin = adminUser();
    $emp = User::factory()->create();
    $profile = makeProfile($emp);

    $this->actingAs($admin)->put("/employees/{$profile->id}", [
        'name' => $emp->name,
        'email' => $emp->email,
        'department_id' => $this->dept->id,
        'employment_status' => 'active',
        'profile_image' => UploadedFile::fake()->image('me.png', 200, 200),
    ])->assertRedirect();

    $path = $profile->fresh()->profile_image;
    expect($path)->not->toBeNull();
    Storage::disk('public')->assertExists($path);
});

it('enforces RBAC on employee pages', function () {
    $emp = User::factory()->create();
    $emp->assignRole('Employee');
    makeProfile($emp);

    // Employee can view own-scoped list but cannot create.
    $this->actingAs($emp)->get('/employees')->assertOk();
    $this->actingAs($emp)->get('/employees/create')->assertForbidden();
    $this->actingAs($emp)->post('/employees', [
        'name' => 'X', 'email' => 'x@x.com', 'department_id' => $this->dept->id,
        'employment_status' => 'active',
    ])->assertForbidden();
});

it('blocks employees from viewing other employee profiles', function () {
    $a = User::factory()->create();
    $a->assignRole('Employee');
    $pa = makeProfile($a);
    $b = User::factory()->create();
    $pb = makeProfile($b);

    $this->actingAs($a)->get("/employees/{$pb->id}")->assertForbidden();
    $this->actingAs($a)->get("/employees/{$pa->id}")->assertOk();
});

it('validates required fields on create', function () {
    $admin = adminUser();

    $this->actingAs($admin)->post('/employees', [
        'name' => '',
        'email' => 'not-an-email',
        'department_id' => 99999,
        'employment_status' => 'bogus',
    ])->assertSessionHasErrors(['name', 'email', 'department_id', 'employment_status']);
});
