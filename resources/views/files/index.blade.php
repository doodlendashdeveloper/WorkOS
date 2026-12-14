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
        <a href="{{ url('/files') }}?folder=root&view={{ $viewMode }}" class="d-flex align-items-center gap-2 px-2.5 py-2 rounded text-reset {{ $activeFolderId === 'root' ? 'fw-semibold' : '' }}" style="{{ $activeFolderId === 'root' ? 'background: var(--wo-primary-soft); color: var(--wo-primary) !important;' : '' }}">
          <i class="bi bi-hdd"></i>
          <span class="small">All Files</span>
        </a>
        @foreach($folders as $f)
          <a href="{{ url('/files') }}?folder={{ $f->id }}&view={{ $viewMode }}" class="d-flex align-items-center gap-2 px-2.5 py-2 rounded text-reset {{ (string) $activeFolderId === (string) $f->id ? 'fw-semibold' : '' }}" style="{{ (string) $activeFolderId === (string) $f->id ? 'background: var(--wo-primary-soft); color: var(--wo-primary) !important;' : '' }}">
            <i class="bi bi-folder2"></i>
            <span class="small">{{ $f->name }}</span>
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

    @if($files->isEmpty())
      <div class="wo-card p-5 text-center">
        <i class="bi bi-folder2-open fs-1 text-muted d-block mb-2"></i>
        <h3 class="h6 fw-semibold">No files in this folder</h3>
        <p class="text-muted small mb-0">Upload a document or select another folder.</p>
      </div>
    @elseif($viewMode === 'grid')
      <div class="row g-3">
        @foreach($files as $file)
          @php($owner = $file->uploadedBy?->user)
          @php($shareLabel = ['public' => 'Public', 'team' => 'Team', 'private' => 'Private'][$file->visibility] ?? 'Private')
          <div class="col-sm-6 col-md-4">
            <div class="wo-card p-3 h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <i class="bi bi-file-earmark-text fs-2 text-primary"></i>
                <span class="wo-badge {{ $file->visibility === 'public' ? 'wo-badge-success' : ($file->visibility === 'team' ? 'wo-badge-primary' : 'wo-badge-neutral') }}">{{ $shareLabel }}</span>
              </div>
              <div class="fw-semibold small text-truncate mb-1" title="{{ $file->name }}">{{ $file->name }}</div>
              <div class="text-muted mb-3" style="font-size: 11px;">{{ $humanSize((int) $file->size_bytes) }} · Modified {{ $file->updated_at?->format('Y-m-d') }}</div>
              <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: var(--wo-border) !important;">
                <span class="text-muted" style="font-size: 11px;">{{ $owner?->name ?? '—' }}</span>
                <div class="d-flex gap-1">
                  <button type="button" class="btn btn-wo-outline btn-sm py-0.5 px-2" style="font-size: 11px;" onclick="previewWorkosFile(@js($file->name), @js($file->description ?: 'No preview available for this file.'), @js($humanSize((int) $file->size_bytes)), @js($shareLabel))">Preview</button>
                  @unless(str_starts_with($file->path ?? '', 'virtual/'))
                    <a href="{{ url('/files/'.$file->id.'/download') }}" class="btn btn-wo-outline btn-sm py-0.5 px-2" style="font-size: 11px;" title="Download"><i class="bi bi-download"></i></a>
                  @endunless
                </div>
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
                @php($owner = $file->uploadedBy?->user)
                @php($shareLabel = ['public' => 'Public', 'team' => 'Team', 'private' => 'Private'][$file->visibility] ?? 'Private')
                <tr>
                  <td class="fw-semibold"><i class="bi bi-file-earmark-text text-primary me-2"></i>{{ $file->name }}</td>
                  <td>{{ $owner?->name ?? '—' }}</td>
                  <td>{{ $humanSize((int) $file->size_bytes) }}</td>
                  <td>{{ $file->updated_at?->format('Y-m-d') }}</td>
                  <td><span class="wo-badge wo-badge-neutral">{{ $shareLabel }}</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-wo-outline btn-sm" onclick="previewWorkosFile(@js($file->name), @js($file->description ?: 'No preview available for this file.'), @js($humanSize((int) $file->size_bytes)), @js($shareLabel))">Preview</button>
                    @unless(str_starts_with($file->path ?? '', 'virtual/'))
                      <a href="{{ url('/files/'.$file->id.'/download') }}" class="btn btn-wo-outline btn-sm" title="Download"><i class="bi bi-download"></i></a>
                    @endunless
                  </td>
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
    <form class="modal-content" action="{{ url('/files') }}" method="POST" enctype="multipart/form-data">
      @csrf
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6">Upload File</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">File</label><input type="file" name="document" class="form-control"></div>
        <div class="mb-3"><label class="form-label">File Name</label><input type="text" name="name" class="form-control" required placeholder="e.g., Q1_Budget_Plan.xlsx"></div>
        <div class="row g-3">
          <div class="col-6">
            <label class="form-label">Folder</label>
            <select name="folder_id" class="form-select">
              <option value="">— Root —</option>
              @foreach($folders as $f)
                <option value="{{ $f->id }}">{{ $f->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-6">
            <label class="form-label">Project</label>
            <select name="project_id" class="form-select">
              <option value="">— None —</option>
              @foreach($projects as $p)
                <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="row g-3 mt-1">
          <div class="col-6">
            <label class="form-label">Sharing</label>
            <select name="visibility" class="form-select"><option value="team">Team</option><option value="public">Public</option><option value="private">Private</option></select>
          </div>
          <div class="col-6">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-control" placeholder="Optional note">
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
