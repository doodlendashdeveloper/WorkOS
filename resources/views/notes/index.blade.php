@extends('layouts.app')

@section('content')
@php
  $canCreate = auth()->user()?->can('create', \App\Models\Notes\Note::class);
  $canShare = auth()->user()?->can('notes.share');
  $views = ['all' => 'All Notes', 'important' => 'Important', 'pinned' => 'Pinned', 'trash' => 'Trash'];
  $catColor = fn ($c) => match (strtolower((string) $c)) {
    'personal' => 'primary', 'team' => 'success', 'project' => 'warning',
    'shared' => 'info', default => 'secondary',
  };
  $tagPalette = ['info', 'danger', 'warning', 'success', 'primary', 'secondary'];
  $allTags = $notes->flatMap(fn ($n) => $n['tags'] ?? [])->unique()->values();
  $categories = ['All', 'Personal', 'Shared', 'Team', 'Project'];
  $qs = fn (array $over = []) => http_build_query(array_merge([
    'view' => $view, 'category' => $category, 'q' => $q,
  ], $over));
@endphp

{{-- Page Header --}}
<div class="d-flex align-items-center justify-content-between gap-2 mb-4 flex-wrap">
  <div>
    <h4 class="mb-1">Notes</h4>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 p-0">
        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ url('/notes') }}">Workspace</a></li>
        <li class="breadcrumb-item active" aria-current="page">Notes</li>
      </ol>
    </nav>
  </div>
  <div class="gap-2 d-flex align-items-center flex-wrap">
    <a href="{{ url('/notes?'.$qs()) }}" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
    <button type="button" class="btn btn-icon btn-outline-light shadow" data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-transition-top"></i></button>
  </div>
</div>

