@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Roles &amp; Permissions</h1>
    <p class="wo-page-subtitle">Role-based access boundaries across Workspace, People, Performance, and Administration.</p>
  </div>
</div>

<div class="row g-3">
  @foreach($roles as $role)
    <div class="col-md-4">
      <div class="wo-card p-4 h-100">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h2 class="h5 fw-semibold mb-0">{{ $role['name'] }}</h2>
          <span class="wo-badge wo-badge-primary">{{ count(array_filter($allEmployees, fn ($e) => ($e['role'] ?? null) === $role['name'])) }} Users</span>
        </div>
        <p class="text-muted small mb-3">{{ $role['description'] }}</p>
        <div class="d-flex flex-column gap-2">
          @foreach($role['permissions'] ?? [] as $perm)
            <div class="small"><i class="bi bi-check-circle-fill text-success me-2"></i>{{ $perm }}</div>
          @endforeach
        </div>
      </div>
    </div>
  @endforeach
</div>
@endsection
