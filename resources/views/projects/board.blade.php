@extends('layouts.app')

@section('content')
@php
  $user = auth()->user();
  $colColor = ['New' => 'warning', 'Inprogress' => 'primary', 'On-hold' => 'danger', 'Completed' => 'success'];
  $prioColor = fn ($p) => match (strtolower((string) $p)) {
    'low' => 'success', 'medium' => 'warning', 'high' => 'danger',
    'critical', 'urgent' => 'dark', default => 'secondary',
  };
  $prioOrder = ['Low' => 1, 'Medium' => 2, 'High' => 3, 'Critical' => 4];
  $base = request()->except('page');
  $link = fn (array $over = []) => url('/projects/board?'.http_build_query(array_merge($base, $over)));
  $managersUnique = $columns->flatten()->pluck('manager')->filter()->unique('id')->take(3);
  $managerOverflow = max(0, $columns->flatten()->pluck('manager_id')->filter()->unique()->count() - 3);
  $statusOptions = array_merge(['All'], \App\Models\Projects\Project::BOARD_COLUMNS);
  $searchHidden = collect($base)->except(['q']);
@endphp

{{-- Page Header --}}
<div class="d-flex align-items-center justify-content-between gap-2 mb-4 flex-wrap">
  <div>
    <h4 class="mb-1">Kanban View</h4>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 p-0">
        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ url('/projects') }}">Projects</a></li>
        <li class="breadcrumb-item active" aria-current="page">Kanban View</li>
      </ol>
    </nav>
  </div>
  <div class="gap-2 d-flex align-items-center flex-wrap">
    <a href="{{ $link() }}" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
    <button type="button" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-transition-top"></i></button>
  </div>
</div>

