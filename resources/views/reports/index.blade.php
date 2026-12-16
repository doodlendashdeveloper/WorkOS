@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Reports &amp; Analytics</h1>
    <p class="wo-page-subtitle">Cross-module operational reporting with department filters and CSV export.</p>
  </div>
  <a href="{{ url('/reports/export') }}" class="btn btn-primary"><i class="ti ti-download me-1"></i>Export CSV</a>
</div>

<form method="GET" action="{{ url('/reports') }}" class="wo-card p-3 mb-4">
  <div class="row g-2 align-items-center">
    <div class="col-md-5">
      <select name="department" class="form-select">
        <option value="All">All Departments</option>
        @foreach($departments as $d)
          <option value="{{ $d['name'] }}" {{ $filters['department'] === $d['name'] ? 'selected' : '' }}>{{ $d['name'] }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-5">
      <select name="range" class="form-select">
        <option value="7d" {{ $filters['range'] === '7d' ? 'selected' : '' }}>Last 7 Days</option>
        <option value="30d" {{ $filters['range'] === '30d' ? 'selected' : '' }}>Last 30 Days</option>
        <option value="q4" {{ $filters['range'] === 'q4' ? 'selected' : '' }}>Q4 2026</option>
      </select>
    </div>
    <div class="col-md-2">
      <button type="submit" class="btn btn-primary w-100">Run Report</button>
    </div>
  </div>
</form>

<div class="row g-3 mb-4">
  <div class="col-lg-6">
    <div class="wo-card h-100">
      <div class="wo-card-header"><h2 class="wo-card-title">Project Completion Progress</h2></div>
      <div class="wo-card-body"><div style="height: 230px;"><canvas id="reportProjectChart"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="wo-card h-100">
      <div class="wo-card-header"><h2 class="wo-card-title">Employee Utilization &amp; Productivity</h2></div>
      <div class="wo-card-body"><div style="height: 230px;"><canvas id="reportUtilChart"></canvas></div></div>
    </div>
  </div>
</div>

<div class="wo-card">
  <div class="wo-card-header"><h2 class="wo-card-title">Project &amp; KPI Summary Report</h2></div>
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead><tr><th>Project</th><th>Department</th><th>Priority</th><th>Progress</th><th>Due Date</th><th>Status</th></tr></thead>
      <tbody>
        @foreach($projects as $p)
          <tr>
            <td class="fw-semibold">{{ $p['code'] }} — {{ $p['name'] }}</td>
            <td>{{ $p['department'] }}</td>
            <td><span class="wo-badge {{ statusBadgeClass($p['priority'] ?? null) }}">{{ $p['priority'] }}</span></td>
            <td>{{ $p['progress'] }}%</td>
            <td>{{ $p['dueDate'] }}</td>
            <td><span class="wo-badge {{ statusBadgeClass($p['status'] ?? null) }}">{{ $p['status'] }}</span></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (!window.Chart) return;
  const cssVar = (name, fallback) => getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
  new Chart(document.getElementById('reportProjectChart'), {
    type: 'bar',
    data: {
      labels: @json(array_map(fn ($p) => $p['code'] ?? '', $projects)),
      datasets: [{ label: 'Completion %', data: @json(array_map(fn ($p) => $p['progress'] ?? 0, $projects)), backgroundColor: cssVar('--wo-primary', '#E41F07'), borderRadius: 6 }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { max: 100, beginAtZero: true } } }
  });
  new Chart(document.getElementById('reportUtilChart'), {
    type: 'bar',
    data: {
      labels: @json(array_map(fn ($e) => explode(' ', $e['name'] ?? '')[0], $employees)),
      datasets: [{ label: 'Utilization %', data: @json(array_map(fn ($e) => $e['utilization'] ?? 0, $employees)), backgroundColor: cssVar('--wo-success', '#16A34A'), borderRadius: 6 }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { max: 100, beginAtZero: true } } }
  });
});
</script>
@endpush
