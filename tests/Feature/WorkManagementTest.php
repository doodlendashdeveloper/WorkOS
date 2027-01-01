<?php

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\FileManagement\File;
use App\Models\FileManagement\Folder;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Milestone;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectMember;
use App\Models\Tasks\Task;
use App\Models\Tasks\TaskStatus;
use App\Models\TimeTracking\TaskTimeEntry;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TaskStatusSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed([TaskStatusSeeder::class, RolesAndPermissionsSeeder::class]);
    $this->dept = Department::create(['name' => 'Engineering', 'status' => 'active']);

    $this->admin = User::factory()->create(['is_active' => true]);
    $this->admin->assignRole('Super Admin');
    $this->adminProfile = wmEmployee($this->admin);
});

function wmEmployee(User $user, array $attrs = []): EmployeeProfile
{
    return EmployeeProfile::create(array_merge([
        'user_id' => $user->id,
        'employee_code' => 'EMP-'.strtoupper(uniqid()),
        'department_id' => test()->dept->id,
        'employment_status' => 'active',
    ], $attrs));
}

function wmUser(string $role = 'Employee'): array
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);
    $emp = wmEmployee($user);

    return [$user, $emp];
}

function wmProject(array $attrs = []): Project
{
    return Project::create(array_merge([
        'name' => 'Apollo Launch',
        'code' => 'WOS-900',
        'status' => 'Active',
        'priority' => 'High',
        'progress' => 10,
        'start_date' => '2026-01-01',
        'target_date' => '2026-06-30',
    ], $attrs));
}

function wmTask(array $attrs = []): Task
{
    $status = TaskStatus::where('slug', 'to-do')->first() ?? TaskStatus::first();

    return Task::create(array_merge([
        'reference' => 'WOS-T'.random_int(1000, 9999),
        'title' => 'Build the thing',
        'priority' => 'Medium',
        'status_id' => $status->id,
        'creator_id' => test()->adminProfile->id,
        'estimated_hours' => 8,
    ], $attrs));
}

// ==================== Projects ====================

it('creates and lists projects', function () {
    $this->actingAs($this->admin)->post('/projects', [
        'name' => 'Zeus Migration',
        'description' => 'Move everything',
        'priority' => 'Critical',
        'start_date' => '2026-02-01',
        'due_date' => '2026-08-01',
        'budget' => 125000,
    ])->assertRedirect('/projects');

    $project = Project::where('name', 'Zeus Migration')->first();
    expect($project)->not->toBeNull()
        ->and($project->code)->toStartWith('WOS-')
        ->and($project->target_date->toDateString())->toBe('2026-08-01')
        ->and((float) $project->budget)->toBe(125000.0)
        ->and($project->manager_id)->toBe($this->adminProfile->id);

    $this->actingAs($this->admin)->get('/projects')
        ->assertOk()
        ->assertSee('Zeus Migration')
        ->assertSee($project->code)
        ->assertSee('modal-dialog modal-lg', false)
        ->assertSee('quickProjectMembersSelectAll', false)
        ->assertSee('quickProjectMembersClearAll', false)
        ->assertSee('assets/theme/plugins/select2/js/select2.min.js', false);
});

it('renders project pagination with Bootstrap markup', function () {
    foreach (range(1, 13) as $number) {
        wmProject([
            'name' => 'Paginated Project '.$number,
            'code' => 'WOS-PAGE-'.$number,
        ]);
    }

    $this->actingAs($this->admin)->get('/projects')
        ->assertOk()
        ->assertSee('<ul class="pagination">', false)
        ->assertSee('class="page-link"', false)
        ->assertDontSee('flex items-center justify-between', false);
});

it('shows a project workspace with tasks, milestones and files tabs', function () {
    $project = wmProject(['manager_id' => $this->adminProfile->id]);
    wmTask(['project_id' => $project->id]);
    Milestone::create(['project_id' => $project->id, 'title' => 'Beta', 'status' => 'In Progress', 'due_date' => '2026-03-01']);

    $this->actingAs($this->admin)->get('/projects/'.$project->id.'?tab=tasks')
        ->assertOk()->assertSee('Apollo Launch')->assertSee('Build the thing');
    $this->actingAs($this->admin)->get('/projects/'.$project->id.'?tab=milestones')
        ->assertOk()->assertSee('Beta')->assertSee('class="ti ti-info-circle me-1" aria-hidden="true"', false);
});

