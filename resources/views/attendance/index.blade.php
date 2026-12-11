@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Attendance</h1>
    <p class="wo-page-subtitle">Daily check-in tracking, break monitoring, and monthly attendance logs.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <form action="{{ url('/attendance/action') }}" method="POST" class="d-inline">
      @csrf
      <input type="hidden" name="action" value="check_in">
      <button type="submit" class="btn btn-primary" {{ $myToday && !empty($myToday['checkIn']) && $myToday['checkIn'] !== '-' ? 'disabled' : '' }}>
        <i class="bi bi-box-arrow-in-right me-1"></i>Check In
      </button>
    </form>
    <form action="{{ url('/attendance/action') }}" method="POST" class="d-inline">
      @csrf
      <input type="hidden" name="action" value="break">
      <button type="submit" class="btn btn-wo-outline" {{ !$myToday || !empty($myToday['checkOut']) ? 'disabled' : '' }}>
        <i class="bi bi-cup-hot me-1"></i>Log 15m Break
      </button>
    </form>
    <form action="{{ url('/attendance/action') }}" method="POST" class="d-inline">
      @csrf
      <input type="hidden" name="action" value="check_out">
      <button type="submit" class="btn btn-wo-outline text-danger" {{ !$myToday || !empty($myToday['checkOut']) ? 'disabled' : '' }}>
        <i class="bi bi-box-arrow-right me-1"></i>Check Out
      </button>
    </form>
  </div>
</div>

<!-- Today's Status & Summary -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="wo-card p-3 h-100">
      <div class="text-muted small">My Attendance Today ({{ now()->format('M j, Y') }})</div>
      <div class="d-flex align-items-center justify-content-between mt-2">
        <div>
          <div class="h4 fw-bold mb-0">{{ $myToday ? $myToday['workHours'] : 0 }} hrs</div>
          <div class="text-muted" style="font-size: 12px;">
            In: {{ $myToday ? $myToday['checkIn'] : '--:--' }} · Out: {{ $myToday['checkOut'] ?? 'Active' }} · Break: {{ $myToday ? $myToday['breakMinutes'] : 0 }}m
          </div>
        </div>
        <span class="wo-badge {{ statusBadgeClass($myToday ? $myToday['status'] : 'Pending') }}">{{ $myToday ? $myToday['status'] : 'Not Checked In' }}</span>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-2">
    <div class="wo-kpi-card h-100"><div class="wo-kpi-label">Present</div><div class="wo-kpi-value text-success">{{ $summary['present'] }}</div></div>
  </div>
  <div class="col-6 col-md-2">
    <div class="wo-kpi-card h-100"><div class="wo-kpi-label">Remote</div><div class="wo-kpi-value text-info">{{ $summary['remote'] }}</div></div>
  </div>
  <div class="col-6 col-md-2">
    <div class="wo-kpi-card h-100"><div class="wo-kpi-label">Late Arrivals</div><div class="wo-kpi-value text-warning">{{ $summary['late'] }}</div></div>
  </div>
  <div class="col-6 col-md-2">
    <div class="wo-kpi-card h-100"><div class="wo-kpi-label">On Leave</div><div class="wo-kpi-value text-danger">{{ $summary['onLeave'] }}</div></div>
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
        <div></div>
        @for($day = 1; $day <= now()->daysInMonth; $day++)
          @php($isToday = $day === (int) now()->format('j'))
          @php($isWeekend = (($day + 1) % 7 === 6) || (($day + 1) % 7 === 0))
          @php($badge = $isToday ? 'bg-primary text-white' : ($day < (int) now()->format('j') && ! $isWeekend ? 'wo-badge-success' : ''))
          <div class="py-1.5 rounded {{ $badge }}" style="{{ $badge === '' ? 'color: var(--wo-text-muted);' : '' }}">{{ $day }}</div>
        @endfor
      </div>
    </div>
  </div>

  <!-- Attendance History Table -->
  <div class="col-lg-8">
    <div class="wo-card h-100">
      <div class="wo-card-header flex-wrap">
        <h2 class="wo-card-title">Attendance History</h2>
        <form method="GET" action="{{ url('/attendance') }}" class="d-flex gap-2">
          <select name="employee" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="All">All Employees</option>
            @foreach($allEmployees as $e)
              <option value="{{ $e['id'] }}" {{ $filters['employee'] === $e['id'] ? 'selected' : '' }}>{{ $e['name'] }}</option>
            @endforeach
          </select>
          <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach(['All', 'Present', 'Remote', 'Late', 'On Leave'] as $s)
              <option value="{{ $s }}" {{ $filters['status'] === $s ? 'selected' : '' }}>{{ $s }}</option>
            @endforeach
          </select>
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
            @foreach($records as $r)
              @php($emp = getEmployeeById($r['employeeId'] ?? null))
              <tr>
                <td class="fw-medium">{{ $emp ? $emp['name'] : '-' }}</td>
                <td>{{ $r['date'] }}</td>
                <td>{{ $r['checkIn'] }}</td>
                <td>{{ $r['checkOut'] ?: 'Active' }}</td>
                <td>{{ $r['breakMinutes'] }}m</td>
                <td>{{ $r['workHours'] }}h</td>
                <td>
                  @if($r['late'] ?? false)<span class="wo-badge wo-badge-warning">Late</span>@endif
                  @if($r['earlyDeparture'] ?? false)<span class="wo-badge wo-badge-info">Early Out</span>@endif
                  @if(!($r['late'] ?? false) && !($r['earlyDeparture'] ?? false))<span class="text-muted small">—</span>@endif
                </td>
                <td><span class="wo-badge {{ statusBadgeClass($r['status'] ?? null) }}">{{ $r['status'] }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