<div class="card" id="pboardShell">
  {{-- Card header: title + avatars + stats + search --}}
  <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
    <h6 class="fs-16 mb-0">Kanban View</h6>
    <div class="d-flex align-items-center flex-wrap row-gap-3">
      <div class="avatar-list-stacked avatar-group-sm me-2">
        @foreach($managersUnique as $mgr)
          <span class="avatar avatar-rounded" title="{{ $mgr->user?->name }}" style="background: {{ $mgr->color ?? 'var(--wo-primary)' }}; font-size: 10px;">{{ $mgr->initials ?? strtoupper(mb_substr($mgr->user?->name ?? '?', 0, 1)) }}</span>
        @endforeach
        @if($managerOverflow > 0)
          <span class="avatar avatar-rounded bg-primary fs-12">{{ $managerOverflow }}+</span>
        @endif
      </div>
      <div class="d-flex align-items-center flex-wrap gap-2 me-3">
        <p class="mb-0 pe-2 border-end fs-14">Total Projects : <span class="text-dark">{{ $totalProjects }}</span></p>
        <p class="mb-0 pe-2 border-end fs-14">Pending : <span class="text-dark">{{ $pendingProjects }}</span></p>
        <p class="mb-0 fs-14">Completed : <span class="text-dark">{{ $completedProjects }}</span></p>
      </div>
      <form method="GET" action="{{ url('/projects/board') }}" class="m-0">
        @foreach($searchHidden as $k => $v)
          <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endforeach
        <div class="input-group input-group-flat w-auto">
          <span class="input-group-text border-end-0 border-start"><i class="ti ti-search"></i></span>
          <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Search Project">
        </div>
      </form>
    </div>
  </div>

  <div class="card-body overflow-hidden" id="pboardBody">
    {{-- Filter row --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
      <div class="dropdown">
        <a href="javascript:void(0);" class="dropdown-toggle btn bg-white btn-outline-white text-dark d-inline-flex align-items-center drop-arrow-none" data-bs-toggle="dropdown">
          Select Priority<i class="ti ti-chevron-down align-middle ms-1"></i>
        </a>
        <ul class="dropdown-menu dropdown-menu-start">
          @foreach(['All', 'Low', 'Medium', 'High', 'Critical'] as $p)
            <li><a href="{{ $link(['priority' => $p]) }}" class="dropdown-item rounded-1 {{ $filters['priority'] === $p ? 'active' : '' }}">{{ $p }}</a></li>
          @endforeach
        </ul>
      </div>
      <div class="d-flex align-items-center flex-wrap gap-2">
        <div class="dropdown">
          <a href="javascript:void(0);" class="dropdown-toggle btn bg-white btn-outline-white text-dark d-inline-flex align-items-center drop-arrow-none" data-bs-toggle="dropdown">
            Manager<i class="ti ti-chevron-down align-middle ms-1"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end" style="max-height: 280px; overflow-y: auto;">
            <li><a href="{{ $link(['manager_id' => '']) }}" class="dropdown-item rounded-1">All Managers</a></li>
            @foreach($managers as $m)
              <li><a href="{{ $link(['manager_id' => $m->id]) }}" class="dropdown-item rounded-1 {{ (string) $filters['manager_id'] === (string) $m->id ? 'active' : '' }}">{{ $m->user?->name ?? $m->employee_code }}</a></li>
            @endforeach
          </ul>
        </div>
        <div class="dropdown">
          <a href="javascript:void(0);" class="dropdown-toggle btn bg-white btn-outline-white text-dark d-inline-flex align-items-center drop-arrow-none" data-bs-toggle="dropdown">
            Select Status<i class="ti ti-chevron-down align-middle ms-1"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            @foreach($statusOptions as $s)
              <li><a href="{{ $link(['status' => $s]) }}" class="dropdown-item rounded-1 {{ $filters['status'] === $s ? 'active' : '' }}">{{ $s }}</a></li>
            @endforeach
          </ul>
        </div>
        <div class="dropdown">
          <a href="javascript:void(0);" class="dropdown-toggle btn bg-white btn-outline-white text-dark d-inline-flex align-items-center drop-arrow-none" data-bs-toggle="dropdown">
            <span class="text-body me-1">Sort By :</span> {{ \Illuminate\Support\Str::headline($filters['sort']) }}<i class="ti ti-chevron-down align-middle ms-1"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            @foreach(['recent' => 'Recently Added', 'name_asc' => 'Ascending', 'name_desc' => 'Descending', 'last_month' => 'Last Month', 'last_7_days' => 'Last 7 Days'] as $val => $label)
              <li><a href="{{ $link(['sort' => $val]) }}" class="dropdown-item rounded-1 {{ $filters['sort'] === $val ? 'active' : '' }}">{{ $label }}</a></li>
            @endforeach
          </ul>
        </div>
        <div class="d-flex align-items-center shadow p-1 rounded border view-icons bg-white">
          <a href="{{ $link() }}" class="btn btn-sm p-1 border-0 fs-14 text-primary"><i class="ti ti-layout-kanban"></i></a>
          <a href="{{ url('/projects?view=table&'.http_build_query(collect($base)->except(['view'])->all())) }}" class="btn btn-sm p-1 border-0 ms-1 fs-14 text-muted"><i class="ti ti-list"></i></a>
        </div>
      </div>
    </div>

    {{-- Kanban board --}}
    <div class="d-flex align-items-start overflow-auto project-status pboard-board" id="projectBoard">
      @foreach($columns as $colName => $projects)
        @php($cc = $colColor[$colName] ?? 'secondary')
        @php($targetStatus = \App\Models\Projects\Project::COLUMN_TARGET_STATUS[$colName])
        <div class="p-2 rounded bg-light border w-100 me-3 pboard-col" data-status="{{ $targetStatus }}" style="width: 280px; min-width: 240px;">
          <div class="bg-white border p-3 rounded mb-2">
            <div class="d-flex align-items-center justify-content-between">
              <div class="d-flex align-items-center">
                <span class="bg-soft-{{ $cc }} p-1 d-flex rounded-circle me-2"><span class="bg-{{ $cc }} rounded-circle d-block p-1"></span></span>
                <h6 class="me-2 mb-0">{{ $colName }}</h6>
                <span class="badge bg-light text-dark rounded-pill pboard-count">{{ str_pad($projects->count(), 2, '0', STR_PAD_LEFT) }}</span>
              </div>
              <div class="dropdown">
                <a href="javascript:void(0);" class="d-inline-flex align-items-center" data-bs-toggle="dropdown">
                  <i class="ti ti-dots-vertical"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                  @can('create', \App\Models\Projects\Project::class)
                    <li><a href="javascript:void(0);" class="dropdown-item rounded-1 pboard-add-btn" data-status="{{ $targetStatus }}"><i class="ti ti-plus me-2"></i>Add Project</a></li>
                  @endcan
                </ul>
              </div>
            </div>
          </div>

          <div class="kanban-drag pboard-list">
            @foreach($projects as $p)
              <?php
                $canUpdate = $user->can('update', $p);
                $overdue = $p->target_date && $p->target_date->isPast() && ! in_array($p->boardStatus(), ['Completed', 'Cancelled']);
                $members = $p->employees->take(5);
                $memberOverflow = max(0, $p->employees->count() - 5);
              ?>
              <div class="card kanban-card mb-2 pboard-card {{ $canUpdate ? 'can-drag' : '' }}" draggable="{{ $canUpdate ? 'true' : 'false' }}" data-project-id="{{ $p->id }}">
                <div class="card-body">
                  <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="badge bg-{{ $prioColor($p->priority) }} badge-xs d-flex align-items-center justify-content-center">
                      <i class="ti ti-circle-filled fs-7 me-1"></i>{{ $p->priority ?? '—' }}
                    </span>
                    <div class="dropdown">
                      <a href="javascript:void(0);" class="d-inline-flex align-items-center" data-bs-toggle="dropdown">
                        <i class="ti ti-dots-vertical"></i>
                      </a>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item rounded-1" href="{{ url('/projects/'.$p->id) }}"><i class="ti ti-eye me-2"></i>View Project</a></li>
                        @can('update', $p)
                          <li><a class="dropdown-item rounded-1" href="{{ route('projects.edit', $p) }}"><i class="ti ti-edit me-2"></i>Edit</a></li>
                        @endcan
                        @if($p->boardStatus() === 'Cancelled')
                          <li><span class="dropdown-item-text text-muted rounded-1" style="font-size: 12px;">Status: Cancelled</span></li>
                        @endif
                      </ul>
                    </div>
                  </div>
                  <div class="d-flex align-items-center mb-3">
                    <a href="{{ url('/projects/'.$p->id) }}" class="avatar avatar-xs rounded-circle bg-{{ $prioColor($p->priority) === 'dark' ? 'secondary' : $prioColor($p->priority) }} me-2 text-white fw-semibold" style="width:28px;height:28px;font-size:11px;text-decoration:none;">
                      {{ strtoupper(mb_substr($p->name, 0, 1)) }}
                    </a>
                    <h6 class="d-flex align-items-center fs-16 mb-0"><a href="{{ url('/projects/'.$p->id) }}" class="text-dark text-decoration-none text-truncate text-wrap">{{ $p->name }}</a></h6>
                  </div>
                  <div class="d-flex align-items-center border-bottom mb-3 pb-3">
                    <div class="me-2 pe-2 border-end">
                      <span class="fw-medium fs-12 d-block mb-1">Budget</span>
                      <p class="fs-12 text-dark mb-0">{{ $p->budget !== null ? 'Rs. '.number_format((float) $p->budget) : '—' }}</p>
                    </div>
                    <div class="me-2 pe-2 border-end">
                      <span class="fw-medium fs-12 d-block mb-1">Tasks</span>
                      <p class="fs-12 text-dark mb-0">{{ $p->completed_tasks_count }}/{{ $p->tasks_count }}</p>
                    </div>
                    <div>
                      <span class="fw-medium fs-12 d-block mb-1">Due on</span>
                      <p class="fs-12 mb-0 {{ $overdue ? 'text-danger fw-semibold' : 'text-dark' }}">{{ $p->target_date?->format('d M') ?? '—' }}@if($overdue) <span class="badge bg-danger badge-xs ms-1">!</span>@endif</p>
                    </div>
                  </div>
                  <div class="d-flex align-items-center justify-content-between">
                    <div class="avatar-list-stacked avatar-group-sm me-3">
                      @foreach($members as $emp)
                        <span class="avatar avatar-rounded" title="{{ $emp->user?->name ?? '' }}" style="background: {{ $emp->color ?? 'var(--wo-primary)' }}; font-size: 10px;">{{ $emp->initials ?? strtoupper(mb_substr($emp->user?->name ?? '?', 0, 1)) }}</span>
                      @endforeach
                      @if($memberOverflow > 0)
                        <a href="{{ url('/projects/'.$p->id) }}" class="avatar avatar-rounded bg-primary fs-12 text-white">{{ $memberOverflow }}+</a>
                      @elseif($p->employees->isEmpty())
                        <span class="text-muted" style="font-size: 11px;">No members</span>
                      @endif
                    </div>
                    <div class="d-flex align-items-center gap-2 fs-13 text-muted">
                      @if($p->tasks_count)
                        <span class="d-inline-flex align-items-center" title="Tasks"><i class="ti ti-list-check me-1"></i>{{ $p->tasks_count }}</span>
                      @endif
                      @if($p->files_count)
                        <span class="d-inline-flex align-items-center" title="Files"><i class="ti ti-paperclip me-1"></i>{{ $p->files_count }}</span>
                      @endif
                      @if($canUpdate)<i class="ti ti-grip-vertical" style="opacity:.4;"></i>@endif
                    </div>
                  </div>
                </div>
              </div>
            @endforeach
            @if($projects->isEmpty())
              <div class="pboard-empty text-center text-muted py-3" style="font-size:12px;">No projects</div>
            @endif
          </div>

          <div class="pt-2">
            @can('create', \App\Models\Projects\Project::class)
              <button type="button" class="btn btn-secondary w-100 d-flex align-items-center justify-content-center pboard-add" data-status="{{ $targetStatus }}">
                <i class="ti ti-plus me-2"></i> New Project
              </button>
            @endcan
          </div>
        </div>
      @endforeach
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const statusInput = document.getElementById('quickProjectStatus');
  let dragged = null;

  // New Project buttons -> preset status in the shared modal
  document.querySelectorAll('.pboard-add, .pboard-add-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (statusInput) statusInput.value = btn.dataset.status || 'Planning';
      const modal = document.getElementById('quickProjectModal');
      if (modal) new bootstrap.Modal(modal).show();
    });
  });

  // Collapse header toggle
  document.getElementById('collapse-header')?.addEventListener('click', function () {
    document.getElementById('pboardBody')?.classList.toggle('d-none');
  });

  // Drag & drop with revert
  document.querySelectorAll('.pboard-card.can-drag').forEach((card) => {
    card.addEventListener('dragstart', () => {
      dragged = { card, col: card.closest('.pboard-col'), next: card.nextElementSibling };
      card.classList.add('dragging');
    });
    card.addEventListener('dragend', () => card.classList.remove('dragging'));
  });

  document.querySelectorAll('.pboard-col').forEach((col) => {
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
      updateCounts();
      syncEmptyStates();

      const res = await fetch(`{{ url('/api/projects') }}/${card.dataset.projectId}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ status: col.dataset.status })
      });

      if (!res.ok) {
        const origList = dragged.col.querySelector('.pboard-list');
        if (dragged.next && dragged.next.parentElement === origList) origList.insertBefore(card, dragged.next);
        else origList.appendChild(card);
        updateCounts();
        syncEmptyStates();
        const data = await res.json().catch(() => ({}));
        (window.woToast || alert)(data.message || 'You are not allowed to change this project\'s status.', 'error');
      }
      dragged = null;
    });
  });

  function updateCounts() {
    document.querySelectorAll('.pboard-col').forEach((c) => {
      const n = c.querySelectorAll('.pboard-card').length;
      const el = c.querySelector('.pboard-count');
      if (el) el.textContent = String(n).padStart(2, '0');
    });
  }

  function syncEmptyStates() {
    document.querySelectorAll('.pboard-col').forEach((c) => {
      const list = c.querySelector('.pboard-list');
      const hasCards = list.querySelectorAll('.pboard-card').length > 0;
      let empty = list.querySelector('.pboard-empty');
      if (!hasCards && !empty) {
        empty = document.createElement('div');
        empty.className = 'pboard-empty text-center text-muted py-3';
        empty.style.fontSize = '12px';
        empty.textContent = 'No projects';
        list.appendChild(empty);
      } else if (hasCards && empty) {
        empty.remove();
      }
    });
  }
});
</script>
@endpush