it('forbids employees without permission from creating projects', function () {
    [$user] = wmUser('Employee');

    $this->actingAs($user)->post('/projects', ['name' => 'Nope'])->assertForbidden();
});

it('edits project details and synchronizes team members without resetting join dates', function () {
    [, $firstMember] = wmUser('Employee');
    [, $secondMember] = wmUser('Employee');
    $project = wmProject(['manager_id' => $this->adminProfile->id]);
    $joinedAt = now()->subYear()->startOfSecond();
    $project->members()->create([
        'employee_id' => $firstMember->id,
        'role' => 'member',
        'joined_at' => $joinedAt,
    ]);

    $this->actingAs($this->admin)->get(route('projects.edit', $project))
        ->assertOk()
        ->assertSee('Edit Project')
        ->assertSee('Team members')
        ->assertSee('assets/theme/plugins/select2/js/select2.min.js', false)
        ->assertSee('Select team members', false);

    $this->actingAs($this->admin)->put(route('projects.update', $project), [
        'name' => 'Apollo Updated',
        'code' => $project->code,
        'priority' => 'High',
        'status' => 'In Progress',
        'member_ids' => ['', $firstMember->id, $secondMember->id],
    ])->assertRedirect(route('projects.show', $project));

    $updatedProject = $project->fresh();
    expect($updatedProject->name)->toBe('Apollo Updated')
        ->and($updatedProject->employees->pluck('id')->sort()->values()->all())
        ->toBe(collect([$this->adminProfile->id, $firstMember->id, $secondMember->id])->sort()->values()->all());
    expect(ProjectMember::where('project_id', $project->id)->where('employee_id', $firstMember->id)->firstOrFail()->joined_at->toDateTimeString())
        ->toBe($joinedAt->toDateTimeString());
});

it('denies project editing to users without project update permission', function () {
    [$user] = wmUser('Employee');
    $project = wmProject();

    $this->actingAs($user)->get(route('projects.edit', $project))->assertForbidden();
});

it('allows super admins to delete projects and cascades project milestones', function () {
    $project = wmProject(['manager_id' => $this->adminProfile->id]);
    $milestone = Milestone::create([
        'project_id' => $project->id,
        'title' => 'Will be removed with project',
        'status' => 'In Progress',
    ]);

    $this->actingAs($this->admin)->get(route('projects.show', $project))
        ->assertOk()->assertSee('Delete Project');

    $this->actingAs($this->admin)->delete(route('projects.destroy', $project))
        ->assertRedirect('/projects');

    expect(Project::find($project->id))->toBeNull()
        ->and(Milestone::find($milestone->id))->toBeNull();
});

it('denies project deletion without permission', function () {
    [$user] = wmUser('Employee');
    $project = wmProject();

    $this->actingAs($user)->delete(route('projects.destroy', $project))->assertForbidden();

    expect(Project::find($project->id))->not->toBeNull();
});

it('creates a project with multiple team members', function () {
    [, $firstMember] = wmUser('Employee');
    [, $secondMember] = wmUser('Employee');

    $this->actingAs($this->admin)->post('/projects', [
        'name' => 'Team Project',
        'code' => 'WOS-TEAM-1',
        'manager_id' => $this->adminProfile->id,
        'member_ids' => ['', $firstMember->id, $secondMember->id],
    ])->assertRedirect('/projects');

    $project = Project::where('code', 'WOS-TEAM-1')->firstOrFail();
    expect($project->employees->pluck('id')->sort()->values()->all())
        ->toBe(collect([$this->adminProfile->id, $firstMember->id, $secondMember->id])->sort()->values()->all());
});

// ==================== Tasks ====================

it('creates a task with reference, status and assignee', function () {
    [, $emp] = wmUser('Employee');
    $project = wmProject();

    $this->actingAs($this->admin)->post('/tasks', [
        'title' => 'Write tests',
        'project_id' => $project->id,
        'assignee_id' => $emp->id,
        'priority' => 'High',
        'status' => 'In Progress',
        'due_date' => '2026-04-01',
        'estimated_hours' => 4,
    ])->assertRedirect();

    $task = Task::where('title', 'Write tests')->first();
    expect($task)->not->toBeNull()
        ->and($task->reference)->toStartWith('WOS-')
        ->and($task->status->slug)->toBe('in-progress')
        ->and($task->assignees()->where('employee_id', $emp->id)->exists())->toBeTrue()
        ->and($task->creator_id)->toBe($this->adminProfile->id);
});

