@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">{{ $title }}</h1>
    <p class="wo-page-subtitle">{{ $totalTasks }} task(s) matching current filters.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ url('/kanban') }}" class="btn btn-wo-outline"><i class="ti ti-layout-kanban me-1"></i>Kanban View</a>
    @can('create', \App\Models\Tasks\Task::class)
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal">
        <i class="ti ti-plus me-1"></i>New Task
      </button>
    @endcan
  </div>
</div>

<!-- Filters & Sorting -->
<form method="GET" action="{{ url('/tasks') }}" class="wo-card p-3 mb-4">
  <div class="row g-2">
    <div class="col-md-3">
      <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Search task title or code...">
    </div>
    <div class="col-6 col-md-2">
      <select name="status" class="form-select">
        @foreach(['All', 'Backlog', 'To Do', 'In Progress', 'In Review', 'Blocked', 'Completed', 'Cancelled'] as $s)
          <option value="{{ $s }}" {{ ($filters['status'] ?? 'All') === $s ? 'selected' : '' }}>Status: {{ $s }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="priority" class="form-select">
        @foreach(['All', 'Critical', 'High', 'Medium', 'Low'] as $pr)
          <option value="{{ $pr }}" {{ ($filters['priority'] ?? 'All') === $pr ? 'selected' : '' }}>Priority: {{ $pr }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="assignee" class="form-select">
        <option value="All" {{ ($filters['assignee'] ?? 'All') === 'All' ? 'selected' : '' }}>Assignee: All</option>
        <option value="me" {{ ($filters['assignee'] ?? null) === 'me' ? 'selected' : '' }}>Assigned to Me</option>
        @foreach($allEmployees as $e)
          <option value="{{ $e->id }}" {{ (string) ($filters['assignee'] ?? '') === (string) $e->id ? 'selected' : '' }}>{{ $e->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-1">
      <select name="sort" class="form-select">
        <option value="dueDate" {{ ($filters['sort'] ?? 'dueDate') === 'dueDate' ? 'selected' : '' }}>Due</option>
        <option value="priority" {{ ($filters['sort'] ?? null) === 'priority' ? 'selected' : '' }}>Priority</option>
        <option value="status" {{ ($filters['sort'] ?? null) === 'status' ? 'selected' : '' }}>Status</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-primary flex-grow-1">Apply</button>
      <a href="{{ url('/tasks') }}" class="btn btn-wo-outline">Clear</a>
    </div>
  </div>
</form>

<div class="wo-card">
  @if($tasks->isEmpty())
    <div class="p-5 text-center">
      <i class="ti ti-checkbox fs-1 text-muted d-block mb-2"></i>
      <h3 class="h6 fw-semibold">No tasks match your filters</h3>
      <p class="text-muted small mb-3">Try clearing filters or create a new task to get started.</p>
      @can('create', \App\Models\Tasks\Task::class)
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quickTaskModal">Create Task</button>
      @endcan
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
            <tr>
              <td style="max-width: 300px;">
                <a href="{{ url('/tasks/'.$t->id) }}" class="fw-semibold text-reset d-block text-truncate">{{ $t->title }}</a>
                <span class="text-muted" style="font-size: 11px;">{{ $t->reference }} · {{ $t->subtasks->count() }} subtasks</span>
              </td>
              <td><a href="{{ $t->project ? url('/projects/'.$t->project->id) : '#' }}" class="text-muted">{{ $t->project?->code ?? '—' }}</a></td>
              <td>{{ $t->assignees->pluck('user.name')->filter()->implode(', ') ?: '—' }}</td>
              <td><span class="wo-badge {{ statusBadgeClass($t->priority) }}">{{ $t->priority }}</span></td>
              <td><span class="wo-badge {{ statusBadgeClass($t->status?->name) }}">{{ $t->status?->name }}</span></td>
              <td class="text-nowrap">{{ optional($t->start_date)->format('Y-m-d') ?? '—' }}</td>
              <td class="text-nowrap">{{ optional($t->due_date)->format('Y-m-d') ?? '—' }}</td>
              <td class="text-nowrap">{{ $t->logged_hours }}h / {{ $t->estimated_hours }}h</td>
              <td class="text-end">
                <div class="dropdown table-action d-inline-block">
                  <button type="button" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Task actions">
                    <i class="ti ti-dots-vertical"></i>
                  </button>
                  <div class="dropdown-menu dropdown-menu-end">
                    <a class="dropdown-item" href="{{ route('tasks.show', $t) }}"><i class="ti ti-eye text-info me-1"></i>View</a>
                    @can('update', $t)
                      <a class="dropdown-item" href="{{ route('tasks.edit', $t) }}"><i class="ti ti-edit text-primary me-1"></i>Edit</a>
                    @endcan
                    @can('delete', $t)
                      <form method="POST" action="{{ route('tasks.destroy', $t) }}" data-confirm="Delete {{ $t->reference }}? This cannot be undone." data-confirm-btn="Yes, delete">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="dropdown-item text-danger"><i class="ti ti-trash me-1"></i>Delete</button>
                      </form>
                    @endcan
                  </div>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if($tasks->hasPages())
      <div class="px-3 py-2 border-top">{{ $tasks->links() }}</div>
    @endif
  @endif
</div>
@endsection
