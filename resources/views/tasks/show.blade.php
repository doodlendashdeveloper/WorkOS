@extends('layouts.app')

@section('content')
@php($proj = $task->project)
<div class="wo-page-header">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="wo-badge wo-badge-neutral">{{ $task->reference }}</span>
      <span class="wo-badge {{ statusBadgeClass($task->status?->name) }}">{{ $task->status?->name }}</span>
      <span class="wo-badge {{ statusBadgeClass($task->priority) }}">{{ $task->priority }}</span>
    </div>
    <h1 class="wo-page-title">{{ $task->title }}</h1>
    <p class="wo-page-subtitle">Project: <a href="{{ $proj ? url('/projects/'.$proj->id) : '#' }}" class="text-primary">{{ $proj?->name ?? '—' }}</a></p>
  </div>
  <div class="d-flex gap-2">
    @can('delete', $task)
      <form method="POST" action="{{ route('tasks.destroy', $task) }}" data-confirm="Delete {{ $task->reference }}? This cannot be undone." data-confirm-btn="Yes, delete">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-wo-outline text-danger"><i class="ti ti-trash me-1"></i>Delete Task</button>
      </form>
    @endcan
    @can('update', $task)
      <a href="{{ route('tasks.edit', $task) }}" class="btn btn-wo-outline"><i class="ti ti-pencil me-1"></i>Edit Task</a>
    @endcan
    <button type="button" class="btn btn-wo-outline" onclick="workosTimerAction('start', '{{ $task->id }}', '{{ str_replace("'", '', $task->title) }}')">
      <i class="ti ti-player-play me-1"></i>Start Timer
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
        <p class="mb-0">{{ $task->description ?: 'No description provided.' }}</p>
      </div>
    </div>

    <!-- Subtasks -->
    <div class="wo-card mb-3">
      <div class="wo-card-header">
        <h2 class="wo-card-title">Subtasks ({{ $task->subtasks->where('is_completed', true)->count() }}/{{ $task->subtasks->count() }})</h2>
      </div>
      <div class="wo-card-body">
        @if($task->subtasks->isEmpty())
          <p class="text-muted small mb-3">No subtasks added yet.</p>
        @else
          <div class="mb-3">
            @foreach($task->subtasks as $st)
              <form action="{{ url('/tasks/'.$task->id.'/subtasks/'.$st->id.'/toggle') }}" method="POST" class="d-flex align-items-center gap-2 py-1.5 border-bottom" style="border-color: var(--wo-border) !important;">
                @csrf
                <button type="submit" class="btn btn-link p-0 text-decoration-none">
                  <i class="ti {{ $st->is_completed ? 'ti-circle-check text-success' : 'ti-square text-muted' }}"></i>
                </button>
                <span class="small {{ $st->is_completed ? 'text-decoration-line-through text-muted' : '' }}">{{ $st->title }}</span>
                @if($st->assignee?->user)
                  <span class="text-muted ms-auto" style="font-size: 11px;">{{ $st->assignee->user->name }}</span>
                @endif
              </form>
            @endforeach
          </div>
        @endif
        <form action="{{ url('/tasks/'.$task->id.'/subtasks') }}" method="POST" class="d-flex gap-2">
          @csrf
          <input type="text" name="title" class="form-control" placeholder="Add a subtask..." required>
          <button type="submit" class="btn btn-wo-outline">Add</button>
        </form>
      </div>
    </div>

    <!-- Comments -->
    <div class="wo-card mb-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Comments ({{ $task->comments->count() }})</h2></div>
      <div class="wo-card-body">
        @foreach($task->comments as $c)
          <div class="d-flex gap-2 mb-3">
            <span class="wo-avatar wo-avatar-sm">{{ strtoupper(mb_substr($c->author?->user?->name ?? 'U', 0, 1)) }}</span>
            <div class="flex-grow-1 p-2.5 rounded" style="background: var(--wo-surface-subtle);">
              <div class="d-flex justify-content-between small mb-1">
                <span class="fw-semibold">{{ $c->author?->user?->name ?? 'User' }}</span>
                <span class="text-muted" style="font-size: 11px;">{{ $c->created_at?->format('Y-m-d H:i') }}</span>
              </div>
              <div class="small">{{ $c->body }}</div>
            </div>
          </div>
        @endforeach
        <form action="{{ url('/tasks/'.$task->id.'/comments') }}" method="POST" class="mt-2">
          @csrf
          <textarea name="body" class="form-control mb-2" rows="2" placeholder="Write an update or mention a teammate..." required></textarea>
          <button type="submit" class="btn btn-primary btn-sm">Post Comment</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Sidebar Metadata -->
  <div class="col-lg-4">
    <div class="wo-card mb-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Task Properties</h2></div>
      <form action="{{ url('/tasks/'.$task->id.'/update') }}" method="POST" class="wo-card-body">
        @csrf
        <div class="mb-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            @foreach($statuses as $s)
              <option value="{{ $s->name }}" {{ $task->status_id === $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Priority</label>
          <select name="priority" class="form-select">
            @foreach($priorities as $pr)
              <option value="{{ $pr }}" {{ $task->priority === $pr ? 'selected' : '' }}>{{ $pr }}</option>
            @endforeach
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Assignees</label>
          @can('assign', $task)
            <input type="hidden" name="assignee_ids[]" value="">
            @php($selectedAssignees = collect(old('assignee_ids', $task->assignees->pluck('id')->all()))->map(fn ($id) => (string) $id)->all())
            <select name="assignee_ids[]" class="form-select task-assignee-select" multiple aria-label="Task assignees" data-placeholder="Select assignees">
              @foreach($allEmployees as $e)
                <option value="{{ $e->id }}" @selected(in_array((string) $e->id, $selectedAssignees, true))>{{ $e->user?->name ?? $e->employee_code }}</option>
              @endforeach
            </select>
          @else
            <div class="form-control-plaintext">{{ $task->assignees->pluck('user.name')->filter()->implode(', ') ?: 'Unassigned' }}</div>
          @endcan
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label">Start Date</label>
            <input type="date" name="start_date" value="{{ optional($task->start_date)->format('Y-m-d') }}" class="form-control">
          </div>
          <div class="col-6">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" value="{{ optional($task->due_date)->format('Y-m-d') }}" class="form-control">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Est. Hours</label>
          <input type="number" name="estimated_hours" value="{{ $task->estimated_hours }}" min="0" step="0.5" class="form-control">
        </div>
        <div class="d-flex justify-content-between text-muted small mb-3">
          <span>Logged / Estimated</span>
          <span class="fw-semibold">{{ $task->logged_hours }}h / {{ $task->estimated_hours }}h</span>
        </div>
        <button type="submit" class="btn btn-primary w-100">Save Changes</button>
      </form>
    </div>

    <div class="wo-card mb-3">
      <div class="wo-card-header"><h2 class="wo-card-title">Attachments</h2></div>
      <div class="wo-card-body">
        @if($task->attachments->isEmpty())
          <div class="text-muted small">No attachments.</div>
        @else
          @foreach($task->attachments as $att)
            <div class="d-flex align-items-center justify-content-between py-1 small">
              <span><i class="ti ti-paperclip me-1 text-primary"></i>{{ $att->file_name }}</span>
              <span class="text-muted">{{ number_format(($att->size_bytes ?? 0) / 1024, 0) }} KB</span>
            </div>
          @endforeach
        @endif
      </div>
    </div>

    <div class="wo-card">
      <div class="wo-card-header"><h2 class="wo-card-title">Task History</h2></div>
      <div class="wo-card-body">
        @if($task->activities->isEmpty())
          <div class="text-muted small">No history recorded yet.</div>
        @else
          @foreach($task->activities as $h)
            <div class="mb-2 small">
              <div class="fw-medium">{{ $h->description }}</div>
              <div class="text-muted" style="font-size: 11px;">{{ $h->actor?->name ?? 'System' }} · {{ $h->created_at?->format('Y-m-d H:i') }}</div>
            </div>
          @endforeach
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