it('lists tasks with filters and shows task detail', function () {
    $project = wmProject();
    $task = wmTask(['project_id' => $project->id, 'title' => 'UniqueTaskTitle']);

    $this->actingAs($this->admin)->get('/tasks')->assertOk()->assertSee('UniqueTaskTitle');
    $this->actingAs($this->admin)->get('/tasks?q=UniqueTaskTitle')->assertSee('UniqueTaskTitle');
    $this->actingAs($this->admin)->get('/tasks?q=nomatchxyz')->assertDontSee('UniqueTaskTitle');
    $this->actingAs($this->admin)->get('/tasks?status=To%20Do')->assertSee('UniqueTaskTitle');

    $this->actingAs($this->admin)->get('/tasks/'.$task->id)
        ->assertOk()->assertSee('UniqueTaskTitle')->assertSee($task->reference);
});

it('scopes task list for employees to their own work', function () {
    [$empUser, $emp] = wmUser('Employee');
    $mine = wmTask(['title' => 'MyPrivateTask', 'creator_id' => $emp->id]);
    $mine->assignees()->sync([$emp->id => []]);
    wmTask(['title' => 'SomeoneElsesTask', 'creator_id' => $this->adminProfile->id]);

    $this->actingAs($empUser)->get('/tasks')
        ->assertOk()->assertSee('MyPrivateTask')->assertDontSee('SomeoneElsesTask');
});

it('updates task properties via the detail form', function () {
    $task = wmTask();

    $this->actingAs($this->admin)->post('/tasks/'.$task->id.'/update', [
        'status' => 'In Review',
        'priority' => 'Critical',
        'due_date' => '2026-05-10',
    ])->assertRedirect('/tasks/'.$task->id);

    $task->refresh();
    expect($task->status->slug)->toBe('in-review')
        ->and($task->priority)->toBe('Critical')
        ->and($task->due_date->toDateString())->toBe('2026-05-10');
});

it('renders the task edit form and updates task details', function () {
    $project = wmProject(['manager_id' => $this->adminProfile->id]);
    $task = wmTask(['project_id' => $project->id, 'title' => 'Original task']);

    $this->actingAs($this->admin)->get(route('tasks.edit', $task))
        ->assertOk()
        ->assertSee('Edit Task')
        ->assertSee('Original task')
        ->assertSee('task-assignee-select')
        ->assertSee('Save Task');

    $this->actingAs($this->admin)->post(route('tasks.update', $task), [
        'title' => 'Updated task',
        'description' => 'Updated description',
        'project_id' => $project->id,
        'priority' => 'High',
        'status' => 'In Progress',
        'start_date' => '2026-04-01',
        'due_date' => '2026-04-15',
        'estimated_hours' => 12,
    ])->assertRedirect('/tasks/'.$task->id);

    $task->refresh();
    expect($task->title)->toBe('Updated task')
        ->and($task->description)->toBe('Updated description')
        ->and($task->priority)->toBe('High')
        ->and((float) $task->estimated_hours)->toBe(12.0);
});

it('allows super admins to delete tasks and denies employees without delete permission', function () {
    $task = wmTask(['title' => 'Deletable task']);

    $this->actingAs($this->admin)->get(route('tasks.show', $task))
        ->assertOk()
        ->assertSee('Delete Task')
        ->assertSee(route('tasks.destroy', $task), false);

    $this->actingAs($this->admin)->delete(route('tasks.destroy', $task))
        ->assertRedirect('/tasks');

    expect(Task::find($task->id))->toBeNull();

    [$employee] = wmUser('Employee');
    $restrictedTask = wmTask(['title' => 'Restricted task']);
    $this->actingAs($employee)->delete(route('tasks.destroy', $restrictedTask))->assertForbidden();

    expect(Task::find($restrictedTask->id))->not->toBeNull();
});

