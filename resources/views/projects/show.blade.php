@extends('layouts.app')

@section('content')
@php($mgr = $project->manager?->user)

<div class="wo-page-header">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="wo-badge wo-badge-neutral">{{ $project->code }}</span>
      <span class="wo-badge {{ statusBadgeClass($project->status) }}">{{ $project->status }}</span>
      <span class="wo-badge {{ statusBadgeClass($project->priority) }}">{{ $project->priority }}</span>
    </div>
    <h1 class="wo-page-title">{{ $project->name }}</h1>
    <p class="wo-page-subtitle">{{ $project->department?->name ?? '—' }} · Lead: {{ $mgr?->name ?? '—' }} · Due {{ optional($project->target_date)->format('Y-m-d') ?? '—' }}</p>
  </div>
  <div class="d-flex gap-2">
    @can('delete', $project)
      <form method="POST" action="{{ route('projects.destroy', $project) }}" data-confirm="Delete this project? This cannot be undone." data-confirm-btn="Yes, delete">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-wo-outline text-danger"><i class="ti ti-trash me-1"></i>Delete Project</button>
      </form>
    @endcan
    @can('update', $project)
      <a href="{{ route('projects.edit', $project) }}" class="btn btn-wo-outline"><i class="ti ti-pencil me-1"></i>Edit Project</a>
    @endcan
    @can('create', \App\Models\Tasks\Task::class)
      @can('view', $project)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal" data-project-id="{{ $project->id }}">
          <i class="ti ti-plus me-1"></i>Add Task
        </button>
      @endcan
    @endcan
  </div>
</div>

<!-- Project Workspace Tabs -->
<div class="wo-tabs">
  @php($tabs = [
    ['key' => 'overview', 'label' => 'Overview', 'icon' => 'ti-info-circle'],
    ['key' => 'tasks', 'label' => 'Tasks ('.$projectTasks->count().')', 'icon' => 'ti-list-check'],
    ['key' => 'kanban', 'label' => 'Kanban', 'icon' => 'ti-layout-kanban'],
    ['key' => 'milestones', 'label' => 'Milestones ('.$projectMilestones->count().')', 'icon' => 'ti-flag'],
    ['key' => 'files', 'label' => 'Files', 'icon' => 'ti-folders'],
    ['key' => 'calendar', 'label' => 'Calendar', 'icon' => 'ti-calendar'],
    ['key' => 'activity', 'label' => 'Activity', 'icon' => 'ti-activity'],
  ])
  @foreach($tabs as $t)
    <a href="{{ url('/projects/'.$project->id) }}?tab={{ $t['key'] }}" class="wo-tab-link {{ $tab === $t['key'] ? 'active' : '' }}">
      <i class="ti {{ $t['icon'] }} me-1" aria-hidden="true"></i>{{ $t['label'] }}
    </a>
  @endforeach
</div>

