@extends('layouts.app')

@section('content')
@php $myEmployeeId = auth()->user()?->employeeProfile?->id; @endphp
<div class="wo-page-header">
  <div>
    <h1 class="wo-page-title">Internal Messaging</h1>
    <p class="wo-page-subtitle">Direct messages, group chats, department channels, and project rooms.</p>
  </div>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newConversationModal">
    <i class="bi bi-plus-lg me-1"></i>New Conversation
  </button>
</div>

<div class="wo-split-shell">
  <!-- Channel List -->
  <div class="wo-split-aside p-2 overflow-y-auto">
    <div class="wo-conv-label">Channels &amp; Groups</div>
    @foreach(array_filter($channels, fn ($c) => ($c['type'] ?? null) !== 'Direct') as $ch)
      <a href="{{ url('/messages') }}?channel={{ $ch['id'] }}" class="wo-conv-item {{ ($activeChannel['id'] ?? null) === $ch['id'] ? 'active' : '' }}">
        <span class="small text-truncate"><i class="bi bi-hash me-1"></i>{{ $ch['name'] }}</span>
        <span class="d-flex align-items-center gap-1 flex-shrink-0">
          @if(($ch['lastMessageAt'] ?? null))<span class="text-muted" style="font-size: 10px;">{{ $ch['lastMessageAt'] }}</span>@endif
          @if(($ch['unread'] ?? 0) > 0)<span class="wo-badge wo-badge-primary">{{ $ch['unread'] }}</span>@endif
        </span>
      </a>
    @endforeach

    <div class="wo-conv-label">Direct Messages</div>
    @foreach(array_filter($channels, fn ($c) => ($c['type'] ?? null) === 'Direct') as $ch)
      @php($emp = getEmployeeById($ch['employeeId'] ?? null))
      <a href="{{ url('/messages') }}?channel={{ $ch['id'] }}" class="wo-conv-item {{ ($activeChannel['id'] ?? null) === $ch['id'] ? 'active' : '' }}">
        <span class="d-flex align-items-center gap-2 small text-truncate">
          @if($emp)<span class="wo-avatar wo-avatar-sm" style="background-color: {{ $emp['color'] }}">{{ $emp['initials'] }}</span>@endif
          {{ $ch['name'] }}
        </span>
        @if(($ch['unread'] ?? 0) > 0)<span class="wo-badge wo-badge-primary">{{ $ch['unread'] }}</span>@endif
      </a>
    @endforeach
    @if(count($channels) === 0)
      <div class="wo-empty-state" style="padding: 2rem 1rem;">
        <i class="bi bi-chat-left-text" style="font-size: 1.75rem; opacity: .5;"></i>
        <div class="wo-empty-title" style="font-size: .85rem;">No conversations yet</div>
        <div class="wo-empty-text">Start one with the button above.</div>
      </div>
    @endif
  </div>

  <!-- Conversation Pane -->
  <div class="wo-split-main">
    @if(!$activeChannel)
      <div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted p-4">
        <i class="bi bi-chat-square-text" style="font-size: 2.5rem; opacity: .35;"></i>
        <div class="mt-3 fw-semibold" style="color: var(--wo-text);">Select a conversation</div>
        <div class="small">Choose a channel or direct message, or start a new conversation.</div>
      </div>
    @else
    <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--wo-border) !important;">
      <div>
        <div class="fw-semibold">{{ ($activeChannel['type'] ?? null) === 'Direct' ? $activeChannel['name'] : '#'.($activeChannel['name'] ?? '') }}</div>
        <div class="text-muted" style="font-size: 12px;">{{ $activeChannel['type'] ?? '' }} · {{ $activeChannel['description'] ?? '' }}</div>
      </div>
      <span class="wo-badge wo-badge-success">Live</span>
    </div>

    <div class="flex-grow-1 p-3 overflow-y-auto" id="messageThread">
      @if(count($messages) === 0)
        <div class="wo-empty-state">
          <i class="bi bi-chat-square-text" style="font-size: 2rem; opacity: .5;"></i>
          <div class="wo-empty-title">No messages yet</div>
          <div class="wo-empty-text">Start the discussion below.</div>
        </div>
      @else
        <div class="wo-msg-list">
        @foreach($messages as $m)
          @php($sender = getEmployeeById($m['senderId'] ?? null))
          @php($isOwn = ($m['senderId'] ?? null) === $myEmployeeId)
          <div class="wo-msg {{ $isOwn ? 'wo-msg-own' : '' }}" id="msg-{{ $m['id'] }}">
            <span class="wo-avatar wo-avatar-sm" style="background-color: {{ $sender ? $sender['color'] : 'var(--wo-primary)' }}; margin-top: 2px;">{{ $sender ? $sender['initials'] : 'U' }}</span>
            <div class="wo-msg-content flex-grow-1">
              <div class="wo-msg-meta">
                <span class="fw-semibold" style="color: var(--wo-text);">{{ $sender ? $sender['name'] : 'User' }}</span>
                <span class="text-muted" style="font-size: 11px;">{{ $m['timestamp'] }}{{ !empty($m['isEdited']) ? ' · edited' : '' }}</span>
                <span class="text-muted" style="font-size: 11px;" title="Read by {{ count($m['readBy'] ?? []) }} members"><i class="bi bi-check2-all {{ $isOwn ? 'text-white' : 'text-primary' }}"></i></span>
                @if($isOwn)
                  @if($m['canEdit'] ?? false)
                    <button type="button" class="btn btn-link btn-sm p-0 text-muted" style="font-size: 11px;" onclick="editMessage({{ $m['id'] }}, this)"><i class="bi bi-pencil"></i></button>
                  @endif
                  @if($m['canDelete'] ?? false)
                    <form action="{{ url('/api/messages/'.$m['id']) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this message?');">
                      @csrf @method('DELETE')
                      <button type="submit" class="btn btn-link btn-sm p-0 text-muted" style="font-size: 11px;"><i class="bi bi-trash"></i></button>
                    </form>
                  @endif
                @endif
              </div>
              <div class="wo-msg-bubble">
                <span class="msg-body-{{ $m['id'] }}">{{ $m['text'] }}</span>
              </div>
              <form action="{{ url('/api/messages/'.$m['id'].'/update') }}" method="POST" class="d-none msg-edit-form-{{ $m['id'] }} d-flex gap-2 mt-2">
                @csrf
                <input type="text" name="text" class="form-control form-control-sm" value="{{ $m['text'] }}">
                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                <button type="button" class="btn btn-wo-outline btn-sm" onclick="cancelEdit({{ $m['id'] }})">Cancel</button>
              </form>

              @if(count($m['attachments'] ?? []) > 0)
                <div class="mb-2">
                  @foreach($m['attachments'] as $att)
                    <a href="{{ $att['url'] ?? '#' }}" class="wo-badge wo-badge-neutral text-decoration-none"><i class="bi bi-paperclip"></i>{{ $att['name'] }} ({{ $att['size'] }})</a>
                  @endforeach
                </div>
              @endif

              <!-- Reactions & Reply count -->
              <div class="d-flex flex-wrap align-items-center gap-2">
                @foreach($m['reactions'] ?? [] as $r)
                  <button type="button" class="btn btn-wo-outline btn-sm py-0 px-2" style="font-size: 11px;" onclick="reactMsg('{{ $m['id'] }}', @js($r['emoji'] ?? ''))">{{ $r['emoji'] }} {{ $r['count'] }}</button>
                @endforeach
                <button type="button" class="btn btn-link btn-sm p-0 text-muted text-decoration-none" style="font-size: 11px;" onclick="reactMsg('{{ $m['id'] }}', '👍')"><i class="bi bi-emoji-smile"></i> React</button>
                <button type="button" class="btn btn-link btn-sm p-0 text-muted text-decoration-none" style="font-size: 11px;" data-bs-toggle="collapse" data-bs-target="#thread-{{ $m['id'] }}">
                  <i class="bi bi-reply"></i> {{ count($m['replies'] ?? []) }} replies
                </button>
              </div>

              <!-- Thread -->
              <div class="collapse mt-2 {{ count($m['replies'] ?? []) ? 'show' : '' }}" id="thread-{{ $m['id'] }}">
                <div class="ps-3 border-start" style="border-color: var(--wo-border) !important;">
                  @foreach($m['replies'] ?? [] as $rep)
                    @php($rSender = getEmployeeById($rep['senderId'] ?? null))
                    <div class="mb-1.5" style="font-size: 12px;">
                      <span class="fw-semibold">{{ $rSender ? $rSender['name'] : 'User' }}:</span>
                      <span>{{ $rep['text'] }}</span>
                      <span class="text-muted ms-1" style="font-size: 10px;">{{ $rep['timestamp'] }}</span>
                    </div>
                  @endforeach
                  <form action="{{ url('/api/messages/'.$m['id'].'/reply') }}" method="POST" class="d-flex gap-2 mt-2">
                    @csrf
                    <input type="text" name="text" class="form-control form-control-sm" placeholder="Reply in thread..." required>
                    <button type="submit" class="btn btn-wo-outline btn-sm">Reply</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        @endforeach
        </div>
      @endif
    </div>

    <form action="{{ url('/api/messages') }}" method="POST" enctype="multipart/form-data" class="p-3 border-top d-flex gap-2 align-items-center" style="border-color: var(--wo-border) !important;">
      @csrf
      <input type="hidden" name="channelId" value="{{ $activeChannel['id'] ?? '' }}">
      <input type="file" name="attachment" class="form-control form-control-sm" style="max-width: 220px;" title="Attach file">
      <input type="text" name="text" class="form-control" placeholder="Message {{ ($activeChannel['type'] ?? null) === 'Direct' ? $activeChannel['name'] : '#'.($activeChannel['name'] ?? '') }}...">
      <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Send</button>
    </form>
    @endif
  </div>
