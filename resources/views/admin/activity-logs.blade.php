@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Activity Logs</h1>
    <p class="wo-page-subtitle">Immutable audit trail across workspace modules and administration actions.</p>
  </div>
  <form method="GET" action="{{ url('/admin/activity-logs') }}">
    <select name="module" class="form-select" onchange="this.form.submit()">
      @foreach(['All', 'Tasks', 'Kanban', 'Projects', 'Attendance', 'Time Tracking', 'File Manager', 'Performance', 'Messages', 'Administration'] as $m)
        <option value="{{ $m }}" {{ $moduleFilter === $m ? 'selected' : '' }}>Module: {{ $m }}</option>
      @endforeach
    </select>
  </form>
</div>

<div class="wo-card">
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead><tr><th>Timestamp</th><th>Actor</th><th>Module</th><th>Action</th><th>IP Address</th></tr></thead>
      <tbody>
        @foreach($logs as $l)
          @php($actor = getEmployeeById($l['actorId'] ?? null))
          <tr>
            <td class="text-nowrap text-muted">{{ $l['timestamp'] }}</td>
            <td class="fw-medium">{{ $actor ? $actor['name'] : 'System' }}</td>
            <td><span class="wo-badge wo-badge-neutral">{{ $l['module'] }}</span></td>
            <td>{{ $l['action'] }}</td>
            <td class="font-monospace text-muted">{{ $l['ip'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
