@extends('layouts.app')
@section('title', 'File Manager')
@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item active">File Manager</li>
@endsection

@php
  $fileIcon = function ($name) {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $icon = match (true) {
      $ext === 'pdf' => 'pdf-icon.svg',
      in_array($ext, ['xls', 'xlsx', 'csv']) => 'xls-icon.svg',
      in_array($ext, ['jpg', 'jpeg', 'png', 'svg', 'bmp', 'gif', 'webp', 'ico']) => 'file-03.svg',
      in_array($ext, ['doc', 'docx', 'txt', 'md', 'rtf', 'odt']) => 'file-02.svg',
      in_array($ext, ['ppt', 'pptx', 'mp4', 'mov', 'avi', 'mkv', 'webm', 'mp3', 'wav', 'ogg', 'flac', 'm4a']) => 'file-04.svg',
      default => 'file.svg',
    };
    return asset('assets/theme/img/icons/' . $icon);
  };
  $fileType = function ($f) {
    $mime = $f->mime_type ?? '';
    if (str_starts_with($mime, 'image/')) return 'Image';
    if (str_starts_with($mime, 'video/')) return 'Video';
    if (str_starts_with($mime, 'audio/')) return 'Audio';
    if (str_contains($mime, 'zip') || str_contains($mime, 'rar') || str_contains($mime, 'compressed')) return 'Archive';
    if (str_contains($mime, 'pdf')) return 'PDF';
    if (str_contains($mime, 'word') || str_contains($mime, 'document')) return 'Document';
    if (str_contains($mime, 'sheet') || str_contains($mime, 'excel')) return 'Spreadsheet';
    return $mime ? class_basename($mime) : 'File';
  };
  $sec = $section ?? 'all';
  $navLink = function ($key, $label, $icon) use ($sec, $activeFolderId, $viewMode, $q) {
    $active = $sec === $key;
    $url = url('/files') . '?section=' . $key . '&view=' . $viewMode . ($q ? '&q=' . urlencode($q) : '');
    return '<a href="' . $url . '" class="fm-nav-item ' . ($active ? 'active' : '') . '"><i class="ti ' . $icon . '"></i><span>' . $label . '</span></a>';
  };
@endphp

