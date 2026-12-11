@extends('layouts.app')

@section('content')
@php($mgr = getEmployeeById($project['managerId'] ?? null))

<div class="wo-page-header">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="wo-badge wo-badge-neutral">{{ $project['code'] }}</span>
      <span class="wo-badge {{ statusBadgeClass($project['status'] ?? null) }}">{{ $project['status'] }}</span>
      <span class="wo-badge {{ statusBadgeClass($project['priority'] ?? null) }}">{{ $project['priority'] }}</span>
    </div>
    <h1 class="wo-page-title">{{ $project['name'] }}</h1>
    <p class="wo-page-subtitle">{{ $project['department'] }} · Lead: {{ $mgr ? $mgr['name'] : '-' }} · Due {{ $project['dueDate'] }}</p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal">
      <i class="bi bi-plus-lg me-1"></i>Add Task
    </button>
  </div>
</div>

<!-- Project Workspace Tabs -->
<div class="wo-tabs">
  @php($tabs = [
    ['key' => 'overview', 'label' => 'Overview', 'icon' => 'bi-info-circle'],
    ['key' => 'tasks', 'label' => 'Tasks ('.count($projectTasks).')', 'icon' => 'bi-list-task'],
    ['key' => 'kanban', 'label' => 'Kanban', 'icon' => 'bi-kanban'],
    ['key' => 'milestones', 'label' => 'Milestones ('.count($projectMilestones).')', 'icon' => 'bi-flag'],
    ['key' => 'files', 'label' => 'Files', 'icon' => 'bi-folder2'],
    ['key' => 'calendar', 'label' => 'Calendar', 'icon' => 'bi-calendar3'],
    ['key' => 'activity', 'label' => 'Activity', 'icon' => 'bi-activity'],
  ])
  @foreach($tabs as $t)
    <a href="{{ url('/projects/'.$project['id']) }}?tab={{ $t['key'] }}" class="wo-tab-link {{ $tab === $t['key'] ? 'active' : '' }}">
      <i class="bi {{ $t['icon'] }} me-1"></i>{{ $t['label'] }}
    </a>
  @endforeach
</div>

