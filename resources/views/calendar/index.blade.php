@extends('layouts.app')

@section('content')
@php
  $canCreateEvent = auth()->user()?->can('calendar.create') ?? false;
  $qs = fn (array $extra = []) => url('/calendar').'?'.http_build_query(array_merge(['view' => $view, 'type' => $typeFilter, 'date' => $viewDate->toDateString()], $extra));
@endphp
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Calendar</h1>
    <p class="wo-page-subtitle">{{ $viewDate->format('F Y') }} — Meetings, task deadlines, project milestones, and team leave.</p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <div class="btn-group">
      <a href="{{ $qs(['date' => $viewDate->copy()->subMonth()->toDateString()]) }}" class="btn btn-wo-outline" title="Previous"><i class="ti ti-chevron-left"></i></a>
      <a href="{{ $qs(['date' => now()->toDateString()]) }}" class="btn btn-wo-outline">Today</a>
      <a href="{{ $qs(['date' => $viewDate->copy()->addMonth()->toDateString()]) }}" class="btn btn-wo-outline" title="Next"><i class="ti ti-chevron-right"></i></a>
    </div>
    <div class="btn-group">
      @foreach(['month', 'week', 'day', 'agenda'] as $v)
        <a href="{{ url('/calendar') }}?view={{ $v }}&type={{ $typeFilter }}&date={{ $viewDate->toDateString() }}" class="btn btn-wo-outline {{ $view === $v ? 'active' : '' }} text-capitalize">{{ $v }}</a>
      @endforeach
    </div>
    @can('create', \App\Models\Tasks\Task::class)
      <button type="button" class="btn btn-wo-outline" data-bs-toggle="modal" data-bs-target="#quickTaskModal" onclick="prepareCalendarTask('{{ $viewDate->toDateString() }}')">
        <i class="ti ti-checkbox me-1"></i>Add Task
      </button>
    @endcan
    @if($canCreateEvent)
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newEventModal" onclick="resetEventForm()">
        <i class="ti ti-plus me-1"></i>New Event
      </button>
    @endif
  </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
  @foreach(['All', 'Meeting', 'Deadline', 'Milestone', 'Leave'] as $t)
    <a href="{{ url('/calendar') }}?view={{ $view }}&type={{ $t }}&date={{ $viewDate->toDateString() }}" class="btn btn-sm {{ $typeFilter === $t ? 'btn-primary' : 'btn-wo-outline' }}">{{ $t }}</a>
  @endforeach
</div>

@if($view === 'month')
  @php
    $monthStart = $viewDate->copy()->startOfMonth();
    $daysInMonth = $monthStart->daysInMonth;
    $leadingBlanks = (int) $monthStart->copy()->startOfWeek()->diffInDays($monthStart);
  @endphp
  <div class="wo-card overflow-hidden">
    <div class="d-grid text-center border-bottom" style="grid-template-columns: repeat(7, 1fr); border-color: var(--wo-border) !important; background: var(--wo-surface-subtle);">
      @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)
        <div class="py-2 small fw-semibold text-muted">{{ $d }}</div>
      @endforeach
    </div>
    <div class="d-grid" style="grid-template-columns: repeat(7, 1fr);">
      @for($i = 0; $i < $leadingBlanks; $i++)
        <div class="p-2 border-end border-bottom" style="min-height: 95px; border-color: var(--wo-border) !important; background: var(--wo-surface-subtle);"></div>
      @endfor
      @for($day = 1; $day <= $daysInMonth; $day++)
        @php($dateStr = $monthStart->format('Y-m-').str_pad((string) $day, 2, '0', STR_PAD_LEFT))
        @php($dayEvents = array_values(array_filter($events, fn ($e) => ($e['date'] ?? null) === $dateStr)))
        <div class="p-2 border-end border-bottom" style="min-height: 95px; border-color: var(--wo-border) !important;">
          <div class="small fw-semibold mb-1 {{ $day === (int) now()->format('j') && $viewDate->isCurrentMonth() ? 'text-primary' : 'text-muted' }}">{{ $day }}{{ $day === (int) now()->format('j') && $viewDate->isCurrentMonth() ? ' · Today' : '' }}</div>
          @foreach($dayEvents as $ev)
            <a href="{{ url('/calendar') }}?view=day&type={{ $typeFilter }}&date={{ $dateStr }}" class="wo-badge {{ ($ev['type'] ?? '') === 'Leave' ? 'wo-badge-warning' : (($ev['type'] ?? '') === 'Milestone' ? 'wo-badge-success' : (($ev['type'] ?? '') === 'Deadline' ? 'wo-badge-danger' : 'wo-badge-primary')) }} d-block text-truncate mb-1 text-decoration-none" style="font-size: 10.5px;" title="{{ $ev['title'] }} ({{ $ev['time'] }})">
              {{ $ev['title'] }}
            </a>
          @endforeach
        </div>
      @endfor
      @php($remainingCells = (7 - (($leadingBlanks + $daysInMonth) % 7)) % 7)
      @for($i = 0; $i < $remainingCells; $i++)
        <div class="p-2 border-end border-bottom" style="min-height: 95px; border-color: var(--wo-border) !important; background: var(--wo-surface-subtle);"></div>
      @endfor
    </div>
  </div>
