@extends('layouts.app')

@section('content')
@php
  $allTasks = $tasksByStatus->flatten();
  $totalTasks = $allTasks->count();
  $completedTasks = $allTasks->filter(fn ($t) => $t->status?->is_closed)->count();
  $pendingTasks = $totalTasks - $completedTasks;
  $prioColor = fn ($p) => match (strtolower((string) $p)) {
    'low' => 'success', 'medium' => 'warning', 'high' => 'danger',
    'critical', 'urgent' => 'dark', default => 'secondary',
  };
  $statusDot = function ($col) {
    $c = strtolower($col->color ?? $col->slug ?? '');
    return match (true) {
      str_contains($c, 'green') => '#16A34A',
      str_contains($c, 'red') => '#DC2626',
      str_contains($c, 'yellow') || str_contains($c, 'amber') || str_contains($c, 'orange') => '#F59E0B',
      str_contains($c, 'blue') => '#3B82F6',
      str_contains($c, 'purple') => '#8B5CF6',
      str_contains($c, 'gray') || str_contains($c, 'grey') => '#9CA3AF',
      default => '#E41F07',
    };
  };
  $uniqueAssignees = $allTasks->flatMap->assignees->unique('id')->take(4);
  $assigneeOverflow = max(0, $allTasks->flatMap->assignees->unique('id')->count() - 4);
  $base = request()->except('page');
  $projLink = fn (?string $id = null) => url('/kanban?'.http_build_query(array_merge($base, ['project' => $id ?? ''])));
@endphp

<div class="d-flex align-items-center justify-content-between gap-2 mb-4 flex-wrap">
  <div>
    <h4 class="mb-1">Kanban View</h4>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 p-0">
        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ url('/tasks') }}">Work Management</a></li>
        <li class="breadcrumb-item active" aria-current="page">Kanban View</li>
      </ol>
    </nav>
  </div>
  <div class="gap-2 d-flex align-items-center flex-wrap">
    <a href="{{ url('/kanban') }}" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
    <button type="button" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-transition-top"></i></button>
  </div>
</div>

