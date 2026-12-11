@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Notes</h1>
    <p class="wo-page-subtitle">Personal, shared, team, and project documentation with pinned references.</p>
  </div>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newNoteModal">
    <i class="bi bi-plus-lg me-1"></i>New Note
  </button>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div class="d-flex flex-wrap gap-1">
    @foreach(['All', 'Personal', 'Shared', 'Team', 'Project'] as $cat)
      <a href="{{ url('/notes') }}?category={{ $cat }}&q={{ urlencode($q) }}" class="btn btn-sm {{ $category === $cat ? 'btn-primary' : 'btn-wo-outline' }}">{{ $cat }}</a>
    @endforeach
  </div>
  <form method="GET" action="{{ url('/notes') }}" class="d-flex gap-2">
    <input type="hidden" name="category" value="{{ $category }}">
    <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Search notes or tags...">
    <button type="submit" class="btn btn-wo-outline btn-sm">Search</button>
  </form>
</div>

<div class="wo-split-shell">
  <div class="wo-split-aside p-2">
    @if(count($notes) === 0)
      <div class="p-3 text-muted small">No notes match filter.</div>
    @else
      @foreach($notes as $n)
        <a href="{{ url('/notes') }}?category={{ $category }}&q={{ urlencode($q) }}&id={{ $n['id'] }}" class="d-block p-2.5 rounded mb-1 text-reset" style="{{ $selectedNote && $selectedNote['id'] === $n['id'] ? 'background: var(--wo-primary-soft);' : '' }}">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="wo-badge wo-badge-neutral">{{ $n['category'] }}</span>
            @if($n['pinned'] ?? false)<i class="bi bi-pin-angle-fill text-primary small"></i>@endif
          </div>
          <div class="fw-semibold small text-truncate">{{ $n['title'] }}</div>
          <div class="text-muted" style="font-size: 11px;">{{ $n['updatedAt'] }}</div>
        </a>
      @endforeach
    @endif
  </div>

  <div class="wo-split-main p-4">
    @if(!$selectedNote)
      <div class="text-center text-muted my-auto py-5">Select or create a note to begin editing.</div>
    @else
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex gap-1 flex-wrap">
          @foreach($selectedNote['tags'] ?? [] as $tag)
            <span class="wo-badge wo-badge-primary">#{{ $tag }}</span>
          @endforeach
        </div>
        <form action="{{ url('/notes/'.$selectedNote['id'].'/pin') }}" method="POST">
          @csrf
          <button type="submit" class="btn btn-wo-outline btn-sm">
            <i class="bi bi-pin-angle me-1"></i>{{ $selectedNote['pinned'] ?? false ? 'Unpin' : 'Pin Note' }}
          </button>
        </form>
      </div>
      <form action="{{ url('/notes/'.$selectedNote['id'].'/update') }}" method="POST" class="d-flex flex-column flex-grow-1">
        @csrf
        <input type="text" name="title" value="{{ $selectedNote['title'] }}" class="form-control fw-semibold fs-6 mb-3">
        <textarea name="content" class="form-control flex-grow-1 mb-3" rows="11">{{ $selectedNote['content'] }}</textarea>
        <div class="d-flex justify-content-between align-items-center">
          <div class="text-muted small">
            @if(count($selectedNote['attachments'] ?? []) > 0)
              <i class="bi bi-paperclip me-1"></i>{{ implode(', ', $selectedNote['attachments']) }}
            @endif
          </div>
          <button type="submit" class="btn btn-primary">Save Note</button>
        </div>
      </form>
    @endif
  </div>
</div>

<div class="modal fade" id="newNoteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/notes') }}" method="POST">
      @csrf
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6">Create Note</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required></div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Category</label><select name="category" class="form-select"><option>Personal</option><option>Shared</option><option>Team</option><option>Project</option></select></div>
          <div class="col-6"><label class="form-label">Tags (comma separated)</label><input type="text" name="tags" class="form-control" placeholder="Q4, Planning"></div>
        </div>
        <div><label class="form-label">Content</label><textarea name="content" class="form-control" rows="4"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Note</button>
      </div>
    </form>
  </div>
</div>
@endsection
