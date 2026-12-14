@extends('layouts.app')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h1 class="h4 fw-bold mb-1">Permissions</h1>
    <p class="text-muted small mb-0">Granular permissions grouped by module.</p>
  </div>
  <a href="{{ route('admin.roles.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Roles</a>
</div>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-3">
    <form method="GET" class="d-flex gap-2">
      <input type="text" name="q" class="form-control form-control-sm" style="max-width:320px;" placeholder="Search permissions…" value="{{ $q }}">
      <button class="btn btn-sm btn-outline-secondary">Search</button>
    </form>
  </div>
</div>

@foreach($permissions as $module => $perms)
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold small text-uppercase" style="font-size:11px;letter-spacing:.04em;">{{ $module }}</div>
    <div class="card-body py-2">
      <div class="d-flex flex-wrap gap-2">
        @foreach($perms as $p)
          <span class="wo-badge wo-badge-secondary" style="font-size:11px;">{{ $p->name }} <span class="text-muted">· {{ $p->roles_count ?? '' }}</span></span>
        @endforeach
      </div>
    </div>
  </div>
@endforeach
@endsection
