@extends('layouts.app')

@section('content')
<div class="wo-card p-4 mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
      <span class="wo-avatar wo-avatar-lg" style="background-color: {{ $employee['color'] }}; width: 56px; height: 56px; font-size: 1.15rem;">{{ $employee['initials'] }}</span>
      <div>
        <div class="d-flex align-items-center gap-2">
          <h1 class="wo-page-title mb-0">{{ $employee['name'] }}</h1>
          <span class="wo-badge {{ statusBadgeClass($employee['status'] ?? null) }}">{{ $employee['status'] }}</span>
        </div>
        <div class="text-muted small">{{ $employee['designation'] }} · {{ $employee['department'] }} ({{ $employee['team'] }})</div>
        <div class="text-muted mt-1" style="font-size: 12px;">
          <i class="bi bi-envelope me-1"></i>{{ $employee['email'] }} &nbsp;·&nbsp;
          <i class="bi bi-geo-alt me-1"></i>{{ $employee['location'] }} &nbsp;·&nbsp;
          Joined {{ $employee['joiningDate'] }}
        </div>
      </div>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ url('/messages') }}" class="btn btn-wo-outline"><i class="bi bi-chat-dots me-1"></i>Message</a>
      <span class="wo-badge wo-badge-primary px-3 py-2">Utilization: {{ $employee['utilization'] }}%</span>
    </div>
  </div>
</div>

@php($empTabs = [
  ['key' => 'overview', 'label' => 'Overview'],
  ['key' => 'tasks', 'label' => 'Tasks ('.count($empTasks).')'],
  ['key' => 'attendance', 'label' => 'Attendance'],
  ['key' => 'time-logs', 'label' => 'Time Logs'],
  ['key' => 'kpis', 'label' => 'KPIs'],
  ['key' => 'files', 'label' => 'Files'],
  ['key' => 'notes', 'label' => 'Notes'],
  ['key' => 'messages', 'label' => 'Messages'],
  ['key' => 'timeline', 'label' => 'Activity Timeline'],
])
<div class="wo-tabs">
  @foreach($empTabs as $t)
    <a href="{{ url('/employees/'.$employee['id']) }}?tab={{ $t['key'] }}" class="wo-tab-link {{ $tab === $t['key'] ? 'active' : '' }}">{{ $t['label'] }}</a>
  @endforeach
</div>

