@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Roles &amp; Permissions</h1>
    <p class="wo-page-subtitle">{{ $roles->count() }} roles · {{ $permissions->flatten()->count() }} permissions across {{ $permissions->count() }} modules.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="{{ route('admin.permissions.index') }}" class="btn btn-wo-outline"><i class="bi bi-key me-1"></i>Permissions</a>
    @can('roles.create')
      <a href="{{ route('admin.roles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Role</a>
    @endcan
  </div>
</div>

@if(session('success'))<div class="alert alert-success py-2 small">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

@foreach($roles as $role)
  <div class="wo-card mb-3">
    <div class="wo-card-header d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <span class="wo-avatar wo-avatar-sm" style="background-color: var(--wo-primary, #6366F1);"><i class="bi bi-shield-lock"></i></span>
        <div class="min-w-0">
          <div class="fw-semibold">{{ $role->name }}</div>
          <div class="text-muted" style="font-size:11px;">{{ $role->users_count }} user(s) · {{ $role->permissions->count() }} permissions</div>
        </div>
      </div>
      <div class="d-flex gap-1 flex-shrink-0">
        @can('roles.update')
          <button type="button" class="btn btn-sm btn-wo-outline" data-bs-toggle="collapse" data-bs-target="#roleEdit{{ $role->id }}" title="Edit permissions"><i class="bi bi-pencil"></i></button>
        @endcan
        @can('roles.delete')
          @if($role->users_count === 0 && ! in_array($role->name, ['Super Admin'], true))
            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Delete role {{ $role->name }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-wo-outline text-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
          @endif
        @endcan
      </div>
    </div>
    <div class="wo-card-body py-2">
      <div class="d-flex flex-wrap gap-1">
        @forelse($role->permissions->sortBy('name') as $p)
          <span class="wo-badge wo-badge-neutral" style="font-size:10px;">{{ $p->name }}</span>
        @empty
          <span class="text-muted small">No permissions assigned</span>
        @endforelse
      </div>
    </div>
    @can('roles.update')
    <div class="collapse" id="roleEdit{{ $role->id }}">
      <div class="wo-card-body border-top" style="border-color: var(--wo-border) !important;">
        <form method="POST" action="{{ route('admin.roles.update', $role) }}">
          @csrf @method('PUT')
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label small fw-medium">Role name</label>
              <input type="text" name="name" class="form-control form-control-sm" value="{{ $role->name }}" required>
            </div>
            <div class="col-md-8">
              <label class="form-label small fw-medium">Permissions</label>
              <div class="border rounded p-2" style="max-height:240px;overflow:auto;background:var(--wo-surface-2, #f8fafc);">
                @foreach($permissions as $module => $perms)
                  <div class="d-flex align-items-center justify-content-between mt-2 mb-1">
                    <span class="small fw-semibold text-uppercase" style="font-size:10px;letter-spacing:.04em;color:var(--wo-text-muted);">{{ $module }}</span>
                    <button type="button" class="btn btn-link btn-sm p-0" style="font-size:11px;" onclick="document.querySelectorAll('#roleEdit{{ $role->id }} [data-mod=\'{{ $module }}\']').forEach(c=>c.checked=true)">All</button>
                  </div>
                  <div class="d-flex flex-wrap gap-3">
                    @foreach($perms as $p)
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $p->name }}" id="e{{ $role->id }}_{{ $p->id }}" data-mod="{{ $module }}" @checked($role->permissions->contains('id', $p->id))>
                        <label class="form-check-label" style="font-size:12px;" for="e{{ $role->id }}_{{ $p->id }}">{{ \Illuminate\Support\Str::after($p->name, $module.'.') }}</label>
                      </div>
                    @endforeach
                  </div>
                @endforeach
              </div>
            </div>
          </div>
          <button class="btn btn-primary btn-sm mt-3">Save role</button>
        </form>
      </div>
    </div>
    @endcan
  </div>
@endforeach
@endsection