@if($tab === 'overview')
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="wo-card mb-3">
        <div class="wo-card-header"><h2 class="wo-card-title">Project Scope &amp; Objectives</h2></div>
        <div class="wo-card-body">
          <p class="mb-3">{{ $project->description ?: 'No description provided.' }}</p>
          <div class="row g-3">
            <div class="col-sm-4">
              <div class="p-3 rounded" style="background: var(--wo-surface-subtle);">
                <div class="text-muted small">Overall Progress</div>
                <div class="h4 fw-bold mb-1">{{ (float) $project->progress }}%</div>
                <div class="progress" style="height: 6px;"><div class="progress-bar" style="width: {{ (float) $project->progress }}%; background: var(--wo-primary);"></div></div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="p-3 rounded" style="background: var(--wo-surface-subtle);">
                <div class="text-muted small">Allocated Budget</div>
                <div class="h4 fw-bold mb-0">{{ $project->budget !== null ? '$'.number_format((float) $project->budget) : '—' }}</div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="p-3 rounded" style="background: var(--wo-surface-subtle);">
                <div class="text-muted small">Timeline</div>
                <div class="fw-semibold small mt-1">{{ optional($project->start_date)->format('Y-m-d') ?? '—' }} → {{ optional($project->target_date)->format('Y-m-d') ?? '—' }}</div>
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
          @forelse($project->employees as $member)
            <a href="{{ url('/employees/'.$member->id) }}" class="d-flex align-items-center gap-2 mb-3 text-reset">
              <span class="wo-avatar">{{ strtoupper(mb_substr($member->user?->name ?? '?', 0, 1)) }}</span>
              <div>
                <div class="fw-medium small">{{ $member->user?->name ?? '—' }}</div>
                <div class="text-muted" style="font-size: 11px;">{{ $member->designation?->name ?? $member->pivot?->role ?? '' }}</div>
              </div>
            </a>
          @empty
            <p class="text-muted small mb-0">No team members assigned.</p>
          @endforelse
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
          @forelse($projectTasks as $t)
            <tr>
              <td><a href="{{ url('/tasks/'.$t->id) }}" class="fw-medium text-reset">{{ $t->reference }} — {{ $t->title }}</a></td>
              <td>{{ $t->assignees->pluck('user.name')->filter()->implode(', ') ?: 'Unassigned' }}</td>
              <td><span class="wo-badge {{ statusBadgeClass($t->priority) }}">{{ $t->priority }}</span></td>
              <td><span class="wo-badge {{ statusBadgeClass($t->status?->name) }}">{{ $t->status?->name }}</span></td>
              <td>{{ optional($t->due_date)->format('Y-m-d') ?? '—' }}</td>
              <td>{{ $t->logged_hours }} / {{ $t->estimated_hours }}h</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No tasks in this project yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@elseif($tab === 'kanban')
  <?php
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
    $prioColor = fn ($p) => match (strtolower((string) $p)) {
      'low' => 'success', 'medium' => 'warning',
      'high' => 'danger', 'critical' => 'dark',
      default => 'secondary',
    };
    $kanbanTotal = $projectTasks->count();
    $kanbanCompleted = $projectTasks->filter(fn ($t) => $t->status?->is_closed)->count();
    $kanbanPending = $kanbanTotal - $kanbanCompleted;
  ?>
  <div class="card" id="projectKanbanCard">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
      <h6 class="fs-16 mb-0">Kanban</h6>
      <div class="d-flex align-items-center flex-wrap row-gap-3">
        <div class="avatar-list-stacked avatar-group-sm me-2">
          @foreach($project->employees->take(3) as $emp)
            <span class="avatar avatar-rounded" title="{{ $emp->user?->name }}" style="background: {{ $emp->color ?? 'var(--wo-primary)' }}; font-size: 10px;">{{ $emp->initials ?? strtoupper(mb_substr($emp->user?->name ?? '?', 0, 1)) }}</span>
          @endforeach
          @if($project->employees->count() > 3)
            <span class="avatar avatar-rounded bg-primary fs-12">{{ $project->employees->count() - 3 }}+</span>
          @endif
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2 me-3">
          <p class="mb-0 pe-2 border-end fs-14">Total Task : <span class="text-dark">{{ $kanbanTotal }}</span></p>
          <p class="mb-0 pe-2 border-end fs-14">Pending : <span class="text-dark">{{ $kanbanPending }}</span></p>
          <p class="mb-0 fs-14">Completed : <span class="text-dark">{{ $kanbanCompleted }}</span></p>
        </div>
        <div class="input-group input-group-flat w-auto">
          <span class="input-group-text border-end-0 border-start"><i class="ti ti-search"></i></span>
          <input type="text" id="pkSearch" class="form-control form-control-sm" placeholder="Search Task" style="width: 160px;">
        </div>
      </div>
    </div>
    <div class="card-body overflow-hidden">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div class="dropdown">
          <a href="javascript:void(0);" class="dropdown-toggle btn bg-white btn-outline-white text-dark d-inline-flex align-items-center drop-arrow-none" data-bs-toggle="dropdown">
            Select Priority<i class="ti ti-chevron-down align-middle ms-1"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-start">
            @foreach(['', 'low', 'medium', 'high', 'critical'] as $pv)
              <li><a href="javascript:void(0);" class="dropdown-item rounded-1 pk-filter" data-target="pkPriority" data-value="{{ $pv }}">{{ $pv === '' ? 'All' : ucfirst($pv) }}</a></li>
            @endforeach
          </ul>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2">
          <div class="dropdown">
            <a href="javascript:void(0);" class="dropdown-toggle btn bg-white btn-outline-white text-dark d-inline-flex align-items-center drop-arrow-none" data-bs-toggle="dropdown">
              Assignee<i class="ti ti-chevron-down align-middle ms-1"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" style="max-height: 280px; overflow-y: auto;">
              <li><a href="javascript:void(0);" class="dropdown-item rounded-1 pk-filter" data-target="pkAssignee" data-value="">All Assignees</a></li>
              @foreach($project->employees as $emp)
                <li><a href="javascript:void(0);" class="dropdown-item rounded-1 pk-filter" data-target="pkAssignee" data-value="{{ $emp->id }}">{{ $emp->user?->name ?? $emp->employee_code }}</a></li>
              @endforeach
            </ul>
          </div>
          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" id="pkOverdue">
            <label class="form-check-label fs-13" for="pkOverdue">Overdue only</label>
          </div>
          @can('create', \App\Models\Tasks\Task::class)
            @can('view', $project)
              <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickTaskModal" data-project-id="{{ $project->id }}">
                <i class="ti ti-circle-plus me-1"></i>New Task
              </button>
            @endcan
          @endcan
        </div>
      </div>

      <div class="d-flex align-items-start overflow-auto project-status" id="projectKanban">
        @foreach($kanbanColumns as $col)
          @php($colTasks = $projectTasks->where('status_id', $col->id))
          @php($dot = $statusDot($col))
          <div class="p-2 rounded bg-light border w-100 me-3 pboard-col" data-status="{{ $col->name }}" style="width: 280px; min-width: 240px;">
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
                      <li><a href="javascript:void(0);" class="dropdown-item rounded-1 pk-add-task" data-status="{{ $col->name }}"><i class="ti ti-plus me-2"></i>Add Task</a></li>
                    @endcan
                  </ul>
                </div>
              </div>
            </div>
            <div class="kanban-drag pboard-list">
              @forelse($colTasks as $t)
                @php($pct = $t->estimated_hours > 0 ? min(100, round(($t->logged_hours / $t->estimated_hours) * 100)) : ($t->progress ?? 0))
                @php($taskOverdue = $t->due_date && $t->due_date->isPast() && ! ($t->status?->is_closed))
                @php($canDrag = auth()->user()->can('update', $t))
                @php($assignees = $t->assignees->take(5))
                @php($assigneeOverflow = max(0, $t->assignees->count() - 5))
                <div class="card kanban-card mb-2 pboard-card pk-task {{ $canDrag ? 'can-drag' : '' }}" draggable="{{ $canDrag ? 'true' : 'false' }}"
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
                        </ul>
                      </div>
                    </div>
                    <div class="d-flex align-items-center mb-3">
                      <span class="avatar avatar-xs rounded-circle bg-{{ $prioColor($t->priority) }} me-2 text-white fw-semibold" style="width:28px;height:28px;font-size:11px;">
                        {{ strtoupper(mb_substr($t->title, 0, 1)) }}
                      </span>
                      <h6 class="d-flex align-items-center fs-16 mb-0"><a href="{{ url('/tasks/'.$t->id) }}" class="text-dark text-decoration-none text-truncate">{{ $t->title }}</a></h6>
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
                        <span class="d-inline-flex align-items-center" title="Subtasks"><i class="ti ti-list-check me-1"></i>{{ $t->subtasks_count }}</span>
                        @if($canDrag)<i class="ti ti-grip-vertical" style="opacity:.4;"></i>@endif
                      </div>
                    </div>
                  </div>
                </div>
              @empty
                <div class="pboard-empty text-center text-muted py-3" style="font-size:12px;">No tasks</div>
              @endforelse
            </div>
            @can('create', \App\Models\Tasks\Task::class)
              @can('view', $project)
                <div class="pt-2">
                  <button type="button" class="btn btn-secondary w-100 d-flex align-items-center justify-content-center pk-add-task-btn" data-bs-toggle="modal" data-bs-target="#quickTaskModal" data-project-id="{{ $project->id }}" data-task-status="{{ $col->name }}">
                    <i class="ti ti-plus me-2"></i> New Task
                  </button>
                </div>
              @endcan
            @endcan
          </div>
        @endforeach
      </div>
    </div>
  </div>
  {{-- Hidden selects backing the client-side filters --}}
  <select id="pkPriority" class="d-none">
    <option value=""></option><option value="low">Low</option><option value="medium">Medium</option>
    <option value="high">High</option><option value="critical">Critical</option>
  </select>
  <select id="pkAssignee" class="d-none">
    <option value=""></option>
    @foreach($project->employees as $emp)<option value="{{ $emp->id }}"></option>@endforeach
  </select>