<div class="card" id="pboardShell">
  <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
    <h6 class="fs-16 mb-0">Kanban View</h6>
    <div class="d-flex align-items-center flex-wrap row-gap-3">
      <div class="avatar-list-stacked avatar-group-sm me-2">
        @foreach($uniqueAssignees as $a)
          @php($uname = $a->user?->name ?? '?')
          <span class="avatar avatar-rounded" title="{{ $uname }}" style="background: {{ $a->color ?? 'var(--wo-primary)' }}; font-size: 10px;">{{ $a->initials ?? strtoupper(mb_substr($uname, 0, 1)) }}</span>
        @endforeach
        @if($assigneeOverflow > 0)
          <span class="avatar avatar-rounded bg-primary fs-12">{{ $assigneeOverflow }}+</span>
        @endif
      </div>
      <div class="d-flex align-items-center flex-wrap gap-2 me-3">
        <p class="mb-0 pe-2 border-end fs-14">Total Task : <span class="text-dark">{{ $totalTasks }}</span></p>
        <p class="mb-0 pe-2 border-end fs-14">Pending : <span class="text-dark">{{ $pendingTasks }}</span></p>
        <p class="mb-0 fs-14">Completed : <span class="text-dark">{{ $completedTasks }}</span></p>
      </div>
      <div class="input-group input-group-flat w-auto">
        <span class="input-group-text border-end-0 border-start"><i class="ti ti-search"></i></span>
        <input type="text" id="kbSearch" class="form-control form-control-sm" placeholder="Search Task" style="width: 160px;">
      </div>
    </div>
  </div>

  <div class="card-body overflow-hidden" id="pboardBody">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
      <div class="dropdown">
        <a href="javascript:void(0);" class="dropdown-toggle btn bg-white btn-outline-white text-dark d-inline-flex align-items-center drop-arrow-none" data-bs-toggle="dropdown">
          Select Priority<i class="ti ti-chevron-down align-middle ms-1"></i>
        </a>
        <ul class="dropdown-menu dropdown-menu-start">
          @foreach(['', 'low', 'medium', 'high', 'critical'] as $pv)
            <li><a href="javascript:void(0);" class="dropdown-item rounded-1 kb-filter" data-target="kbPriority" data-value="{{ $pv }}">{{ $pv === '' ? 'All' : ucfirst($pv) }}</a></li>
          @endforeach
        </ul>
      </div>
      <div class="d-flex align-items-center flex-wrap gap-2">
        <div class="dropdown">
          <a href="javascript:void(0);" class="dropdown-toggle btn bg-white btn-outline-white text-dark d-inline-flex align-items-center drop-arrow-none" data-bs-toggle="dropdown">
            Project<i class="ti ti-chevron-down align-middle ms-1"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end" style="max-height: 280px; overflow-y: auto;">
            <li><a href="{{ $projLink() }}" class="dropdown-item rounded-1 {{ $projectFilter === 'All' ? 'active' : '' }}">All Projects</a></li>
            @foreach($kanbanProjects as $p)
              <li><a href="{{ $projLink($p->id) }}" class="dropdown-item rounded-1 {{ (string) $projectFilter === (string) $p->id ? 'active' : '' }}">{{ $p->code }} — {{ $p->name }}</a></li>
            @endforeach
          </ul>
        </div>
        <div class="dropdown">
          <a href="javascript:void(0);" class="dropdown-toggle btn bg-white btn-outline-white text-dark d-inline-flex align-items-center drop-arrow-none" data-bs-toggle="dropdown">
            Assignee<i class="ti ti-chevron-down align-middle ms-1"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end" style="max-height: 280px; overflow-y: auto;">
            <li><a href="javascript:void(0);" class="dropdown-item rounded-1 kb-filter" data-target="kbAssignee" data-value="">All Assignees</a></li>
            @foreach($allTasks->flatMap->assignees->unique('id') as $a)
              <li><a href="javascript:void(0);" class="dropdown-item rounded-1 kb-filter" data-target="kbAssignee" data-value="{{ $a->id }}">{{ $a->user?->name ?? $a->employee_code }}</a></li>
            @endforeach
          </ul>
        </div>
        <div class="form-check mb-0">
          <input class="form-check-input" type="checkbox" id="kbOverdue">
          <label class="form-check-label fs-13" for="kbOverdue">Overdue only</label>
        </div>
        @can('create', \App\Models\Tasks\Task::class)
          <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal">
            <i class="ti ti-circle-plus me-1"></i>New Task
          </button>
        @endcan
      </div>
    </div>

    <div class="d-flex align-items-start overflow-auto project-status" id="kanbanBoard">
      @foreach($columns as $col)
        @php($colTasks = $tasksByStatus->get($col->id, collect()))
        @php($dot = $statusDot($col))
        <div class="p-2 rounded bg-light border w-100 me-3 pboard-col" data-status="{{ $col->name }}">
          <div class="bg-white border p-3 rounded mb-2">
            <div class="d-flex align-items-center justify-content-between">
              <div class="d-flex align-items-center">
                <span class="p-1 d-flex rounded-circle me-2" style="background: {{ $dot }}22;"><span class="rounded-circle d-block p-1" style="background: {{ $dot }};"></span></span>
                <h6 class="me-2 mb-0">{{ $col->name }}</h6>
                <span class="badge bg-light text-dark rounded-pill pboard-count">{{ str_pad($colTasks->count(), 2, '0', STR_PAD_LEFT) }}</span>
              </div>
              <div class="dropdown">
                <a href="javascript:void(0);" class="d-inline-flex align-items-center" data-bs-toggle="dropdown">
                  <i class="ti ti-dots-vertical"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                  @can('create', \App\Models\Tasks\Task::class)
                    <li><a href="javascript:void(0);" class="dropdown-item rounded-1 kb-add-task" data-status="{{ $col->name }}"><i class="ti ti-plus me-2"></i>Add Task</a></li>
                  @endcan
                </ul>
              </div>
            </div>
          </div>

          <div class="kanban-drag pboard-list">
            @foreach($colTasks as $t)
              @php($pct = $t->estimated_hours > 0 ? min(100, round(($t->logged_hours / $t->estimated_hours) * 100)) : ($t->progress ?? 0))
              @php($taskOverdue = $t->due_date && $t->due_date->isPast() && ! ($t->status?->is_closed))
              @php($canDrag = auth()->user()->can('update', $t))
              @php($assignees = $t->assignees->take(5))
              @php($assigneeOverflow = max(0, $t->assignees->count() - 5))
              <div class="card kanban-card mb-2 pboard-card kb-task {{ $canDrag ? 'can-drag' : '' }}" draggable="{{ $canDrag ? 'true' : 'false' }}"
                   data-task-id="{{ $t->id }}"
                   data-title="{{ strtolower($t->title) }}"
                   data-priority="{{ strtolower($t->priority) }}"
                   data-assignees="{{ $t->assignees->pluck('id')->implode(',') }}"
                   data-overdue="{{ $taskOverdue ? '1' : '0' }}">
                <div class="card-body">
                  <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="badge bg-{{ $prioColor($t->priority) }} badge-xs d-flex align-items-center justify-content-center">
                      <i class="ti ti-circle-filled fs-7 me-1"></i>{{ $t->priority ?? '—' }}
                    </span>
                    <div class="dropdown">
                      <a href="javascript:void(0);" class="d-inline-flex align-items-center" data-bs-toggle="dropdown">
                        <i class="ti ti-dots-vertical"></i>
                      </a>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item rounded-1" href="{{ url('/tasks/'.$t->id) }}"><i class="ti ti-eye me-2"></i>View Task</a></li>
                        @can('update', $t)
                          <li><a class="dropdown-item rounded-1" href="{{ route('tasks.edit', $t) }}"><i class="ti ti-edit me-2"></i>Edit Task</a></li>
                        @endcan
                        @can('delete', $t)
                          <li>
                            <form method="POST" action="{{ route('tasks.destroy', $t) }}" data-confirm="Delete {{ $t->reference }}? This cannot be undone." data-confirm-btn="Yes, delete">
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="dropdown-item rounded-1 text-danger"><i class="ti ti-trash me-2"></i>Delete Task</button>
                            </form>
                          </li>
                        @endcan
                      </ul>
                    </div>
                  </div>
                  <div class="d-flex align-items-center mb-3">
                    <span class="avatar avatar-xs rounded-circle bg-{{ $prioColor($t->priority) }} me-2 text-white fw-semibold" style="width:28px;height:28px;font-size:11px;">
                      {{ strtoupper(mb_substr($t->title, 0, 1)) }}
                    </span>
                    <h6 class="d-flex align-items-center fs-16 mb-0"><a href="{{ url('/tasks/'.$t->id) }}" class="text-dark text-decoration-none text-truncate text-wrap">{{ $t->title }}</a></h6>
                  </div>
                  <div class="d-flex align-items-center border-bottom mb-3 pb-3">
                    <div class="me-2 pe-2 border-end">
                      <span class="fw-medium fs-12 d-block mb-1">Due on</span>
                      <p class="fs-12 mb-0 {{ $taskOverdue ? 'text-danger fw-semibold' : 'text-dark' }}">{{ $t->due_date?->format('d M') ?? '—' }}@if($taskOverdue) <span class="badge bg-danger badge-xs ms-1">!</span>@endif</p>
                    </div>
                    <div class="me-2 pe-2 border-end">
                      <span class="fw-medium fs-12 d-block mb-1">Hours</span>
                      <p class="fs-12 text-dark mb-0">{{ $t->logged_hours }}/{{ $t->estimated_hours }}h</p>
                    </div>
                    <div>
                      <span class="fw-medium fs-12 d-block mb-1">Progress</span>
                      <p class="fs-12 text-dark mb-0">{{ $pct }}%</p>
                    </div>
                  </div>
                  <div class="d-flex align-items-center justify-content-between">
                    <div class="avatar-list-stacked avatar-group-sm me-3">
                      @foreach($assignees as $a)
                        @php($uname = $a->user?->name ?? '?')
                        <span class="avatar avatar-rounded" title="{{ $uname }}" style="background: {{ $a->color ?? 'var(--wo-primary)' }}; font-size: 10px;">{{ $a->initials ?? strtoupper(mb_substr($uname, 0, 1)) }}</span>
                      @endforeach
                      @if($assigneeOverflow > 0)
                        <span class="avatar avatar-rounded bg-primary fs-12 text-white">{{ $assigneeOverflow }}+</span>
                      @elseif($t->assignees->isEmpty())
                        <span class="text-muted" style="font-size: 11px;">Unassigned</span>
                      @endif
                    </div>
                    <div class="d-flex align-items-center gap-2 fs-13 text-muted">
                      <span class="d-inline-flex align-items-center" title="Project">{{ $t->project?->code ?? '—' }}</span>
                      <span class="d-inline-flex align-items-center" title="Subtasks"><i class="ti ti-list-check me-1"></i>{{ $t->subtasks_count }}</span>
                      @if($canDrag)<i class="ti ti-grip-vertical" style="opacity:.4;"></i>@endif
                    </div>
                  </div>
                </div>
              </div>
            @endforeach
            @if($colTasks->isEmpty())
              <div class="pboard-empty text-center text-muted py-3" style="font-size:12px;">No tasks</div>
            @endif
          </div>

          @can('create', \App\Models\Tasks\Task::class)
            <div class="pt-2">
              <button type="button" class="btn btn-secondary w-100 d-flex align-items-center justify-content-center kb-add-task-btn" data-bs-toggle="modal" data-bs-target="#quickTaskModal" data-task-status="{{ $col->name }}">
                <i class="ti ti-plus me-2"></i> New Task
              </button>
            </div>
          @endcan
        </div>
      @endforeach
    </div>
  </div>
