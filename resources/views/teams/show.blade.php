@extends('layouts.app')

@section('content')
@php
  $statusColor = ['active' => 'success', 'inactive' => 'secondary'];
  $infoIcon = 'avatar avatar-xs bg-light p-0 flex-shrink-0 rounded-circle text-dark me-2';
@endphp

@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<div class="mb-3">
  <a href="{{ url('/teams') }}" class="link-primary text-decoration-none"><i class="ti ti-arrow-narrow-left me-1"></i>Back to Teams</a>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-body pb-2">
        <div class="d-flex align-items-center justify-content-between flex-wrap">
          <div class="d-flex align-items-center mb-2">
            <div class="avatar avatar-xxl avatar-rounded me-3 flex-shrink-0 bg-soft-info text-info">
              <i class="ti ti-users fs-24"></i>
            </div>
            <div>
              <h5 class="mb-1">{{ $team->name }}</h5>
              <p class="mb-2 text-muted">{{ $team->code ?? 'No code' }} · {{ $team->department?->name ?? '—' }}</p>
              <div class="d-flex align-items-center flex-wrap">
                <span class="badge badge-soft-{{ $statusColor[$team->status] ?? 'secondary' }} border-0 me-2">{{ ucfirst($team->status) }}</span>
                <span class="badge badge-soft-primary border-0"><i class="ti ti-user fs-13 me-1"></i>{{ $team->lead?->user?->name ?? 'No lead' }}</span>
              </div>
            </div>
          </div>
          <div class="d-flex align-items-center flex-wrap gap-2">
            @can('update', $team)
              <a href="{{ url('/teams/'.$team->id.'/edit') }}" class="btn btn-primary"><i class="ti ti-edit me-1"></i>Edit Team</a>
            @endcan
            <div class="act-dropdown">
              <a href="javascript:void(0);" data-bs-toggle="dropdown" class="action-icon btn btn-icon btn-sm btn-outline-light shadow" aria-expanded="false">
                <i class="ti ti-dots-vertical"></i>
              </a>
              <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="{{ url('/teams') }}"><i class="ti ti-arrow-narrow-left me-1"></i>Back to Teams</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="card">
      <div class="card-body p-3">
        <h6 class="mb-3 fw-semibold">Basic Information</h6>
        <div class="border-bottom mb-3 pb-3">
          <div class="d-flex align-items-center mb-2">
            <span class="{{ $infoIcon }}"><i class="ti ti-id fs-14"></i></span>
            <p class="mb-0">{{ $team->code ?? '—' }}</p>
          </div>
          <div class="d-flex align-items-center mb-2">
            <span class="{{ $infoIcon }}"><i class="ti ti-affiliate fs-14"></i></span>
            <p class="mb-0">{{ $team->department?->name ?? '—' }}</p>
          </div>
          <div class="d-flex align-items-center mb-2">
            <span class="{{ $infoIcon }}"><i class="ti ti-user-crown fs-14"></i></span>
            <p class="mb-0">{{ $team->lead?->user?->name ?? 'No lead' }}</p>
          </div>
          <div class="d-flex align-items-center mb-2">
            <span class="{{ $infoIcon }}"><i class="ti ti-users fs-14"></i></span>
            <p class="mb-0">{{ $summary['members'] }} members</p>
          </div>
          <div class="d-flex align-items-center">
            <span class="{{ $infoIcon }}"><i class="ti ti-calendar fs-14"></i></span>
            <p class="mb-0">Created {{ $team->created_at?->format('d M Y') ?? '—' }}</p>
          </div>
        </div>
        <h6 class="mb-3 fw-semibold">Description</h6>
        <p class="text-muted mb-0 fs-14" style="white-space:pre-line;">{{ $team->description ?: 'No description provided.' }}</p>
      </div>
    </div>
  </div>

  <div class="col-xl-8">
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
        <h5 class="fw-semibold mb-0">Members</h5>
        <div class="d-flex align-items-center gap-2">
          <span class="badge badge-soft-primary">{{ $members->total() }}</span>
          @can('manageMembers', $team)
            <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#addMember"><i class="ti ti-user-plus me-1"></i>Add Member</button>
          @endcan
        </div>
      </div>
      @can('manageMembers', $team)
      <div class="collapse" id="addMember">
        <div class="card-body border-bottom py-3">
          <form method="POST" action="{{ url('/teams/'.$team->id.'/members') }}" class="d-flex gap-2">
            @csrf
            <select name="employee_id" class="form-select" required>
              <option value="">Select employee…</option>
              @foreach(\App\Models\Organization\EmployeeProfile::with('user')->where('employment_status','active')->where('department_id',$team->department_id)->whereNotIn('id',$members->pluck('id'))->orderBy('employee_code')->get() as $e)
                <option value="{{ $e->id }}">{{ $e->user?->name ?? $e->employee_code }}</option>
              @endforeach
            </select>
            <button class="btn btn-primary text-nowrap">Add</button>
          </form>
        </div>
      </div>
      @endcan
      <div class="card-body">
        <div class="table-responsive custom-table table-nowrap">
          <table class="table table-nowrap">
            <thead class="table-light">
              <tr><th>Member</th><th>ID</th><th>Designation</th><th>Role</th><th class="text-end no-sort">Action</th></tr>
            </thead>
            <tbody>
              @forelse($members as $m)
                <tr>
                  <td>
                    <div class="d-flex align-items-center">
                      <span class="avatar avatar-sm rounded-circle me-2 bg-soft-primary text-primary" style="width:30px;height:30px;font-size:11px;">{{ strtoupper(mb_substr($m->user?->name ?? '?', 0, 1)) }}</span>
                      <div>
                        <a href="{{ url('/employees/'.$m->id) }}" class="fw-medium text-dark text-decoration-none d-block">{{ $m->user?->name ?? '—' }}</a>
                        <span class="text-muted fs-13">{{ $m->user?->email }}</span>
                      </div>
                    </div>
                  </td>
                  <td class="text-muted fs-13">{{ $m->employee_code }}</td>
                  <td>{{ $m->designation?->name ?? '—' }}</td>
                  <td><span class="badge badge-soft-{{ $m->pivot->role === 'lead' ? 'primary' : 'secondary' }}">{{ ucfirst($m->pivot->role) }}</span></td>
                  <td class="text-end">
                    @can('manageMembers', $team)
                      @if($m->id !== $team->lead_id)
                        <form method="POST" action="{{ url('/teams/'.$team->id.'/members/'.$m->id) }}" data-confirm="Remove {{ $m->user?->name }} from team?" data-confirm-btn="Yes, remove" class="d-inline">
                          @csrf @method('DELETE')
                          <button class="action-icon btn btn-icon btn-sm btn-outline-light shadow text-danger" title="Remove"><i class="ti ti-user-minus"></i></button>
                        </form>
                      @endif
                    @endcan
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-5">No members yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if($members->hasPages())<div class="mt-3">{{ $members->links() }}</div>@endif
      </div>
    </div>
  </div>
</div>
@endsection