<div class="row">
  {{-- ============ Sidebar ============ --}}
  <div class="col-xl-3 col-md-12 theiaStickySidebar">
    <div class="card">
      <div class="card-body">
        <div class="mb-3 pb-3 border-bottom">
          <h6 class="fs-16 d-flex align-items-center mb-0"><i class="ti ti-file-text me-2"></i>Notes List</h6>
        </div>

        <div class="border-bottom pb-3">
          <div class="nav flex-column nav-pills" id="v-pills-tab" role="tablist" aria-orientation="vertical">
            @foreach($views as $key => $label)
              @php($viewIcon = ['all' => 'ti-inbox', 'important' => 'ti-star', 'pinned' => 'ti-pin', 'trash' => 'ti-trash'][$key])
              <a href="{{ url('/notes?'.$qs(['view' => $key, 'category' => 'All'])) }}"
                 class="d-flex text-start align-items-center fw-medium fs-15 nav-link {{ $view === $key ? 'active' : '' }} mb-1">
                <i class="ti {{ $viewIcon }} me-2"></i>{{ $label }}
              </a>
            @endforeach
          </div>
        </div>

        <div class="mt-3">
          @if($allTags->isNotEmpty())
            <div class="border-bottom px-2 pb-3 mb-3">
              <h6 class="fs-16 mb-2">Tags</h6>
              <div class="d-flex flex-column mt-2">
                @foreach($allTags->take(8) as $i => $tag)
                  @php($tc = $tagPalette[$i % count($tagPalette)])
                  <a href="{{ url('/notes?'.$qs(['q' => $tag])) }}" class="text-{{ $tc }} d-flex align-items-center mb-2">
                    <i class="ti ti-square-filled square-rotate fs-10 me-2"></i>{{ $tag }}
                  </a>
                @endforeach
              </div>
            </div>
          @endif
          <div class="px-2">
            <h6 class="fs-16 mb-2">Category</h6>
            <div class="d-flex flex-column mt-2">
              @foreach(collect($categories)->skip(1) as $cat)
                <a href="{{ url('/notes?'.$qs(['category' => $cat])) }}" class="text-{{ $catColor($cat) }} d-flex align-items-center mb-2">
                  <i class="ti ti-square-filled square-rotate fs-10 me-2"></i>{{ $cat}}
                </a>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- ============ Content ============ --}}
  <div class="col-xl-9">
    <div class="card">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
          <div>
            <select class="form-select" id="bulkActions" {{ $view === 'trash' ? 'disabled' : '' }}>
              <option>Bulk Actions</option>
              <option value="delete">Delete Marked</option>
            </select>
          </div>
          <div class="d-flex align-items-center flex-wrap gap-2">
            <form method="GET" action="{{ url('/notes') }}" class="m-0">
              <input type="hidden" name="view" value="{{ $view }}">
              <input type="hidden" name="category" value="{{ $category }}">
              <div class="input-icon input-icon-start position-relative">
                <span class="input-icon-addon text-dark"><i class="ti ti-search"></i></span>
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search" style="min-width: 200px;">
              </div>
            </form>
            @if($view !== 'trash')
              <div class="dropdown">
                <a href="javascript:void(0);" class="dropdown-toggle btn border bg-white rounded text-dark d-inline-flex align-items-center drop-arrow-none" data-bs-toggle="dropdown">
                  <i class="ti ti-file-export me-1"></i>Export<i class="ti ti-chevron-down align-middle ms-1"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                  <li><a href="{{ url('/notes?'.$qs(['export' => 'csv'])) }}" class="dropdown-item rounded-1"><i class="ti ti-file-type-csv me-1"></i>Export as CSV</a></li>
                </ul>
              </div>
            @endif
            @if($canCreate && $view !== 'trash')
              <button type="button" class="btn btn-primary btn-md d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#noteModal" data-mode="create"><i class="ti ti-circle-plus me-1"></i>Add Notes</button>
            @endif
          </div>
        </div>
      </div>
    </div>

    @if($view === 'trash')
      <div class="alert alert-warning py-2 small d-flex align-items-center gap-2 mt-3">
        <i class="ti ti-trash"></i> Notes in trash can be restored or permanently deleted.
      </div>
    @endif

    {{-- Notes grid --}}
    <div class="mt-3">
      <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3 mb-3">
        <div class="d-flex align-items-center">
          <h4 class="mb-0">{{ $views[$view] ?? 'Notes' }}{{ $category !== 'All' ? ' — '.$category : '' }}</h4>
        </div>
      </div>

      <div class="row" id="notesGrid">
        @forelse($notes as $n)
          @php($cc = $catColor($n['category']))
          <div class="col-md-4 d-flex">
            <div class="card flex-fill {{ $n['favorite'] ?? false ? 'border-warning' : '' }}">
              <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                  <span class="badge badge-outline-{{ $cc }} d-inline-flex align-items-center">
                    @if($n['pinned'] ?? false)<i class="ti ti-pin-filled fs-7 me-1"></i>@endif
                    <i class="ti ti-circle-filled fs-7 me-1"></i>{{ $n['category'] }}
                  </span>
                  <div class="d-flex align-items-center gap-2">
                    @if($view !== 'trash')
                      <input type="checkbox" class="form-check-input note-check" value="{{ $n['id'] }}" style="margin:0;">
                    @endif
                    <div>
                      <a href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ti ti-dots-vertical"></i>
                      </a>
                      <div class="dropdown-menu notes-menu dropdown-menu-end">
                        <button type="button" class="dropdown-item note-view-btn" data-note='@json($n)'><span><i class="ti ti-eye me-1"></i></span>View</button>
                        @if($view !== 'trash')
                          @if($n['canEdit'] ?? false)
                            <button type="button" class="dropdown-item note-edit-btn" data-note='@json($n)' data-mode="edit"><span><i class="ti ti-edit me-1"></i></span>Edit</button>
                            <form action="{{ url('/notes/'.$n['id'].'/pin') }}" method="POST" class="m-0">
                              @csrf
                              <button type="submit" class="dropdown-item"><span><i class="ti ti-pin me-1"></i></span>{{ $n['pinned'] ? 'Unpin' : 'Pin' }}</button>
                            </form>
                            <form action="{{ url('/notes/'.$n['id'].'/favorite') }}" method="POST" class="m-0">
                              @csrf
                              <button type="submit" class="dropdown-item"><span><i class="ti ti-star me-1"></i></span>{{ $n['favorite'] ? 'Not Important' : 'Mark Important' }}</button>
                            </form>
                          @endif
                          @if($n['canDelete'] ?? false)
                            <form action="{{ url('/notes/'.$n['id']) }}" method="POST" class="m-0" data-confirm="Move this note to trash?" data-confirm-btn="Yes, delete">
                              @csrf @method('DELETE')
                              <button type="submit" class="dropdown-item"><span><i class="ti ti-trash me-1"></i></span>Delete</button>
                            </form>
                          @endif
                        @else
                          <form action="{{ url('/notes/'.$n['id'].'/restore') }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="dropdown-item"><span><i class="ti ti-restore me-1"></i></span>Restore</button>
                          </form>
                          <form action="{{ url('/notes/'.$n['id'].'/force') }}" method="POST" class="m-0" data-confirm="Permanently delete this note? This cannot be undone." data-confirm-btn="Yes, delete forever">
                            @csrf @method('DELETE')
                            <button type="submit" class="dropdown-item"><span><i class="ti ti-trash me-1"></i></span>Delete Forever</button>
                          </form>
                        @endif
                      </div>
                    </div>
                  </div>
                </div>
                <div class="my-3">
                  <h6 class="fs-16 text-truncate mb-1"><a href="javascript:void(0);" class="note-view-btn text-dark text-decoration-none" data-note='@json($n)'>{{ $n['title'] }}</a></h6>
                  <p class="mb-3 d-flex align-items-center text-dark" style="font-size: 12px;"><i class="ti ti-calendar me-1"></i>{{ \Illuminate\Support\Str::before($n['updatedAt'], ',') }}</p>
                  <p class="text-truncate line-clamb-2 text-wrap text-muted" style="font-size: 13px;">{{ \Illuminate\Support\Str::limit(strip_tags($n['content'] ?? ''), 160) }}</p>
                </div>
                <div class="d-flex align-items-center justify-content-between border-top pt-3">
                  <div class="d-flex align-items-center">
                    <a href="javascript:void(0);" class="avatar avatar-md me-2">
                      <span class="d-inline-flex align-items-center justify-content-center w-100 h-100 fw-semibold" style="background: {{ $n['authorColor'] ?? '#0d6efd' }}; border-radius: 50%; font-size: 11px; color: #fff;">{{ $n['authorInitials'] ?? '?' }}</span>
                    </a>
                    <span class="text-{{ $cc }} d-flex align-items-center"><i class="ti ti-square-filled square-rotate fs-10 me-1"></i>{{ $n['category'] }}</span>
                  </div>
                  <div class="d-flex align-items-center">
                    @if($view !== 'trash' && ($n['canEdit'] ?? false))
                      <form action="{{ url('/notes/'.$n['id'].'/favorite') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-link p-0 me-2 border-0" title="{{ $n['favorite'] ? 'Not Important' : 'Important' }}">
                          <i class="ti ti-star {{ $n['favorite'] ? 'text-warning' : 'text-muted' }}"></i>
                        </button>
                      </form>
                    @endif
                    @if($view !== 'trash' && ($n['canDelete'] ?? false))
                      <form action="{{ url('/notes/'.$n['id']) }}" method="POST" class="m-0" data-confirm="Move this note to trash?" data-confirm-btn="Yes, delete">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-link p-0 border-0" title="Delete"><i class="ti ti-trash text-danger"></i></button>
                      </form>
                    @endif
                    @if($view === 'trash')
                      <form action="{{ url('/notes/'.$n['id'].'/restore') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-link p-0 border-0" title="Restore"><i class="ti ti-restore text-success"></i></button>
                      </form>
                    @endif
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
    </div>
  </div>