</div>

{{-- New conversation modal --}}
<div class="modal fade" id="newConversationModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/messages/conversations') }}" method="POST">
      @csrf
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6">New Conversation</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Type</label>
          <select name="type" id="convType" class="form-select" onchange="toggleConvFields()">
            <option value="direct">Direct message</option>
            <option value="group">Group chat</option>
          </select>
        </div>
        <div class="mb-3" id="directField">
          <label class="form-label">With</label>
          <select name="employee_id" class="form-select">
            <option value="">Select employee…</option>
            @foreach($messageEmployees as $emp)
              @if($emp->id !== $myEmployeeId)<option value="{{ $emp->id }}">{{ $emp->name ?? $emp->employee_code }}</option>@endif
            @endforeach
          </select>
        </div>
        <div id="groupFields" class="d-none">
          <div class="mb-3"><label class="form-label">Group name</label><input type="text" name="name" class="form-control" maxlength="120"></div>
          <div class="mb-3"><label class="form-label">Members</label>
            <div class="border rounded p-2" style="max-height: 160px; overflow-y: auto;">
              @foreach($messageEmployees as $emp)
                @if($emp->id !== $myEmployeeId)
                  <div class="form-check">
                    <input type="checkbox" name="member_ids[]" value="{{ $emp->id }}" class="form-check-input" id="cm{{ $emp->id }}">
                    <label class="form-check-label small" for="cm{{ $emp->id }}">{{ $emp->name ?? $emp->employee_code }}</label>
                  </div>
                @endif
              @endforeach
            </div>
          </div>
          <div class="mb-1"><label class="form-label">Description</label><input type="text" name="description" class="form-control"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Start</button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