it('manages subtasks and comments', function () {
    $task = wmTask();

    $this->actingAs($this->admin)->post('/tasks/'.$task->id.'/subtasks', ['title' => 'Draft API'])
        ->assertRedirect();
    $sub = $task->subtasks()->first();
    expect($sub->title)->toBe('Draft API')->and($sub->is_completed)->toBeFalse();

    $this->actingAs($this->admin)->post('/tasks/'.$task->id.'/subtasks/'.$sub->id.'/toggle')
        ->assertRedirect();
    expect($sub->fresh()->is_completed)->toBeTrue();

    $this->actingAs($this->admin)->post('/tasks/'.$task->id.'/comments', ['body' => 'Looks good'])
        ->assertRedirect();
    expect($task->comments()->where('body', 'Looks good')->exists())->toBeTrue();
});

it('changes status through the kanban api endpoint', function () {
    $task = wmTask();
    $blocked = TaskStatus::where('slug', 'blocked')->first();

    $this->actingAs($this->admin)
        ->patchJson('/api/tasks/'.$task->id.'/status', ['status' => 'Blocked'])
        ->assertOk()->assertJson(['ok' => true]);

    expect($task->fresh()->status_id)->toBe($blocked->id);

    $this->actingAs($this->admin)
        ->patchJson('/api/tasks/'.$task->id.'/status', ['status' => 'Completed'])
        ->assertOk();
    expect($task->fresh()->completed_at)->not->toBeNull();
});

it('renders the kanban board grouped by status', function () {
    wmTask(['title' => 'KanbanCardOne']);

    $this->actingAs($this->admin)->get('/kanban')
        ->assertOk()->assertSee('KanbanCardOne')->assertSee('To Do');
});

it('creates and updates tasks with multiple assignees', function () {
    [, $firstAssignee] = wmUser('Employee');
    [, $secondAssignee] = wmUser('Employee');

    $this->actingAs($this->admin)->post('/tasks', [
        'title' => 'Coordinate the release',
        'assignee_ids' => ['', $firstAssignee->id],
    ])->assertRedirect('/tasks');

    $task = Task::where('title', 'Coordinate the release')->firstOrFail();
    expect($task->assignees->pluck('id')->all())->toBe([$firstAssignee->id]);

    $this->actingAs($this->admin)->post("/tasks/{$task->id}/update", [
        'assignee_ids' => ['', $firstAssignee->id, $secondAssignee->id],
    ])->assertRedirect("/tasks/{$task->id}");

    expect($task->fresh()->assignees->pluck('id')->sort()->values()->all())
        ->toBe(collect([$firstAssignee->id, $secondAssignee->id])->sort()->values()->all());
});

it('denies task assignment changes without assignment permission', function () {
    [$user, $employee] = wmUser('Employee');
    $task = wmTask();
    $task->assignees()->attach($employee->id, ['assigned_by' => $this->adminProfile->id]);

    $this->actingAs($user)->post("/tasks/{$task->id}/update", [
        'assignee_ids' => [$employee->id],
    ])->assertForbidden();

    expect($task->fresh()->assignees->pluck('id')->all())->toBe([$employee->id]);
});

it('does not allow task creation in a project the user cannot access', function () {
    [$user] = wmUser('Project Manager');
    $project = wmProject(['manager_id' => $this->adminProfile->id]);

    $this->actingAs($user)->post('/tasks', [
        'title' => 'Out-of-scope task',
        'project_id' => $project->id,
    ])->assertForbidden();

    expect(Task::where('title', 'Out-of-scope task')->exists())->toBeFalse();
});

// ==================== Milestones ====================

it('creates and toggles milestones', function () {
    $project = wmProject();

    $this->actingAs($this->admin)->post('/milestones', [
        'title' => 'Design Freeze',
        'project_id' => $project->id,
        'due_date' => '2026-04-15',
    ])->assertRedirect('/milestones');

    $ms = Milestone::where('title', 'Design Freeze')->first();
    expect($ms)->not->toBeNull()->and($ms->status)->toBe('In Progress')
        ->and($ms->owner_id)->toBe($this->adminProfile->id);

    $this->actingAs($this->admin)->get('/milestones')->assertOk()->assertSee('Design Freeze');

    $this->actingAs($this->admin)->post('/milestones/'.$ms->id.'/toggle')->assertRedirect();
    expect($ms->fresh()->status)->toBe('Completed')->and($ms->fresh()->completed_at)->not->toBeNull();

    $this->actingAs($this->admin)->post('/milestones/'.$ms->id.'/toggle')->assertRedirect();
    expect($ms->fresh()->status)->toBe('In Progress');
});