@elseif($tab === 'milestones')
  <div class="d-flex justify-content-end mb-3">
    @can('create', \App\Models\Projects\Milestone::class)
      @can('view', $project)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#projectMilestoneModal">
          <i class="ti ti-plus me-1"></i>Add Milestone
        </button>
      @endcan
    @endcan
  </div>
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table">
        <thead><tr><th>#</th><th>Milestone</th><th>Owner</th><th>Due Date</th><th>Progress</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          @forelse($projectMilestones as $sequence => $m)
            <tr>
              <td>{{ $sequence + 1 }}</td>
              <td class="fw-medium">{{ $m->title }}</td>
              <td>{{ $m->owner?->user?->name ?? '—' }}</td>
              <td>{{ optional($m->due_date)->format('Y-m-d') ?? '—' }}</td>
              <td>{{ $m->progressPercent() }}%</td>
              <td><span class="wo-badge {{ statusBadgeClass($m->status) }}">{{ $m->status }}</span></td>
              <td>
                @can('update', $m)
                  <a href="{{ route('milestones.edit', ['milestone' => $m, 'return_to_project' => 1]) }}" class="btn btn-wo-outline btn-sm" title="Edit milestone" aria-label="Edit milestone {{ $m->title }}"><i class="ti ti-pencil" aria-hidden="true"></i></a>
                @endcan
                @can('delete', $m)
                  <form action="{{ route('milestones.destroy', $m) }}" method="POST" class="d-inline" data-confirm="Delete {{ $m->title }}? This cannot be undone." data-confirm-btn="Yes, delete">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="return_to_project" value="1">
                    <button type="submit" class="btn btn-wo-outline btn-sm text-danger" title="Delete milestone" aria-label="Delete milestone {{ $m->title }}"><i class="ti ti-trash" aria-hidden="true"></i></button>
                  </form>
                @endcan
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No milestones defined.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  @can('create', \App\Models\Projects\Milestone::class)
    @can('view', $project)
      <div class="modal fade" id="projectMilestoneModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
          <form class="modal-content" action="{{ url('/milestones') }}" method="POST">
            @csrf
            <input type="hidden" name="project_id" value="{{ $project->id }}">
            <input type="hidden" name="return_to_project" value="1">
            <div class="modal-header">
              <h5 class="modal-title fw-semibold">Add Milestone</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label for="projectMilestoneTitle" class="form-label">Milestone title</label>
                <input id="projectMilestoneTitle" type="text" name="title" class="form-control" maxlength="191" required>
              </div>
              <div class="mb-3">
                <label for="projectMilestoneDescription" class="form-label">Description</label>
                <textarea id="projectMilestoneDescription" name="description" class="form-control" rows="2"></textarea>
              </div>
              <div class="row g-3">
                <div class="col-md-6">
                  <label for="projectMilestoneOwner" class="form-label">Owner</label>
                  <select id="projectMilestoneOwner" name="owner_id" class="form-select">
                    <option value="">Me</option>
                    @foreach($project->employees as $member)
                      <option value="{{ $member->id }}">{{ $member->user?->name ?? $member->employee_code }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-6">
                  <label for="projectMilestoneDue" class="form-label">Due date</label>
                  <input id="projectMilestoneDue" type="date" name="due_date" class="form-control">
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Create Milestone</button>
            </div>
          </form>
        </div>
      </div>
    @endcan
  @endcan
@elseif($tab === 'files')
  @can('create', \App\Models\FileManagement\File::class)
    @can('view', $project)
      <div class="wo-card p-3 mb-3">
        <form action="{{ url('/files') }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end">
          @csrf
          <input type="hidden" name="project_id" value="{{ $project->id }}">
          <div class="col-md-8">
            <label for="projectDocument" class="form-label small fw-medium">Upload a project file</label>
            <input id="projectDocument" type="file" name="document" class="form-control" required>
          </div>
          <div class="col-md-4">
            <button type="submit" class="btn btn-primary"><i class="ti ti-upload me-1"></i>Upload File</button>
          </div>
        </form>
      </div>
    @endcan
  @endcan
  <div class="row g-3">
    @forelse($projectFiles as $f)
      <div class="col-md-3">
        <div class="wo-card p-3">
          <i class="ti ti-file-text fs-4 text-primary d-block mb-2"></i>
          <div class="fw-medium small text-truncate">{{ $f->name }}</div>
          <div class="text-muted" style="font-size: 11px;">{{ app(\App\Services\FileService::class)->humanSize((int) $f->size_bytes) }} · {{ $f->updated_at?->format('Y-m-d') }}</div>
          <div class="d-flex gap-2 mt-2">
            @if($f->supportsPreview() && !str_starts_with($f->path ?? '', 'virtual/'))
              <a href="{{ route('files.view', $f) }}" class="btn btn-wo-outline btn-sm" target="_blank" rel="noopener noreferrer"><i class="ti ti-eye me-1" aria-hidden="true"></i>View</a>
            @endif
            @unless(str_starts_with($f->path ?? '', 'virtual/'))
              <a href="{{ route('files.download', $f) }}" class="btn btn-wo-outline btn-sm"><i class="ti ti-download me-1" aria-hidden="true"></i>Download</a>
            @endunless
          </div>
        </div>
      </div>
    @empty
      <div class="col-12"><p class="text-muted small">No files linked to this project.</p></div>
    @endforelse
  </div>
@elseif($tab === 'calendar')
  <div class="wo-card p-3">
    @forelse($projectEvents as $ev)
      <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="border-color: var(--wo-border) !important;">
        <div>
          <div class="fw-medium small">{{ $ev->title }}</div>
          <div class="text-muted" style="font-size: 12px;">{{ optional($ev->start_at)->format('Y-m-d H:i') }} · {{ $ev->location }}</div>
        </div>
        <span class="wo-badge wo-badge-primary">{{ $ev->type }}</span>
      </div>
    @empty
      <p class="text-muted small mb-0">No calendar events linked to this project.</p>
    @endforelse
  </div>
@else
  <div class="wo-card p-3">
    @forelse($projectActivity as $a)
      <div class="d-flex justify-content-between py-2 border-bottom" style="border-color: var(--wo-border) !important;">
        <div class="small"><span class="fw-semibold">{{ $a->actor?->name ?? 'System' }}</span> — {{ $a->description }}</div>
        <span class="text-muted" style="font-size: 11px;">{{ optional($a->created_at)->format('Y-m-d H:i') }}</span>
      </div>
    @empty
      <p class="text-muted small mb-0">No activity recorded yet.</p>
    @endforelse
  </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var taskModal = document.getElementById('quickTaskModal');
  if (!taskModal) return;
  taskModal.addEventListener('show.bs.modal', function (event) {
    var projectId = event.relatedTarget && event.relatedTarget.getAttribute('data-project-id');
    if (projectId) {
      var projectSelect = taskModal.querySelector('select[name="project_id"]');
      if (projectSelect) projectSelect.value = projectId;
    }
  });
});
</script>
@endpush

