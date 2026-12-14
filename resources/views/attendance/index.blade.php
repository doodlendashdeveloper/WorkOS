@extends('layouts.app')

@section('content')
@php
  $myOpenBreak = $myToday ? $myToday->breaks->first(fn ($b) => $b->ended_at === null) : null;
  $myBreakMinutes = $myToday
    ? $myToday->breaks->whereNotNull('ended_at')->sum('duration_minutes')
      + ($myOpenBreak ? (int) $myOpenBreak->started_at->diffInMinutes(now()) : 0)
    : 0;
  $myWorkMinutes = $myToday
    ? ($myToday->check_out_at ? max(0, $myToday->total_minutes - $myToday->break_minutes) : $myToday->check_in_at->diffInMinutes(now()))
    : 0;
@endphp
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Attendance</h1>
    <p class="wo-page-subtitle">Daily check-in tracking, break monitoring, and monthly attendance logs.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <form action="{{ url('/attendance/action') }}" method="POST" class="d-inline">
      @csrf
      <input type="hidden" name="action" value="check_in">
      <button type="submit" class="btn btn-primary" {{ $myToday && $myToday->check_out_at === null ? 'disabled' : '' }}>
        <i class="bi bi-box-arrow-in-right me-1"></i>Check In
      </button>
    </form>
    <form action="{{ url('/attendance/action') }}" method="POST" class="d-inline">
      @csrf
      <input type="hidden" name="action" value="break">
      <button type="submit" class="btn btn-wo-outline" {{ !$myToday || $myToday->check_out_at !== null ? 'disabled' : '' }}>
        <i class="bi bi-cup-hot me-1"></i>{{ $myOpenBreak ? 'End Break' : 'Start Break' }}
      </button>
    </form>
    <form action="{{ url('/attendance/action') }}" method="POST" class="d-inline">
      @csrf
      <input type="hidden" name="action" value="check_out">
      <button type="submit" class="btn btn-wo-outline text-danger" {{ !$myToday || $myToday->check_out_at !== null || $myOpenBreak ? 'disabled' : '' }}>
        <i class="bi bi-box-arrow-right me-1"></i>Check Out
      </button>
    </form>
  </div>
</div>

@if(session('success'))
  <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif
@if($errors->any())
  <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<!-- Today's Status & Summary -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="wo-card p-3 h-100">
      <div class="text-muted small">My Attendance Today ({{ now()->format('M j, Y') }})</div>
      <div class="d-flex align-items-center justify-content-between mt-2">
        <div>
          <div class="h4 fw-bold mb-0">{{ $myToday ? round($myWorkMinutes / 60, 1) : 0 }} hrs</div>
          <div class="text-muted" style="font-size: 12px;">
            In: {{ $myToday && $myToday->check_in_at ? $myToday->check_in_at->format('H:i') : '--:--' }}
            · Out: {{ $myToday && $myToday->check_out_at ? $myToday->check_out_at->format('H:i') : 'Active' }}
            · Break: {{ $myBreakMinutes }}m
            @if($myOpenBreak) <span class="wo-badge wo-badge-warning">On Break</span>@endif
          </div>
        </div>
        <span class="wo-badge {{ statusBadgeClass($myToday ? ($myToday->check_out_at ? ucfirst($myToday->status) : 'Checked In') : 'Pending') }}">{{ $myToday ? ($myToday->check_out_at ? ucfirst($myToday->status) : 'Checked In') : 'Not Checked In' }}</span>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-2">
    <div class="wo-kpi-card h-100"><div class="wo-kpi-label">Present</div><div class="wo-kpi-value text-success">{{ $summary['present'] }}</div></div>
  </div>
  <div class="col-6 col-md-2">
    <div class="wo-kpi-card h-100"><div class="wo-kpi-label">Checked In</div><div class="wo-kpi-value text-info">{{ $summary['checked_in'] }}</div></div>
  </div>
  <div class="col-6 col-md-2">
    <div class="wo-kpi-card h-100"><div class="wo-kpi-label">Late Arrivals</div><div class="wo-kpi-value text-warning">{{ $summary['late'] }}</div></div>
  </div>
  <div class="col-6 col-md-2">
    <div class="wo-kpi-card h-100"><div class="wo-kpi-label">On Leave</div><div class="wo-kpi-value text-danger">{{ $summary['on_leave'] }}</div></div>
  </div>
