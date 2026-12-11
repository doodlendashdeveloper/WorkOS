@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">{{ $title }}</h1>
    <p class="wo-page-subtitle">{{ $totalTasks }} task(s) matching current filters.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ url('/kanban') }}" class="btn btn-wo-outline"><i class="bi bi-kanban me-1"></i>Kanban View</a>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal">
      <i class="bi bi-plus-lg me-1"></i>New Task
    </button>
  </div>
</div>

<!-- Filters & Sorting -->
<form method="GET" action="{{ url('/tasks') }}" class="wo-card p-3 mb-4">
  <div class="row g-2">
    <div class="col-md-3">
      <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search task title or code...">
    </div>
    <div class="col-6 col-md-2">
      <select name="status" class="form-select">
        @foreach(['All', 'Backlog', 'To Do', 'In Progress', 'In Review', 'Blocked', 'Completed'] as $s)
          <option value="{{ $s }}" {{ $filters['status'] === $s ? 'selected' : '' }}>Status: {{ $s }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="priority" class="form-select">
        @foreach(['All', 'Critical', 'High', 'Medium', 'Low'] as $pr)
          <option value="{{ $pr }}" {{ $filters['priority'] === $pr ? 'selected' : '' }}>Priority: {{ $pr }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="assignee" class="form-select">
        <option value="All" {{ $filters['assignee'] === 'All' ? 'selected' : '' }}>Assignee: All</option>
        <option value="me" {{ $filters['assignee'] === 'me' ? 'selected' : '' }}>Assigned to Me</option>
        @foreach($allEmployees as $e)
          <option value="{{ $e['id'] }}" {{ $filters['assignee'] === $e['id'] ? 'selected' : '' }}>{{ $e['name'] }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-1">
      <select name="sort" class="form-select">
        <option value="dueDate" {{ $filters['sort'] === 'dueDate' ? 'selected' : '' }}>Due</option>
        <option value="priority" {{ $filters['sort'] === 'priority' ? 'selected' : '' }}>Priority</option>
        <option value="status" {{ $filters['sort'] === 'status' ? 'selected' : '' }}>Status</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-primary flex-grow-1">Apply</button>
      <a href="{{ url('/tasks') }}" class="btn btn-wo-outline">Clear</a>
    </div>
  </div>
</form>

<div class="wo-card">
  @if(count($tasks) === 0)
    <div class="p-5 text-center">
      <i class="bi bi-check2-square fs-1 text-muted d-block mb-2"></i>
      <h3 class="h6 fw-semibold">No tasks match your filters</h3>
      <p class="text-muted small mb-3">Try clearing filters or create a new task to get started.</p>
      <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickTaskModal">Create Task</button>
    </div>
  @else
    <div class="wo-table-wrap">
      <table class="wo-table wo-sticky-table">
        <thead>
          <tr>
            <th>Task</th>
            <th>Project</th>
            <th>Assignee</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Start Date</th>
            <th>Due Date</th>
            <th>Est / Logged</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach($tasks as $t)
            @php($proj = getProjectById($t['projectId'] ?? null))
            @php($ass = getEmployeeById($t['assigneeId'] ?? null))
            <tr>
              <td style="max-width: 300px;">
                <a href="{{ url('/tasks/'.$t['id']) }}" class="fw-semibold text-reset d-block text-truncate">{{ $t['title'] }}</a>
                <span class="text-muted" style="font-size: 11px;">{{ $t['code'] }} · {{ count($t['subtasks'] ?? []) }} subtasks</span>
              </td>
              <td><a href="{{ url('/projects/'.$t['projectId']) }}" class="text-muted">{{ $proj ? $proj['code'] : '-' }}</a></td>
              <td>
                @if($ass)
                  <div class="d-flex align-items-center gap-2">
                    <span class="wo-avatar wo-avatar-sm" style="background-color: {{ $ass['color'] }}">{{ $ass['initials'] }}</span>
                    <span class="text-nowrap">{{ $ass['name'] }}</span>
                  </div>
                @endif
              </td>
              <td><span class="wo-badge {{ statusBadgeClass($t['priority'] ?? null) }}">{{ $t['priority'] }}</span></td>
              <td><span class="wo-badge {{ statusBadgeClass($t['status'] ?? null) }}">{{ $t['status'] }}</span></td>
              <td class="text-nowrap">{{ $t['startDate'] }}</td>
              <td class="text-nowrap">{{ $t['dueDate'] }}</td>
              <td class="text-nowrap">{{ $t['loggedHours'] }}h / {{ $t['estimatedHours'] }}h</td>
              <td class="text-end"><a href="{{ url('/tasks/'.$t['id']) }}" class="btn btn-wo-outline btn-sm">Details</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if($totalPages > 1)
      <div class="px-3 py-2 border-top d-flex justify-content-between align-items-center" style="border-color: var(--wo-border) !important;">
        <span class="text-muted small">Page {{ $page }} of {{ $totalPages }}</span>
        <div class="d-flex gap-1">
          @for($i = 1; $i <= $totalPages; $i++)
            <a href="{{ url('/tasks') }}?page={{ $i }}&q={{ urlencode($filters['q']) }}&status={{ $filters['status'] }}&priority={{ $filters['priority'] }}&assignee={{ $filters['assignee'] }}&sort={{ $filters['sort'] }}" class="btn btn-sm {{ $i === $page ? 'btn-primary' : 'btn-wo-outline' }}">{{ $i }}</a>
          @endfor
        </div>
      </div>
    @endif
  @endif
</div>
@endsection
