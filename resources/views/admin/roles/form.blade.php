@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">{{ $role ? 'Edit Role' : 'New Role' }}</h1>
    <p class="wo-page-subtitle">{{ $role ? 'Update '.$role->name.' permissions.' : 'Create a custom role and assign permissions.' }}</p>
  </div>
  <a href="{{ route('admin.roles.index') }}" class="btn btn-wo-outline"><i class="ti ti-arrow-left me-1"></i>Back</a>
</div>

@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ $role ? route('admin.roles.update', $role) : route('admin.roles.store') }}">
  @csrf
  @if($role) @method('PUT') @endif

  <div class="wo-card mb-3">
    <div class="wo-card-header"><span class="wo-card-title">Role Details</span></div>
    <div class="wo-card-body">
      <label class="form-label small fw-medium">Role name</label>
      <input type="text" name="name" class="form-control" style="max-width:420px;" value="{{ old('name', $role?->name) }}" placeholder="e.g. Finance Lead" required>
      <p class="text-muted mb-0 mt-2" style="font-size:11px;">Use a clear, unique name. The Super Admin role is protected and cannot be recreated.</p>
    </div>
  </div>

  <div class="wo-card">
    <div class="wo-card-header d-flex align-items-center justify-content-between">
      <span class="wo-card-title">Permissions</span>
      <button type="button" class="btn btn-sm btn-wo-outline" onclick="document.querySelectorAll('.perm-check').forEach(c=>c.checked=true)">Select all</button>
    </div>
    <div class="wo-card-body">
      <div class="row g-3">
        @foreach($permissions as $module => $perms)
          <div class="col-md-6 col-lg-4">
            <div class="border rounded p-3 h-100" style="border-color: var(--wo-border) !important;">
              <div class="small fw-semibold text-uppercase mb-2" style="font-size:10px;letter-spacing:.05em;color:var(--wo-text-muted);">{{ $module }}</div>
              @foreach($perms as $p)
                <div class="form-check">
                  <input class="form-check-input perm-check" type="checkbox" name="permissions[]" value="{{ $p->name }}" id="perm_{{ $p->id }}" @checked(in_array($p->name, old('permissions', $role?->permissions->pluck('name')->all() ?? []), true))>
                  <label class="form-check-label" style="font-size:12px;" for="perm_{{ $p->id }}">{{ \Illuminate\Support\Str::after($p->name, $module.'.') }}</label>
                </div>
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    </div>
    <div class="wo-card-body border-top d-flex gap-2" style="border-color: var(--wo-border) !important;">
      <button type="submit" class="btn btn-primary btn-sm">{{ $role ? 'Save changes' : 'Create role' }}</button>
      <a href="{{ route('admin.roles.index') }}" class="btn btn-wo-outline btn-sm">Cancel</a>
    </div>
  </div>
</form>
@endsection