@if($tab === 'kanban')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const search = document.getElementById('pkSearch');
  const priority = document.getElementById('pkPriority');
  const assignee = document.getElementById('pkAssignee');
  const overdueOnly = document.getElementById('pkOverdue');
  if (!search) return;

  function apply() {
    const q = search.value.trim().toLowerCase();
    const p = priority.value;
    const a = assignee.value;
    const o = overdueOnly.checked;
    document.querySelectorAll('#projectKanban .pk-task').forEach((card) => {
      const ok = (!q || card.dataset.title.includes(q))
        && (!p || card.dataset.priority === p)
        && (!a || card.dataset.assignees.split(',').includes(a))
        && (!o || card.dataset.overdue === '1');
      card.style.display = ok ? '' : 'none';
    });
    document.querySelectorAll('#projectKanban .pboard-col').forEach((col) => {
      const el = col.querySelector('.pboard-count');
      const visible = col.querySelectorAll('.pk-task:not([style*="display: none"])').length;
      if (el) el.textContent = String(visible).padStart(2, '0');
      const list = col.querySelector('.pboard-list');
      let empty = list.querySelector('.pboard-empty');
      if (visible === 0 && !empty) {
        empty = document.createElement('div');
        empty.className = 'pboard-empty';
        empty.textContent = 'No tasks';
        list.appendChild(empty);
      } else if (visible > 0 && empty) {
        empty.remove();
      }
    });
  }
  [search, priority, assignee, overdueOnly].forEach((el) => el.addEventListener('input', apply));
  apply();

  // CRMS-style filter dropdowns drive the hidden selects
  document.querySelectorAll('.pk-filter').forEach((a) => {
    a.addEventListener('click', () => {
      const sel = document.getElementById(a.dataset.target);
      if (sel) { sel.value = a.dataset.value; sel.dispatchEvent(new Event('input')); }
    });
  });

  // Per-column "Add Task": preset status then open the shared modal
  document.querySelectorAll('.pk-add-task').forEach((a) => {
    a.addEventListener('click', () => {
      const modal = document.getElementById('quickTaskModal');
      if (!modal) return;
      const statusSel = modal.querySelector('select[name="status"]');
      if (statusSel && [...statusSel.options].some(o => o.value === a.dataset.status)) {
        statusSel.value = a.dataset.status;
      }
      const projSel = modal.querySelector('select[name="project_id"]');
      if (projSel) projSel.value = '{{ $project->id }}';
      new bootstrap.Modal(modal).show();
    });
  });

  // Drag & drop task cards between status columns
  let dragged = null;
  document.querySelectorAll('#projectKanban .pk-task.can-drag').forEach((card) => {
    card.addEventListener('dragstart', () => {
      dragged = { card, col: card.closest('.pboard-col'), next: card.nextElementSibling };
      card.classList.add('dragging');
    });
    card.addEventListener('dragend', () => card.classList.remove('dragging'));
  });

  document.querySelectorAll('#projectKanban .pboard-col').forEach((col) => {
    col.addEventListener('dragover', (e) => { e.preventDefault(); col.classList.add('drag-over'); });
    col.addEventListener('dragleave', () => col.classList.remove('drag-over'));
    col.addEventListener('drop', async (e) => {
      e.preventDefault();
      col.classList.remove('drag-over');
      if (!dragged) return;
      const { card } = dragged;
      if (card.closest('.pboard-col') === col) { dragged = null; return; }

      const list = col.querySelector('.pboard-list');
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
@endif
