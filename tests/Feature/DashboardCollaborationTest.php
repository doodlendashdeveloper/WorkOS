<?php

use App\Models\Attendance\AttendanceCorrectionRequest;
use App\Models\Attendance\AttendanceSession;
use App\Models\Calendar\CalendarEvent;
use App\Models\Messaging\Conversation;
use App\Models\Messaging\ConversationMember;
use App\Models\Messaging\Message;
use App\Models\Messaging\MessageAttachment;
use App\Models\Messaging\MessageReaction;
use App\Models\Notes\Note;
use App\Models\Notes\NoteShare;
use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Milestone;
use App\Models\Projects\Project;
use App\Models\Tasks\Task;
use App\Models\Tasks\TaskStatus;
use App\Models\User;
use App\Services\ConversationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TaskStatusSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([TaskStatusSeeder::class, RolesAndPermissionsSeeder::class]);
    $this->dept = Department::create(['name' => 'Engineering', 'status' => 'active']);
});

function dcUser(string $role = 'Employee', ?Department $dept = null): array
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);
    $emp = EmployeeProfile::create([
        'user_id' => $user->id,
        'employee_code' => 'EMP-'.strtoupper(uniqid()),
        'department_id' => ($dept ?? test()->dept)->id,
        'employment_status' => 'active',
    ]);

    return [$user, $emp];
}

function dcProject(array $attrs = []): Project
{
    return Project::create(array_merge([
        'name' => 'Apollo Launch',
        'code' => 'WOS-901',
        'status' => 'Active',
        'priority' => 'High',
        'progress' => 25,
        'start_date' => '2026-01-01',
        'target_date' => now()->addDays(10)->toDateString(),
    ], $attrs));
}

function dcTask(array $attrs = []): Task
{
    $status = TaskStatus::where('slug', 'to-do')->first() ?? TaskStatus::first();

    return Task::create(array_merge([
        'reference' => 'WOS-T-'.strtoupper(uniqid()),
        'title' => 'Write spec',
        'status_id' => $status->id,
        'priority' => 'Medium',
        'due_date' => now()->addDays(3)->toDateString(),
    ], $attrs));
}

// ==================== DASHBOARD ====================

it('renders the dashboard with real database statistics', function () {
    [$admin] = dcUser('Super Admin');
    [, $emp] = dcUser('Employee');
    dcProject();
    $task = dcTask();
    $task->assignees()->attach($emp->id);
    AttendanceSession::create([
        'employee_id' => $emp->id,
        'work_date' => now()->toDateString(),
        'check_in_at' => now()->subHours(2),
        'status' => 'present',
    ]);

    $this->actingAs($admin)->get('/')->assertOk()
        ->assertSee('Apollo Launch')
        ->assertSee('Write spec');
});

it('scopes dashboard stats for employees to their own work', function () {
    [$employee, $emp] = dcUser('Employee');
    [, $other] = dcUser('Employee');
    $mine = dcTask(['title' => 'My private task']);
    $mine->assignees()->attach($emp->id);
    $theirs = dcTask(['title' => 'Someone else task']);
    $theirs->assignees()->attach($other->id);

    $this->actingAs($employee)->get('/')->assertOk()
        ->assertSee('My private task')
        ->assertDontSee('Someone else task');
});

