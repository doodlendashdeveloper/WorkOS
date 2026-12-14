@extends('layouts.app')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h1 class="h4 fw-bold mb-1">User Management</h1>
    <p class="text-muted small mb-0">Employee accounts, roles and activation status.</p>
  </div>
  @can('users.create')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New User</a>
  @endcan
</div>

@if(session('success'))<div class="alert alert-success py-2 small">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-medium mb-1">Search</label>
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Name or email…" value="{{ $filters['q'] ?? '' }}">
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-medium mb-1">Role</label>
        <select name="role" class="form-select form-select-sm">
          <option value="">All roles</option>
          @foreach($roles as $r)<option value="{{ $r->name }}" @selected(($filters['role'] ?? '') === $r->name)>{{ $r->name }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-medium mb-1">Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">All</option>
          <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
          <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-sm btn-outline-secondary">Filter</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-link text-muted">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
      <thead class="table-light">
        <tr>
          <th>User</th><th>Employee</th><th>Department</th><th>Roles</th><th>Status</th><th>Last Login</th><th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($users as $u)
          <tr>
            <td>
              <div class="fw-medium">{{ $u->name }}</div>
              <div class="text-muted" style="font-size:11px;">{{ $u->email }}</div>
            </td>
            <td>
              @if($u->employeeProfile)
                <span class="wo-badge wo-badge-secondary">{{ $u->employeeProfile->employee_code }}</span>
              @else
                <span class="text-muted">—</span>
              @endif
            </td>
            <td>{{ $u->employeeProfile?->department?->name ?? '—' }}</td>
            <td>
              @foreach($u->roles as $r)
                <span class="wo-badge wo-badge-primary">{{ $r->name }}</span>
              @endforeach
            </td>
            <td>
              @if($u->is_active)
                <span class="wo-badge wo-badge-success">Active</span>
              @else
                <span class="wo-badge wo-badge-danger">Inactive</span>
              @endif
            </td>
            <td class="text-muted" style="font-size:11px;">{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Never' }}</td>
            <td class="text-end">
              <div class="d-inline-flex gap-1">
                @can('update', $u)
                  <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                @endcan
                @can('activate', $u)
                  @if(! $u->is_active)
                    <form method="POST" action="{{ route('admin.users.activate', $u) }}">@csrf<button class="btn btn-sm btn-outline-success" title="Activate"><i class="bi bi-play-circle"></i></button></form>
                  @endif
                @endcan
                @can('deactivate', $u)
                  @if($u->is_active)
                    <form method="POST" action="{{ route('admin.users.deactivate', $u) }}" onsubmit="return confirm('Deactivate {{ $u->name }}? They will no longer be able to sign in.')">@csrf<button class="btn btn-sm btn-outline-danger" title="Deactivate"><i class="bi bi-pause-circle"></i></button></form>
                  @endif
                @endcan
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($users->hasPages())
    <div class="card-footer bg-white">{{ $users->links() }}</div>
  @endif
</div>
@endsection