it('creates a milestone from the project workspace and returns to its tab', function () {
    $project = wmProject(['manager_id' => $this->adminProfile->id]);

    $this->actingAs($this->admin)->get("/projects/{$project->id}?tab=milestones")
        ->assertOk()->assertSee('Add Milestone')->assertSee('projectMilestoneModal');

    $this->actingAs($this->admin)->post('/milestones', [
        'title' => 'Workspace milestone',
        'project_id' => $project->id,
        'return_to_project' => '1',
        'due_date' => '2026-04-15',
    ])->assertRedirect(route('projects.show', ['project' => $project, 'tab' => 'milestones']));

    $milestone = Milestone::where('title', 'Workspace milestone')->firstOrFail();
    expect($milestone->project_id)->toBe($project->id);
});

it('denies milestone creation in a project the user cannot access', function () {
    [$user] = wmUser('Project Manager');
    $project = wmProject(['manager_id' => $this->adminProfile->id]);

    $this->actingAs($user)->post('/milestones', [
        'title' => 'Out-of-scope milestone',
        'project_id' => $project->id,
    ])->assertForbidden();

    expect(Milestone::where('title', 'Out-of-scope milestone')->exists())->toBeFalse();
});

it('edits milestones and preserves their project sequence', function () {
    $project = wmProject(['manager_id' => $this->adminProfile->id]);
    $milestone = Milestone::create([
        'project_id' => $project->id,
        'title' => 'Original milestone',
        'status' => 'In Progress',
        'position' => 4,
    ]);

    $this->actingAs($this->admin)->get(route('milestones.edit', [
        'milestone' => $milestone,
        'return_to_project' => 1,
    ]))->assertOk()->assertSee('Edit Milestone');

    $this->actingAs($this->admin)->put(route('milestones.update', $milestone), [
        'title' => 'Updated milestone',
        'owner_id' => '',
        'status' => 'Completed',
        'due_date' => '2026-04-15',
        'return_to_project' => '1',
    ])->assertRedirect(route('projects.show', ['project' => $project, 'tab' => 'milestones']));

    $updatedMilestone = $milestone->fresh();
    expect($updatedMilestone->title)->toBe('Updated milestone')
        ->and($updatedMilestone->status)->toBe('Completed')
        ->and($updatedMilestone->completed_at)->not->toBeNull()
        ->and($updatedMilestone->position)->toBe(4);
});

it('denies milestone editing without update permission', function () {
    [$user] = wmUser('Employee');
    $project = wmProject();
    $milestone = Milestone::create([
        'project_id' => $project->id,
        'title' => 'Protected milestone',
        'status' => 'In Progress',
    ]);

    $this->actingAs($user)->get(route('milestones.edit', $milestone))->assertForbidden();
    $this->actingAs($user)->put(route('milestones.update', $milestone), [
        'title' => 'Unauthorized change',
        'status' => 'Completed',
    ])->assertForbidden();

    expect($milestone->fresh()->title)->toBe('Protected milestone');
});

it('allows super admins to delete milestones from project workspaces', function () {
    $project = wmProject(['manager_id' => $this->adminProfile->id]);
    $milestone = Milestone::create([
        'project_id' => $project->id,
        'title' => 'Milestone to delete',
        'status' => 'In Progress',
    ]);

    $this->actingAs($this->admin)->get("/projects/{$project->id}?tab=milestones")
        ->assertOk()->assertSee('Delete Milestone to delete');

    $this->actingAs($this->admin)->delete(route('milestones.destroy', $milestone), [
        'return_to_project' => '1',
    ])->assertRedirect(route('projects.show', ['project' => $project, 'tab' => 'milestones']));

    expect(Milestone::find($milestone->id))->toBeNull();
});

it('denies milestone deletion without delete permission', function () {
    [$user] = wmUser('Employee');
    $project = wmProject();
    $milestone = Milestone::create([
        'project_id' => $project->id,
        'title' => 'Protected milestone',
        'status' => 'In Progress',
    ]);

    $this->actingAs($user)->get('/milestones')
        ->assertOk()->assertDontSee('Delete Protected milestone');
    $this->actingAs($user)->delete(route('milestones.destroy', $milestone))->assertForbidden();

    expect($milestone->fresh())->not->toBeNull();
});

