@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Employee Directory</h1>
    <p class="wo-page-subtitle">{{ count($employees) }} team members across {{ count($departments) }} departments.</p>
  </div>
  <div class="d-flex gap-2">
    <div class="btn-group">
      <a href="{{ url('/employees') }}?view=table&q={{ urlencode($filters['q']) }}&department={{ urlencode($filters['department']) }}&status={{ $filters['status'] }}" class="btn btn-wo-outline {{ $filters['view'] === 'table' ? 'active' : '' }}"><i class="bi bi-list-ul"></i></a>
      <a href="{{ url('/employees') }}?view=grid&q={{ urlencode($filters['q']) }}&department={{ urlencode($filters['department']) }}&status={{ $filters['status'] }}" class="btn btn-wo-outline {{ $filters['view'] === 'grid' ? 'active' : '' }}"><i class="bi bi-grid"></i></a>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
      <i class="bi bi-person-plus me-1"></i>Add Employee
    </button>
  </div>
</div>

<form method="GET" action="{{ url('/employees') }}" class="wo-card p-3 mb-4">
  <input type="hidden" name="view" value="{{ $filters['view'] }}">
  <div class="row g-2">
    <div class="col-md-5">
      <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search by name, designation, or email...">
    </div>
    <div class="col-6 col-md-3">
      <select name="department" class="form-select">
        <option value="All">All Departments</option>
        @foreach($departments as $d)
          <option value="{{ $d['name'] }}" {{ $filters['department'] === $d['name'] ? 'selected' : '' }}>{{ $d['name'] }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="status" class="form-select">
        @foreach(['All', 'Active', 'Remote', 'On Leave'] as $s)
          <option value="{{ $s }}" {{ $filters['status'] === $s ? 'selected' : '' }}>{{ $s }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
      <a href="{{ url('/employees') }}" class="btn btn-wo-outline">Reset</a>
    </div>
  </div>
</form>

@if(count($employees) === 0)
  <div class="wo-card p-5 text-center">
    <i class="bi bi-people fs-1 text-muted d-block mb-2"></i>
    <h3 class="h6 fw-semibold">No employees found</h3>
    <p class="text-muted small mb-0">Try broadening your search or department filter.</p>
  </div>
@elseif($filters['view'] === 'grid')
  <div class="row g-3">
    @foreach($employees as $e)
      <div class="col-sm-6 col-lg-4 col-xl-3">
        <div class="wo-card h-100 p-3 d-flex flex-column">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="wo-avatar wo-avatar-lg" style="background-color: {{ $e['color'] }}">{{ $e['initials'] }}</span>
            <span class="wo-badge {{ statusBadgeClass($e['status'] ?? null) }}">{{ $e['status'] }}</span>
          </div>
          <h3 class="h6 fw-semibold mb-0"><a href="{{ url('/employees/'.$e['id']) }}" class="text-reset">{{ $e['name'] }}</a></h3>
          <div class="text-muted small mb-2">{{ $e['designation'] }}</div>
          <div class="text-muted mb-3" style="font-size: 12px;">
            <div><i class="bi bi-diagram-3 me-1"></i>{{ $e['department'] }} · {{ $e['team'] }}</div>
            <div><i class="bi bi-calendar-check me-1"></i>Joined {{ $e['joiningDate'] }}</div>
          </div>
          <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: var(--wo-border) !important;">
            <span class="text-muted" style="font-size: 11px;">{{ $e['location'] }}</span>
            <a href="{{ url('/employees/'.$e['id']) }}" class="small fw-semibold text-primary">Profile →</a>
          </div>
        </div>
      </div>
    @endforeach
  </div>
@else
  <div class="wo-card">
    <div class="wo-table-wrap">
      <table class="wo-table wo-sticky-table">
        <thead>
          <tr>
            <th>Employee</th>
            <th>Designation</th>
            <th>Department</th>
            <th>Team</th>
            <th>Joining Date</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach($employees as $e)
            <tr>
              <td>
                <a href="{{ url('/employees/'.$e['id']) }}" class="d-flex align-items-center gap-2 text-reset">
                  <span class="wo-avatar" style="background-color: {{ $e['color'] }}">{{ $e['initials'] }}</span>
                  <div>
                    <div class="fw-semibold">{{ $e['name'] }}</div>
                    <div class="text-muted" style="font-size: 11px;">{{ $e['email'] }}</div>
                  </div>
                </a>
              </td>
              <td>{{ $e['designation'] }}</td>
              <td>{{ $e['department'] }}</td>
              <td>{{ $e['team'] }}</td>
              <td>{{ $e['joiningDate'] }}</td>
              <td><span class="wo-badge {{ statusBadgeClass($e['status'] ?? null) }}">{{ $e['status'] }}</span></td>
              <td class="text-end"><a href="{{ url('/employees/'.$e['id']) }}" class="btn btn-wo-outline btn-sm">Profile</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

<div class="modal fade" id="addEmployeeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/employees') }}" method="POST">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title fw-semibold fs-6">Add New Employee</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" required placeholder="e.g., Jordan Lee">
          </div>
          <div class="col-md-6">
            <label class="form-label">Work Email</label>
            <input type="email" name="email" class="form-control" required placeholder="jordan@workos.io">
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Designation</label>
            <input type="text" name="designation" class="form-control" required placeholder="Product Designer">
          </div>
          <div class="col-md-6">
            <label class="form-label">Department</label>
            <select name="department" class="form-select">
              @foreach($departments as $d)
                <option value="{{ $d['name'] }}">{{ $d['name'] }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Team</label>
            <input type="text" name="team" class="form-control" value="Platform Core">
          </div>
          <div class="col-md-4">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="Active">Active</option>
              <option value="Remote">Remote</option>
              <option value="On Leave">On Leave</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Location</label>
            <input type="text" name="location" class="form-control" value="San Francisco, US">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Employee</button>
      </div>
    </form>
  </div>
</div>
@endsection
