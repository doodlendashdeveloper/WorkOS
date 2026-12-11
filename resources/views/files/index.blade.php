@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">File Manager</h1>
    <p class="wo-page-subtitle">Centralized company documents, project specifications, and shared assets.</p>
  </div>
  <div class="d-flex gap-2">
    <div class="btn-group">
      <a href="{{ url('/files') }}?folder={{ $activeFolderId }}&view=grid&q={{ urlencode($q) }}" class="btn btn-wo-outline {{ $viewMode === 'grid' ? 'active' : '' }}"><i class="bi bi-grid"></i></a>
      <a href="{{ url('/files') }}?folder={{ $activeFolderId }}&view=list&q={{ urlencode($q) }}" class="btn btn-wo-outline {{ $viewMode === 'list' ? 'active' : '' }}"><i class="bi bi-list-ul"></i></a>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadFileModal">
      <i class="bi bi-cloud-upload me-1"></i>Upload File
    </button>
  </div>
</div>

<div class="row g-3">
  <!-- Folder Hierarchy Sidebar -->
  <div class="col-lg-3">
    <div class="wo-card p-3">
      <div class="text-muted fw-semibold mb-2" style="font-size: 11px; text-transform: uppercase;">Folders</div>
      <div class="d-flex flex-column gap-1">
        @foreach($folders as $f)
          <a href="{{ url('/files') }}?folder={{ $f['id'] }}&view={{ $viewMode }}" class="d-flex align-items-center gap-2 px-2.5 py-2 rounded text-reset {{ $activeFolderId === $f['id'] ? 'fw-semibold' : '' }}" style="{{ $activeFolderId === $f['id'] ? 'background: var(--wo-primary-soft); color: var(--wo-primary) !important;' : '' }}">
            <i class="bi {{ $f['id'] === 'fold-root' ? 'bi-hdd' : 'bi-folder2' }}"></i>
            <span class="small">{{ $f['name'] }}</span>
          </a>
        @endforeach
      </div>
    </div>
  </div>

  <!-- Explorer Area -->
  <div class="col-lg-9">
    <form method="GET" action="{{ url('/files') }}" class="wo-card p-2.5 mb-3 d-flex gap-2">
      <input type="hidden" name="folder" value="{{ $activeFolderId }}">
      <input type="hidden" name="view" value="{{ $viewMode }}">
      <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search files in this folder...">
      <button type="submit" class="btn btn-primary">Search</button>
    </form>

    @if(count($files) === 0)
      <div class="wo-card p-5 text-center">
        <i class="bi bi-folder2-open fs-1 text-muted d-block mb-2"></i>
        <h3 class="h6 fw-semibold">No files in this folder</h3>
        <p class="text-muted small mb-0">Upload a document or select another folder.</p>
      </div>
    @elseif($viewMode === 'grid')
      <div class="row g-3">
        @foreach($files as $file)
          @php($owner = getEmployeeById($file['ownerId'] ?? null))
          <div class="col-sm-6 col-md-4">
            <div class="wo-card p-3 h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <i class="bi bi-file-earmark-text fs-2 text-primary"></i>
                <span class="wo-badge {{ $file['sharing'] === 'Public' ? 'wo-badge-success' : ($file['sharing'] === 'Team' ? 'wo-badge-primary' : 'wo-badge-neutral') }}">{{ $file['sharing'] }}</span>
              </div>
              <div class="fw-semibold small text-truncate mb-1" title="{{ $file['name'] }}">{{ $file['name'] }}</div>
              <div class="text-muted mb-3" style="font-size: 11px;">{{ $file['size'] }} · Modified {{ $file['modifiedAt'] }}</div>
              <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: var(--wo-border) !important;">
                <span class="text-muted" style="font-size: 11px;">{{ $owner ? $owner['name'] : '-' }}</span>
                <button type="button" class="btn btn-wo-outline btn-sm py-0.5 px-2" style="font-size: 11px;" onclick="previewWorkosFile(@js($file['name']), @js($file['preview'] ?? ''), @js($file['size'] ?? ''), @js($file['sharing'] ?? ''))">Preview</button>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @else
      <div class="wo-card">
        <div class="wo-table-wrap">
          <table class="wo-table wo-sticky-table">
            <thead><tr><th>Name</th><th>Owner</th><th>Size</th><th>Last Modified</th><th>Sharing</th><th></th></tr></thead>
            <tbody>
              @foreach($files as $file)
                @php($owner = getEmployeeById($file['ownerId'] ?? null))
                <tr>
                  <td class="fw-semibold"><i class="bi bi-file-earmark-text text-primary me-2"></i>{{ $file['name'] }}</td>
                  <td>{{ $owner ? $owner['name'] : '-' }}</td>
                  <td>{{ $file['size'] }}</td>
                  <td>{{ $file['modifiedAt'] }}</td>
                  <td><span class="wo-badge wo-badge-neutral">{{ $file['sharing'] }}</span></td>
                  <td class="text-end"><button type="button" class="btn btn-wo-outline btn-sm" onclick="previewWorkosFile(@js($file['name']), @js($file['preview'] ?? ''), @js($file['size'] ?? ''), @js($file['sharing'] ?? ''))">Preview</button></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @endif
  </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadFileModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/files') }}" method="POST">
      @csrf
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6">Upload File</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">File Name</label><input type="text" name="name" class="form-control" required placeholder="e.g., Q1_Budget_Plan.xlsx"></div>
        <div class="row g-3">
          <div class="col-6">
            <label class="form-label">Folder</label>
            <select name="folderId" class="form-select">
              @foreach(array_filter($folders, fn ($f) => $f['id'] !== 'fold-root') as $f)
                <option value="{{ $f['id'] }}">{{ $f['name'] }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-6">
            <label class="form-label">Sharing</label>
            <select name="sharing" class="form-select"><option>Team</option><option>Public</option><option>Private</option></select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Add to Repository</button>
      </div>
    </form>
  </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="filePreviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6" id="previewFileName">Document</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="d-flex gap-2 mb-3"><span class="wo-badge wo-badge-primary" id="previewFileSize"></span><span class="wo-badge wo-badge-neutral" id="previewFileShare"></span></div>
        <div class="p-3 rounded" style="background: var(--wo-surface-subtle);" id="previewFileText"></div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
function previewWorkosFile(name, text, size, share) {
  document.getElementById('previewFileName').textContent = name;
  document.getElementById('previewFileText').textContent = text;
  document.getElementById('previewFileSize').textContent = size;
  document.getElementById('previewFileShare').textContent = share;
  new bootstrap.Modal(document.getElementById('filePreviewModal')).show();
}
</script>
@endpush
