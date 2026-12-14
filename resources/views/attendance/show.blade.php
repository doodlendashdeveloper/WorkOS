@extends('layouts.app')

@section('content')
@php
  $openBreak = $session->breaks->first(fn ($b) => $b->ended_at === null);
  $breakTotal = $session->breaks->whereNotNull('ended_at')->sum('duration_minutes')
    + ($openBreak ? (int) $openBreak->started_at->diffInMinutes(now()) : 0);
  $workMinutes = $session->check_out_at
    ? max(0, $session->total_minutes - $session->break_minutes)
    : (int) $session->check_in_at?->diffInMinutes(now());
  $statusLabel = $session->check_out_at ? ucfirst($session->status) : 'Checked In';
@endphp
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Attendance — {{ $employee->user?->name ?? $employee->employee_code }}</h1>
    <p class="wo-page-subtitle">{{ $session->work_date->format('l, F j, Y') }} · {{ $employee->employee_code }}@if($employee->department) · {{ $employee->department->name }}@endif
      @if($employee->team) · {{ $employee->team->name }}@endif</p>
  </div>
  <a href="{{ url('/attendance') }}" class="btn btn-wo-outline"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

@if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">Session Details</h2><span class="wo-badge {{ statusBadgeClass($statusLabel) }}">{{ $statusLabel }}</span></div>
      <div class="wo-card-body">
        <div class="row g-3">
          <div class="col-6 col-md-3"><div class="text-muted small">Check In</div><div class="fw-semibold">{{ $session->check_in_at?->format('H:i') ?? '—' }}</div></div>
          <div class="col-6 col-md-3"><div class="text-muted small">Check Out</div><div class="fw-semibold">{{ $session->check_out_at?->format('H:i') ?? 'Active' }}</div></div>
          <div class="col-6 col-md-3"><div class="text-muted small">Work Hours</div><div class="fw-semibold">{{ round($workMinutes / 60, 1) }}h</div></div>
          <div class="col-6 col-md-3"><div class="text-muted small">Break Time</div><div class="fw-semibold">{{ $breakTotal }}m</div></div>
          <div class="col-6 col-md-3"><div class="text-muted small">Late Arrival</div><div class="fw-semibold {{ $session->late_minutes ? 'text-warning' : '' }}">{{ $session->late_minutes }}m</div></div>
          <div class="col-6 col-md-3"><div class="text-muted small">Early Departure</div><div class="fw-semibold {{ $session->early_departure_minutes ? 'text-warning' : '' }}">{{ $session->early_departure_minutes }}m</div></div>
          <div class="col-6 col-md-3"><div class="text-muted small">Overtime</div><div class="fw-semibold {{ $session->overtime_minutes ? 'text-success' : '' }}">{{ $session->overtime_minutes }}m</div></div>
          <div class="col-6 col-md-3"><div class="text-muted small">Status</div><div class="fw-semibold">{{ $statusLabel }}</div></div>
        </div>
        @if($session->notes)<div class="mt-3 text-muted small">Notes: {{ $session->notes }}</div>@endif
      </div>
    </div>

    <div class="wo-card mt-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Break Sessions</h2></div>
      <div class="wo-table-wrap">
        <table class="wo-table">
          <thead><tr><th>Started</th><th>Ended</th><th>Duration</th><th>Status</th></tr></thead>
          <tbody>
            @forelse($session->breaks->sortBy('started_at') as $b)
              <tr>
                <td>{{ $b->started_at->format('H:i') }}</td>
                <td>{{ $b->ended_at?->format('H:i') ?? '—' }}</td>
                <td>{{ $b->ended_at ? $b->duration_minutes.'m' : (int) $b->started_at->diffInMinutes(now()).'m (ongoing)' }}</td>
                <td><span class="wo-badge {{ $b->ended_at ? 'wo-badge-neutral' : 'wo-badge-warning' }}">{{ $b->ended_at ? 'Completed' : 'Active' }}</span></td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-muted py-3">No breaks recorded.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="wo-card mt-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Correction Requests</h2></div>
      <div class="wo-table-wrap">
        <table class="wo-table">
          <thead><tr><th>Requested In</th><th>Requested Out</th><th>Reason</th><th>Status</th><th>Reviewed</th></tr></thead>
          <tbody>
            @forelse($session->correctionRequests->sortByDesc('created_at') as $c)
              <tr>
                <td>{{ $c->requested_check_in?->format('M j, Y H:i') ?? '—' }}</td>
                <td>{{ $c->requested_check_out?->format('M j, Y H:i') ?? '—' }}</td>
                <td class="text-muted small">{{ $c->reason }}</td>
                <td><span class="wo-badge {{ statusBadgeClass(ucfirst($c->status)) }}">{{ ucfirst($c->status) }}</span></td>
                <td class="text-muted small">{{ $c->reviewer ? $c->reviewer->user?->name.' · '.$c->reviewed_at?->format('M j, H:i') : '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-3">No correction requests.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">Employee</h2></div>
      <div class="wo-card-body">
        <div class="fw-semibold">{{ $employee->user?->name }}</div>
        <div class="text-muted small mb-2">{{ $employee->employee_code }}@if($employee->designation) · {{ $employee->designation->name }}@endif</div>
        <div class="text-muted small">{{ $employee->user?->email }}</div>
        @if($employee->department)<div class="text-muted small">{{ $employee->department->name }}</div>@endif
        @if($employee->team)<div class="text-muted small">{{ $employee->team->name }}</div>@endif
      </div>
    </div>

    @if($isOwner && $session->check_out_at)
    <div class="wo-card mt-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Request Correction</h2></div>
      <div class="wo-card-body">
        <form method="POST" action="{{ url('/attendance/'.$session->id.'/corrections') }}">
          @csrf
          <div class="mb-2">
            <label class="form-label small">Corrected Check-In</label>
            <input type="datetime-local" name="requested_check_in" class="form-control form-control-sm" value="{{ old('requested_check_in') }}">
          </div>
          <div class="mb-2">
            <label class="form-label small">Corrected Check-Out</label>
            <input type="datetime-local" name="requested_check_out" class="form-control form-control-sm" value="{{ old('requested_check_out') }}">
          </div>
          <div class="mb-2">
            <label class="form-label small">Reason (required)</label>
            <textarea name="reason" class="form-control form-control-sm" rows="2" required>{{ old('reason') }}</textarea>
          </div>
          <button class="btn btn-primary btn-sm w-100">Submit Request</button>
        </form>
      </div>
    </div>
    @endif

    @if($canAdjust && $session->correctionRequests->where('status', 'pending')->isNotEmpty())
    <div class="wo-card mt-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Review Requests</h2></div>
      <div class="wo-card-body d-grid gap-2">
        @foreach($session->correctionRequests->where('status', 'pending') as $c)
          <div class="border rounded p-2">
            <div class="small text-muted">{{ $c->requested_check_in?->format('M j H:i') ?? '—' }} → {{ $c->requested_check_out?->format('M j H:i') ?? '—' }}</div>
            <div class="small mb-2">{{ $c->reason }}</div>
            <form method="POST" action="{{ url('/attendance/corrections/'.$c->id.'/review') }}" class="d-flex gap-2">
              @csrf
              <input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-success flex-fill">Approve</button>
            </form>
            <form method="POST" action="{{ url('/attendance/corrections/'.$c->id.'/review') }}" class="d-flex gap-2 mt-1">
              @csrf
              <input type="hidden" name="decision" value="reject"><button class="btn btn-sm btn-outline-danger flex-fill">Reject</button>
            </form>
          </div>
        @endforeach
      </div>
    </div>
    @endif

    <div class="wo-card mt-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Recent Sessions</h2></div>
      <div class="wo-table-wrap">
        <table class="wo-table">
          <thead><tr><th>Date</th><th>In</th><th>Out</th><th>Status</th></tr></thead>
          <tbody>
            @forelse($recentSessions as $s)
              <tr>
                <td><a href="{{ url('/attendance/'.$s->id) }}">{{ $s->work_date->format('M j') }}</a></td>
                <td>{{ $s->check_in_at?->format('H:i') ?? '—' }}</td>
                <td>{{ $s->check_out_at?->format('H:i') ?? '—' }}</td>
                <td><span class="wo-badge {{ statusBadgeClass($s->check_out_at ? ucfirst($s->status) : 'Checked In') }}">{{ $s->check_out_at ? ucfirst($s->status) : 'Checked In' }}</span></td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-muted py-3">No other sessions.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
