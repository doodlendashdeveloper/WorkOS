@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Permissions</h1>
    <p class="wo-page-subtitle">Granular permissions grouped by module.</p>
  </div>
  <a href="{{ route('admin.roles.index') }}" class="btn btn-wo-outline"><i class="ti ti-arrow-left me-1"></i>Roles</a>
</div>

<div class="wo-card p-3 mb-3">
  <form method="GET" class="d-flex gap-2">
    <input type="text" name="q" class="form-control form-control-sm" style="max-width:340px;" placeholder="Search permissions…" value="{{ $q }}">
    <button class="btn btn-sm btn-primary">Search</button>
    @if($q)<a href="{{ route('admin.permissions.index') }}" class="btn btn-sm btn-wo-outline">Reset</a>@endif
  </form>
</div>

@forelse($permissions as $module => $perms)
  <div class="wo-card mb-3">
    <div class="wo-card-header"><span class="wo-card-title text-uppercase" style="font-size:11px;letter-spacing:.05em;">{{ $module }}</span><span class="wo-badge wo-badge-neutral">{{ count($perms) }}</span></div>
    <div class="wo-card-body py-2">
      <div class="d-flex flex-wrap gap-2">
        @foreach($perms as $p)
          <span class="wo-badge wo-badge-secondary" style="font-size:11px;">{{ $p->name }}</span>
        @endforeach
      </div>
    </div>
  </div>
@empty
  <div class="wo-card"><div class="wo-empty-state"><div class="wo-empty-title">No permissions found</div><div class="wo-empty-text">Adjust your search or check back later.</div></div></div>
@endforelse
@endsection