@if($tab === 'overview')
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="wo-card mb-3">
        <div class="wo-card-header"><h2 class="wo-card-title">Project Scope &amp; Objectives</h2></div>
        <div class="wo-card-body">
          <p class="mb-3">{{ $project['description'] }}</p>
          <div class="row g-3">
            <div class="col-sm-4">
              <div class="p-3 rounded" style="background: var(--wo-surface-subtle);">
                <div class="text-muted small">Overall Progress</div>
                <div class="h4 fw-bold mb-1">{{ $project['progress'] }}%</div>
                <div class="progress" style="height: 6px;"><div class="progress-bar" style="width: {{ $project['progress'] }}%; background: var(--wo-primary);"></div></div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="p-3 rounded" style="background: var(--wo-surface-subtle);">
                <div class="text-muted small">Allocated Budget</div>
                <div class="h4 fw-bold mb-0">{{ $project['budget'] }}</div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="p-3 rounded" style="background: var(--wo-surface-subtle);">
                <div class="text-muted small">Timeline</div>
                <div class="fw-semibold small mt-1">{{ $project['startDate'] }} → {{ $project['dueDate'] }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="wo-card">
        <div class="wo-card-header"><h2 class="wo-card-title">Assigned Team</h2></div>
        <div class="wo-card-body">
          @foreach($project['teamIds'] ?? [] as $tid)
            @php($member = getEmployeeById($tid))
            @if($member)
              <a href="{{ url('/employees/'.$member['id']) }}" class="d-flex align-items-center gap-2 mb-3 text-reset">
                <span class="wo-avatar" style="background-color: {{ $member['color'] }}">{{ $member['initials'] }}</span>
                <div>
                  <div class="fw-medium small">{{ $member['name'] }}</div>
                  <div class="text-muted" style="font-size: 11px;">{{ $member['designation'] }}</div>
                </div>
              </a>
            @endif
          @endforeach
        </div>
      </div>
    </div>
  </div>
@elseif($tab === 'tasks')
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table wo-sticky-table">
        <thead>
          <tr><th>Task</th><th>Assignee</th><th>Priority</th><th>Status</th><th>Due Date</th><th>Hours</th></tr>
        </thead>
        <tbody>
          @foreach($projectTasks as $t)
            @php($ass = getEmployeeById($t['assigneeId'] ?? null))
            <tr>
              <td><a href="{{ url('/tasks/'.$t['id']) }}" class="fw-medium text-reset">{{ $t['code'] }} — {{ $t['title'] }}</a></td>
              <td>{{ $ass ? $ass['name'] : 'Unassigned' }}</td>
              <td><span class="wo-badge {{ statusBadgeClass($t['priority'] ?? null) }}">{{ $t['priority'] }}</span></td>
              <td><span class="wo-badge {{ statusBadgeClass($t['status'] ?? null) }}">{{ $t['status'] }}</span></td>
              <td>{{ $t['dueDate'] }}</td>
              <td>{{ $t['loggedHours'] }} / {{ $t['estimatedHours'] }}h</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@elseif($tab === 'kanban')
  <div class="wo-kanban-board">
    @foreach($kanbanColumns as $col)
      @php($colTasks = array_values(array_filter($projectTasks, fn ($t) => ($t['status'] ?? null) === $col)))
      <div class="wo-kanban-col">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="fw-semibold small">{{ $col }}</span>
          <span class="wo-badge wo-badge-neutral">{{ count($colTasks) }}</span>
        </div>
        @foreach($colTasks as $t)
          <a href="{{ url('/tasks/'.$t['id']) }}" class="wo-kanban-card d-block text-reset">
            <div class="d-flex justify-content-between mb-1">
              <span class="text-muted" style="font-size: 11px;">{{ $t['code'] }}</span>
              <span class="wo-badge {{ statusBadgeClass($t['priority'] ?? null) }}">{{ $t['priority'] }}</span>
            </div>
            <div class="fw-medium small">{{ $t['title'] }}</div>
          </a>
        @endforeach
      </div>
    @endforeach
  </div>
@elseif($tab === 'milestones')
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table">
        <thead><tr><th>Milestone</th><th>Owner</th><th>Due Date</th><th>Progress</th><th>Status</th></tr></thead>
        <tbody>
          @foreach($projectMilestones as $m)
            @php($owner = getEmployeeById($m['ownerId'] ?? null))
            <tr>
              <td class="fw-medium">{{ $m['title'] }}</td>
              <td>{{ $owner ? $owner['name'] : '-' }}</td>
              <td>{{ $m['dueDate'] }}</td>
              <td>{{ $m['progress'] }}%</td>
              <td><span class="wo-badge {{ statusBadgeClass($m['status'] ?? null) }}">{{ $m['status'] }}</span></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@elseif($tab === 'files')
  <div class="row g-3">
    @foreach($projectFiles as $f)
      <div class="col-md-3">
        <div class="wo-card p-3">
          <i class="bi bi-file-earmark-text fs-4 text-primary d-block mb-2"></i>
          <div class="fw-medium small text-truncate">{{ $f['name'] }}</div>
          <div class="text-muted" style="font-size: 11px;">{{ $f['size'] }} · {{ $f['modifiedAt'] }}</div>
        </div>
      </div>
    @endforeach
  </div>
@elseif($tab === 'calendar')
  <div class="wo-card p-3">
    @foreach($projectEvents as $ev)
      <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="border-color: var(--wo-border) !important;">
        <div>
          <div class="fw-medium small">{{ $ev['title'] }}</div>
          <div class="text-muted" style="font-size: 12px;">{{ $ev['date'] }} · {{ $ev['time'] }} · {{ $ev['location'] }}</div>
        </div>
        <span class="wo-badge wo-badge-primary">{{ $ev['type'] }}</span>
      </div>
    @endforeach
  </div>
@else
  <div class="wo-card p-3">
    @foreach($projectActivity as $a)
      @php($actor = getEmployeeById($a['actorId'] ?? null))
      <div class="d-flex justify-content-between py-2 border-bottom" style="border-color: var(--wo-border) !important;">
        <div class="small"><span class="fw-semibold">{{ $actor ? $actor['name'] : 'System' }}</span> — {{ $a['action'] }}</div>
        <span class="text-muted" style="font-size: 11px;">{{ $a['timestamp'] }}</span>
      </div>
    @endforeach
  </div>
@endif
@endsection