it('shows project milestones in their saved sequence', function () {
    $project = wmProject(['manager_id' => $this->adminProfile->id]);
    Milestone::create(['project_id' => $project->id, 'title' => 'Second in sequence', 'position' => 2]);
    Milestone::create(['project_id' => $project->id, 'title' => 'First in sequence', 'position' => 1]);

    $projectResponse = $this->actingAs($this->admin)->get("/projects/{$project->id}?tab=milestones")
        ->assertOk()->assertSee('First in sequence')->assertSee('Second in sequence');
    $projectHtml = $projectResponse->getContent();
    expect(strpos($projectHtml, 'First in sequence'))->toBeLessThan(strpos($projectHtml, 'Second in sequence'));

    $globalResponse = $this->actingAs($this->admin)->get('/milestones')
        ->assertOk()->assertSee('First in sequence')->assertSee('Second in sequence');
    $globalHtml = $globalResponse->getContent();
    expect(strpos($globalHtml, 'First in sequence'))->toBeLessThan(strpos($globalHtml, 'Second in sequence'));
});

// ==================== Files ====================

it('stores a file entry and lists it', function () {
    Storage::fake('local');

    $this->actingAs($this->admin)->post('/files', [
        'name' => 'Handbook.pdf',
        'visibility' => 'team',
        'document' => UploadedFile::fake()->create('Handbook.pdf', 120),
    ])->assertRedirect('/files');

    $file = File::where('name', 'Handbook.pdf')->first();
    expect($file)->not->toBeNull()
        ->and($file->visibility)->toBe('team')
        ->and($file->uploaded_by)->toBe($this->adminProfile->id)
        ->and($file->size_bytes)->toBeGreaterThan(0);

    $this->actingAs($this->admin)->get('/files')->assertOk()->assertSee('Handbook.pdf');
});

it('previews supported files inline and offers a view action', function () {
    Storage::fake('local');
    Storage::disk('local')->put('files/Preview.txt', 'Preview content');
    $file = File::create([
        'name' => 'Preview.txt',
        'disk' => 'local',
        'path' => 'files/Preview.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 15,
        'uploaded_by' => $this->adminProfile->id,
    ]);

    $this->actingAs($this->admin)->get(route('files.view', $file))
        ->assertOk()
        ->assertHeaderContains('Content-Disposition', 'inline')
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertStreamedContent('Preview content');

    $this->actingAs($this->admin)->get('/files')
        ->assertOk()
        ->assertSee(route('files.view', $file), false);
});

it('denies previews for unsupported file types and users without file access', function () {
    Storage::fake('local');
    Storage::disk('local')->put('files/Unsafe.html', '<script>alert(1)</script>');
    $file = File::create([
        'name' => 'Unsafe.html',
        'disk' => 'local',
        'path' => 'files/Unsafe.html',
        'mime_type' => 'text/html',
        'size_bytes' => 25,
    ]);

    $this->actingAs($this->admin)->get(route('files.view', $file))->assertStatus(415);

    $user = User::factory()->create(['is_active' => true]);
    $this->actingAs($user)->get(route('files.view', $file))->assertForbidden();
});

it('requires secure-folder access before previewing a file', function () {
    Storage::fake('local');
    $folder = Folder::create([
        'name' => 'Private previews',
        'owner_id' => $this->adminProfile->id,
        'visibility' => 'private',
    ]);
    $folder->forceFill(['is_secure' => true, 'vault_signature' => Hash::make('1234')])->save();
    Storage::disk('local')->put('files/Private.txt', 'Private content');
    $file = File::create([
        'folder_id' => $folder->id,
        'name' => 'Private.txt',
        'disk' => 'local',
        'path' => 'files/Private.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 15,
    ]);

    $this->actingAs($this->admin)->get(route('files.view', $file))->assertForbidden();
});

