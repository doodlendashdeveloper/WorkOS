@extends('layouts.app')

@section('content')
@php
  $canCreate = auth()->user()?->can('create', \App\Models\Notes\Note::class);
  $canShare = auth()->user()?->can('notes.share');
  $tabs = ['all' => 'All Notes', 'important' => 'Important', 'pinned' => 'Pinned', 'trash' => 'Trash'];
  $catBadge = fn ($c) => match (strtolower((string) $c)) {
    'personal' => 'wo-badge-primary', 'team' => 'wo-badge-success',
    'project' => 'wo-badge-warning', 'shared' => 'wo-badge-info', default => 'wo-badge-neutral',
  };
@endphp

<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Notes</h1>
    <p class="wo-page-subtitle">Personal, shared, team, and project documentation.</p>
  </div>
  @if($canCreate && $view !== 'trash')
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#noteModal" data-mode="create">
      <i class="ti ti-plus me-1"></i>Add Notes
    </button>
  @endif
</div>

{{-- Tabs + filters --}}
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <div class="btn-group">
    @foreach($tabs as $key => $label)
      <a href="{{ url('/notes') }}?view={{ $key }}&category={{ $category }}&q={{ urlencode($q) }}" class="btn btn-sm {{ $view === $key ? 'btn-primary' : 'btn-wo-outline' }}">{{ $label }}</a>
    @endforeach
  </div>
  <div class="d-flex flex-wrap gap-1">
    @foreach(['All', 'Personal', 'Shared', 'Team', 'Project'] as $cat)
      <a href="{{ url('/notes') }}?view={{ $view }}&category={{ $cat }}&q={{ urlencode($q) }}" class="btn btn-sm {{ $category === $cat ? 'btn-primary' : 'btn-wo-outline' }}">{{ $cat }}</a>
    @endforeach
  </div>
  <form method="GET" action="{{ url('/notes') }}" class="d-flex gap-2 ms-auto">
    <input type="hidden" name="view" value="{{ $view }}">
    <input type="hidden" name="category" value="{{ $category }}">
    <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Search Notes" style="width: 200px;">
    <button type="submit" class="btn btn-wo-outline btn-sm">Search</button>
  </form>
</div>

@if($view === 'trash')
  <div class="alert alert-warning py-2 small d-flex align-items-center gap-2">
    <i class="ti ti-trash"></i> Notes in trash can be restored or permanently deleted.
  </div>
@endif

