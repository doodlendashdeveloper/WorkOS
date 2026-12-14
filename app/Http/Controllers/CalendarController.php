<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCalendarEventRequest;
use App\Models\Calendar\CalendarEvent;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __construct(private CalendarService $calendar) {}

    public function index(Request $request)
    {
        $view = in_array($request->query('view'), ['month', 'week', 'day', 'agenda'], true)
            ? $request->query('view') : 'month';
        $typeFilter = $request->query('type', 'All');
        $viewDate = $this->resolveDate($request);
        [$start, $end] = $this->rangeFor($view, $viewDate);

        $events = $this->calendar->events($request->user(), $start, $end, $typeFilter);

        // Events the user may edit, exposed to the edit modal as JSON.
        $editableEvents = $this->calendar->editableEvents($request->user(), $start, $end)
            ->map(fn (CalendarEvent $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'description' => $e->description,
                'type' => $e->type,
                'startDate' => $e->start_at->toDateString(),
                'startTime' => $e->start_at->format('H:i'),
                'endDate' => $e->end_at->toDateString(),
                'endTime' => $e->end_at->format('H:i'),
                'allDay' => (bool) $e->all_day,
                'location' => $e->location,
                'meetingLink' => $e->meeting_link,
                'visibility' => $e->visibility,
                'recurrenceRule' => $e->recurrence_rule,
                'participantIds' => $e->participants->pluck('id')->all(),
                'reminderMinutes' => $e->reminders->first()?->minutes_before,
            ])->values();

        return view('calendar.index', [
            'title' => 'Calendar',
            'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'My Calendar']],
            'events' => $events,
            'view' => $view,
            'typeFilter' => $typeFilter,
            'viewDate' => $viewDate,
            'editableEvents' => $editableEvents,
        ]);
    }

    public function store(SaveCalendarEventRequest $request)
    {
        $this->authorize('create', CalendarEvent::class);

        $data = $request->validated();
        $data['type'] = isset($data['type']) ? strtolower($data['type']) : 'meeting';
        $event = $this->calendar->store($request->user(), $data);

        return redirect('/calendar?view='.$request->input('view', 'month').'&date='.$event->start_at->toDateString())
            ->with('success', 'Event "'.$event->title.'" scheduled.');
    }

    public function update(SaveCalendarEventRequest $request, CalendarEvent $event)
    {
        $this->authorize('update', $event);

        $data = $request->validated();
        if (isset($data['type'])) {
            $data['type'] = strtolower($data['type']);
        }
        $this->calendar->update($event, $data);

        return redirect('/calendar?view='.$request->input('view', 'month').'&date='.$event->start_at->toDateString())
            ->with('success', 'Event updated.');
    }

    public function destroy(Request $request, CalendarEvent $event)
    {
        $this->authorize('delete', $event);
        $this->calendar->destroy($event);

        return redirect('/calendar?view='.$request->input('view', 'month'))
            ->with('success', 'Event deleted.');
    }

    private function resolveDate(Request $request): Carbon
    {
        $date = $request->query('date');
        if ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return Carbon::parse($date);
        }

        return now();
    }

    /** @return array{0: Carbon, 1: Carbon} inclusive start / exclusive-ish end */
    private function rangeFor(string $view, Carbon $date): array
    {
        return match ($view) {
            'week' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            'day' => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
            'agenda' => [$date->copy()->startOfDay(), $date->copy()->addDays(30)->endOfDay()],
            default => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()->endOfDay()],
        };
    }
}