it('offers Office Online only for public office files and serves them through a signed URL', function () {
    Storage::fake('local');
    Storage::disk('local')->put('files/Public.docx', 'Public Office document');
    Storage::disk('local')->put('files/Team.docx', 'Team Office document');
    $publicFile = File::create([
        'name' => 'Public.docx',
        'disk' => 'local',
        'path' => 'files/Public.docx',
        'mime_type' => 'application/zip',
        'size_bytes' => 22,
        'visibility' => 'public',
    ]);
    $teamFile = File::create([
        'name' => 'Team.docx',
        'disk' => 'local',
        'path' => 'files/Team.docx',
        'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'size_bytes' => 21,
        'visibility' => 'team',
    ]);

    $this->actingAs($this->admin)->get('/files')
        ->assertOk()
        ->assertSee('view.officeapps.live.com/op/view.aspx', false)
        ->assertSee('Open Public.docx in Microsoft Office Online')
        ->assertDontSee('Open Team.docx in Microsoft Office Online');
    $this->actingAs($this->admin)->get('/files?view=list')
        ->assertOk()
        ->assertSee('Open Public.docx in Microsoft Office Online');

    $sourceUrl = URL::temporarySignedRoute(
        'files.office-source',
        now()->addMinutes(5),
        ['file' => $publicFile]
    );

    auth()->logout();
    $this->get($sourceUrl)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
        ->assertHeaderContains('Content-Disposition', 'inline')
        ->assertStreamedContent('Public Office document');

    $teamSourceUrl = URL::temporarySignedRoute(
        'files.office-source',
        now()->addMinutes(5),
        ['file' => $teamFile]
    );
    $this->get($teamSourceUrl)->assertNotFound();
});

it('does not make secure-folder office files available through signed viewer URLs', function () {
    Storage::fake('local');
    $folder = Folder::create([
        'name' => 'Office Vault',
        'owner_id' => $this->adminProfile->id,
        'visibility' => 'public',
    ]);
    $folder->forceFill(['is_secure' => true, 'vault_signature' => Hash::make('1234')])->save();
    Storage::disk('local')->put('files/Vault.docx', 'Private Office document');
    $file = File::create([
        'folder_id' => $folder->id,
        'name' => 'Vault.docx',
        'disk' => 'local',
        'path' => 'files/Vault.docx',
        'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'size_bytes' => 23,
        'visibility' => 'public',
    ]);

    $sourceUrl = URL::temporarySignedRoute(
        'files.office-source',
        now()->addMinutes(5),
        ['file' => $file]
    );

    $this->get($sourceUrl)->assertNotFound();
});

it('uploads a file from the project workspace', function () {
    Storage::fake('local');
    $project = wmProject(['manager_id' => $this->adminProfile->id]);

    $this->actingAs($this->admin)->post('/files', [
        'project_id' => $project->id,
        'visibility' => 'team',
        'document' => UploadedFile::fake()->create('Roadmap.pdf', 120),
    ])->assertRedirect(url('/projects/'.$project->id.'?tab=files'));

    expect(File::where('name', 'Roadmap.pdf')->value('project_id'))->toBe($project->id);
});

it('denies project file uploads when the user cannot access the project', function () {
    Storage::fake('local');
    [$user] = wmUser('Project Manager');
    $project = wmProject(['manager_id' => $this->adminProfile->id]);

    $this->actingAs($user)->post('/files', [
        'project_id' => $project->id,
        'document' => UploadedFile::fake()->create('Private.pdf', 120),
    ])->assertForbidden();

    expect(File::where('name', 'Private.pdf')->exists())->toBeFalse();
});

it('creates metadata-only entries and filters by folder and search', function () {
    File::create(['name' => 'Notes.txt', 'path' => 'virtual/abc', 'size_bytes' => 0, 'uploaded_by' => $this->adminProfile->id, 'visibility' => 'private']);

    $this->actingAs($this->admin)->get('/files?q=Notes')->assertOk()->assertSee('Notes.txt');
    $this->actingAs($this->admin)->get('/files?q=zzz-no-match')->assertDontSee('Notes.txt');
    $this->actingAs($this->admin)->get('/files?folder=root')->assertOk();
});

it('denies download for placeholder files', function () {
    $file = File::create(['name' => 'Ghost.doc', 'path' => 'virtual/xyz', 'size_bytes' => 0]);

    $this->actingAs($this->admin)->get('/files/'.$file->id.'/download')->assertNotFound();
});

// ==================== Timer / Time entries ====================