@if($tab === 'overview')
  <div class="row g-3">
    <div class="col-md-6">
      <div class="wo-card p-3 h-100">
        <h2 class="wo-card-title mb-3">Employment Details</h2>
        <div class="row g-2 small">
          <div class="col-5 text-muted">Role Access</div><div class="col-7 fw-medium">{{ $employee['role'] }}</div>
          <div class="col-5 text-muted">Department</div><div class="col-7 fw-medium">{{ $employee['department'] }}</div>
          <div class="col-5 text-muted">Team</div><div class="col-7 fw-medium">{{ $employee['team'] }}</div>
          <div class="col-5 text-muted">Phone</div><div class="col-7 fw-medium">{{ $employee['phone'] }}</div>
          <div class="col-5 text-muted">Joining Date</div><div class="col-7 fw-medium">{{ $employee['joiningDate'] }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="wo-card p-3 h-100">
        <h2 class="wo-card-title mb-3">Core Skills &amp; Competencies</h2>
        <div class="d-flex flex-wrap gap-2">
          @foreach($employee['skills'] ?? [] as $sk)
            <span class="wo-badge wo-badge-primary px-2.5 py-1.5">{{ $sk }}</span>
          @endforeach
        </div>
      </div>
    </div>
  </div>
@elseif($tab === 'tasks')
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table">
        <thead><tr><th>Code</th><th>Task</th><th>Priority</th><th>Status</th><th>Due</th></tr></thead>
        <tbody>
          @if(count($empTasks) === 0)
            <tr><td colspan="5" class="text-center text-muted py-4">No tasks assigned.</td></tr>
          @else
            @foreach($empTasks as $t)
              <tr>
                <td>{{ $t['code'] }}</td>
                <td><a href="{{ url('/tasks/'.$t['id']) }}" class="fw-medium text-reset">{{ $t['title'] }}</a></td>
                <td><span class="wo-badge {{ statusBadgeClass($t['priority'] ?? null) }}">{{ $t['priority'] }}</span></td>
                <td><span class="wo-badge {{ statusBadgeClass($t['status'] ?? null) }}">{{ $t['status'] }}</span></td>
                <td>{{ $t['dueDate'] }}</td>
              </tr>
            @endforeach
          @endif
        </tbody>
      </table>
    </div>
  </div>
@elseif($tab === 'attendance')
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table">
        <thead><tr><th>Date</th><th>Check In</th><th>Check Out</th><th>Break</th><th>Hours</th><th>Status</th></tr></thead>
        <tbody>
          @foreach($empAttendance as $a)
            <tr>
              <td>{{ $a['date'] }}</td><td>{{ $a['checkIn'] }}</td><td>{{ $a['checkOut'] ?: 'Active' }}</td><td>{{ $a['breakMinutes'] }}m</td><td>{{ $a['workHours'] }}h</td>
              <td><span class="wo-badge {{ statusBadgeClass($a['status'] ?? null) }}">{{ $a['status'] }}</span></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@elseif($tab === 'time-logs')
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table">
        <thead><tr><th>Date</th><th>Description</th><th>Duration</th></tr></thead>
        <tbody>
          @if(count($empTimeLogs) === 0)
            <tr><td colspan="3" class="text-center text-muted py-4">No time logs recorded.</td></tr>
          @else
            @foreach($empTimeLogs as $l)
              <tr><td>{{ $l['date'] }}</td><td>{{ $l['description'] }}</td><td>{{ $l['durationMinutes'] }} mins</td></tr>
            @endforeach
          @endif
        </tbody>
      </table>
    </div>
  </div>
@elseif($tab === 'kpis')
  <div class="wo-card p-3">
    @if(count($empKpis) === 0)
      <div class="text-muted small">No KPIs owned directly by {{ $employee['name'] }}.</div>
    @else
      @foreach($empKpis as $k)
        <div class="py-2 border-bottom d-flex justify-content-between" style="border-color: var(--wo-border) !important;">
          <div><span class="fw-semibold">{{ $k['name'] }}</span> <span class="text-muted small">({{ $k['actual'] }} / {{ $k['target'] }}{{ $k['unit'] }})</span></div>
          <span class="wo-badge {{ statusBadgeClass($k['status'] ?? null) }}">{{ $k['status'] }}</span>
        </div>
      @endforeach
    @endif
  </div>
@elseif($tab === 'files')
  <div class="wo-card p-3">
    @if(count($empFiles) === 0)
      <div class="text-muted small">No files owned.</div>
    @else
      @foreach($empFiles as $f)
        <div class="py-2 border-bottom d-flex justify-content-between" style="border-color: var(--wo-border) !important;">
          <span class="small fw-medium"><i class="bi bi-file-earmark me-1"></i>{{ $f['name'] }}</span>
          <span class="text-muted small">{{ $f['size'] }}</span>
        </div>
      @endforeach
    @endif
  </div>
@elseif($tab === 'notes')
  <div class="wo-card p-3">
    @if(count($empNotes) === 0)
      <div class="text-muted small">No notes authored.</div>
    @else
      @foreach($empNotes as $n)
        <div class="py-2 border-bottom" style="border-color: var(--wo-border) !important;">
          <a href="{{ url('/notes') }}?id={{ $n['id'] }}" class="fw-semibold small text-reset">{{ $n['title'] }}</a>
          <div class="text-muted" style="font-size: 12px;">{{ $n['updatedAt'] }}</div>
        </div>
      @endforeach
    @endif
  </div>
@elseif($tab === 'messages')
  <div class="wo-card p-3">
    @if(count($empMessages) === 0)
      <div class="text-muted small">No recent channel messages.</div>
    @else
      @foreach($empMessages as $m)
        <div class="py-2 border-bottom small" style="border-color: var(--wo-border) !important;">
          <div>{{ $m['text'] }}</div>
          <div class="text-muted" style="font-size: 11px;">{{ $m['timestamp'] }}</div>
        </div>
      @endforeach
    @endif
  </div>
@else
  <div class="wo-card p-3">
    @if(count($empActivity) === 0)
      <div class="text-muted small">No recent activity logged.</div>
    @else
      @foreach($empActivity as $a)
        <div class="py-2 border-bottom d-flex justify-content-between small" style="border-color: var(--wo-border) !important;">
          <span>{{ $a['action'] }}</span>
          <span class="text-muted">{{ $a['timestamp'] }}</span>
        </div>
      @endforeach
    @endif
  </div>
@endif
@endsection