{{-- Notes grid --}}
<div class="row g-3">
  @forelse($notes as $n)
    <div class="col-sm-6 col-lg-4 col-xl-3">
      <div class="card h-100 note-card {{ $n['favorite'] ?? false ? 'note-fav' : '' }}">
        <div class="card-body p-3 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="wo-badge {{ $catBadge($n['category']) }}">{{ $n['category'] }}</span>
            <div class="d-flex align-items-center gap-1">
              @if($n['pinned'] ?? false)<i class="ti ti-pin-fill text-primary" style="font-size: 13px;" title="Pinned"></i>@endif
              @if($n['favorite'] ?? false)<i class="ti ti-star-filled text-warning" style="font-size: 13px;" title="Important"></i>@endif
              <div class="dropdown">
                <button type="button" class="btn btn-wo-outline btn-sm py-0 px-1" data-bs-toggle="dropdown" style="border:0;"><i class="ti ti-dots"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                  <li><button type="button" class="dropdown-item note-view-btn" data-note='@json($n)'><i class="ti ti-eye me-2"></i>View</button></li>
                  @if($view !== 'trash')
                    @if($n['canEdit'] ?? false)
                      <li><button type="button" class="dropdown-item note-edit-btn" data-note='@json($n)' data-mode="edit"><i class="ti ti-edit me-2"></i>Edit</button></li>
                      <li><form action="{{ url('/notes/'.$n['id'].'/pin') }}" method="POST" class="m-0"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button type="submit" class="dropdown-item"><i class="ti ti-pin me-2"></i>{{ $n['pinned'] ? 'Unpin' : 'Pin' }}</button></form></li>
                      @if($n['canEdit'] ?? false)
                        <li><form action="{{ url('/notes/'.$n['id'].'/favorite') }}" method="POST" class="m-0"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button type="submit" class="dropdown-item"><i class="ti ti-star me-2"></i>{{ $n['favorite'] ? 'Not Important' : 'Mark Important' }}</button></form></li>
                      @endif
                    @endif
                    @if($n['canDelete'] ?? false)
                      <li><hr class="dropdown-divider"></li>
                      <li><form action="{{ url('/notes/'.$n['id']) }}" method="POST" class="m-0" data-confirm="Move this note to trash?" data-confirm-btn="Yes, delete">@csrf @method('DELETE')<button type="submit" class="dropdown-item text-danger"><i class="ti ti-trash me-2"></i>Delete</button></form></li>
                    @endif
                  @else
                    <li><form action="{{ url('/notes/'.$n['id'].'/restore') }}" method="POST" class="m-0">@csrf<button type="submit" class="dropdown-item"><i class="ti ti-restore me-2"></i>Restore</button></form></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form action="{{ url('/notes/'.$n['id'].'/force') }}" method="POST" class="m-0" data-confirm="Permanently delete this note? This cannot be undone." data-confirm-btn="Yes, delete forever">@csrf @method('DELETE')<button type="submit" class="dropdown-item text-danger"><i class="ti ti-trash me-2"></i>Delete Forever</button></form></li>
                  @endif
                </ul>
              </div>
            </div>
          </div>
          <div class="fw-semibold small mb-1 text-truncate" title="{{ $n['title'] }}">{{ $n['title'] }}</div>
          <div class="text-muted mb-2" style="font-size: 12px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">{{ \Illuminate\Support\Str::limit(strip_tags($n['content'] ?? ''), 140) }}</div>
          <div class="mt-auto">
            <div class="d-flex flex-wrap gap-1 mb-2">
              @foreach(array_slice($n['tags'] ?? [], 0, 3) as $tag)
                <span class="wo-badge wo-badge-neutral" style="font-size: 10px;">#{{ $tag }}</span>
              @endforeach
            </div>
            <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: var(--wo-border) !important;">
              <span class="d-inline-flex align-items-center gap-1 text-muted" style="font-size: 11px;">
                <span class="wo-avatar wo-avatar-sm" style="width:20px;height:20px;font-size:9px;">{{ strtoupper(mb_substr($n['authorName'] ?? '?', 0, 1)) }}</span>
                {{ $n['authorName'] ?? '—' }}
              </span>
              <span class="text-muted" style="font-size: 11px;">{{ $n['updatedAt'] }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  @empty
    <div class="col-12">
      <div class="card"><div class="wo-empty-state">
        <i class="ti ti-notes d-block mb-2" style="font-size: 2rem; opacity: .5;"></i>
        <div class="wo-empty-title">{{ $view === 'trash' ? 'Trash is empty' : 'No notes found' }}</div>
        <div class="wo-empty-text">{{ $view === 'trash' ? 'Deleted notes will appear here.' : 'Create your first note to get started.' }}</div>
      </div></div>
    </div>
  @endforelse
</div>

{{-- Add / Edit modal --}}
<div class="modal fade" id="noteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="noteForm" method="POST" action="{{ url('/notes') }}">
      @csrf
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6" id="noteModalTitle">Add Notes</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Note Title</label><input type="text" name="title" id="noteTitle" class="form-control" required></div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Category</label>
            <select name="category" id="noteCategory" class="form-select">
              @foreach(['Personal', 'Shared', 'Team', 'Project'] as $cat)<option>{{ $cat }}</option>@endforeach
            </select>
          </div>
          <div class="col-6"><label class="form-label">Tags (comma separated)</label><input type="text" name="tags" id="noteTags" class="form-control" placeholder="Q4, Planning"></div>
        </div>
        <div class="mb-3"><label class="form-label">Visibility</label>
          <select name="visibility" id="noteVisibility" class="form-select">
            @foreach(['private' => 'Private', 'selected' => 'Shared (selected)', 'team' => 'Team', 'department' => 'Department', 'project' => 'Project', 'company' => 'Company-wide'] as $val => $label)
              <option value="{{ $val }}">{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div><label class="form-label">Description</label><textarea name="content" id="noteContent" class="form-control" rows="6"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" id="noteSubmitBtn">Submit</button>
      </div>
    </form>
  </div>
</div>

{{-- View modal --}}
<div class="modal fade" id="viewNoteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6" id="viewNoteTitle">Note</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="d-flex flex-wrap gap-2 mb-3" id="viewNoteMeta"></div>
        <div id="viewNoteContent" style="white-space: pre-wrap;"></div>
        <div id="viewNoteTags" class="mt-3"></div>
        <div class="mt-4 pt-3 border-top" id="viewNoteShare">
          <div class="fw-semibold small mb-2">Shared with</div>
          <div id="viewNoteShares" class="mb-2"></div>
          @if($canShare)
            <form id="viewNoteShareForm" method="POST" action="" class="d-flex flex-wrap gap-2 align-items-center">
              @csrf
              <select name="shared_with_employee_id" class="form-select form-select-sm" style="width: auto;">
                <option value="">Employee…</option>
                @foreach($shareTargets as $emp)
                  <option value="{{ $emp->id }}">{{ $emp->name ?? $emp->employee_code }}</option>
                @endforeach
              </select>
              <select name="team_id" class="form-select form-select-sm" style="width: auto;">
                <option value="">Team…</option>
                @foreach(\App\Models\Organization\Team::orderBy('name')->get(['id','name']) as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
              </select>
              <select name="department_id" class="form-select form-select-sm" style="width: auto;">
                <option value="">Department…</option>
                @foreach(\App\Models\Organization\Department::orderBy('name')->get(['id','name']) as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
              </select>
              <select name="permission" class="form-select form-select-sm" style="width: auto;">
                <option value="view">Can view</option>
                <option value="edit">Can edit</option>
              </select>
              <button type="submit" class="btn btn-wo-outline btn-sm">Share</button>
            </form>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  const form = document.getElementById('noteForm');
  const modalEl = document.getElementById('noteModal');
  const titleEl = document.getElementById('noteModalTitle');
  const submitBtn = document.getElementById('noteSubmitBtn');

  function fillForm(n) {
    document.getElementById('noteTitle').value = n.title || '';
    document.getElementById('noteTags').value = (n.tags || []).join(', ');
    document.getElementById('noteContent').value = n.content || '';
    const cat = document.getElementById('noteCategory');
    if ([...cat.options].some(o => o.value === n.category)) cat.value = n.category;
    const vis = document.getElementById('noteVisibility');
    if ([...vis.options].some(o => o.value === n.visibility)) vis.value = n.visibility;
  }

  document.querySelectorAll('.note-edit-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const n = JSON.parse(btn.dataset.note);
      titleEl.textContent = 'Edit Notes';
      submitBtn.textContent = 'Save Changes';
      form.action = `{{ url('/notes') }}/${n.id}/update`;
      form.method = 'POST';
      fillForm(n);
      new bootstrap.Modal(modalEl).show();
    });
  });

  modalEl.addEventListener('show.bs.modal', (e) => {
    if (e.relatedTarget?.dataset.mode !== 'edit') {
      titleEl.textContent = 'Add Notes';
      submitBtn.textContent = 'Submit';
      form.action = '{{ url('/notes') }}';
      form.reset();
    }
  });

  // View modal
  document.querySelectorAll('.note-view-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const n = JSON.parse(btn.dataset.note);
      document.getElementById('viewNoteTitle').textContent = n.title;
      document.getElementById('viewNoteContent').textContent = n.content || '';
      document.getElementById('viewNoteMeta').innerHTML =
        `<span class="wo-badge wo-badge-neutral">${n.category}</span>` +
        `<span class="wo-badge wo-badge-neutral">${n.visibility || 'private'}</span>` +
        (n.pinned ? '<span class="wo-badge wo-badge-primary">Pinned</span>' : '') +
        (n.favorite ? '<span class="wo-badge wo-badge-warning">Important</span>' : '') +
        `<span class="text-muted small">by ${n.authorName || '—'} · ${n.updatedAt}</span>`;
      document.getElementById('viewNoteTags').innerHTML = (n.tags || []).map(t => `<span class="wo-badge wo-badge-primary me-1">#${t}</span>`).join('');
      const shareBox = document.getElementById('viewNoteShare');
      const shares = n.shares || [];
      shareBox.classList.remove('d-none');
      document.getElementById('viewNoteShares').innerHTML = shares.length
        ? shares.map(s => `<span class="wo-badge wo-badge-neutral me-1">${s.kind}: ${s.target} · ${s.permission}` +
            ({{ $canShare ? 'true' : 'false' }} ? ` <button type="button" class="btn-close p-0 ms-1" style="font-size:9px;" onclick="removeNoteShare(${n.id}, ${s.id})"></button>` : '') +
            `</span>`).join('')
        : '<span class="text-muted small">Not shared with anyone yet.</span>';
      const shareForm = document.getElementById('viewNoteShareForm');
      if (shareForm) shareForm.action = `{{ url('/notes') }}/${n.id}/shares`;
      new bootstrap.Modal(document.getElementById('viewNoteModal')).show();
    });
  });

  window.removeNoteShare = async function (noteId, shareId) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const res = await fetch(`{{ url('/notes') }}/${noteId}/shares/${shareId}`, {
      method: 'DELETE',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    });
    if (res.ok || res.redirected) window.location.reload();
  };
})();
</script>
@endpush
