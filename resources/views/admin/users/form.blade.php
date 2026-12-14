@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">{{ $user ? 'Edit User' : 'New User' }}</h1>
    <p class="wo-page-subtitle">{{ $user ? $user->email : 'Create an employee account and assign roles.' }}</p>
  </div>
  <a href="{{ route('admin.users.index') }}" class="btn btn-wo-outline"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

@if($errors->any())
  <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}">
  @csrf
  @if($user) @method('PUT') @endif

  <div class="row g-3">
    <div class="col-lg-5">
      <div class="wo-card h-100">
        <div class="wo-card-header"><span class="wo-card-title">Account</span></div>
        <div class="wo-card-body">
          <div class="mb-3">
            <label class="form-label small fw-medium">Full name</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $user?->name) }}" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium">Email address</label>
            <input type="email" name="email" class="form-control" value="{{ old('email', $user?->email) }}" required autocomplete="username">
          </div>
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label small fw-medium">{{ $user ? 'New password' : 'Password' }}</label>
              <input type="password" name="password" class="form-control" {{ $user ? '' : 'required' }} autocomplete="new-password">
              @if($user)<div class="form-text" style="font-size:11px;">Leave blank to keep current.</div>@endif
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Confirm</label>
              <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
            </div>
          </div>
          <input type="hidden" name="is_active" value="0">
          <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $user?->is_active ?? true))>
            <label class="form-check-label small" for="is_active">Active — user can sign in</label>
          </div>
          @if($user)
            <div class="mt-3 pt-3 border-top" style="border-color: var(--wo-border) !important;">
              <div class="text-muted" style="font-size:11px;">Employee profile</div>
              <div class="small fw-medium">{{ $user->employeeProfile?->employee_code ?? 'Not linked' }}</div>
              <div class="text-muted" style="font-size:11px;">{{ $user->employeeProfile?->department?->name ?? '—' }}</div>
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="wo-card h-100">
        <div class="wo-card-header d-flex align-items-center justify-content-between">
          <span class="wo-card-title">Roles</span>
          <span class="text-muted" style="font-size:11px;">{{ count(old('roles', $user?->roles->pluck('name')->all() ?? [])) }} selected</span>
        </div>
        <div class="wo-card-body">
          <div class="row g-2">
            @foreach($assignableRoles as $r)
              <div class="col-md-6">
                <label class="wo-role-option d-flex align-items-center gap-2 border rounded p-2 h-100" style="border-color: var(--wo-border) !important; cursor:pointer;">
                  <input class="form-check-input mt-0" type="checkbox" name="roles[]" value="{{ $r->name }}" id="role_{{ $r->id }}" @checked(in_array($r->name, old('roles', $user?->roles->pluck('name')->all() ?? []), true))>
                  <span class="flex-grow-1">
                    <span class="d-block small fw-medium">{{ $r->name }}</span>
                    <span class="d-block text-muted" style="font-size:10px;">{{ $r->permissions_count ?? $r->permissions->count() }} permissions</span>
                  </span>
                </label>
              </div>
            @endforeach
          </div>
          <p class="text-muted mb-0 mt-3" style="font-size:11px;"><i class="bi bi-shield-lock me-1"></i>Only a Super Admin can assign the Super Admin role.</p>
        </div>
        <div class="wo-card-body border-top d-flex gap-2" style="border-color: var(--wo-border) !important;">
          <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-lg me-1"></i>{{ $user ? 'Save changes' : 'Create user' }}</button>
          <a href="{{ route('admin.users.index') }}" class="btn btn-wo-outline btn-sm">Cancel</a>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection
