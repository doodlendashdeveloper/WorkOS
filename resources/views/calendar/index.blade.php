@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Calendar</h1>
    <p class="wo-page-subtitle">{{ now()->format('F Y') }} — Meetings, task deadlines, project milestones, and team leave.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <div class="btn-group">
      @foreach(['month', 'week', 'day', 'agenda'] as $v)
        <a href="{{ url('/calendar') }}?view={{ $v }}&type={{ $typeFilter }}" class="btn btn-wo-outline {{ $view === $v ? 'active' : '' }} text-capitalize">{{ $v }}</a>
      @endforeach
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newEventModal">
      <i class="bi bi-plus-lg me-1"></i>New Event
    </button>
  </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
  @foreach(['All', 'Meeting', 'Deadline', 'Milestone', 'Leave'] as $t)
    <a href="{{ url('/calendar') }}?view={{ $view }}&type={{ $t }}" class="btn btn-sm {{ $typeFilter === $t ? 'btn-primary' : 'btn-wo-outline' }}">{{ $t }}</a>
  @endforeach
</div>

@if($view === 'month')
  @php($daysInMonth = now()->daysInMonth)
  <div class="wo-card overflow-hidden">
    <div class="d-grid text-center border-bottom" style="grid-template-columns: repeat(7, 1fr); border-color: var(--wo-border) !important; background: var(--wo-surface-subtle);">
      @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)
        <div class="py-2 small fw-semibold text-muted">{{ $d }}</div>
      @endforeach
    </div>
    <div class="d-grid" style="grid-template-columns: repeat(7, 1fr);">
      <div class="p-2 border-end border-bottom" style="min-height: 95px; border-color: var(--wo-border) !important; background: var(--wo-surface-subtle);"></div>
      @for($day = 1; $day <= $daysInMonth; $day++)
        @php($dateStr = now()->format('Y-m-').str_pad((string) $day, 2, '0', STR_PAD_LEFT))
        @php($dayEvents = array_values(array_filter($events, fn ($e) => ($e['date'] ?? null) === $dateStr)))
        <div class="p-2 border-end border-bottom" style="min-height: 95px; border-color: var(--wo-border) !important;">
          <div class="small fw-semibold mb-1 {{ $day === (int) now()->format('j') ? 'text-primary' : 'text-muted' }}">{{ $day }}{{ $day === (int) now()->format('j') ? ' · Today' : '' }}</div>
          @foreach($dayEvents as $ev)
            <div class="wo-badge {{ ($ev['type'] ?? '') === 'Leave' ? 'wo-badge-warning' : (($ev['type'] ?? '') === 'Milestone' ? 'wo-badge-success' : 'wo-badge-primary') }} d-block text-truncate mb-1" style="font-size: 10.5px;" title="{{ $ev['title'] }} ({{ $ev['time'] }})">
              {{ $ev['title'] }}
            </div>
          @endforeach
        </div>
      @endfor
    </div>
  </div>
@else
  <div class="wo-card p-3">
    <h2 class="wo-card-title mb-3 text-capitalize">{{ $view }} Schedule</h2>
    @php($viewEvents = $view === 'day' ? array_values(array_filter($events, fn ($e) => ($e['date'] ?? null) === now()->toDateString())) : $events)
    @if(count($viewEvents) === 0)
      <div class="p-4 text-center text-muted small">No events scheduled for this view.</div>
    @else
      @foreach($viewEvents as $ev)
        <div class="d-flex flex-wrap justify-content-between align-items-center py-2.5 border-bottom" style="border-color: var(--wo-border) !important;">
          <div>
            <div class="fw-semibold small">{{ $ev['title'] }}</div>
            <div class="text-muted" style="font-size: 12px;">{{ $ev['date'] }} · {{ $ev['time'] }} · {{ $ev['location'] }}</div>
          </div>
          <span class="wo-badge wo-badge-primary">{{ $ev['type'] }}</span>
        </div>
      @endforeach
    @endif
  </div>
@endif

<div class="modal fade" id="newEventModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/calendar') }}" method="POST">
      @csrf
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6">Schedule Event</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Event Title</label><input type="text" name="title" class="form-control" required></div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Type</label><select name="type" class="form-select"><option>Meeting</option><option>Deadline</option><option>Milestone</option><option>Leave</option></select></div>
          <div class="col-6"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="{{ now()->addDays(4)->toDateString() }}"></div>
        </div>
        <div class="row g-3">
          <div class="col-6"><label class="form-label">Time</label><input type="text" name="time" class="form-control" value="10:00 - 11:00"></div>
          <div class="col-6"><label class="form-label">Location</label><input type="text" name="location" class="form-control" value="Zoom"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Create Event</button>
      </div>
    </form>
  </div>
</div>
@endsection