@else
  <div class="wo-card p-3">
    <h2 class="wo-card-title mb-3 text-capitalize">{{ $view }} Schedule · {{ $viewDate->format('M j, Y') }}</h2>
    @php($viewEvents = $view === 'day' ? array_values(array_filter($events, fn ($e) => ($e['date'] ?? null) === $viewDate->toDateString())) : $events)
    @if(count($viewEvents) === 0)
      <div class="p-4 text-center text-muted small">No events scheduled for this view.</div>
    @else
      @foreach($viewEvents as $ev)
        <div class="d-flex flex-wrap justify-content-between align-items-center py-2.5 border-bottom" style="border-color: var(--wo-border) !important;">
          <div>
            <div class="fw-semibold small">
              @if(!empty($ev['url']))<a href="{{ $ev['url'] }}" class="text-reset text-decoration-none">{{ $ev['title'] }}</a>@else{{ $ev['title'] }}@endif
              @if($ev['source'] ?? null) <span class="text-muted fw-normal" style="font-size: 10px;">{{ ucfirst($ev['source']) }}</span>@endif
            </div>
            <div class="text-muted" style="font-size: 12px;">{{ \Illuminate\Support\Carbon::parse($ev['date'])->format('M j') }} · {{ $ev['time'] }} · {{ $ev['location'] }}</div>
            @if($ev['description'] ?? null)<div class="text-muted" style="font-size: 12px;">{{ \Illuminate\Support\Str::limit($ev['description'], 120) }}</div>@endif
          </div>
          <div class="d-flex align-items-center gap-2">
            <span class="wo-badge {{ ($ev['type'] ?? '') === 'Leave' ? 'wo-badge-warning' : (($ev['type'] ?? '') === 'Milestone' ? 'wo-badge-success' : (($ev['type'] ?? '') === 'Deadline' ? 'wo-badge-danger' : 'wo-badge-primary')) }}">{{ $ev['type'] }}</span>
            @if(($ev['source'] ?? null) === 'event' && ($ev['editable'] ?? false))
              <button type="button" class="btn btn-wo-outline btn-sm py-0 px-2" style="font-size: 11px;" onclick="openEditEvent({{ $ev['eventId'] }})"><i class="ti ti-pencil"></i></button>
              <form action="{{ url('/calendar/'.$ev['eventId']) }}" method="POST" data-confirm="Delete this event?" data-confirm-btn="Yes, delete">
                @csrf @method('DELETE')
                <input type="hidden" name="view" value="{{ $view }}">
                <button type="submit" class="btn btn-wo-outline btn-sm py-0 px-2 text-danger" style="font-size: 11px;"><i class="ti ti-trash"></i></button>
              </form>
            @endif
          </div>
        </div>
      @endforeach
    @endif
  </div>
@endif

@include('calendar.partials.event-modal')
@endsection

@push('scripts')
<script>
const calendarEvents = @json($editableEvents);
const eventTypeLabels = { meeting: 'Meeting', deadline: 'Deadline', milestone: 'Milestone', leave: 'Leave', reminder: 'Reminder', other: 'Other' };

function fillEventForm(ev) {
  const form = document.getElementById('eventForm');
  form.action = ev ? `/calendar/${ev.id}` : '{{ url('/calendar') }}';
  let method = form.querySelector('input[name="_method"]');
  if (!method) { method = document.createElement('input'); method.type='hidden'; method.name='_method'; form.appendChild(method); }
  method.value = ev ? 'PUT' : 'POST';
  document.getElementById('eventFormTitle').textContent = ev ? 'Edit Event' : 'Schedule Event';
  document.getElementById('eventSubmitLabel').textContent = ev ? 'Save Changes' : 'Create Event';
  const set = (name, val) => { const el = form.querySelector(`[name="${name}"]`); if (el) el.value = val ?? ''; };
  set('title', ev?.title); set('description', ev?.description); set('type', ev?.type || 'meeting');
  set('start_date', ev?.startDate); set('end_date', ev?.endDate);
  set('start_time', ev?.startTime); set('end_time', ev?.endTime);
  document.getElementById('eventAllDay').checked = !!(ev?.allDay);
  set('location', ev?.location); set('meeting_link', ev?.meetingLink);
  set('visibility', ev?.visibility || 'private'); set('recurrence_rule', ev?.recurrenceRule);
  set('reminder_minutes', ev?.reminderMinutes ?? '');
  set('view', '{{ $view }}');
  document.querySelectorAll('#eventForm [name="participant_ids[]"]').forEach(cb => {
    cb.checked = (ev?.participantIds || []).includes(parseInt(cb.value));
  });
  const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('newEventModal'));
  modal.show();
}

function openEditEvent(id) {
  const ev = calendarEvents.find(e => String(e.id) === String(id));
  if (ev) fillEventForm(ev);
}

function resetEventForm() {
  const form = document.getElementById('eventForm');
  form.reset();
  form.action = '{{ url('/calendar') }}';
  const method = form.querySelector('input[name="_method"]');
  if (method) method.value = 'POST';
  document.getElementById('eventFormTitle').textContent = 'Schedule Event';
  document.getElementById('eventSubmitLabel').textContent = 'Create Event';
}

function prepareCalendarTask(date) {
  const form = document.getElementById('quickTaskForm');
  if (!form) return;
  const startDate = form.querySelector('[name="start_date"]');
  const dueDate = form.querySelector('[name="due_date"]');
  if (startDate) startDate.value = date;
  if (dueDate) dueDate.value = date;
}
</script>
@endpush
