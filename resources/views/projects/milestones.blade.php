@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Milestones</h1>
    <p class="wo-page-subtitle">Track major project checkpoints, target dates, and completion status.</p>
  </div>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMilestoneModal">
    <i class="bi bi-plus-lg me-1"></i>New Milestone
  </button>
</div>

<div class="wo-card">
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead>
        <tr>
          <th>Milestone</th>
          <th>Project</th>
          <th>Owner</th>
          <th>Due Date</th>
          <th>Progress</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        @foreach($milestones as $m)
          @php($proj = getProjectById($m['projectId'] ?? null))
          @php($owner = getEmployeeById($m['ownerId'] ?? null))
          <tr>
            <td class="fw-semibold">{{ $m['title'] }}</td>
            <td><a href="{{ url('/projects/'.$m['projectId']) }}" class="text-primary">{{ $proj ? $proj['code'].' — '.$proj['name'] : '-' }}</a></td>
            <td>{{ $owner ? $owner['name'] : '-' }}</td>
            <td>{{ $m['dueDate'] }}</td>
            <td style="min-width: 130px;">
              <div class="d-flex align-items-center gap-2">
                <div class="progress flex-grow-1" style="height: 6px;"><div class="progress-bar" style="width: {{ $m['progress'] }}%; background: var(--wo-primary);"></div></div>
                <span class="small">{{ $m['progress'] }}%</span>
              </div>
            </td>
            <td><span class="wo-badge {{ statusBadgeClass($m['status'] ?? null) }}">{{ $m['status'] }}</span></td>
            <td class="text-end">
              <form action="{{ url('/milestones/'.$m['id'].'/toggle') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-wo-outline btn-sm">
                  {{ ($m['status'] ?? null) === 'Completed' ? 'Reopen' : 'Mark Complete' }}
                </button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="newMilestoneModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/milestones') }}" method="POST">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title fw-semibold fs-6">Add Milestone</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Milestone Title</label>
          <input type="text" name="title" class="form-control" required placeholder="e.g., Production Cutover Sign-off">
        </div>
        <div class="mb-3">
          <label class="form-label">Project</label>
          <select name="projectId" class="form-select">
            @foreach($allProjects as $p)
              <option value="{{ $p['id'] }}">{{ $p['code'] }} — {{ $p['name'] }}</option>
            @endforeach
          </select>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Owner</label>
            <select name="ownerId" class="form-select">
              @foreach($allEmployees as $e)
                <option value="{{ $e['id'] }}">{{ $e['name'] }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Due Date</label>
            <input type="date" name="dueDate" class="form-control" value="{{ now()->addDays(17)->toDateString() }}">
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
@endsection
