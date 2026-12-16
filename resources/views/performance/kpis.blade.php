@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">KPI &amp; Performance</h1>
    <p class="wo-page-subtitle">Targets vs actuals, department performance comparisons, and operational KPIs.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ url('/reviews') }}" class="btn btn-wo-outline">Performance Reviews</a>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newKpiModal">
      <i class="ti ti-plus me-1"></i>New KPI
    </button>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="wo-kpi-card"><div class="wo-kpi-label">Overall Company Performance</div><div class="wo-kpi-value">{{ $avgScore }}%</div></div>
  </div>
  <div class="col-md-4">
    <div class="wo-kpi-card"><div class="wo-kpi-label">Active KPIs Tracked</div><div class="wo-kpi-value">{{ count($kpis) }}</div></div>
  </div>
  <div class="col-md-4">
    <div class="wo-kpi-card"><div class="wo-kpi-label">On Track / Exceeded</div><div class="wo-kpi-value text-success">{{ count(array_filter($kpis, fn ($k) => ($k['status'] ?? null) !== 'At Risk')) }} / {{ count($kpis) }}</div></div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-6">
    <div class="wo-card h-100">
      <div class="wo-card-header"><h2 class="wo-card-title">Department Performance Comparison</h2></div>
      <div class="wo-card-body"><div style="height: 220px;"><canvas id="kpiDeptChart"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="wo-card h-100">
      <div class="wo-card-header"><h2 class="wo-card-title">Quarterly Performance Trend</h2></div>
      <div class="wo-card-body"><div style="height: 220px;"><canvas id="kpiTrendChart"></canvas></div></div>
    </div>
  </div>
</div>

<div class="wo-card">
  <div class="wo-card-header flex-wrap">
    <h2 class="wo-card-title">KPI Targets vs Actuals</h2>
    <form method="GET" action="{{ url('/kpis') }}">
      <select name="department" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="All">All Departments</option>
        @foreach($departments as $d)
          <option value="{{ $d['name'] }}" {{ $deptFilter === $d['name'] ? 'selected' : '' }}>{{ $d['name'] }}</option>
        @endforeach
      </select>
    </form>
  </div>
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead><tr><th>KPI Metric</th><th>Department</th><th>Owner</th><th>Target</th><th>Actual</th><th>Period</th><th>Status</th></tr></thead>
      <tbody>
        @foreach($kpis as $k)
          @php($owner = getEmployeeById($k['ownerId'] ?? null))
          <tr>
            <td class="fw-semibold">{{ $k['name'] }}<div class="text-muted" style="font-size: 11px;">{{ $k['category'] }}</div></td>
            <td>{{ $k['department'] }}</td>
            <td>{{ $owner ? $owner['name'] : '-' }}</td>
            <td>{{ $k['target'] }}{{ $k['unit'] }}</td>
            <td class="fw-semibold">{{ $k['actual'] }}{{ $k['unit'] }}</td>
            <td>{{ $k['period'] }}</td>
            <td><span class="wo-badge {{ statusBadgeClass($k['status'] ?? null) }}">{{ $k['status'] }}</span></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="newKpiModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/kpis') }}" method="POST">
      @csrf
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6">Configure New KPI</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">KPI Name</label><input type="text" name="name" class="form-control" required placeholder="e.g., Sprint Velocity Accuracy"></div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Department</label><select name="department" class="form-select">@foreach($departments as $d)<option value="{{ $d['name'] }}">{{ $d['name'] }}</option>@endforeach</select></div>
          <div class="col-6"><label class="form-label">Owner</label><select name="ownerId" class="form-select">@foreach($allEmployees as $e)<option value="{{ $e['id'] }}">{{ $e['name'] }}</option>@endforeach</select></div>
        </div>
        <div class="row g-3">
          <div class="col-4"><label class="form-label">Target</label><input type="number" step="0.1" name="target" class="form-control" value="90"></div>
          <div class="col-4"><label class="form-label">Actual</label><input type="number" step="0.1" name="actual" class="form-control" value="85"></div>
          <div class="col-4"><label class="form-label">Unit</label><input type="text" name="unit" class="form-control" value="%"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save KPI</button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (!window.Chart) return;
  const cssVar = (name, fallback) => getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
  const primaryColor = cssVar('--wo-primary', '#E41F07');
  const successColor = cssVar('--wo-success', '#16A34A');
  new Chart(document.getElementById('kpiDeptChart'), {
    type: 'bar',
    data: {
      labels: @json(array_map(fn ($d) => $d['name'] ?? '', $departments)),
      datasets: [{ label: 'Score %', data: @json(array_map(fn ($d) => $d['productivity'] ?? 0, $departments)), backgroundColor: primaryColor, borderRadius: 6 }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 } } }
  });
  new Chart(document.getElementById('kpiTrendChart'), {
    type: 'line',
    data: {
      labels: ['Q1', 'Q2', 'Q3', 'Q4'],
      datasets: [{ label: 'Company KPI Score', data: [81, 85, 88, {{ $avgScore }}], borderColor: successColor, tension: 0.3, fill: false }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { min: 70, max: 100 } } }
  });
});
</script>
@endpush