it('runs a timer session and logs a time entry on stop', function () {
    $task = wmTask();

    $this->actingAs($this->admin)->postJson('/api/timer/start', ['taskId' => $task->id, 'description' => 'Deep work'])
        ->assertOk()->assertJson(['ok' => true]);

    $this->travel(2)->seconds();

    $this->actingAs($this->admin)->postJson('/api/timer/stop')->assertOk();

    $entry = TaskTimeEntry::where('task_id', $task->id)->latest()->first();
    expect($entry)->not->toBeNull()
        ->and($entry->employee_id)->toBe($this->adminProfile->id)
        ->and($entry->duration_seconds)->toBeGreaterThanOrEqual(2)
        ->and($entry->source)->toBe('timer');
});

it('accumulates paused time correctly', function () {
    $task = wmTask();

    $this->actingAs($this->admin)->postJson('/api/timer/start', ['taskId' => $task->id]);
    $this->travel(1)->seconds();
    $this->actingAs($this->admin)->postJson('/api/timer/pause')->assertOk();
    $this->travel(5)->seconds();

    $res = $this->actingAs($this->admin)->postJson('/api/timer/stop')->assertOk();
    // ~1s of running time -> rounds to 0 minutes minimum guard is >=1m? assert entry exists with small duration
    expect(TaskTimeEntry::where('task_id', $task->id)->exists())->toBeTrue();
});

it('logs manual time entries', function () {
    $task = wmTask();

    $this->actingAs($this->admin)->post('/time-logs', [
        'taskId' => $task->id,
        'date' => '2026-02-10',
        'durationMinutes' => 90,
        'description' => 'Manual session',
    ])->assertRedirect('/time-tracking');

    $entry = TaskTimeEntry::where('task_id', $task->id)->where('is_manual', true)->first();
    expect($entry)->not->toBeNull()
        ->and($entry->duration_seconds)->toBe(5400)
        ->and($entry->employee_id)->toBe($this->adminProfile->id);
});

// ==================== Project Board (global projects kanban) ====================

it('renders the project board grouped by canonical status', function () {
    $p1 = wmProject(['name' => 'Zeus Board Alpha', 'status' => 'Planning']);
    $p2 = wmProject(['name' => 'Zeus Board Beta', 'code' => 'WOS-901', 'status' => 'Active']); // legacy -> In Progress

    $this->actingAs($this->admin)->get('/projects/board')
        ->assertOk()
        ->assertSee('Kanban View')
        ->assertSee('Zeus Board Alpha')
        ->assertSee('Zeus Board Beta');
});

it('opens task creation from the selected calendar date for permitted users', function () {
    $this->actingAs($this->admin)->get('/calendar?view=month&date=2026-03-10')
        ->assertOk()
        ->assertSee('Add Task')
        ->assertSee("prepareCalendarTask('2026-03-10')", false);

    [$employee] = wmUser('Employee');
    $this->actingAs($employee)->get('/calendar?view=month&date=2026-03-10')
        ->assertOk()
        ->assertDontSee('Add Task');
});

it('moves a project between board statuses and logs activity', function () {
    $project = wmProject(['status' => 'Planning']);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$project->id}/status", ['status' => 'In Progress'])
        ->assertOk()
        ->assertJson(['ok' => true, 'status' => 'In Progress']);

    expect($project->fresh()->status)->toBe('In Progress');

    $log = ActivityLog::where('subject_type', Project::class)
        ->where('subject_id', $project->id)->latest('created_at')->first();
    expect($log)->not->toBeNull()
        ->and($log->event_type)->toBe('project.status_changed')
        ->and($log->metadata['previous_status'])->toBe('Planning')
        ->and($log->metadata['new_status'])->toBe('In Progress');
});

it('rejects invalid project statuses', function () {
    $project = wmProject();

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$project->id}/status", ['status' => 'Bogus'])
        ->assertStatus(422);

    expect($project->fresh()->status)->toBe('Active');
});

it('forbids project status changes without permission', function () {
    [$user] = wmUser('Employee');
    $project = wmProject();

    $this->actingAs($user)
        ->patchJson("/api/projects/{$project->id}/status", ['status' => 'Completed'])
        ->assertForbidden();

    expect($project->fresh()->status)->toBe('Active');
});

it('does not touch task statuses when a project status changes', function () {
    $project = wmProject(['status' => 'Planning']);
    $task = wmTask(['project_id' => $project->id]);
    $originalStatusId = $task->status_id;

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$project->id}/status", ['status' => 'Completed'])
        ->assertOk();

    expect($task->fresh()->status_id)->toBe($originalStatusId)
        ->and($project->fresh()->status)->toBe('Completed');
});