</div>

{{-- Hidden selects backing the client-side filters --}}
<select id="kbPriority" class="d-none">
  <option value=""></option><option value="low">Low</option><option value="medium">Medium</option>
  <option value="high">High</option><option value="critical">Critical</option>
</select>
<select id="kbAssignee" class="d-none">
  <option value=""></option>
  @foreach($allTasks->flatMap->assignees->unique('id') as $a)<option value="{{ $a->id }}"></option>@endforeach
</select>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const search = document.getElementById('kbSearch');
  const priority = document.getElementById('kbPriority');
  const assignee = document.getElementById('kbAssignee');
  const overdueOnly = document.getElementById('kbOverdue');

  document.getElementById('collapse-header')?.addEventListener('click', function () {
    document.getElementById('pboardBody')?.classList.toggle('d-none');
  });

  function apply() {
    const q = (search?.value || '').trim().toLowerCase();
    const p = priority?.value || '';
    const a = assignee?.value || '';
    const o = overdueOnly?.checked || false;
    document.querySelectorAll('#kanbanBoard .kb-task').forEach((card) => {
      const ok = (!q || card.dataset.title.includes(q))
        && (!p || card.dataset.priority === p)
        && (!a || card.dataset.assignees.split(',').includes(a))
        && (!o || card.dataset.overdue === '1');
      card.style.display = ok ? '' : 'none';
    });
    document.querySelectorAll('#kanbanBoard .pboard-col').forEach((col) => {
      const el = col.querySelector('.pboard-count');
      const visible = col.querySelectorAll('.kb-task:not([style*="display: none"])').length;
      if (el) el.textContent = String(visible).padStart(2, '0');
      const list = col.querySelector('.pboard-list');
      let empty = list.querySelector('.pboard-empty');
      if (visible === 0 && !empty) {
        empty = document.createElement('div');
        empty.className = 'pboard-empty';
        empty.style.cssText = 'text-align:center;color:var(--wo-text-muted);padding:12px 0;font-size:12px;';
        empty.textContent = 'No tasks';
        list.appendChild(empty);
      } else if (visible > 0 && empty) {
        empty.remove();
      }
    });
  }
  [search, priority, assignee, overdueOnly].forEach((el) => el && el.addEventListener('input', apply));
  apply();

  document.querySelectorAll('.kb-filter').forEach((a) => {
    a.addEventListener('click', () => {
      const sel = document.getElementById(a.dataset.target);
      if (sel) { sel.value = a.dataset.value; sel.dispatchEvent(new Event('input')); }
    });
  });

  // Per-column "Add Task": preset status then open the shared modal
  document.querySelectorAll('.kb-add-task').forEach((a) => {
    a.addEventListener('click', () => {
      const modal = document.getElementById('quickTaskModal');
      if (!modal) return;
      const statusSel = modal.querySelector('select[name="status"]');
      if (statusSel && [...statusSel.options].some(o => o.value === a.dataset.status)) {
        statusSel.value = a.dataset.status;
      }
      new bootstrap.Modal(modal).show();
    });
  });

  // Drag & drop task cards between status columns
  let dragged = null;
  document.querySelectorAll('#kanbanBoard .kb-task.can-drag').forEach((card) => {
    card.addEventListener('dragstart', () => {
      dragged = { card, col: card.closest('.pboard-col'), next: card.nextElementSibling };
      card.classList.add('dragging');
    });
    card.addEventListener('dragend', () => card.classList.remove('dragging'));
  });

  document.querySelectorAll('#kanbanBoard .pboard-col').forEach((col) => {
    col.addEventListener('dragover', (e) => { e.preventDefault(); col.classList.add('drag-over'); });
    col.addEventListener('dragleave', () => col.classList.remove('drag-over'));
    col.addEventListener('drop', async (e) => {
      e.preventDefault();
      col.classList.remove('drag-over');
      if (!dragged) return;
      const { card } = dragged;
      if (card.closest('.pboard-col') === col) { dragged = null; return; }

      const list = col.querySelector('.pboard-list');
      list.querySelector('.pboard-empty')?.remove();
      list.appendChild(card);
      apply();

      const res = await fetch(`{{ url('/api/tasks') }}/${card.dataset.taskId}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ status: col.dataset.status })
      });

      if (!res.ok) {
        const origList = dragged.col.querySelector('.pboard-list');
        if (dragged.next && dragged.next.parentElement === origList) origList.insertBefore(card, dragged.next);
        else origList.appendChild(card);
        apply();
        window.location.reload();
      }
      dragged = null;
    });
  });
});
</script>
@endpush
