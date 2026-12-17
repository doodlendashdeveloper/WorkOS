@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Executive Dashboard</h1>
    <p class="wo-page-subtitle">Workforce utilization, delivery velocity, and operational health for {{ $orgSettings['fiscalQuarter'] ?? '' }}.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="{{ url('/reports') }}" class="btn btn-wo-outline"><i class="ti ti-report-analytics me-1"></i>Analytics</a>
    @can('create', \App\Models\Tasks\Task::class)
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal">
        <i class="ti ti-plus me-1"></i>Create Task
      </button>
    @endcan
  </div>
</div>

<!-- KPI Summary Grid -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2">
    <div class="wo-kpi-card h-100">
      <div class="d-flex align-items-center justify-content-between">
        <span class="wo-kpi-label">Total Employees</span>
        <span class="wo-kpi-icon wo-badge-primary"><i class="ti ti-users"></i></span>
      </div>
      <div class="wo-kpi-value">{{ $stats['totalEmployees'] }}</div>
      <div class="text-muted mt-1" style="font-size: 11px;">{{ $stats['departmentsCount'] }} departments · {{ $stats['teamsCount'] }} teams</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="wo-kpi-card h-100">
      <div class="d-flex align-items-center justify-content-between">
        <span class="wo-kpi-label">Active Projects</span>
        <span class="wo-kpi-icon wo-badge-info"><i class="ti ti-briefcase"></i></span>
      </div>
      <div class="wo-kpi-value">{{ $stats['activeProjects'] }}</div>
      <div class="text-muted mt-1" style="font-size: 11px;">{{ $stats['totalProjects'] }} total projects</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="wo-kpi-card h-100">
      <div class="d-flex align-items-center justify-content-between">
        <span class="wo-kpi-label">Tasks In Progress</span>
        <span class="wo-kpi-icon wo-badge-warning"><i class="ti ti-refresh"></i></span>
      </div>
      <div class="wo-kpi-value">{{ $stats['tasksInProgress'] }}</div>
      <div class="text-muted mt-1" style="font-size: 11px;">{{ count($taskDistribution) }} workflow stages</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="wo-kpi-card h-100">
      <div class="d-flex align-items-center justify-content-between">
        <span class="wo-kpi-label">Completed Tasks</span>
        <span class="wo-kpi-icon wo-badge-success"><i class="ti ti-checks"></i></span>
      </div>
      <div class="wo-kpi-value">{{ $stats['completedTasks'] }}</div>
      <div class="text-muted mt-1" style="font-size: 11px;">{{ array_sum($tasksCompletedSeries) }} completed this week</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="wo-kpi-card h-100">
      <div class="d-flex align-items-center justify-content-between">
        <span class="wo-kpi-label">Pending Tasks</span>
        <span class="wo-kpi-icon wo-badge-danger"><i class="ti ti-hourglass"></i></span>
      </div>
      <div class="wo-kpi-value">{{ $stats['pendingTasks'] }}</div>
      <div class="text-muted mt-1" style="font-size: 11px;">Backlog, To Do &amp; Blocked · {{ $stats['overdueTasks'] }} overdue</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="wo-kpi-card h-100">
      <div class="d-flex align-items-center justify-content-between">
        <span class="wo-kpi-label">Today's Attendance</span>
        <span class="wo-kpi-icon wo-badge-success"><i class="ti ti-user-check"></i></span>
      </div>
      <div class="wo-kpi-value">{{ $stats['attendanceRate'] }}%</div>
      <div class="text-muted mt-1" style="font-size: 11px;">{{ $stats['attendanceTodayCount'] }}/{{ $stats['totalEmployees'] }} attended · {{ $stats['checkedInNow'] }} checked in</div>
    </div>
  </div>
</div>

<!-- Analytics Row -->
<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="wo-card h-100">
      <div class="wo-card-header">
        <h2 class="wo-card-title">Task Completion Trends &amp; Attendance Overview</h2>
        <span class="wo-badge wo-badge-neutral">Last 7 Days</span>
      </div>
      <div class="wo-card-body">
        <div style="height: 250px;">
          <canvas id="completionTrendsChart"></canvas>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="wo-card h-100">
      <div class="wo-card-header">
        <h2 class="wo-card-title">Task Distribution</h2>
        <a href="{{ url('/kanban') }}" class="small text-primary">Open Board</a>
      </div>
      <div class="wo-card-body d-flex flex-column justify-content-center">
        <div style="height: 210px;">
          <canvas id="taskDistributionChart"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Project Progress & Department Productivity -->