@section('content')
{{-- Page header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h5 class="fw-bold mb-0">File Manager</h5>
    <small class="text-muted">Centralized company documents and shared assets.</small>
  </div>
  <div class="d-flex gap-2">
    <button class="btn btn-wo-outline btn-sm" onclick="document.getElementById('fmUploadInput').click()"><i class="ti ti-upload me-1"></i>Upload Files</button>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createFolderModal"><i class="ti ti-folder-plus me-1"></i>Create Folder</button>
  </div>
</div>

@if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

<div class="row g-3">
  {{-- Left sidebar --}}
  <div class="col-lg-3 col-md-4">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body p-2">
        <div class="fm-nav-label">Library</div>
        {!! $navLink('all', 'All Files', 'ti-folders') !!}
        {!! $navLink('mine', 'My Files', 'ti-user') !!}
        {!! $navLink('secure', 'Secure Files', 'ti-lock') !!}
        {!! $navLink('recent', 'Recent Files', 'ti-history') !!}
      </div>
    </div>
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body p-2">
        <div class="fm-nav-label">Categories</div>
        {!! $navLink('documents', 'Documents', 'ti-file-text') !!}
        {!! $navLink('images', 'Images', 'ti-photo') !!}
        {!! $navLink('videos', 'Videos', 'ti-video') !!}
        {!! $navLink('audio', 'Audio', 'ti-music') !!}
        {!! $navLink('archives', 'Archives', 'ti-file-zip') !!}
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-3">
        <div class="fm-nav-label mb-2">Storage</div>
        <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Files</span><span class="fw-semibold">{{ $stats['files'] }}</span></div>
        <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Folders</span><span class="fw-semibold">{{ $stats['folders'] }}</span></div>
        <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Secure items</span><span class="fw-semibold">{{ $stats['secure'] }}</span></div>
        <div class="d-flex justify-content-between small mb-2"><span class="text-muted">Used</span><span class="fw-semibold">{{ $humanSize($stats['size']) }}</span></div>
        <div class="progress" style="height:6px;"><div class="progress-bar" style="width:100%;background:var(--wo-primary);"></div></div>
      </div>
    </div>
  </div>

  {{-- Main area --}}
  <div class="col-lg-9 col-md-8">
    {{-- Breadcrumb + toolbar --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <nav aria-label="breadcrumb" class="mb-0">
        <ol class="breadcrumb mb-0" style="font-size:.8rem;">
          <li class="breadcrumb-item"><a href="{{ url('/files') }}">All Files</a></li>
          @if($activeFolder)
            <li class="breadcrumb-item active">{{ $activeFolder->name }} @if($activeFolder->is_secure)<i class="ti ti-lock" style="font-size:11px;color:var(--primary);"></i>@endif</li>
          @endif
        </ol>
      </nav>
      <div class="d-flex gap-2 align-items-center">
        <form method="GET" action="{{ url('/files') }}" class="d-flex gap-1">
          <input type="hidden" name="folder" value="{{ $activeFolderId }}">
          <input type="hidden" name="section" value="{{ $sec }}">
          <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" style="width:180px" placeholder="Search files…">
        </form>
        <div class="btn-group">
          <a href="{{ url('/files') }}?folder={{ $activeFolderId }}&section={{ $sec }}&view=grid&q={{ urlencode($q) }}" class="btn btn-wo-outline btn-sm {{ ($viewMode ?? 'grid') === 'grid' ? 'active' : '' }}"><i class="ti ti-layout-grid"></i></a>
          <a href="{{ url('/files') }}?folder={{ $activeFolderId }}&section={{ $sec }}&view=list&q={{ urlencode($q) }}" class="btn btn-wo-outline btn-sm {{ ($viewMode ?? '') === 'list' ? 'active' : '' }}"><i class="ti ti-list"></i></a>
        </div>
      </div>
    </div>

    {{-- Vault gate --}}
    @if($vaultGate)
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-4 text-center" style="max-width:440px;margin:0 auto;">
          <i class="ti ti-lock d-block mb-2" style="font-size:2.2rem;color:var(--primary);"></i>
          <h6 class="fw-semibold">PIN-Protected Folder</h6>
          <p class="text-muted small mb-3">"{{ $vaultGate->name }}" requires a PIN. Access expires after {{ config('file-security.vault_ttl_minutes', 15) }} min.</p>
          @if($errors->has('pin'))<div class="alert alert-danger py-2 small">{{ $errors->first('pin') }}</div>@endif
          <form method="POST" action="{{ route('files.folder.pin', $vaultGate) }}" class="d-flex gap-2 justify-content-center">
            @csrf
            <input type="password" name="pin" class="form-control" style="max-width:150px;text-align:center;letter-spacing:4px;" placeholder="••••" maxlength="8" inputmode="numeric" required autofocus>
            <button class="btn btn-primary">Unlock</button>
          </form>
        </div>
      </div>
    @else

    {{-- Drag & drop upload zone --}}
    <div id="fmDropZone" class="fm-dropzone mb-3">
      <i class="ti ti-cloud-upload"></i>
      <div class="fw-semibold small">Drag &amp; drop files here</div>
      <div class="text-muted" style="font-size:12px;">or <a href="#" onclick="document.getElementById('fmUploadInput').click();return false;">browse files</a> · max 20MB per file · up to 10 files</div>
      <div id="fmUploadProgress" class="progress mt-2 d-none" style="height:6px;max-width:420px;margin:0 auto;"><div id="fmUploadBar" class="progress-bar progress-bar-striped progress-bar-animated" style="width:0%"></div></div>
      <div id="fmUploadMsg" class="small mt-2"></div>
    </div>
    <input type="file" id="fmUploadInput" class="d-none" multiple>

    {{-- Filter chips --}}
    <div class="d-flex flex-wrap gap-1 mb-3">
      @foreach(['all'=>'All','documents'=>'Documents','images'=>'Images','videos'=>'Videos','audio'=>'Audio','archives'=>'Archives'] as $k=>$lbl)
        <a href="{{ url('/files') }}?section={{ $k }}&folder={{ $activeFolderId }}" class="fm-chip {{ $sec===$k?'active':'' }}">{{ $lbl }}</a>
      @endforeach
      <a href="{{ url('/files') }}?type=encrypted&folder={{ $activeFolderId }}" class="fm-chip {{ ($typeFilter??'')==='encrypted'?'active':'' }}"><i class="ti ti-lock" style="font-size:11px;"></i> Encrypted</a>
    </div>

    {{-- Folder cards --}}
    @if($folders->count())
      <div class="row g-3 mb-3">
        @foreach($folders as $f)
          <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="card fm-folder-card h-100">
              <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <span class="fm-folder-icon"><img src="{{ asset('assets/theme/img/icons/folder-icon.svg') }}" alt=""></span>
                  <div class="dropdown">
                    <button class="btn btn-sm p-1" data-bs-toggle="dropdown"><i class="ti ti-dots-vertical"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <li><a class="dropdown-item" href="{{ url('/files') }}?folder={{ $f->id }}"><i class="ti ti-folder-open me-2"></i>Open</a></li>
                      @if($f->canManageFor(auth()->user()))
                        <li><a class="dropdown-item" href="#" onclick="openRenameFolder({{ $f->id }}, @js($f->name));return false;"><i class="ti ti-pencil me-2"></i>Rename</a></li>
                        <li><a class="dropdown-item" href="{{ route('files.folder.security', $f) }}"><i class="ti ti-shield-lock me-2"></i>Security Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" onclick="document.getElementById('deleteFolderId').value={{ $f->id }};document.getElementById('deleteFolderName').textContent=@js($f->name);new bootstrap.Modal(document.getElementById('deleteFolderModal')).show();return false;"><i class="ti ti-trash me-2"></i>Delete</a></li>
                      @endif
                    </ul>
                  </div>
                </div>
                <a href="{{ url('/files') }}?folder={{ $f->id }}" class="fw-semibold small text-decoration-none text-dark d-block text-truncate">{{ $f->name }}</a>
                <div class="d-flex justify-content-between align-items-center mt-1">
                  <small class="text-muted">{{ $f->files_count }} file{{ $f->files_count == 1 ? '' : 's' }}</small>
                  @if($f->is_secure)<span class="badge bg-danger-subtle text-danger border" style="font-size:10px;"><i class="ti ti-lock"></i> Secure</span>@endif
                </div>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    {{-- File grid --}}
    @if(($viewMode ?? 'grid') === 'grid')
    <div class="row g-3 mb-3">
      @forelse($files as $file)
        @php($owner = $file->uploadedBy?->user)
        @php($fileData = [
          'id' => $file->id, 'name' => $file->name, 'size' => $humanSize((int)$file->size_bytes),
          'icon' => $fileIcon($file->name), 'type' => $fileType($file), 'owner' => $owner?->name ?? '—',
          'uploaded' => $file->created_at?->format('M d, Y'), 'modified' => $file->updated_at?->format('M d, Y H:i'),
          'folder' => $file->folder?->name ?? 'Root', 'encrypted' => (bool)$file->is_encrypted,
          'desc' => $file->description ?? '', 'path' => $file->path ?? '',
          'virtual' => str_starts_with($file->path ?? '', 'virtual/'),
          'previewable' => $file->supportsPreview() && !str_starts_with($file->path ?? '', 'virtual/'),
          'officeUrl' => $officeViewerUrls[$file->id] ?? null,
          'project_id' => $file->project_id, 'project' => $file->project?->name,
          'canDelete' => auth()->user()->can('delete', $file),
          'isSuperAdmin' => auth()->user()->hasRole('Super Admin'),
        ])
        <div class="col-6 col-md-4 col-xl-3">
          <div class="card fm-file-card h-100" data-file="{{ json_encode($fileData) }}" onclick="openFileDrawer(this)">
            <div class="card-body p-3 text-center">
              <img src="{{ $fileIcon($file->name) }}" class="fm-file-ico-img fm-file-ico-img-lg mb-2" alt="">
              <div class="fw-semibold small text-truncate" title="{{ $file->name }}">{{ $file->name }}</div>
              <div class="text-muted" style="font-size:11px;">{{ $humanSize((int) $file->size_bytes) }} · {{ $fileType($file) }}</div>
              <div class="mt-1">@if($file->is_encrypted)<span class="badge bg-danger-subtle text-danger border" style="font-size:10px;"><i class="ti ti-lock"></i> Encrypted</span>@endif</div>
              <div class="d-flex justify-content-center gap-1 mt-2" onclick="event.stopPropagation()">
                <button class="btn btn-wo-outline btn-sm py-0" title="Details" onclick="openFileDrawer(this.closest('.fm-file-card'))"><i class="ti ti-info-circle"></i></button>
                @if($file->supportsPreview() && !str_starts_with($file->path ?? '', 'virtual/'))
                  <a href="{{ route('files.view', $file) }}" class="btn btn-wo-outline btn-sm py-0" title="View file" aria-label="View {{ $file->name }}" target="_blank" rel="noopener noreferrer"><i class="ti ti-eye" aria-hidden="true"></i></a>
                @endif
                @if(isset($officeViewerUrls[$file->id]))
                  <a href="{{ $officeViewerUrls[$file->id] }}" class="btn btn-wo-outline btn-sm py-0" title="Open in Microsoft Office Online" aria-label="Open {{ $file->name }} in Microsoft Office Online" target="_blank" rel="noopener noreferrer"><i class="ti ti-file-text" aria-hidden="true"></i></a>
                @endif
                @unless(str_starts_with($file->path ?? '', 'virtual/'))
                  <a href="{{ route('files.download', $file) }}" class="btn btn-wo-outline btn-sm py-0" title="Download file" aria-label="Download {{ $file->name }}"><i class="ti ti-download" aria-hidden="true"></i></a>
                @endunless
                @if(auth()->user()->can('delete', $file))
                  <form method="POST" action="{{ url('/files/'.$file->id) }}" class="d-inline" data-confirm="Delete {{ $file->name }}? This cannot be undone." data-confirm-btn="Yes, delete">
                    @csrf @method('DELETE')
                    <button class="btn btn-wo-outline btn-sm py-0 text-danger" title="Delete"><i class="ti ti-trash"></i></button>
                  </form>
                @endif
              </div>
            </div>
          </div>
        </div>
      @empty
        <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-body text-center py-5 text-muted">
          <i class="ti ti-folder-off d-block mb-2" style="font-size:2rem;"></i>No files found. Upload files or adjust filters.
        </div></div></div>
      @endforelse
    </div>
    @if($files->hasPages())
      <div class="d-flex justify-content-center mb-3">{{ $files->links() }}</div>
    @endif
    @else
    {{-- File table --}}
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 fm-table">
          <thead><tr>
            <th style="width:40px;"></th><th>Name</th><th>Location</th><th>Size</th><th>Type</th><th>Security</th><th>Modified</th><th>Owner</th><th class="text-end">Actions</th>
          </tr></thead>
          <tbody>
          @forelse($files as $file)
            @php($owner = $file->uploadedBy?->user)
            @php($fileData = [
              'id' => $file->id, 'name' => $file->name, 'size' => $humanSize((int)$file->size_bytes),
              'icon' => $fileIcon($file->name), 'type' => $fileType($file), 'owner' => $owner?->name ?? '—',
              'uploaded' => $file->created_at?->format('M d, Y'), 'modified' => $file->updated_at?->format('M d, Y H:i'),
              'folder' => $file->folder?->name ?? 'Root', 'encrypted' => (bool)$file->is_encrypted,
              'desc' => $file->description ?? '', 'path' => $file->path ?? '',
              'virtual' => str_starts_with($file->path ?? '', 'virtual/'),
              'previewable' => $file->supportsPreview() && !str_starts_with($file->path ?? '', 'virtual/'),
                  'officeUrl' => $officeViewerUrls[$file->id] ?? null,
              'project_id' => $file->project_id, 'project' => $file->project?->name,
              'canDelete' => auth()->user()->can('delete', $file),
              'isSuperAdmin' => auth()->user()->hasRole('Super Admin'),
            ])
            <tr class="fm-file-row" data-file="{{ json_encode($fileData) }}">
              <td><img src="{{ $fileIcon($file->name) }}" class="fm-file-ico-img" alt=""></td>
              <td class="fw-medium small">{{ $file->name }} @if($file->is_encrypted)<i class="ti ti-lock" style="font-size:11px;color:var(--primary);"></i>@endif</td>
              <td class="small text-muted">{{ $file->folder?->name ?? 'Root' }}</td>
              <td class="small">{{ $humanSize((int) $file->size_bytes) }}</td>
              <td><span class="badge bg-light text-dark border" style="font-size:10px;">{{ $fileType($file) }}</span></td>
              <td>@if($file->is_encrypted)<span class="badge bg-danger-subtle text-danger border" style="font-size:10px;">Encrypted</span>@else<span class="text-muted small">Normal</span>@endif</td>
              <td class="small text-muted">{{ $file->updated_at?->format('M d, Y') }}</td>
              <td class="small">{{ $owner?->name ?? '—' }}</td>
              <td class="text-end">
                @if($file->supportsPreview() && !str_starts_with($file->path ?? '', 'virtual/'))
                  <a href="{{ route('files.view', $file) }}" class="btn btn-wo-outline btn-sm py-0" title="View file" aria-label="View {{ $file->name }}" target="_blank" rel="noopener noreferrer"><i class="ti ti-eye" aria-hidden="true"></i></a>
                @endif
                @if(isset($officeViewerUrls[$file->id]))
                  <a href="{{ $officeViewerUrls[$file->id] }}" class="btn btn-wo-outline btn-sm py-0" title="Open in Microsoft Office Online" aria-label="Open {{ $file->name }} in Microsoft Office Online" target="_blank" rel="noopener noreferrer"><i class="ti ti-file-text" aria-hidden="true"></i></a>
                @endif
                @unless(str_starts_with($file->path ?? '', 'virtual/'))
                  <a href="{{ route('files.download', $file) }}" class="btn btn-wo-outline btn-sm py-0" title="Download file" aria-label="Download {{ $file->name }}"><i class="ti ti-download" aria-hidden="true"></i></a>
                @endunless
                <button class="btn btn-wo-outline btn-sm py-0" title="File details" aria-label="Details for {{ $file->name }}" onclick="openFileDrawer(this.closest('tr'))"><i class="ti ti-info-circle" aria-hidden="true"></i></button>
                @if(auth()->user()->can('delete', $file))
                  <form method="POST" action="{{ url('/files/'.$file->id) }}" class="d-inline" data-confirm="Delete {{ $file->name }}? This cannot be undone." data-confirm-btn="Yes, delete">
                    @csrf @method('DELETE')
                    <button class="btn btn-wo-outline btn-sm py-0 text-danger" title="Delete"><i class="ti ti-trash"></i></button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="text-center py-5 text-muted">
              <i class="ti ti-folder-off d-block mb-2" style="font-size:2rem;"></i>No files found. Upload files or adjust filters.
            </td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
      @if($files->hasPages())
        <div class="card-footer bg-transparent border-top py-2">{{ $files->links() }}</div>
      @endif
    </div>
    @endif {{-- grid/list --}}
    @endif {{-- /vaultGate --}}
  </div>
</div>

{{-- Create Folder modal --}}
<div class="modal fade" id="createFolderModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <form method="POST" action="{{ route('files.folders.store') }}">@csrf
    <div class="modal-header"><h6 class="modal-title fw-semibold">Create Folder</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Folder Name</label><input type="text" name="name" class="form-control" required></div>
      <div class="mb-3"><label class="form-label">Parent Folder</label>
        <select name="parent_id" class="form-select">
          <option value="">— Root —</option>
          @foreach($allFolders as $f)<option value="{{ $f->id }}" {{ (string)$activeFolderId === (string)$f->id ? 'selected' : '' }}>{{ $f->name }}</option>@endforeach
        </select>
      </div>
      <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="is_secure" value="1" id="secureFolder">
        <label class="form-check-label small" for="secureFolder"><i class="ti ti-lock me-1"></i><strong>Secure Folder</strong> — requires a PIN to open</label>
      </div>
      <div id="pinFields" class="d-none">
        <div class="mb-2"><label class="form-label small">PIN (4–8 digits)</label><input type="password" name="pin" class="form-control" maxlength="8" inputmode="numeric"></div>
        <div class="mb-2"><label class="form-label small">Confirm PIN</label><input type="password" name="pin_confirm" class="form-control" maxlength="8" inputmode="numeric"></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create Folder</button></div>
  </form>
</div></div></div>

{{-- Rename folder modal --}}
<div class="modal fade" id="renameFolderModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <form id="renameFolderForm" method="POST">@csrf @method('PUT')
    <div class="modal-header"><h6 class="modal-title fw-semibold">Rename Folder</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><input type="text" name="name" id="renameFolderName" class="form-control" required></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
  </form>
</div></div></div>

{{-- Delete folder modal --}}
<div class="modal fade" id="deleteFolderModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <form id="deleteFolderForm" method="POST">@csrf @method('DELETE')
    <div class="modal-header"><h6 class="modal-title fw-semibold text-danger">Delete Folder</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><p class="small mb-0">Delete folder <strong id="deleteFolderName"></strong> and everything inside it, including all subfolders and files? This cannot be undone.</p></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete</button></div>
  </form>
</div></div></div>
<div id="deleteFolderId" class="d-none"></div>

{{-- File details drawer --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="fileDrawer" style="width:340px;">
  <div class="offcanvas-header"><h6 class="offcanvas-title fw-semibold">File Details</h6><button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button></div>
  <div class="offcanvas-body">
    <div class="text-center mb-3"><img id="fdIcon" class="fm-file-ico-img fm-file-ico-img-lg" alt=""><div id="fdName" class="fw-semibold small mt-2 text-break"></div><div id="fdType" class="text-muted" style="font-size:11px;"></div></div>
    <div id="fdBadges" class="d-flex gap-1 justify-content-center mb-3"></div>
    <table class="table table-sm" style="font-size:.82rem;">
      <tr><td class="text-muted">Size</td><td id="fdSize" class="fw-medium"></td></tr>
      <tr><td class="text-muted">Type</td><td id="fdKind"></td></tr>
      <tr><td class="text-muted">Location</td><td id="fdFolder"></td></tr>
      <tr><td class="text-muted">Owner</td><td id="fdOwner"></td></tr>
      <tr><td class="text-muted">Uploaded</td><td id="fdUp"></td></tr>
      <tr><td class="text-muted">Modified</td><td id="fdMod"></td></tr>
      <tr><td class="text-muted">Security</td><td id="fdSec"></td></tr>
      <tr><td class="text-muted">Project</td><td id="fdProject"></td></tr>
    </table>
    <div id="fdDescWrap" class="d-none mb-3"><div class="fm-nav-label">Description</div><p id="fdDesc" class="small text-muted mb-0"></p></div>
    <div id="fdProjectAdmin" class="d-none mb-3">
      <div class="fm-nav-label">Link to Project (Super Admin)</div>
      <form method="POST" id="fdProjectForm" class="d-flex gap-2">
        @csrf
        <select name="project_id" id="fdProjectSelect" class="form-select form-select-sm">
          <option value="">— None —</option>
          @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>@endforeach
        </select>
        <button class="btn btn-primary btn-sm">Link</button>
      </form>
    </div>
    <div class="d-grid gap-2">
      <a class="btn btn-outline-primary btn-sm d-none" id="fdView" target="_blank" rel="noopener noreferrer"><i class="ti ti-eye me-1"></i>View File</a>
      <a class="btn btn-wo-outline btn-sm d-none" id="fdOffice" target="_blank" rel="noopener noreferrer"><i class="ti ti-file-text me-1"></i>Open in Microsoft Office Online</a>
      <a class="btn btn-primary btn-sm" id="fdDownload"><i class="ti ti-download me-1"></i>Download</a>
      <button class="btn btn-outline-danger btn-sm d-none" id="fdDelete"><i class="ti ti-trash me-1"></i>Delete File</button>
    </div>
  </div>
</div>

<script>
(function(){
  // Secure-folder PIN toggle in create modal
  const sf = document.getElementById('secureFolder'), pf = document.getElementById('pinFields');
  if (sf && pf) sf.addEventListener('change', () => pf.classList.toggle('d-none', !sf.checked));

  // Drag & drop + multi upload via fetch with progress
  const zone = document.getElementById('fmDropZone'), input = document.getElementById('fmUploadInput');
  const bar = document.getElementById('fmUploadBar'), prog = document.getElementById('fmUploadProgress'), msg = document.getElementById('fmUploadMsg');
  const folderId = @json($activeFolderId === 'root' ? null : $activeFolderId);
  const csrf = document.querySelector('meta[name=csrf-token]')?.content || document.querySelector('input[name=_token]')?.value;

  function uploadFiles(fileList){
    if(!fileList.length) return;
    const fd = new FormData();
    fd.append('_token', csrf);
    if(folderId) fd.append('folder_id', folderId);
    fd.append('visibility','private');
    Array.from(fileList).forEach(f=>fd.append('documents[]',f));
    prog.classList.remove('d-none'); bar.style.width='0%'; msg.textContent='Uploading '+fileList.length+' file(s)…';
    const xhr = new XMLHttpRequest();
    xhr.open('POST','{{ url('/files') }}');
    xhr.upload.onprogress = e=>{ if(e.lengthComputable) bar.style.width=Math.round(e.loaded/e.total*100)+'%'; };
    xhr.onload = ()=>{ prog.classList.add('d-none');
      if(xhr.status>=200&&xhr.status<400){ msg.innerHTML='<span class="text-success">Upload complete — refreshing…</span>'; setTimeout(()=>location.reload(),800); }
      else { msg.innerHTML='<span class="text-danger">Upload failed ('+xhr.status+').</span>'; }
    };
    xhr.onerror = ()=>{ prog.classList.add('d-none'); msg.innerHTML='<span class="text-danger">Network error during upload.</span>'; };
    xhr.send(fd);
  }
  ['dragenter','dragover'].forEach(ev=>zone.addEventListener(ev,e=>{e.preventDefault();zone.classList.add('drag');}));
  ['dragleave','drop'].forEach(ev=>zone.addEventListener(ev,e=>{e.preventDefault();zone.classList.remove('drag');}));
  zone.addEventListener('drop',e=>uploadFiles(e.dataTransfer.files));
  input.addEventListener('change',()=>{uploadFiles(input.files);input.value='';});

  // Folder rename/delete wiring
  window.openRenameFolder = function(id,name){
    document.getElementById('renameFolderForm').action='{{ url('/files/folders') }}/'+id;
    document.getElementById('renameFolderName').value=name;
    new bootstrap.Modal(document.getElementById('renameFolderModal')).show();
  };
  document.getElementById('deleteFolderForm').addEventListener('submit',function(){
    const id=document.getElementById('deleteFolderId').textContent;
    this.action='{{ url('/files/folders') }}/'+id;
  });

  // File details drawer
  window.openFileDrawer = function(row){
    const d = JSON.parse(row.dataset.file);
    document.getElementById('fdIcon').src = d.icon;
    document.getElementById('fdName').textContent=d.name;
    document.getElementById('fdType').textContent=d.type;
    document.getElementById('fdSize').textContent=d.size;
    document.getElementById('fdKind').textContent=d.type;
    document.getElementById('fdFolder').textContent=d.folder;
    document.getElementById('fdOwner').textContent=d.owner;
    document.getElementById('fdUp').textContent=d.uploaded;
    document.getElementById('fdMod').textContent=d.modified;
    document.getElementById('fdSec').innerHTML = d.encrypted ? '<span class="badge bg-danger-subtle text-danger border" style="font-size:10px;">Encrypted</span>' : '<span class="text-muted small">Normal</span>';
    document.getElementById('fdProject').textContent = d.project || '—';
    const view = document.getElementById('fdView');
    if (d.previewable) {
      view.href = '{{ url('/files') }}/' + d.id + '/view';
      view.classList.remove('d-none');
    } else {
      view.removeAttribute('href');
      view.classList.add('d-none');
    }
    const office = document.getElementById('fdOffice');
    if (d.officeUrl) {
      office.href = d.officeUrl;
      office.classList.remove('d-none');
    } else {
      office.removeAttribute('href');
      office.classList.add('d-none');
    }
    const pa = document.getElementById('fdProjectAdmin');
    if (d.isSuperAdmin) {
      pa.classList.remove('d-none');
      document.getElementById('fdProjectForm').action = '{{ url('/files') }}/' + d.id + '/project';
      document.getElementById('fdProjectSelect').value = d.project_id || '';
    } else pa.classList.add('d-none');
    const fdel = document.getElementById('fdDelete');
    if (d.canDelete) {
      fdel.classList.remove('d-none');
      fdel.onclick = () => { woConfirm({ title: 'Delete file?', text: 'Delete "' + d.name + '"? This cannot be undone.', confirmText: 'Yes, delete' }).then(ok => { if (ok) { const f = document.createElement('form'); f.method='POST'; f.action='{{ url('/files') }}/'+d.id; f.innerHTML='<input type=hidden name=_token value="'+csrf+'"><input type=hidden name=_method value=DELETE>'; document.body.appendChild(f); f.submit(); } }); };
    } else fdel.classList.add('d-none');
    const dw=document.getElementById('fdDescWrap');
    if(d.desc){dw.classList.remove('d-none');document.getElementById('fdDesc').textContent=d.desc;}else dw.classList.add('d-none');
    const dl=document.getElementById('fdDownload');
    if(d.virtual){dl.classList.add('d-none');dl.removeAttribute('href');}else{dl.classList.remove('d-none');dl.setAttribute('href','{{ url('/files') }}/'+d.id+'/download');}
    new bootstrap.Offcanvas(document.getElementById('fileDrawer')).show();
  };
  window.previewRow = function(btn){ openFileDrawer(btn.closest('tr')); };
})();
</script>
@endsection
