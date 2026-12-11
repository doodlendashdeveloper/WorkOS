@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">User Management</h1>
    <p class="wo-page-subtitle">Manage workspace access roles and account status across employees.</p>
  </div>
</div>

<div class="wo-card">
  <div class="wo-table-wrap">
    <table class="wo-table wo-sticky-table">
      <thead><tr><th>User</th><th>Department</th><th>Current Role</th><th>Status</th><th>Update Role</th></tr></thead>
      <tbody>
        @foreach($employees as $e)
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="wo-avatar wo-avatar-sm" style="background-color: {{ $e['color'] }}">{{ $e['initials'] }}</span>
                <div><div class="fw-semibold">{{ $e['name'] }}</div><div class="text-muted" style="font-size: 11px;">{{ $e['email'] }}</div></div>
              </div>
            </td>
            <td>{{ $e['department'] }}</td>
            <td><span class="wo-badge {{ $e['role'] === 'Admin' ? 'wo-badge-danger' : ($e['role'] === 'Manager' ? 'wo-badge-primary' : 'wo-badge-neutral') }}">{{ $e['role'] }}</span></td>
            <td><span class="wo-badge {{ statusBadgeClass($e['status'] ?? null) }}">{{ $e['status'] }}</span></td>
            <td>
              @if($isAdmin)
                <form action="{{ url('/admin/users/'.$e['id'].'/role') }}" method="POST" class="d-flex gap-2">
                  @csrf
                  <select name="role" class="form-select form-select-sm" style="width: 130px;">
                    @foreach(['Admin', 'Manager', 'Employee'] as $r)
                      <option value="{{ $r }}" {{ $e['role'] === $r ? 'selected' : '' }}>{{ $r }}</option>
                    @endforeach
                  </select>
                  <button type="submit" class="btn btn-wo-outline btn-sm">Update</button>
                </form>
              @else
                <span class="text-muted small">Admin required</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
