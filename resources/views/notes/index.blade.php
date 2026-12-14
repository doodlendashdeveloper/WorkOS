@extends('layouts.app')

@section('content')
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Notes</h1>
    <p class="wo-page-subtitle">Personal, shared, team, and project documentation with pinned references.</p>
  </div>
  @if(auth()->user()?->can('notes.create'))
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newNoteModal">
      <i class="bi bi-plus-lg me-1"></i>New Note
    </button>
  @endif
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
          <span class="wo-badge wo-badge-neutral">{{ $selectedNote['visibility'] }}</span>
          @if($selectedNote['authorName'] ?? null)<span class="text-muted small">by {{ $selectedNote['authorName'] }}</span>@endif
        </div>
        <div class="d-flex gap-2">
          @if($selectedNote['canEdit'] ?? false)
            <form action="{{ url('/notes/'.$selectedNote['id'].'/pin') }}" method="POST">
              @csrf
              <button type="submit" class="btn btn-wo-outline btn-sm">
                <i class="bi bi-pin-angle me-1"></i>{{ $selectedNote['pinned'] ?? false ? 'Unpin' : 'Pin Note' }}
              </button>
            </form>
          @endif
          @if($selectedNote['canDelete'] ?? false)
            <form action="{{ url('/notes/'.$selectedNote['id']) }}" method="POST" onsubmit="return confirm('Delete this note? This cannot be undone.');">
              @csrf @method('DELETE')
              <button type="submit" class="btn btn-wo-outline btn-sm text-danger"><i class="bi bi-trash me-1"></i>Delete</button>
            </form>
          @endif
        </div>
      </div>

      @if($selectedNote['canEdit'] ?? false)
        <form action="{{ url('/notes/'.$selectedNote['id'].'/update') }}" method="POST" class="d-flex flex-column flex-grow-1">
          @csrf
          <input type="text" name="title" value="{{ $selectedNote['title'] }}" class="form-control fw-semibold fs-6 mb-3" required>
          <textarea name="content" class="form-control flex-grow-1 mb-3" rows="11">{{ $selectedNote['content'] }}</textarea>
          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-label small">Tags (comma separated)</label>
              <input type="text" name="tags" class="form-control form-control-sm" value="{{ implode(', ', $selectedNote['tags'] ?? []) }}">
            </div>
            <div class="col-6">
              <label class="form-label small">Visibility</label>
              <select name="visibility" class="form-select form-select-sm">
                @foreach(['private' => 'Private', 'selected' => 'Shared (selected)', 'team' => 'Team', 'department' => 'Department', 'project' => 'Project', 'company' => 'Company-wide'] as $val => $label)
                  <option value="{{ $val }}" @selected($selectedNote['visibility'] === $val)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center">
            <div class="text-muted small">
              @if(count($selectedNote['versions'] ?? []) > 0)
                <span class="me-3"><i class="bi bi-clock-history me-1"></i>{{ count($selectedNote['versions']) }} saved versions</span>
              @endif
            </div>
            <button type="submit" class="btn btn-primary">Save Note</button>
          </div>
        </form>
      @else
        <div class="flex-grow-1">
          <div class="fw-semibold fs-6 mb-3">{{ $selectedNote['title'] }}</div>
          <div class="mb-3" style="white-space: pre-wrap;">{{ $selectedNote['content'] }}</div>
          <div class="text-muted small">Read-only — this note was shared with you.</div>
        </div>
      @endif

      {{-- Sharing --}}
      <div class="mt-4 pt-3 border-top" style="border-color: var(--wo-border) !important;">
        <div class="fw-semibold small mb-2">Shared with</div>
        @if(count($selectedNote['shares'] ?? []) === 0)
          <div class="text-muted small mb-2">Not shared with anyone yet.</div>
        @else
          <div class="d-flex flex-wrap gap-2 mb-2">
            @foreach($selectedNote['shares'] as $share)
              <span class="wo-badge wo-badge-neutral">
                {{ $share['kind'] }}: {{ $share['target'] }} · {{ $share['permission'] }}
                @if(auth()->user()?->can('notes.share'))
                  <form action="{{ url('/notes/'.$selectedNote['id'].'/shares/'.$share['id']) }}" method="POST" class="d-inline">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-close btn-close-white ms-1" style="font-size: 8px;" title="Remove"></button>
                  </form>
                @endif
              </span>
            @endforeach
          </div>
        @endif
        @if(auth()->user()?->can('notes.share'))
          <form action="{{ url('/notes/'.$selectedNote['id'].'/shares') }}" method="POST" class="d-flex flex-wrap gap-2 align-items-center">
            @csrf
            <select name="shared_with_employee_id" class="form-select form-select-sm" style="width: auto;">
              <option value="">Employee…</option>
              @foreach($shareTargets as $emp)
                @if($emp->id !== $selectedNote['authorId'])<option value="{{ $emp->id }}">{{ $emp->name ?? $emp->employee_code }}</option>@endif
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

        @if(count($selectedNote['versions'] ?? []) > 1 && (auth()->user()?->can('notes.manage-versions') || $selectedNote['authorId'] === auth()->user()?->employeeProfile?->id))
          <div class="mt-3">
            <div class="fw-semibold small mb-1">Version history</div>
            @foreach(array_slice($selectedNote['versions'], 1) as $v)
              <form action="{{ url('/notes/'.$selectedNote['id'].'/versions/'.$v['id'].'/restore') }}" method="POST" class="d-flex justify-content-between align-items-center py-1" onsubmit="return confirm('Restore version {{ $v['version'] }}? Current content will be saved as a new version.');">
                @csrf
                <span class="small text-muted">v{{ $v['version'] }} — {{ $v['title'] }} · {{ $v['editedBy'] }} · {{ $v['createdAt'] }}</span>
                <button type="submit" class="btn btn-link btn-sm p-0 text-primary" style="font-size: 11px;">Restore</button>
              </form>
            @endforeach
          </div>
        @endif
      </div>
    @endif
  </div>
</div>

<div class="modal fade" id="newNoteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/notes') }}" method="POST">
      @csrf
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6">Create Note</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required value="{{ old('title') }}"></div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Category</label>
            <select name="category" class="form-select">
              @foreach(['Personal', 'Shared', 'Team', 'Project'] as $cat)<option @selected(old('category') === $cat)>{{ $cat }}</option>@endforeach
            </select>
          </div>
          <div class="col-6"><label class="form-label">Tags (comma separated)</label><input type="text" name="tags" class="form-control" placeholder="Q4, Planning" value="{{ old('tags') }}"></div>
        </div>
        <div><label class="form-label">Content</label><textarea name="content" class="form-control" rows="4">{{ old('content') }}</textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Note</button>
      </div>
    </form>
  </div>
</div>
@endsection