function toggleConvFields() {
  const isGroup = document.getElementById('convType').value === 'group';
  document.getElementById('directField').classList.toggle('d-none', isGroup);
  document.getElementById('groupFields').classList.toggle('d-none', !isGroup);
}

async function reactMsg(id, emoji) {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const res = await fetch(`/api/messages/${id}/react`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
    body: JSON.stringify({ emoji })
  });
  if (res.ok) window.location.reload();
}

function editMessage(id, btn) {
  const wrap = btn.closest('.flex-grow-1');
  wrap.querySelector(`.msg-body-${id}`)?.classList.add('d-none');
  wrap.querySelector(`.msg-edit-form-${id}`)?.classList.remove('d-none');
}
function cancelEdit(id) {
  const wrap = document.getElementById(`msg-${id}`)?.querySelector('.flex-grow-1');
  wrap?.querySelector(`.msg-body-${id}`)?.classList.remove('d-none');
  wrap?.querySelector(`.msg-edit-form-${id}`)?.classList.add('d-none');
}

// Lightweight polling: reload the thread when a newer message arrives.
(function () {
  const channelId = {{ $activeChannel['id'] ?? 'null' }};
  if (!channelId) return;
  let lastId = {{ $messages->max('id') ?? 'null' }};
  setInterval(async () => {
    try {
      const res = await fetch(`/api/messages/poll?channel=${channelId}`, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) return;
      const data = await res.json();
      if (data.latestId && lastId && data.latestId > lastId) { window.location.reload(); }
      else if (data.latestId) { lastId = data.latestId; }
    } catch (e) { /* offline — retry next tick */ }
  }, 15000);
})();
</script>
@endpush
