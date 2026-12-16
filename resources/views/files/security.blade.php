@extends('layouts.app')
@section('title', 'Folder Security')
@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ url('/files') }}">File Manager</a></li>
  <li class="breadcrumb-item active">{{ $folder->name }}</li>
@endsection
@section('content')
@if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="fw-semibold mb-0"><i class="ti ti-shield-lock me-1"></i>Folder Protection</h6>
          @if($folder->is_secure)
            <span class="badge bg-success-subtle text-success border">Secured</span>
          @else
            <span class="badge bg-secondary-subtle text-secondary border">Normal</span>
          @endif
        </div>
        <p class="text-muted small">{{ $folder->is_secure ? 'This folder requires a PIN. Secured ' . $folder->secured_at?->diffForHumans() . '.' : 'Enable PIN protection for this folder.' }}</p>

        @if(!$folder->is_secure)
          <form method="POST" action="{{ route('files.folder.security.update', $folder) }}">
            @csrf <input type="hidden" name="action" value="secure">
            <div class="mb-2"><label class="form-label small">Set PIN (4–8 digits)</label><input type="password" name="pin" class="form-control" required maxlength="8" inputmode="numeric"></div>
            <div class="mb-2"><label class="form-label small">Confirm PIN</label><input type="password" name="pin_confirm" class="form-control" required maxlength="8" inputmode="numeric"></div>
            <button class="btn btn-primary btn-sm">Secure Folder</button>
          </form>
        @else
          <form method="POST" action="{{ route('files.folder.security.update', $folder) }}" class="mb-3">
            @csrf <input type="hidden" name="action" value="change_pin">
            <div class="row g-2">
              <div class="col-4"><label class="form-label small">Current PIN</label><input type="password" name="current_pin" class="form-control form-control-sm" required maxlength="8"></div>
              <div class="col-4"><label class="form-label small">New PIN</label><input type="password" name="new_pin" class="form-control form-control-sm" required maxlength="8" inputmode="numeric"></div>
              <div class="col-4"><label class="form-label small">Confirm</label><input type="password" name="new_pin_confirm" class="form-control form-control-sm" required maxlength="8" inputmode="numeric"></div>
            </div>
            <button class="btn btn-outline-primary btn-sm mt-2">Change PIN</button>
          </form>
          <form method="POST" action="{{ route('files.folder.security.update', $folder) }}" class="d-flex gap-2">
            @csrf <input type="hidden" name="action" value="reset_pin">
            <input type="password" name="new_pin" class="form-control form-control-sm" placeholder="Reset PIN (4–8 digits)" required maxlength="8" inputmode="numeric" style="max-width:200px">
            <input type="password" name="new_pin_confirm" class="form-control form-control-sm" placeholder="Confirm" required maxlength="8" style="max-width:140px">
            <button class="btn btn-outline-secondary btn-sm">Reset</button>
          </form>
          <form method="POST" action="{{ route('files.folder.security.update', $folder) }}" class="mt-3" onsubmit="return confirm('Remove PIN protection from this folder?')">
            @csrf <input type="hidden" name="action" value="unsecure">
            <input type="password" name="pin" class="form-control form-control-sm mb-2" placeholder="Enter current PIN to remove protection" required maxlength="8">
            <button class="btn btn-outline-danger btn-sm">Remove Protection</button>
          </form>
        @endif
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-semibold mb-3">Authorized Access</h6>
        <div class="table-responsive" style="max-height:220px;overflow:auto;">
          <table class="table table-sm align-middle mb-0">
            <thead><tr class="text-muted" style="font-size:.75rem;"><th>Who</th><th>Type</th><th>Granted by</th><th></th></tr></thead>
            <tbody>
            @forelse($folder->permissions as $perm)
              <tr>
                <td class="small fw-medium">{{ $perm->user?->name ?? $perm->role?->name ?? '—' }}</td>
                <td><span class="badge {{ $perm->user_id ? 'bg-primary-subtle text-primary border' : 'bg-info-subtle text-info border' }}" style="font-size:10px;">{{ $perm->user_id ? 'User' : 'Role' }}</span></td>
                <td class="small text-muted">{{ $perm->granter?->name ?? '—' }}</td>
                <td class="text-end">
                  <form method="POST" action="{{ route('files.folder.security.update', $folder) }}">@csrf
                    <input type="hidden" name="action" value="revoke"><input type="hidden" name="permission_id" value="{{ $perm->id }}">
                    <button class="btn btn-sm btn-link text-danger p-0">Revoke</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-muted small">No explicit grants — folder owner and managers only.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>

        <form method="POST" action="{{ route('files.folder.security.update', $folder) }}" class="d-flex gap-2 mt-3">
          @csrf <input type="hidden" name="action" value="grant">
          <select name="user_id" class="form-select form-select-sm" style="max-width:220px">
            <option value="">Grant to user…</option>
            @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach
          </select>
          <select name="role_id" class="form-select form-select-sm" style="max-width:180px">
            <option value="">…or role…</option>
            @foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
          </select>
          <button class="btn btn-primary btn-sm">Grant</button>
        </form>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="fw-semibold mb-2">Security Audit</h6>
        <div style="max-height:280px;overflow:auto;">
          @forelse($folder->securityLogs as $log)
            <div class="d-flex gap-2 py-2 border-bottom">
              <i class="ti ti-{{ $log->status === 'denied' ? 'alert-circle' : 'shield-check' }} text-muted mt-1"></i>
              <div class="small">
                <div class="fw-medium">{{ $log->action }} <span class="badge {{ $log->status === 'denied' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }} border" style="font-size:9px;">{{ $log->status }}</span></div>
                <small class="text-muted">{{ $log->created_at->diffForHumans() }} · {{ $log->ip_address }} · user #{{ $log->user_id ?? '—' }}</small>
              </div>
            </div>
          @empty
            <p class="text-muted small mb-0">No security events yet.</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