<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="wo-card h-100">
      <div class="wo-card-header">
        <h2 class="wo-card-title">Project Progress</h2>
        <a href="{{ url('/projects') }}" class="small text-primary">View all</a>
      </div>
      <div class="wo-table-wrap">
        <table class="wo-table">
          <thead>
            <tr>
              <th>Project</th>
              <th>Lead</th>
              <th>Progress</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @foreach($projects as $p)
              @php($lead = getEmployeeById($p['managerId'] ?? null))
              <tr>
                <td>
                  <a href="{{ url('/projects/'.$p['id']) }}" class="fw-semibold text-reset d-block">{{ $p['name'] }}</a>
                  <span class="text-muted" style="font-size: 11px;">{{ $p['code'] }} · Due {{ $p['dueDate'] }}</span>
                </td>
                <td>
                  @if($lead)
                    <div class="d-flex align-items-center gap-2">
                      <span class="wo-avatar wo-avatar-sm" style="background-color: {{ $lead['color'] }}">{{ $lead['initials'] }}</span>
                      <span>{{ $lead['name'] }}</span>
                    </div>
                  @endif
                </td>
                <td style="min-width: 130px;">
                  <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height: 6px;">
                      <div class="progress-bar" style="width: {{ $p['progress'] }}%; background-color: var(--wo-primary);"></div>
                    </div>
                    <span class="small fw-medium">{{ $p['progress'] }}%</span>
                  </div>
                </td>
                <td><span class="wo-badge {{ statusBadgeClass($p['status'] ?? null) }}">{{ $p['status'] }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="wo-card h-100">
      <div class="wo-card-header">
        <h2 class="wo-card-title">Department Productivity</h2>
        <a href="{{ url('/departments') }}" class="small text-primary">Departments</a>
      </div>
      <div class="wo-card-body">
        <div style="height: 220px;">
          <canvas id="deptProductivityChart"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Operational Row: Deadlines, Approvals, Team Performance, Recent Activity -->
<div class="row g-3">
  <div class="col-lg-4">
    <div class="wo-card h-100">
      <div class="wo-card-header">
        <h2 class="wo-card-title">Upcoming Deadlines</h2>
        <a href="{{ url('/tasks') }}" class="small text-primary">All tasks</a>
      </div>
      <div class="wo-card-body p-0">
        <div class="list-group list-group-flush">
          @foreach($upcomingDeadlines as $t)
            @php($ass = getEmployeeById($t['assigneeId'] ?? null))
            <a href="{{ url('/tasks/'.$t['id']) }}" class="list-group-item list-group-item-action px-3 py-2.5 bg-transparent" style="border-color: var(--wo-border); color: var(--wo-text);">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="fw-medium small">{{ $t['title'] }}</div>
                <span class="wo-badge {{ statusBadgeClass($t['priority'] ?? null) }}">{{ $t['priority'] }}</span>
              </div>
              <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 11px;">
                <span>{{ $t['code'] }} · {{ $ass ? $ass['name'] : 'Unassigned' }}</span>
                <span>Due {{ $t['dueDate'] }}</span>
              </div>
            </a>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="wo-card h-100">
      <div class="wo-card-header">
        <h2 class="wo-card-title">Pending Approvals</h2>
        <span class="wo-badge wo-badge-warning">{{ collect($approvals)->where('status', 'Pending')->count() }} pending</span>
      </div>
      <div class="wo-card-body p-0">
        <div class="list-group list-group-flush">
          @foreach($approvals as $a)
            @php($emp = getEmployeeById($a['employeeId'] ?? null))
            <div class="list-group-item px-3 py-2.5 bg-transparent" style="border-color: var(--wo-border); color: var(--wo-text);">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-semibold small">{{ $emp ? $emp['name'] : 'Employee' }} · {{ $a['type'] }}</span>
                <span class="wo-badge {{ statusBadgeClass($a['status'] ?? null) }}">{{ $a['status'] }}</span>
              </div>
              <div class="text-muted mb-2" style="font-size: 12px;">{{ $a['detail'] }}</div>
              @if(($a['status'] ?? null) === 'Pending' && $isManagerOrAdmin)
                <div class="d-flex gap-2">
                  <form action="{{ url('/approvals/'.$a['id'].'/decide') }}" method="POST">
                    @csrf
                    <input type="hidden" name="decision" value="Approved">
                    <button type="submit" class="btn btn-sm btn-primary py-0.5 px-2" style="font-size: 11px;">Approve</button>
                  </form>
                  <form action="{{ url('/approvals/'.$a['id'].'/decide') }}" method="POST">
                    @csrf
                    <input type="hidden" name="decision" value="Rejected">
                    <button type="submit" class="btn btn-sm btn-wo-outline py-0.5 px-2" style="font-size: 11px;">Decline</button>
                  </form>
                </div>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="wo-card h-100">
      <div class="wo-card-header">
        <h2 class="wo-card-title">Team Performance &amp; Activity</h2>
        <a href="{{ url('/kpis') }}" class="small text-primary">KPIs</a>
      </div>
      <div class="wo-card-body">
        <div class="mb-3">
          @foreach($teamPerformance as $emp)
            <div class="d-flex align-items-center justify-content-between mb-2">
              <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="wo-avatar wo-avatar-sm" style="background-color: {{ $emp['color'] }}">{{ $emp['initials'] }}</span>
                <div class="text-truncate">
                  <div class="small fw-medium text-truncate">{{ $emp['name'] }}</div>
                </div>
              </div>
              <div class="d-flex align-items-center gap-2" style="width: 110px;">
                <div class="progress flex-grow-1" style="height: 5px;">
                  <div class="progress-bar bg-success" style="width: {{ $emp['utilization'] }}%"></div>
                </div>
                <span class="text-muted" style="font-size: 11px;">{{ $emp['utilization'] }}%</span>
              </div>
            </div>
          @endforeach
        </div>
        <hr style="border-color: var(--wo-border);">
        <div class="fw-semibold small mb-2">Recent Activity</div>
        @foreach(array_slice($recentActivity, 0, 4) as $act)
          <div class="d-flex gap-2 mb-2" style="font-size: 12px;">
            <i class="ti ti-point text-primary fs-5 lh-1"></i>
            <div>
              <span class="fw-medium">{{ $act['actorName'] ?? 'System' }}</span>:
              <span class="text-muted">{{ $act['action'] }}</span>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (!window.Chart) return;
  const cssVar = (name, fallback) => getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
  const mutedColor = cssVar('--wo-text-muted', '#6B7280');
  const primaryColor = cssVar('--wo-primary', '#E41F07');
  const primarySoft = cssVar('--wo-primary-soft', 'rgba(79,70,229,0.12)');
  const gridColor = cssVar('--wo-border', 'rgba(148,163,184,0.15)');

  new Chart(document.getElementById('completionTrendsChart'), {
    type: 'line',
    data: {
      labels: @json($trendLabels),
      datasets: [
        {
          label: 'Tasks Completed',
          data: @json($tasksCompletedSeries),
          borderColor: primaryColor,
          backgroundColor: primarySoft,
          fill: true,
          tension: 0.35
        },
        {
          label: 'Attendance %',
          data: @json($attendanceSeries),
          borderColor: cssVar('--wo-success', '#16A34A'),
          backgroundColor: 'transparent',
          borderDash: [4, 4],
          tension: 0.3
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom', labels: { color: mutedColor, boxWidth: 10 } } },
      scales: {
        x: { grid: { display: false }, ticks: { color: mutedColor } },
        y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: mutedColor } }
      }
    }
  });

  new Chart(document.getElementById('taskDistributionChart'), {
    type: 'doughnut',
    data: {
      labels: @json(array_keys($taskDistribution)),
      datasets: [{
        data: @json(array_values($taskDistribution)),
        backgroundColor: [cssVar('--wo-text-faint', '#9CA3AF'), cssVar('--wo-text-muted', '#6B7280'), primaryColor, cssVar('--wo-info', '#0284C7'), cssVar('--wo-danger', '#DC2626'), cssVar('--wo-success', '#16A34A')],
        borderWidth: 0
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '66%',
      plugins: { legend: { position: 'bottom', labels: { color: mutedColor, boxWidth: 10, font: { size: 11 } } } }
    }
  });

  new Chart(document.getElementById('deptProductivityChart'), {
    type: 'bar',
    data: {
      labels: @json(array_map(fn ($d) => $d['name'] ?? '', $departments)),
      datasets: [{
        label: 'Productivity Score',
        data: @json(array_map(fn ($d) => $d['productivity'] ?? 0, $departments)),
        backgroundColor: primaryColor,
        borderRadius: 6,
        barThickness: 18
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { max: 100, beginAtZero: true, grid: { color: gridColor }, ticks: { color: mutedColor } },
        y: { grid: { display: false }, ticks: { color: mutedColor } }
      }
    }
  });
});
</script>
@endpush
