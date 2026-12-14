@extends('layouts.app')

@section('content')
@php $statusBadge = ['active' => 'wo-badge-success', 'inactive' => 'wo-badge-neutral']; @endphp

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">{{ $team->name }}</h1>
    <p class="wo-page-subtitle">{{ $team->code ?? 'No code' }} · {{ $team->department?->name ?? '—' }} · {{ ucfirst($team->status) }}</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ url('/teams') }}" class="btn btn-wo-outline"><i class="bi bi-arrow-left me-1"></i>Back</a>
    @can('update', $team)
      <a href="{{ url('/teams/'.$team->id.'/edit') }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
    @endcan
  </div>
</div>

@if(session('success'))<div class="alert alert-success py-2 small">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<div class="row g-3">
  <div class="col-lg-4">
    <div class="wo-card mb-3">
      <div class="wo-card-header"><span class="wo-card-title">Overview</span></div>
      <div class="wo-card-body">
        <div class="row g-3">
          <div class="col-6"><div class="text-muted" style="font-size:11px;">Department</div><div class="small fw-medium">{{ $team->department?->name ?? '—' }}</div></div>
          <div class="col-6"><div class="text-muted" style="font-size:11px;">Status</div><div><span class="wo-badge {{ $statusBadge[$team->status] ?? 'wo-badge-neutral' }}">{{ ucfirst($team->status) }}</span></div></div>
          <div class="col-6"><div class="text-muted" style="font-size:11px;">Team lead</div><div class="small fw-medium">{{ $team->lead?->user?->name ?? '—' }}</div></div>
          <div class="col-6"><div class="text-muted" style="font-size:11px;">Members</div><div class="small fw-medium">{{ $summary['members'] }}</div></div>
          <div class="col-12"><div class="text-muted" style="font-size:11px;">Description</div><div class="small">{{ $team->description ?: '—' }}</div></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="wo-card">
      <div class="wo-card-header d-flex justify-content-between align-items-center">
        <span class="wo-card-title">Members</span>
        @can('manageMembers', $team)
          <button class="btn btn-sm btn-wo-outline" data-bs-toggle="collapse" data-bs-target="#addMember"><i class="bi bi-person-plus me-1"></i>Add</button>
        @endcan
      </div>
      @can('manageMembers', $team)
      <div class="collapse" id="addMember">
        <div class="wo-card-body border-bottom" style="border-color: var(--wo-border) !important;">
          <form method="POST" action="{{ url('/teams/'.$team->id.'/members') }}" class="d-flex gap-2">
            @csrf
            <select name="employee_id" class="form-select form-select-sm" required>
              <option value="">Select employee…</option>
              @foreach(\App\Models\Organization\EmployeeProfile::with('user')->where('employment_status','active')->where('department_id',$team->department_id)->whereNotIn('id',$members->pluck('id'))->orderBy('employee_code')->get() as $e)
                <option value="{{ $e->id }}">{{ $e->user?->name ?? $e->employee_code }}</option>
              @endforeach
            </select>
            <button class="btn btn-sm btn-primary">Add</button>
          </form>
        </div>
      </div>
      @endcan
      <div class="wo-table-wrap">
        <table class="wo-table">
          <thead><tr><th>Member</th><th>ID</th><th>Designation</th><th>Role</th><th class="text-end"></th></tr></thead>
          <tbody>
            @forelse($members as $m)
              <tr>
                <td>
                  <a href="{{ url('/employees/'.$m->id) }}" class="fw-medium text-decoration-none">{{ $m->user?->name ?? '—' }}</a>
                  <div class="text-muted" style="font-size:11px;">{{ $m->user?->email }}</div>
                </td>
                <td class="text-muted" style="font-size:12px;">{{ $m->employee_code }}</td>
                <td>{{ $m->designation?->name ?? '—' }}</td>
                <td><span class="wo-badge {{ $m->pivot->role === 'lead' ? 'wo-badge-primary' : 'wo-badge-neutral' }}">{{ ucfirst($m->pivot->role) }}</span></td>
                <td class="text-end">
                  @can('manageMembers', $team)
                    @if($m->id !== $team->lead_id)
                      <form method="POST" action="{{ url('/teams/'.$team->id.'/members/'.$m->id) }}" onsubmit="return confirm('Remove {{ $m->user?->name }} from team?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-wo-outline text-danger"><i class="bi bi-person-dash"></i></button>
                      </form>
                    @endif
                  @endcan
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-4">No members yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if($members->hasPages())<div class="p-3 border-top">{{ $members->links() }}</div>@endif
    </div>
  </div>
</div>
@endsection