</div>

<div class="row g-3 mb-4">
  <!-- Monthly Calendar Snapshot -->
  <div class="col-lg-4">
    <div class="wo-card p-3 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="wo-card-title">{{ now()->format('F Y') }}</h2>
        <span class="wo-badge wo-badge-neutral">Monthly View</span>
      </div>
      <div class="d-grid gap-1 text-center" style="grid-template-columns: repeat(7, 1fr); font-size: 11px;">
        @foreach(['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] as $d)
          <div class="text-muted fw-semibold py-1">{{ $d }}</div>
        @endforeach
        @php $leadingBlanks = (int) now()->startOfMonth()->dayOfWeekIso - 1; @endphp
        @for($i = 0; $i < $leadingBlanks; $i++)<div></div>@endfor
        @for($day = 1; $day <= now()->daysInMonth; $day++)
          @php
            $type = $calendarDays[$day] ?? 'none';
            $isToday = $day === (int) now()->format('j');
            $badge = match(true) {
              $isToday => 'bg-primary text-white',
              $type === 'session' => 'wo-badge-success',
              $type === 'holiday' => 'wo-badge-danger',
              $type === 'leave' => 'wo-badge-warning',
              default => '',
            };
          @endphp
          <div class="py-1.5 rounded {{ $badge }}" style="{{ $badge === '' ? 'color: var(--wo-text-muted);' : '' }}" title="{{ $type }}">{{ $day }}</div>
        @endfor
      </div>
      <div class="d-flex flex-wrap gap-2 mt-3" style="font-size: 11px;">
        <span><span class="badge bg-success" style="width:10px;height:10px;"></span> Worked</span>
        <span><span class="badge bg-warning" style="width:10px;height:10px;"></span> Leave</span>
        <span><span class="badge bg-danger" style="width:10px;height:10px;"></span> Holiday</span>
      </div>
    </div>
  </div>

  <!-- Attendance History Table -->
  <div class="col-lg-8">
    <div class="wo-card h-100">
      <div class="wo-card-header flex-wrap">
        <h2 class="wo-card-title">Attendance History</h2>
        <form method="GET" action="{{ url('/attendance') }}" class="d-flex gap-2 flex-wrap">
          <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" style="width: 140px;" placeholder="Search name/code">
          <select name="employee" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Employees</option>
            @foreach($employeeOptions as $e)
              <option value="{{ $e->id }}" {{ (string)($filters['employee'] ?? '') === (string)$e->id ? 'selected' : '' }}>{{ $e->user?->name ?? $e->employee_code }}</option>
            @endforeach
          </select>
          <select name="department" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Departments</option>
            @foreach($departments as $d)
              <option value="{{ $d->id }}" {{ (string)($filters['department'] ?? '') === (string)$d->id ? 'selected' : '' }}>{{ $d->name }}</option>
            @endforeach
          </select>
          <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="form-control form-control-sm" style="width: 140px;" onchange="this.form.submit()">
          <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach(['' => 'All Statuses', 'present' => 'Present', 'late' => 'Late', 'checked_in' => 'Checked In'] as $val => $label)
              <option value="{{ $val }}" {{ ($filters['status'] ?? '') === $val ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
          @if(collect($filters)->filter()->isNotEmpty())
            <a href="{{ url('/attendance') }}" class="btn btn-sm btn-wo-outline">Clear</a>
          @endif
        </form>
      </div>
      <div class="wo-table-wrap">
        <table class="wo-table wo-sticky-table">
          <thead>
            <tr>
              <th>Employee</th>
              <th>Date</th>
              <th>Check In</th>
              <th>Check Out</th>
              <th>Break</th>
              <th>Work Hrs</th>
              <th>Flags</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse($records as $r)
              @php
                $emp = $r->employee;
                $openBreak = $r->breaks->first(fn ($b) => $b->ended_at === null);
                $breakMins = $r->breaks->whereNotNull('ended_at')->sum('duration_minutes')
                  + ($openBreak ? (int) $openBreak->started_at->diffInMinutes(now()) : 0);
              @endphp
              <tr>
                <td class="fw-medium">
                  <a href="{{ url('/attendance/'.$r->id) }}" class="text-decoration-none">{{ $emp?->user?->name ?? '-' }}</a>
                  <div class="text-muted" style="font-size: 11px;">{{ $emp?->employee_code }}</div>
                </td>
                <td>{{ $r->work_date->format('M j, Y') }}</td>
                <td>{{ $r->check_in_at?->format('H:i') ?? '-' }}</td>
                <td>{{ $r->check_out_at?->format('H:i') ?? 'Active' }}</td>
                <td>{{ $breakMins }}m</td>
                <td>{{ $r->check_out_at ? round(max(0, $r->total_minutes - $r->break_minutes) / 60, 1) : round($r->check_in_at->diffInMinutes(now()) / 60, 1) }}h</td>
                <td>
                  @if($r->late_minutes > 0)<span class="wo-badge wo-badge-warning">Late {{ $r->late_minutes }}m</span>@endif
                  @if($r->early_departure_minutes > 0)<span class="wo-badge wo-badge-info">Early Out {{ $r->early_departure_minutes }}m</span>@endif
                  @if($r->overtime_minutes > 0)<span class="wo-badge wo-badge-success">+{{ $r->overtime_minutes }}m OT</span>@endif
                  @if($r->late_minutes === 0 && $r->early_departure_minutes === 0 && $r->overtime_minutes === 0)<span class="text-muted small">—</span>@endif
                </td>
                <td><span class="wo-badge {{ statusBadgeClass($r->check_out_at ? ucfirst($r->status) : 'Checked In') }}">{{ $r->check_out_at ? ucfirst($r->status) : 'Checked In' }}</span></td>
              </tr>
            @empty
              <tr><td colspan="8" class="text-center text-muted py-4">No attendance records found.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if($records->hasPages())
        <div class="p-3">{{ $records->links() }}</div>
      @endif
    </div>
  </div>
</div>

@if($pendingCorrections->isNotEmpty())
<div class="row g-3">
  <div class="col-12">
    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">Pending Correction Requests</h2></div>
      <div class="wo-table-wrap">
        <table class="wo-table">
          <thead><tr><th>Employee</th><th>Date</th><th>Requested In</th><th>Requested Out</th><th>Reason</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            @foreach($pendingCorrections as $c)
              <tr>
                <td class="fw-medium">{{ $c->employee?->user?->name }}</td>
                <td>{{ $c->attendanceSession?->work_date?->format('M j, Y') ?? '—' }}</td>
                <td>{{ $c->requested_check_in?->format('M j, Y H:i') ?? '—' }}</td>
                <td>{{ $c->requested_check_out?->format('M j, Y H:i') ?? '—' }}</td>
                <td class="text-muted small">{{ \Illuminate\Support\Str::limit($c->reason, 60) }}</td>
                <td class="text-end">
                  <form method="POST" action="{{ url('/attendance/corrections/'.$c->id.'/review') }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="decision" value="approve">
                    <button class="btn btn-sm btn-success">Approve</button>
                  </form>
                  <form method="POST" action="{{ url('/attendance/corrections/'.$c->id.'/review') }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="decision" value="reject">
                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endif
@endsection
