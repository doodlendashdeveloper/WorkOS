@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Workforce Analytics</h1>
    <p class="wo-page-subtitle">Live organizational metrics computed from real WorksOS data.</p>
  </div>
  <a href="{{ url('/reports') }}" class="btn btn-wo-outline"><i class="ti ti-report-analytics me-1"></i>Reports</a>
</div>

@php $o = $overview; @endphp
<div class="row g-3 mb-4">
  <div class="col-md-3 col-6"><div class="wo-kpi-card"><div class="wo-kpi-label">Employees</div><div class="wo-kpi-value">{{ $o['employees_total'] }}</div><div class="text-muted small">{{ $o['employees_active'] }} active</div></div></div>
  <div class="col-md-3 col-6"><div class="wo-kpi-card"><div class="wo-kpi-label">Active Projects</div><div class="wo-kpi-value">{{ $o['projects_active'] }}</div><div class="text-muted small">of {{ $o['projects'] }} total</div></div></div>
  <div class="col-md-3 col-6"><div class="wo-kpi-card"><div class="wo-kpi-label">Tasks Completed</div><div class="wo-kpi-value">{{ $o['tasks_completed'] }}</div><div class="text-muted small">{{ $o['tasks_pending'] }} open · {{ $o['tasks_overdue'] }} overdue</div></div></div>
  <div class="col-md-3 col-6"><div class="wo-kpi-card"><div class="wo-kpi-label">Avg KPI Achievement</div><div class="wo-kpi-value">{{ $kpi['avg_achievement'] !== null ? $kpi['avg_achievement'].'%' : '—' }}</div><div class="text-muted small">{{ $kpi['total_scores'] }} scores</div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="wo-card h-100">
      <div class="wo-card-header"><h2 class="wo-card-title">Task Throughput — Last 12 Weeks</h2></div>
      <div class="wo-card-body"><div style="height:280px;"><canvas id="prodChart"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="wo-card h-100">
      <div class="wo-card-header"><h2 class="wo-card-title">Workload — Open Tasks per Employee</h2></div>
      <div class="wo-table-wrap" style="max-height:280px;overflow:auto;">
        <table class="wo-table">
          <thead><tr><th>Employee</th><th>Open</th><th>Overdue</th></tr></thead>
          <tbody>
            @forelse($workload as $w)
              <tr><td class="fw-medium">{{ $w['name'] }}</td><td>{{ $w['open'] }}</td><td class="{{ $w['overdue'] ? 'text-danger fw-semibold' : '' }}">{{ $w['overdue'] }}</td></tr>
            @empty
              <tr><td colspan="3" class="text-center text-muted py-3">No open tasks.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">KPI Achievement Distribution</h2></div>
      <div class="wo-card-body">
        <div style="height:220px;"><canvas id="kpiChart"></canvas></div>
        <div class="d-flex justify-content-around text-center mt-2 small">
          <div><div class="fw-bold fs-5">{{ $kpi['achieved_100'] }}</div><div class="text-muted">≥100%</div></div>
          <div><div class="fw-bold fs-5">{{ $kpi['below_80'] }}</div><div class="text-muted">&lt;80%</div></div>
          <div><div class="fw-bold fs-5">{{ $performance['avg_rating'] ?? '—' }}</div><div class="text-muted">Avg rating</div></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">Review Rating Distribution</h2></div>
      <div class="wo-card-body"><div style="height:260px;"><canvas id="ratingChart"></canvas></div></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">Activity Volume — Last 30 Days</h2></div>
      <div class="wo-card-body"><div style="height:260px;"><canvas id="activityChart"></canvas></div></div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
@php
  $ratingDist = [1,2,3,4,5];
  foreach ($ratingDist as $i) { $ratingDist[$i-1] = (int)($performance['distribution'][$i] ?? 0); }
@endphp
<script>
const palette = { primary:'#E41F07', success:'#22c55e', warning:'#f59e0b', info:'#3b82f6', muted:'#94a3b8', grid:'rgba(128,128,128,.15)' };
const baseOpts = { responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'bottom',labels:{boxWidth:12,font:{size:11}}}}, scales:{x:{grid:{display:false},ticks:{font:{size:10}}},y:{grid:{color:palette.grid},ticks:{font:{size:10}}}} };

new Chart(document.getElementById('prodChart'), { type:'line',
  data:{ labels: @json($productivity['labels']), datasets:[
    {label:'Completed',data:@json($productivity['completed']),borderColor:palette.success,backgroundColor:palette.success+'22',fill:true,tension:.35},
    {label:'On-time',data:@json($productivity['on_time']),borderColor:palette.info,backgroundColor:palette.info+'22',fill:true,tension:.35},
    {label:'Overdue',data:@json($productivity['overdue']),borderColor:palette.primary,tension:.35}
  ]}, options: baseOpts });

new Chart(document.getElementById('kpiChart'), { type:'doughnut',
  data:{ labels:['≥100%','80–99%','&lt;80%'], datasets:[{data:[{{ $kpi['achieved_100'] }},{{ $kpi['mid_80'] }},{{ $kpi['below_80'] }}],backgroundColor:[palette.success,palette.info,palette.primary]}]},
  options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'bottom',labels:{boxWidth:12,font:{size:10}}}} } });

new Chart(document.getElementById('ratingChart'), { type:'bar',
  data:{ labels:['1★','2★','3★','4★','5★'], datasets:[{data:{{ json_encode($ratingDist) }},backgroundColor:palette.primary,borderRadius:6}]},
  options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{x:{grid:{display:false}},y:{grid:{color:palette.grid},beginAtZero:true,ticks:{precision:0,font:{size:10}}}} } });

new Chart(document.getElementById('activityChart'), { type:'bar',
  data:{ labels:@json($activity['labels']), datasets:[{data:@json($activity['values']),backgroundColor:palette.info,borderRadius:3}]},
  options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{x:{grid:{display:false},ticks:{maxTicksLimit:10,font:{size:9}}},y:{grid:{color:palette.grid},beginAtZero:true,ticks:{precision:0,font:{size:10}}}} } });
</script>
@endpush