</div>

{{-- Add / Edit modal --}}
<div class="modal fade" id="noteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="noteForm" method="POST" action="{{ url('/notes') }}">
      @csrf
      <div class="modal-header"><h5 class="modal-title fw-semibold" id="noteModalTitle">Add Notes</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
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
              <button type="submit" class="btn btn-light btn-sm">Share</button>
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
        `<span class="badge badge-outline-primary">${n.category}</span>` +
        `<span class="badge badge-outline-secondary">${n.visibility || 'private'}</span>` +
        (n.pinned ? '<span class="badge badge-soft-primary">Pinned</span>' : '') +
        (n.favorite ? '<span class="badge badge-soft-warning">Important</span>' : '') +
        `<span class="text-muted small">by ${n.authorName || '—'} · ${n.updatedAt}</span>`;
      document.getElementById('viewNoteTags').innerHTML = (n.tags || []).map(t => `<span class="badge badge-soft-info me-1">#${t}</span>`).join('');
      const shareBox = document.getElementById('viewNoteShare');
      const shares = n.shares || [];
      shareBox.classList.remove('d-none');
      document.getElementById('viewNoteShares').innerHTML = shares.length
        ? shares.map(s => `<span class="badge badge-soft-secondary me-1">${s.kind}: ${s.target} · ${s.permission}` +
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

  // Bulk delete marked notes
  document.getElementById('bulkActions')?.addEventListener('change', async function () {
    if (this.value !== 'delete') { this.value = 'Bulk Actions'; return; }
    const ids = [...document.querySelectorAll('.note-check:checked')].map(c => c.value);
    if (!ids.length) { alert('Select notes first.'); this.value = 'Bulk Actions'; return; }
    if (!confirm(`Delete ${ids.length} note(s)? They will be moved to trash.`)) { this.value = 'Bulk Actions'; return; }
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    for (const id of ids) {
      await fetch(`{{ url('/notes') }}/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      });
    }
    window.location.reload();
  });

  // Collapse header toggle
  document.getElementById('collapse-header')?.addEventListener('click', function () {
    document.getElementById('notesGrid')?.classList.toggle('d-none');
  });
})();
</script>
@endpush