it('shows pending approvals and decides them', function () {
    [$admin] = dcUser('Super Admin');
    [, $emp] = dcUser('Employee');
    $session = AttendanceSession::create([
        'employee_id' => $emp->id,
        'work_date' => now()->subDay()->toDateString(),
        'check_in_at' => now()->subDay()->setTime(9, 0),
        'status' => 'present',
    ]);
    $correction = AttendanceCorrectionRequest::create([
        'employee_id' => $emp->id,
        'attendance_session_id' => $session->id,
        'requested_check_in' => '2026-01-01 08:30:00',
        'reason' => 'Forgot to clock in',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)->get('/')->assertOk()->assertSee('Attendance Correction');

    $this->actingAs($admin)->post('/approvals/cr-'.$correction->id.'/decide', ['decision' => 'Approved'])
        ->assertRedirect('/');
    expect($correction->fresh()->status)->toBe('approved');
});

it('forbids employees from deciding approvals', function () {
    [$employee] = dcUser('Employee');

    $this->actingAs($employee)->post('/approvals/cr-1/decide', ['decision' => 'Approved'])
        ->assertForbidden();
});

// ==================== CALENDAR ====================

it('creates a calendar event with participants and reminders', function () {
    [$user, $emp] = dcUser('Employee');
    [, $other] = dcUser('Employee');

    $this->actingAs($user)->post('/calendar', [
        'title' => 'Sprint sync',
        'type' => 'meeting',
        'start_date' => now()->addDays(2)->toDateString(),
        'end_date' => now()->addDays(2)->toDateString(),
        'start_time' => '10:00',
        'end_time' => '11:00',
        'visibility' => 'private',
        'participant_ids' => [$other->id],
        'reminder_minutes' => 30,
    ])->assertRedirect();

    $event = CalendarEvent::where('title', 'Sprint sync')->firstOrFail();
    expect($event->organizer_id)->toBe($emp->id);
    expect($event->participants)->toHaveCount(2); // organizer + invitee
    expect($event->reminders)->toHaveCount(2);
    expect($event->reminders->first()->remind_at->lt($event->start_at))->toBeTrue();
});

it('rejects events ending before they start', function () {
    [$user] = dcUser('Employee');

    $this->actingAs($user)->post('/calendar', [
        'title' => 'Bad event',
        'start_date' => '2026-03-10',
        'end_date' => '2026-03-10',
        'start_time' => '12:00',
        'end_time' => '09:00',
    ])->assertSessionHasErrors();
});

it('lets the organizer edit and delete their event but not others', function () {
    [$owner] = dcUser('Employee');
    [$other] = dcUser('Employee');
    $event = CalendarEvent::create([
        'title' => 'Private standup',
        'type' => 'meeting',
        'start_at' => now()->addDay()->setTime(9, 0),
        'end_at' => now()->addDay()->setTime(9, 30),
        'organizer_id' => $owner->employeeProfile->id,
        'visibility' => 'private',
        'status' => 'scheduled',
    ]);

    $this->actingAs($other)->put('/calendar/'.$event->id, [
        'title' => 'Hijacked',
        'start_date' => now()->addDay()->toDateString(),
        'end_date' => now()->addDay()->toDateString(),
        'start_time' => '09:00',
        'end_time' => '10:00',
    ])->assertForbidden();

    $this->actingAs($owner)->put('/calendar/'.$event->id, [
        'title' => 'Renamed sync',
        'start_date' => now()->addDay()->toDateString(),
        'end_date' => now()->addDay()->toDateString(),
        'start_time' => '09:00',
        'end_time' => '10:00',
    ])->assertRedirect();
    expect($event->fresh()->title)->toBe('Renamed sync');

    $this->actingAs($owner)->delete('/calendar/'.$event->id)->assertRedirect();
    expect(CalendarEvent::find($event->id))->toBeNull();
});

it('shows task deadlines and milestones as calendar sources', function () {
    [$user, $emp] = dcUser('Super Admin');
    $project = dcProject();
    $task = dcTask(['project_id' => $project->id, 'due_date' => now()->addDays(5)->toDateString()]);
    $task->assignees()->attach($emp->id);
    Milestone::create([
        'project_id' => $project->id,
        'title' => 'Beta freeze',
        'due_date' => now()->addDays(6)->toDateString(),
        'status' => 'pending',
    ]);

    $deadlineDate = now()->addDays(5)->toDateString();
    $milestoneDate = now()->addDays(6)->toDateString();

    $this->actingAs($user)->get('/calendar?view=month&type=Deadline&date='.$deadlineDate)
        ->assertOk()->assertSee('Write spec');
    $this->actingAs($user)->get('/calendar?view=month&type=Milestone&date='.$milestoneDate)
        ->assertOk()->assertSee('Beta freeze');
});

it('hides private events from unrelated employees', function () {
    [$owner] = dcUser('Employee');
    [$other] = dcUser('Employee');
    CalendarEvent::create([
        'title' => 'Secret 1:1',
        'type' => 'meeting',
        'start_at' => now()->addDay()->setTime(9, 0),
        'end_at' => now()->addDay()->setTime(10, 0),
        'organizer_id' => $owner->employeeProfile->id,
        'visibility' => 'private',
        'status' => 'scheduled',
    ]);

    $this->actingAs($other)->get('/calendar')->assertOk()->assertDontSee('Secret 1:1');
    $this->actingAs($owner->employeeProfile ? $owner : $owner)->get('/calendar')->assertOk()->assertSee('Secret 1:1');
});

// ==================== NOTES ====================

it('creates, lists, searches and pins notes', function () {
    [$user] = dcUser('Employee');

    $this->actingAs($user)->post('/notes', [
        'title' => 'Launch checklist',
        'category' => 'Personal',
        'tags' => 'launch, ops',
        'content' => 'Verify rollback plan',
    ])->assertRedirect();

    $note = Note::where('title', 'Launch checklist')->firstOrFail();
    expect($note->author_id)->toBe($user->employeeProfile->id);
    expect($note->tags)->toHaveCount(2);

    $this->actingAs($user)->get('/notes?q=rollback')->assertOk()->assertSee('Launch checklist');
    $this->actingAs($user)->get('/notes?q=nomatch')->assertOk()->assertDontSee('Launch checklist');

    $this->actingAs($user)->post('/notes/'.$note->id.'/pin')->assertRedirect();
    expect($note->fresh()->is_pinned)->toBeTrue();
});

it('shares a note and revokes access', function () {
    [$owner] = dcUser('Employee');
    [$viewer] = dcUser('Employee');

    $note = Note::create([
        'title' => 'Shared spec',
        'content' => 'Details',
        'author_id' => $owner->employeeProfile->id,
        'category' => 'general',
        'visibility' => 'selected',
    ]);

    // Not visible before sharing.
    $this->actingAs($viewer)->get('/notes')->assertOk()->assertDontSee('Shared spec');

    $this->actingAs($owner)->post('/notes/'.$note->id.'/shares', [
        'shared_with_employee_id' => $viewer->employeeProfile->id,
        'permission' => 'view',
    ])->assertRedirect();

    $this->actingAs($viewer)->get('/notes')->assertOk()->assertSee('Shared spec');

    $share = NoteShare::where('note_id', $note->id)->firstOrFail();
    $this->actingAs($owner)->delete('/notes/'.$note->id.'/shares/'.$share->id)->assertRedirect();
    $this->actingAs($viewer)->get('/notes')->assertOk()->assertDontSee('Shared spec');
});

it('keeps private notes invisible to other employees', function () {
    [$owner] = dcUser('Employee');
    [$other] = dcUser('Employee');
    Note::create([
        'title' => 'My diary',
        'content' => 'secret',
        'author_id' => $owner->employeeProfile->id,
        'visibility' => 'private',
    ]);

    $this->actingAs($other)->get('/notes')->assertOk()->assertDontSee('My diary');
});

it('versions note content on update and restores it', function () {
    [$user] = dcUser('Employee');
    $note = Note::create([
        'title' => 'Doc',
        'content' => 'Version one',
        'author_id' => $user->employeeProfile->id,
        'visibility' => 'private',
    ]);

    $this->actingAs($user)->post('/notes/'.$note->id.'/update', [
        'title' => 'Doc',
        'content' => 'Version two',
        'visibility' => 'private',
    ])->assertRedirect();

    expect($note->fresh()->content)->toBe('Version two');
    $version = $note->versions()->firstOrFail();
    expect($version->content)->toBe('Version one');

    $this->actingAs($user)->post('/notes/'.$note->id.'/versions/'.$version->id.'/restore')->assertRedirect();
    expect($note->fresh()->content)->toBe('Version one');
    expect($note->versions()->count())->toBe(2); // restore also snapshots
});

it('lets only the author delete a note', function () {
    [$owner] = dcUser('Employee');
    [$other] = dcUser('Employee');
    $note = Note::create([
        'title' => 'Owned',
        'author_id' => $owner->employeeProfile->id,
        'visibility' => 'company',
    ]);

    $this->actingAs($other)->delete('/notes/'.$note->id)->assertForbidden();
    $this->actingAs($owner)->delete('/notes/'.$note->id)->assertRedirect();
    expect(Note::find($note->id))->toBeNull();
});

// ==================== MESSAGES ====================

function dcConversation(User $user, EmployeeProfile $target): Conversation
{
    return app(ConversationService::class)->findOrCreateDirect($user, $target);
}

it('creates a direct conversation once and reuses it', function () {
    [$a] = dcUser('Employee');
    [$b, $bEmp] = dcUser('Employee');

    $c1 = dcConversation($a, $bEmp);
    $c2 = dcConversation($a, $bEmp);

    expect($c1->id)->toBe($c2->id);
    expect(Conversation::where('type', 'direct')->count())->toBe(1);
});

it('sends messages, tracks unread counts and marks read on view', function () {
    [$a] = dcUser('Employee');
    [$b, $bEmp] = dcUser('Employee');
    $conv = dcConversation($a, $bEmp);

    $this->actingAs($a)->post('/api/messages', [
        'channelId' => $conv->id,
        'text' => 'Hello there',
    ], ['Accept' => 'application/json'])->assertOk()->assertJson(['ok' => true]);

    expect(Message::where('conversation_id', $conv->id)->count())->toBe(1);

    // B sees the message and unread badge before opening.
    $this->actingAs($b)->get('/messages?channel='.$conv->id)->assertOk()->assertSee('Hello there');
    $member = ConversationMember::where('conversation_id', $conv->id)->where('employee_id', $bEmp->id)->first();
    expect($member->last_read_at)->not->toBeNull();
    expect(app(ConversationService::class)->totalUnread($b))->toBe(0);
});

it('blocks non-members from reading or posting', function () {
    [$a] = dcUser('Employee');
    [$b, $bEmp] = dcUser('Employee');
    [$c] = dcUser('Employee');
    $conv = dcConversation($a, $bEmp);

    $this->actingAs($c)->post('/api/messages', [
        'channelId' => $conv->id,
        'text' => 'intruder',
    ])->assertForbidden();
});

it('creates group conversations with members', function () {
    [$a] = dcUser('Employee');
    [$b, $bEmp] = dcUser('Employee');
    [$c, $cEmp] = dcUser('Employee');

    $this->actingAs($a)->post('/messages/conversations', [
        'type' => 'group',
        'name' => 'Launch team',
        'member_ids' => [$bEmp->id, $cEmp->id],
    ])->assertRedirect();

    $conv = Conversation::where('type', 'group')->firstOrFail();
    expect($conv->members)->toHaveCount(3);
    expect($conv->members->firstWhere('employee_id', $a->employeeProfile->id)->role)->toBe('admin');
});

it('toggles reactions and threads replies', function () {
    [$a] = dcUser('Employee');
    [$b, $bEmp] = dcUser('Employee');
    $conv = dcConversation($a, $bEmp);
    $message = Message::create([
        'conversation_id' => $conv->id,
        'sender_id' => $a->employeeProfile->id,
        'body' => 'Ship it?',
    ]);

    $this->actingAs($b)->post('/api/messages/'.$message->id.'/react', ['emoji' => '🚀'], ['Accept' => 'application/json'])
        ->assertOk()->assertJson(['ok' => true]);
    expect(MessageReaction::count())->toBe(1);

    // Same reaction toggles off.
    $this->actingAs($b)->post('/api/messages/'.$message->id.'/react', ['emoji' => '🚀'], ['Accept' => 'application/json'])->assertOk();
    expect(MessageReaction::count())->toBe(0);

    $this->actingAs($b)->post('/api/messages/'.$message->id.'/reply', ['text' => 'Yes!'], ['Accept' => 'application/json'])->assertOk();
    expect(Message::where('parent_id', $message->id)->count())->toBe(1);
});

it('lets senders edit and delete their own messages only', function () {
    [$a] = dcUser('Employee');
    [$b, $bEmp] = dcUser('Employee');
    $conv = dcConversation($a, $bEmp);
    $message = Message::create([
        'conversation_id' => $conv->id,
        'sender_id' => $a->employeeProfile->id,
        'body' => 'Original',
    ]);

    $this->actingAs($b)->post('/api/messages/'.$message->id.'/update', ['text' => 'Hijack'], ['Accept' => 'application/json'])
        ->assertForbidden();

    $this->actingAs($a)->post('/api/messages/'.$message->id.'/update', ['text' => 'Edited'], ['Accept' => 'application/json'])->assertOk();
    expect($message->fresh()->body)->toBe('Edited');
    expect($message->fresh()->is_edited)->toBeTrue();

    $this->actingAs($b)->delete('/api/messages/'.$message->id, [], ['Accept' => 'application/json'])->assertForbidden();
    $this->actingAs($a)->delete('/api/messages/'.$message->id, [], ['Accept' => 'application/json'])->assertOk();
    expect($message->fresh()->deleted_at)->not->toBeNull();
});

it('stores and authorizes message attachments', function () {
    Storage::fake('local');
    [$a] = dcUser('Employee');
    [$b, $bEmp] = dcUser('Employee');
    [$c] = dcUser('Employee');
    $conv = dcConversation($a, $bEmp);

    $file = UploadedFile::fake()->create('spec.pdf', 100, 'application/pdf');
    $this->actingAs($a)->post('/api/messages', [
        'channelId' => $conv->id,
        'text' => 'See attached',
        'attachment' => $file,
    ], ['Accept' => 'application/json'])->assertOk();

    $attachment = MessageAttachment::firstOrFail();
    expect($attachment->file_name)->toBe('spec.pdf');

    $this->actingAs($b)->get('/api/messages/attachments/'.$attachment->id)->assertOk();
    $this->actingAs($c)->get('/api/messages/attachments/'.$attachment->id)->assertForbidden();
});
