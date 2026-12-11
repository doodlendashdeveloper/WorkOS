@extends('layouts.app')

@section('content')
@php($proj = getProjectById($task['projectId'] ?? null))
@php($ass = getEmployeeById($task['assigneeId'] ?? null))

<div class="wo-page-header">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="wo-badge wo-badge-neutral">{{ $task['code'] }}</span>
      <span class="wo-badge {{ statusBadgeClass($task['status'] ?? null) }}">{{ $task['status'] }}</span>
      <span class="wo-badge {{ statusBadgeClass($task['priority'] ?? null) }}">{{ $task['priority'] }}</span>
    </div>
    <h1 class="wo-page-title">{{ $task['title'] }}</h1>
    <p class="wo-page-subtitle">Project: <a href="{{ url('/projects/'.$task['projectId']) }}" class="text-primary">{{ $proj ? $proj['name'] : '-' }}</a></p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-wo-outline" onclick="workosTimerAction('start', '{{ $task['id'] }}', '{{ str_replace("'", '', $task['title']) }}')">
      <i class="bi bi-play-circle me-1"></i>Start Timer
    </button>
    <a href="{{ url('/kanban') }}" class="btn btn-primary">View on Kanban</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <!-- Description -->
    <div class="wo-card mb-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Description</h2></div>
      <div class="wo-card-body">
        <p class="mb-0">{{ $task['description'] ?: 'No description provided.' }}</p>
      </div>
    </div>

    <!-- Subtasks -->
    <div class="wo-card mb-3">
      <div class="wo-card-header">
        <h2 class="wo-card-title">Subtasks ({{ count(array_filter($task['subtasks'] ?? [], fn ($s) => $s['done'] ?? false)) }}/{{ count($task['subtasks'] ?? []) }})</h2>
      </div>
      <div class="wo-card-body">
        @if(count($task['subtasks'] ?? []) === 0)
          <p class="text-muted small mb-3">No subtasks added yet.</p>
        @else
          <div class="mb-3">
            @foreach($task['subtasks'] as $st)
              <form action="{{ url('/tasks/'.$task['id'].'/subtasks/'.$st['id'].'/toggle') }}" method="POST" class="d-flex align-items-center gap-2 py-1.5 border-bottom" style="border-color: var(--wo-border) !important;">
                @csrf
                <button type="submit" class="btn btn-link p-0 text-decoration-none">
                  <i class="bi {{ ($st['done'] ?? false) ? 'bi-check-square-fill text-success' : 'bi-square text-muted' }}"></i>
                </button>
                <span class="small {{ ($st['done'] ?? false) ? 'text-decoration-line-through text-muted' : '' }}">{{ $st['title'] }}</span>
              </form>
            @endforeach
          </div>
        @endif
        <form action="{{ url('/tasks/'.$task['id'].'/subtasks') }}" method="POST" class="d-flex gap-2">
          @csrf
          <input type="text" name="title" class="form-control" placeholder="Add a subtask..." required>
          <button type="submit" class="btn btn-wo-outline">Add</button>
        </form>
      </div>
    </div>

    <!-- Comments -->
    <div class="wo-card mb-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Comments ({{ count($task['comments'] ?? []) }})</h2></div>
      <div class="wo-card-body">
        @foreach($task['comments'] ?? [] as $c)
          @php($author = getEmployeeById($c['authorId'] ?? null))
          <div class="d-flex gap-2 mb-3">
            <span class="wo-avatar wo-avatar-sm" style="background-color: {{ $author ? $author['color'] : '#6366F1' }}">{{ $author ? $author['initials'] : 'U' }}</span>
            <div class="flex-grow-1 p-2.5 rounded" style="background: var(--wo-surface-subtle);">
              <div class="d-flex justify-content-between small mb-1">
                <span class="fw-semibold">{{ $author ? $author['name'] : 'User' }}</span>
                <span class="text-muted" style="font-size: 11px;">{{ $c['createdAt'] }}</span>
              </div>
              <div class="small">{{ $c['text'] }}</div>
            </div>
          </div>
        @endforeach
        <form action="{{ url('/tasks/'.$task['id'].'/comments') }}" method="POST" class="mt-2">
          @csrf
          <textarea name="text" class="form-control mb-2" rows="2" placeholder="Write an update or mention a teammate..." required></textarea>
          <button type="submit" class="btn btn-primary btn-sm">Post Comment</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Sidebar Metadata -->
  <div class="col-lg-4">
    <div class="wo-card mb-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Task Properties</h2></div>
      <form action="{{ url('/tasks/'.$task['id'].'/update') }}" method="POST" class="wo-card-body">
        @csrf
        <div class="mb-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            @foreach(['Backlog', 'To Do', 'In Progress', 'In Review', 'Blocked', 'Completed'] as $s)
              <option value="{{ $s }}" {{ ($task['status'] ?? null) === $s ? 'selected' : '' }}>{{ $s }}</option>
            @endforeach
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Priority</label>
          <select name="priority" class="form-select">
            @foreach(['Low', 'Medium', 'High', 'Critical'] as $pr)
              <option value="{{ $pr }}" {{ ($task['priority'] ?? null) === $pr ? 'selected' : '' }}>{{ $pr }}</option>
            @endforeach
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Assignee</label>
          <select name="assigneeId" class="form-select">
            @foreach($allEmployees as $e)
              <option value="{{ $e['id'] }}" {{ ($task['assigneeId'] ?? null) === $e['id'] ? 'selected' : '' }}>{{ $e['name'] }}</option>
            @endforeach
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Due Date</label>
          <input type="date" name="dueDate" value="{{ $task['dueDate'] }}" class="form-control">
        </div>
        <div class="d-flex justify-content-between text-muted small mb-3">
          <span>Logged / Estimated</span>
          <span class="fw-semibold">{{ $task['loggedHours'] }}h / {{ $task['estimatedHours'] }}h</span>
        </div>
        <button type="submit" class="btn btn-primary w-100">Save Changes</button>
      </form>
    </div>

    <div class="wo-card mb-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Attachments</h2></div>
      <div class="wo-card-body">
        @if(count($task['attachments'] ?? []) === 0)
          <div class="text-muted small">No attachments.</div>
        @else
          @foreach($task['attachments'] as $att)
            <div class="d-flex align-items-center justify-content-between py-1 small">
              <span><i class="bi bi-paperclip me-1 text-primary"></i>{{ $att['name'] }}</span>
              <span class="text-muted">{{ $att['size'] }}</span>
            </div>
          @endforeach
        @endif
      </div>
    </div>

    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">Task History</h2></div>
      <div class="wo-card-body">
        @if(count($task['history'] ?? []) === 0)
          <div class="text-muted small">No history recorded yet.</div>
        @else
          @foreach($task['history'] as $h)
            @php($act = getEmployeeById($h['actorId'] ?? null))
            <div class="mb-2 small">
              <div class="fw-medium">{{ $h['action'] }}</div>
              <div class="text-muted" style="font-size: 11px;">{{ $act ? $act['name'] : 'System' }} · {{ $h['timestamp'] }}</div>
            </div>
          @endforeach
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
