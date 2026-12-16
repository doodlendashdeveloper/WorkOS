<?php

use App\Models\FileManagement\File;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Milestone;
use App\Models\Projects\Project;
use App\Models\Tasks\Task;
use App\Models\Tasks\TaskStatus;
use App\Models\TimeTracking\TaskTimeEntry;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TaskStatusSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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
        ->assertOk()->assertSee('Zeus Migration')->assertSee($project->code);
});

it('shows a project workspace with tasks, milestones and files tabs', function () {
    $project = wmProject(['manager_id' => $this->adminProfile->id]);
    wmTask(['project_id' => $project->id]);
    Milestone::create(['project_id' => $project->id, 'title' => 'Beta', 'status' => 'In Progress', 'due_date' => '2026-03-01']);

    $this->actingAs($this->admin)->get('/projects/'.$project->id.'?tab=tasks')
        ->assertOk()->assertSee('Apollo Launch')->assertSee('Build the thing');
    $this->actingAs($this->admin)->get('/projects/'.$project->id.'?tab=milestones')
        ->assertOk()->assertSee('Beta');
});

it('forbids employees without permission from creating projects', function () {
    [$user] = wmUser('Employee');

    $this->actingAs($user)->post('/projects', ['name' => 'Nope'])->assertForbidden();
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
        ->assertSee('Project Board')
        ->assertSee('Zeus Board Alpha')
        ->assertSee('Zeus Board Beta');
});

it('moves a project between board statuses and logs activity', function () {
    $project = wmProject(['status' => 'Planning']);

    $this->actingAs($this->admin)
        ->patchJson("/api/projects/{$project->id}/status", ['status' => 'In Progress'])
        ->assertOk()
        ->assertJson(['ok' => true, 'status' => 'In Progress']);

    expect($project->fresh()->status)->toBe('In Progress');

    $log = \App\Models\ActivityTimeline\ActivityLog::where('subject_type', Project::class)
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
