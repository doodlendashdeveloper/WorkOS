@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">User Management</h1>
    <p class="wo-page-subtitle">Employee accounts, roles and activation status.</p>
  </div>
  @can('users.create')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i>New User</a>
  @endcan
</div>

@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<div class="wo-card p-3 mb-3">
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
      <button class="btn btn-sm btn-primary flex-grow-1">Filter</button>
      <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-wo-outline">Reset</a>
    </div>
  </form>
</div>

<div class="wo-card">
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead>
        <tr>
          <th>User</th><th>Employee</th><th>Department</th><th>Roles</th><th>Status</th><th>Last Login</th><th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($users as $u)
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="wo-avatar wo-avatar-sm">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                <div>
                  <div class="fw-medium">{{ $u->name }}</div>
                  <div class="text-muted" style="font-size:11px;">{{ $u->email }}</div>
                </div>
              </div>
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
                @if($authUser?->hasRole('Super Admin') && $u->is_active && $u->id !== $authUser->id)
                  <form method="POST" action="{{ route('admin.users.impersonate', $u) }}" data-confirm="Log in as {{ $u->name }}? You can end impersonation from the warning banner." data-confirm-btn="Log in as user">
                    @csrf
                    <button class="btn btn-sm btn-wo-outline text-primary" title="Login as user"><i class="ti ti-user-exclamation"></i></button>
                  </form>
                @endif
                @can('update', $u)
                  <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-wo-outline" title="Edit"><i class="ti ti-pencil"></i></a>
                @endcan
                @can('activate', $u)
                  @if(! $u->is_active)
                    <form method="POST" action="{{ route('admin.users.activate', $u) }}">@csrf<button class="btn btn-sm btn-wo-outline text-success" title="Activate"><i class="ti ti-player-play"></i></button></form>
                  @endif
                @endcan
                @can('deactivate', $u)
                  @if($u->is_active)
                    <form method="POST" action="{{ route('admin.users.deactivate', $u) }}" data-confirm="Deactivate {{ $u->name }}? They will no longer be able to sign in." data-confirm-btn="Yes, deactivate">@csrf<button class="btn btn-sm btn-wo-outline text-danger" title="Deactivate"><i class="ti ti-player-pause"></i></button></form>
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
    <div class="px-3 py-2 border-top">{{ $users->links() }}</div>
  @endif
</div>
@endsection
