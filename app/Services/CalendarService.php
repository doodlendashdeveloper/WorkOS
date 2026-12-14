<?php

namespace App\Services;

use App\Models\Calendar\CalendarEvent;
use App\Models\Calendar\EventParticipant;
use App\Models\Calendar\EventReminder;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Leave;
use App\Models\Projects\Milestone;
use App\Models\Projects\Project;
use App\Models\Tasks\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CalendarService
{
    /**
     * All calendar entries visible to the user within [$start, $end],
     * merged from calendar_events plus task/milestone/project/leave sources.
     * Each entry is a plain array with the shape the Blade view expects.
     */
    public function events(User $user, Carbon $start, Carbon $end, ?string $typeFilter = null): array
    {
        $events = [];

        foreach ($this->eventQuery($user, $start, $end)->get() as $event) {
            $events = array_merge($events, $this->expandEvent($event, $start, $end));
        }

        $employee = $user->employeeProfile;

        // Task due dates → Deadline entries.
        if ($user->can('tasks.view')) {
            $this->taskDeadlineQuery($user, $employee, $start, $end)
                ->with('status')
                ->chunk(100, function ($tasks) use (&$events, $start, $end) {
                    foreach ($tasks as $task) {
                        foreach ($this->daysBetween($task->due_date, $task->due_date, $start, $end) as $day) {
                            $events[] = $this->entry(
                                'task-'.$task->id.'-'.$day->toDateString(), 'task', $task->title,
                                'Deadline', $day, null, null,
                                $task->project_id ? route('projects.show', $task->project_id) : null
                            );
                        }
                    }
                });
        }

        // Milestones → Milestone entries.
        if ($user->can('milestones.view')) {
            Milestone::whereIn('project_id', $this->projectScope($user, $employee)->select('id'))
                ->whereNotNull('due_date')
                ->whereDate('due_date', '>=', $start)->whereDate('due_date', '<=', $end)
                ->where('status', '!=', 'completed')
                ->with('project')
                ->chunk(100, function ($milestones) use (&$events, $start, $end) {
                    foreach ($milestones as $m) {
                        foreach ($this->daysBetween($m->due_date, $m->due_date, $start, $end) as $day) {
                            $events[] = $this->entry(
                                'milestone-'.$m->id.'-'.$day->toDateString(), 'milestone', $m->title,
                                'Milestone', $day, null, $m->project?->name,
                                $m->project_id ? route('projects.show', $m->project_id) : null
                            );
                        }
                    }
                });
        }

        // Project target dates → Deadline entries.
        if ($user->can('projects.view')) {
            $this->projectScope($user, $employee)
                ->whereNotNull('target_date')
                ->whereDate('target_date', '>=', $start)->whereDate('target_date', '<=', $end)
                ->get()
                ->each(function (Project $p) use (&$events, $start, $end) {
                    foreach ($this->daysBetween($p->target_date, $p->target_date, $start, $end) as $day) {
                        $events[] = $this->entry(
                            'project-'.$p->id.'-'.$day->toDateString(), 'project', $p->name.' — target date',
                            'Deadline', $day, null, null, route('projects.show', $p->id)
                        );
                    }
                });
        }

        // Approved leave → Leave entries (expanded per day).
        $leaveQuery = Leave::where('status', 'approved')
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start);
        if (! $user->can('attendance.view-all') && ! $user->can('attendance.view-department') && ! $user->can('attendance.view-team')) {
            $leaveQuery->where('employee_id', $employee?->id ?? 0);
        }
        $leaveQuery->with('employee.user')->chunk(100, function ($leaves) use (&$events, $start, $end) {
            foreach ($leaves as $leave) {
                $from = Carbon::parse($leave->start_date)->max($start);
                $to = Carbon::parse($leave->end_date)->min($end);
                for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                    $events[] = $this->entry(
                        'leave-'.$leave->id.'-'.$day->toDateString(), 'leave',
                        ($leave->employee?->name ?? 'Employee').' — '.$leave->type.' leave',
                        'Leave', $day, null, null, null
                    );
                }
            }
        });

        // Type filter + sort.
        $filtered = array_values(array_filter($events, function ($e) use ($typeFilter) {
            return ! $typeFilter || $typeFilter === 'All' || ($e['type'] ?? null) === $typeFilter;
        }));
        usort($filtered, fn ($a, $b) => strcmp($a['date'].$a['time'], $b['date'].$b['time']));

        return $filtered;
    }

    /** Events in range the user can modify — feeds the edit modal. */
    public function editableEvents(User $user, Carbon $start, Carbon $end)
    {
        return $this->eventQuery($user, $start, $end)->get()
            ->filter(fn (CalendarEvent $e) => $this->canModify($e, $user))
            ->values();
    }

    /** Open tasks with due dates, scoped to what the user may see. */
    private function taskDeadlineQuery(User $user, ?EmployeeProfile $employee, Carbon $start, Carbon $end)
    {
        $query = Task::whereNotNull('due_date')
            ->whereDate('due_date', '>=', $start)->whereDate('due_date', '<=', $end)
            ->whereHas('status', fn ($q) => $q->where('slug', '!=', 'completed'));

        if ($user->can('tasks.view-all')) {
            return $query;
        }
        $myId = $employee?->id ?? 0;

        return $query->where(function ($q) use ($user, $employee, $myId) {
            $q->whereHas('assignees', fn ($a) => $a->where('employee_profiles.id', $myId))
                ->orWhere('creator_id', $myId);
            if ($user->can('employees.manage-department') && $employee?->department_id) {
                $q->orWhereHas('assignees', fn ($a) => $a->where('department_id', $employee->department_id));
            }
        });
    }

    /** Projects visible to the user (mirrors dashboard scoping). */
    private function projectScope(User $user, ?EmployeeProfile $employee)
    {
        $query = Project::query();
        if ($user->can('tasks.view-all') || $user->can('projects.view-reports')) {
            return $query;
        }
        if ($user->can('employees.manage-department') && $employee?->department_id) {
            return $query->where('department_id', $employee->department_id);
        }
        if ($user->can('teams.manage-members') && $employee) {
            $deptId = $employee->team?->department_id ?? $employee->department_id;
            if ($deptId) {
                return $query->where('department_id', $deptId);
            }
        }

        return $query->where(function ($q) use ($employee) {
            $q->where('manager_id', $employee?->id ?? 0)
                ->orWhereHas('members', fn ($m) => $m->where('employee_id', $employee?->id ?? 0));
        });
    }

    /** Calendar events the user is allowed to see inside the range. */
    private function eventQuery(User $user, Carbon $start, Carbon $end)
    {
        $employee = $user->employeeProfile;
        $query = CalendarEvent::with(['organizer.user', 'participants.employee.user', 'project', 'task', 'reminders'])
            ->where('status', '!=', 'cancelled')
            ->where('start_at', '<', $end->copy()->addDay())
            ->where('end_at', '>', $start->copy()->subDay());

        if ($user->can('calendar.view-company')) {
            return $query;
        }

        $myId = $employee?->id ?? 0;
        $deptId = $employee?->department_id;
        $teamIds = $employee ? $employee->teams()->pluck('teams.id') : collect();

        return $query->where(function ($q) use ($myId, $deptId, $teamIds) {
            $q->where('visibility', 'company')
                ->orWhere(fn ($w) => $w->where('visibility', 'private')
                    ->where(fn ($v) => $v->where('organizer_id', $myId)
                        ->orWhereHas('participantRecords', fn ($p) => $p->where('employee_id', $myId))))
                ->orWhere(fn ($w) => $w->where('visibility', 'department')
                    ->where(fn ($v) => $v->where('organizer_id', $myId)
                        ->orWhere('department_id', $deptId ?? -1)
                        ->orWhereHas('participantRecords', fn ($p) => $p->where('employee_id', $myId))))
                ->orWhere(fn ($w) => $w->where('visibility', 'team')
                    ->where(fn ($v) => $v->where('organizer_id', $myId)
                        ->orWhereHas('participantRecords', fn ($p) => $p->where('employee_id', $myId))
                        ->orWhereHas('organizer.teamMemberships', fn ($t) => $t->whereIn('team_id', $teamIds))
                        ->orWhereHas('organizer', fn ($o) => $o->whereIn('team_id', $teamIds))));
        });
    }

    /** Expand a (possibly recurring) event into per-day entries within range. */
    private function expandEvent(CalendarEvent $event, Carbon $start, Carbon $end): array
    {
        $entries = [];
        $type = $this->displayType($event->type);
        $editable = $this->canModify($event, request()->user());
        $url = $event->task_id ? route('tasks.show', $event->task_id)
            : ($event->project_id ? route('projects.show', $event->project_id) : null);

        // Recurrence: only simple daily/weekly rules are expanded; anything
        // else falls back to the single stored occurrence.
        $days = $this->occurrenceDays($event, $start, $end);
        foreach ($days as $day) {
            $entries[] = [
                'id' => 'ev-'.$event->id.($day !== $event->start_at->toDateString() ? '-'.$day : ''),
                'uid' => 'ev-'.$event->id,
                'eventId' => $event->id,
                'source' => 'event',
                'title' => $event->title,
                'type' => $type,
                'date' => $day,
                'time' => $event->all_day ? 'All day' : $event->start_at->format('H:i').' - '.$event->end_at->format('H:i'),
                'location' => $event->location ?? ($event->meeting_link ? 'Online meeting' : ''),
                'description' => $event->description,
                'allDay' => (bool) $event->all_day,
                'editable' => $editable,
                'url' => $url,
            ];
        }

        return $entries;
    }

    private function occurrenceDays(CalendarEvent $event, Carbon $start, Carbon $end): array
    {
        $first = $event->start_at->copy()->startOfDay();
        $rule = strtolower((string) $event->recurrence_rule);

        if ($rule === '' || $rule === 'none') {
            return [$event->start_at->toDateString()];
        }

        $limit = $event->end_at?->copy() ?? $first->copy()->addDays(30);
        // Series ends at the stored end_at for bounded recurrences, else +1y.
        $seriesEnd = $limit->gt($first) ? $limit : $first->copy()->addYear();
        $days = [];
        $cursor = $first->copy();
        $step = str_contains($rule, 'week') ? 7 : 1;

        while ($cursor->lte($seriesEnd) && count($days) < 62) {
            if ($cursor->betweenIncluded($start, $end)) {
                $days[] = $cursor->toDateString();
            }
            $cursor->addDays($step);
        }

        return $days;
    }

    private function daysBetween($from, $to, Carbon $start, Carbon $end): array
    {
        $from = Carbon::parse($from)->max($start)->startOfDay();
        $to = Carbon::parse($to)->min($end->copy()->endOfDay())->startOfDay();
        $days = [];
        for ($d = $from->copy(); $d->lte($to) && count($days) < 62; $d->addDay()) {
            $days[] = $d->copy();
        }

        return $days;
    }

    private function entry(string $key, string $source, string $title, string $type, Carbon $day, $time, $location, $url): array
    {
        return [
            'id' => $key,
            'uid' => $source.'-'.$key,
            'eventId' => null,
            'source' => $source,
            'title' => $title,
            'type' => $type,
            'date' => $day->toDateString(),
            'time' => $time ?? 'All day',
            'location' => $location ?? '',
            'description' => null,
            'allDay' => true,
            'editable' => false,
            'url' => $url,
        ];
    }

    private function displayType(?string $type): string
    {
        return match (strtolower((string) $type)) {
            'meeting', 'call', 'appointment' => 'Meeting',
            'deadline' => 'Deadline',
            'milestone' => 'Milestone',
            'leave', 'holiday' => 'Leave',
            default => $type ? ucfirst($type) : 'Meeting',
        };
    }

    public function canView(CalendarEvent $event, User $user): bool
    {
        if ($user->can('calendar.view-company')) {
            return true;
        }
        $employee = $user->employeeProfile;
        if (! $employee) {
            return false;
        }
        if ($event->organizer_id === $employee->id || $event->participants->contains('id', $employee->id)) {
            return true;
        }

        return match ($event->visibility) {
            'company' => true,
            'department' => $event->department_id === $employee->department_id,
            'team' => $this->sharesTeam($event, $employee),
            default => false,
        };
    }

    private function sharesTeam(CalendarEvent $event, EmployeeProfile $employee): bool
    {
        $organizer = $event->organizer;
        if (! $organizer) {
            return false;
        }
        if ($organizer->team_id && $organizer->team_id === $employee->team_id) {
            return true;
        }
        $organizerTeamIds = $organizer->teams()->pluck('teams.id');
        if ($organizerTeamIds->isEmpty()) {
            return false;
        }

        return $employee->teams()->whereIn('teams.id', $organizerTeamIds)->exists();
    }

    public function canModify(CalendarEvent $event, User $user): bool
    {
        $employee = $user->employeeProfile;
        if ($employee && $event->organizer_id === $employee->id) {
            return true;
        }

        return $user->can('calendar.edit');
    }

    public function canDelete(CalendarEvent $event, User $user): bool
    {
        $employee = $user->employeeProfile;
        if ($employee && $event->organizer_id === $employee->id) {
            return true;
        }

        return $user->can('calendar.delete');
    }

    // ==================== Persistence ====================

    public function store(User $user, array $data): CalendarEvent
    {
        $employee = app(EmployeeService::class)->ensureProfileForUser($user);

        return DB::transaction(function () use ($user, $employee, $data) {
            $event = CalendarEvent::create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'type' => $data['type'] ?? 'meeting',
                'start_at' => $this->startAt($data),
                'end_at' => $this->endAt($data),
                'all_day' => (bool) ($data['all_day'] ?? false),
                'organizer_id' => $employee->id,
                'project_id' => $data['project_id'] ?? null,
                'task_id' => $data['task_id'] ?? null,
                'department_id' => $data['department_id'] ?? $employee->department_id,
                'location' => $data['location'] ?? null,
                'meeting_link' => $data['meeting_link'] ?? null,
                'visibility' => $data['visibility'] ?? 'private',
                'recurrence_rule' => $data['recurrence_rule'] ?? null,
                'status' => 'scheduled',
            ]);

            $this->syncParticipants($event, $data['participant_ids'] ?? [], $employee->id);
            $this->syncReminders($event, $data['reminder_minutes'] ?? null, $employee->id);

            return $event;
        });
    }

    public function update(CalendarEvent $event, array $data): CalendarEvent
    {
        return DB::transaction(function () use ($event, $data) {
            $event->update([
                'title' => $data['title'] ?? $event->title,
                'description' => array_key_exists('description', $data) ? $data['description'] : $event->description,
                'type' => $data['type'] ?? $event->type,
                'start_at' => $this->startAt($data, $event),
                'end_at' => $this->endAt($data, $event),
                'all_day' => array_key_exists('all_day', $data) ? (bool) $data['all_day'] : $event->all_day,
                'project_id' => $data['project_id'] ?? $event->project_id,
                'task_id' => $data['task_id'] ?? $event->task_id,
                'department_id' => $data['department_id'] ?? $event->department_id,
                'location' => $data['location'] ?? $event->location,
                'meeting_link' => $data['meeting_link'] ?? $event->meeting_link,
                'visibility' => $data['visibility'] ?? $event->visibility,
                'recurrence_rule' => array_key_exists('recurrence_rule', $data) ? $data['recurrence_rule'] : $event->recurrence_rule,
            ]);

            if (array_key_exists('participant_ids', $data)) {
                $this->syncParticipants($event, $data['participant_ids'], $event->organizer_id);
            }
            if (array_key_exists('reminder_minutes', $data)) {
                $this->syncReminders($event, $data['reminder_minutes'], $event->organizer_id);
            }

            return $event->fresh();
        });
    }

    public function destroy(CalendarEvent $event): void
    {
        DB::transaction(function () use ($event) {
            $event->reminders()->delete();
            $event->participantRecords()->delete();
            $event->delete();
        });
    }

    private function syncParticipants(CalendarEvent $event, array $ids, ?int $organizerId): void
    {
        $ids = collect($ids)->map('intval')->filter()->unique()->values();
        // The organizer is always a participant.
        if ($organizerId) {
            $ids->push($organizerId)->unique();
        }

        $event->participantRecords()->whereNotIn('employee_id', $ids)->delete();
        foreach ($ids as $employeeId) {
            EventParticipant::firstOrCreate(
                ['event_id' => $event->id, 'employee_id' => $employeeId],
                ['rsvp_status' => 'pending']
            );
        }
    }

    private function syncReminders(CalendarEvent $event, $minutes, int $organizerId): void
    {
        $event->reminders()->delete();
        if (! $minutes || (int) $minutes <= 0) {
            return;
        }
        $minutes = (int) $minutes;
        $remindAt = $event->start_at->copy()->subMinutes($minutes);
        if ($remindAt->isPast()) {
            return;
        }

        $employeeIds = $event->participantRecords()->pluck('employee_id')
            ->push($organizerId)->filter()->unique();
        foreach ($employeeIds as $employeeId) {
            EventReminder::create([
                'event_id' => $event->id,
                'employee_id' => $employeeId,
                'minutes_before' => $minutes,
                'remind_at' => $remindAt,
                'channel' => 'database',
            ]);
        }
    }

    private function startAt(array $data, ?CalendarEvent $event = null)
    {
        if (! empty($data['all_day'])) {
            return Carbon::parse($data['date'] ?? $event?->start_at)->startOfDay();
        }
        $date = $data['start_date'] ?? $data['date'] ?? $event?->start_at;
        $time = $data['start_time'] ?? '09:00';

        return Carbon::parse($date.' '.$time);
    }

    private function endAt(array $data, ?CalendarEvent $event = null)
    {
        if (! empty($data['all_day'])) {
            return Carbon::parse($data['end_date'] ?? $data['date'] ?? $event?->end_at)->endOfDay();
        }
        $date = $data['end_date'] ?? $data['start_date'] ?? $data['date'] ?? $event?->end_at;
        $time = $data['end_time'] ?? '10:00';
        $end = Carbon::parse($date.' '.$time);

        // Legacy single "time" range like "10:00 - 11:00".
        if (empty($data['end_time']) && ! empty($data['time']) && str_contains($data['time'], '-')) {
            [, $endTime] = array_map('trim', explode('-', $data['time'], 2));
            if ($endTime) {
                $end = Carbon::parse(($data['date'] ?? $event?->start_at?->toDateString()).' '.$endTime);
            }
        }

        return $end;
    }
}
