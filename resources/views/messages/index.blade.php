@extends('layouts.app')

@section('content')
@php
  $myEmployeeId = auth()->user()?->employeeProfile?->id;
  $me = auth()->user();
  $meEmp = $me?->employeeProfile;
  $initials = fn ($name) => strtoupper(mb_substr($name ?? '?', 0, 1));
  $activeType = $activeChannel['type'] ?? null;
  $activeEmpId = $activeChannel['employeeId'] ?? null;
  $activeEmp = $activeType === 'Direct' ? getEmployeeById($activeEmpId) : null;
  $chatName = $activeType === 'Direct' ? ($activeChannel['name'] ?? '') : '#'.($activeChannel['name'] ?? '');
@endphp

<div class="chat-shell d-flex" id="chatShell">
  {{-- Conversation sidebar --}}
  <div class="chat-user-nav bg-white" id="chatSidebar">
    <div class="p-3 border-bottom d-flex align-items-center gap-2">
      <span class="wo-avatar" style="width:38px;height:38px;">{{ $initials($me?->name) }}</span>
      <div class="flex-grow-1 min-w-0">
        <div class="fw-semibold small text-truncate">{{ $me?->name }}</div>
        <div class="text-success" style="font-size: 11px;"><span class="custom-dot bg-success d-inline-block rounded-circle" style="width:7px;height:7px;"></span> Active now</div>
      </div>
      <button type="button" class="btn btn-wo-outline btn-sm" data-bs-toggle="modal" data-bs-target="#newConversationModal" title="New conversation"><i class="ti ti-edit"></i></button>
    </div>
    <div class="px-3 py-2">
      <div class="input-group input-group-sm">
        <span class="input-group-text bg-transparent border-end-0"><i class="ti ti-search"></i></span>
        <input type="text" id="chatSearch" class="form-control border-start-0" placeholder="Search Keyword">
      </div>
    </div>
    <div class="chat-users overflow-auto px-2 pb-2" id="chatUserList">
      <div class="px-2 pt-2 pb-1 text-muted fw-semibold" style="font-size: 11px; text-transform: uppercase;">All Messages</div>

      @foreach(array_filter($channels, fn ($c) => ($c['type'] ?? null) !== 'Direct') as $ch)
        <a href="{{ url('/messages') }}?channel={{ $ch['id'] }}" class="user-list d-flex align-items-center gap-2 px-2 py-2 rounded {{ ($activeChannel['id'] ?? null) === $ch['id'] ? 'active' : '' }}" data-search="{{ strtolower($ch['name'] ?? '') }}">
          <span class="wo-avatar wo-avatar-sm flex-shrink-0" style="background: var(--wo-primary-soft); color: var(--wo-primary);"><i class="ti ti-hash"></i></span>
          <span class="flex-grow-1 min-w-0">
            <span class="d-block small fw-medium text-truncate">{{ $ch['name'] }}</span>
            <span class="d-block text-muted text-truncate" style="font-size: 11px;">{{ $ch['type'] ?? 'Channel' }}{{ $ch['lastMessageAt'] ? ' · '.$ch['lastMessageAt'] : '' }}</span>
          </span>
          @if(($ch['unread'] ?? 0) > 0)<span class="message-count bg-primary text-white rounded-circle flex-shrink-0">{{ $ch['unread'] > 9 ? '9+' : $ch['unread'] }}</span>@endif
        </a>
      @endforeach

      @foreach(array_filter($channels, fn ($c) => ($c['type'] ?? null) === 'Direct') as $ch)
        @php($emp = getEmployeeById($ch['employeeId'] ?? null))
        <a href="{{ url('/messages') }}?channel={{ $ch['id'] }}" class="user-list d-flex align-items-center gap-2 px-2 py-2 rounded {{ ($activeChannel['id'] ?? null) === $ch['id'] ? 'active' : '' }}" data-search="{{ strtolower($ch['name'] ?? '') }}">
          <span class="wo-avatar wo-avatar-sm flex-shrink-0" style="background-color: {{ $emp['color'] ?? 'var(--wo-primary)' }}">{{ $emp['initials'] ?? $initials($ch['name']) }}</span>
          <span class="flex-grow-1 min-w-0">
            <span class="d-block small fw-medium text-truncate">{{ $ch['name'] }}</span>
            <span class="d-block text-muted text-truncate" style="font-size: 11px;">{{ $ch['lastMessageAt'] ?? 'Direct message' }}</span>
          </span>
          @if(($ch['unread'] ?? 0) > 0)<span class="message-count bg-primary text-white rounded-circle flex-shrink-0">{{ $ch['unread'] > 9 ? '9+' : $ch['unread'] }}</span>@endif
        </a>
      @endforeach
      @if(count($channels) === 0)
        <div class="text-center text-muted py-4 px-3">
          <i class="ti ti-messages d-block mb-1" style="font-size: 1.5rem; opacity: .5;"></i>
          <div class="small">No conversations yet</div>
        </div>
      @endif
      <div class="text-center text-muted py-3 d-none" id="chatNoResults" style="font-size: 12px;">No matches</div>
    </div>
  </div>

  {{-- Chat pane --}}
  <div class="chat-messages flex-grow-1 d-flex flex-column min-w-0" id="chatMain">
    @if(!$activeChannel)
      <div class="message-box flex-grow-1 d-flex flex-column align-items-center justify-content-center text-muted">
        <i class="ti ti-messages d-block mb-2" style="font-size: 2.5rem; opacity: .35;"></i>
        <div class="fw-semibold" style="color: var(--wo-text);">Select a conversation</div>
        <div class="small">Choose a channel or direct message, or start a new conversation.</div>
      </div>
    @else
      {{-- Chat header --}}
      <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom bg-white">
        <button type="button" class="btn btn-wo-outline btn-sm d-lg-none" id="chatBack" title="Back to conversations"><i class="ti ti-arrow-left"></i></button>
        <span class="wo-avatar wo-avatar-sm flex-shrink-0" style="background-color: {{ $activeEmp['color'] ?? 'var(--wo-primary)' }}">{{ $activeEmp['initials'] ?? ($activeType === 'Direct' ? $initials($chatName) : '') }}<i class="{{ $activeType === 'Direct' ? '' : 'ti ti-hash' }}"></i></span>
        <div class="flex-grow-1 min-w-0">
          <div class="fw-semibold small text-truncate">{{ $chatName }}</div>
          <div class="text-muted" style="font-size: 11px;">{{ $activeType }}{{ $activeChannel['description'] ?? '' ? ' · '.$activeChannel['description'] : '' }}</div>
        </div>
        <div class="input-group input-group-sm d-none d-md-flex" style="width: 180px;">
          <input type="text" id="threadSearch" class="form-control border-end-0" placeholder="Search in chat">
          <span class="input-group-text bg-transparent border-start-0"><i class="ti ti-search"></i></span>
        </div>
        <div class="dropdown">
          <button type="button" class="btn btn-wo-outline btn-sm" data-bs-toggle="dropdown" aria-expanded="false"><i class="ti ti-dots"></i></button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#newConversationModal"><i class="ti ti-edit me-2"></i>New Conversation</button></li>
            <li><a class="dropdown-item" href="{{ url('/messages') }}?channel={{ $activeChannel['id'] }}"><i class="ti ti-refresh me-2"></i>Reload Thread</a></li>
          </ul>
        </div>
      </div>

      {{-- Messages --}}
      <div class="message-body flex-grow-1 overflow-auto p-3" id="messageThread">
        @if(count($messages) === 0)
          <div class="text-center text-muted py-5">
            <i class="ti ti-messages d-block mb-2" style="font-size: 2rem; opacity: .4;"></i>
            <div class="small">No messages yet — start the discussion below.</div>
          </div>
        @else
          @php($lastDay = null)
          @foreach($messages as $m)
            @php($sender = getEmployeeById($m['senderId'] ?? null))
            @php($isOwn = ($m['senderId'] ?? null) === $myEmployeeId)
            @php($msgDay = \Illuminate\Support\Str::limit($m['timestamp'] ?? '', 10, ''))
            @if($msgDay !== $lastDay)
              @php($lastDay = $msgDay)
              <div class="text-center my-3"><span class="wo-badge wo-badge-neutral" style="font-size: 10px;">{{ $m['timestamp'] ?? '' }}</span></div>
            @endif
            <div class="d-flex mb-2 {{ $isOwn ? 'justify-content-end' : 'justify-content-start' }}" id="msg-{{ $m['id'] }}">
              <div class="chat-list {{ $isOwn ? 'sent-message' : 'receive-message' }} p-2 px-3">
                @if(!$isOwn && $activeType !== 'Direct')
                  <div class="fw-semibold mb-1" style="font-size: 11px;">{{ $sender ? $sender['name'] : 'User' }}</div>
                @endif
                <div class="d-flex align-items-center gap-2 mb-1">
                  <span class="text-muted" style="font-size: 10px;">{{ $m['timestamp'] }}{{ !empty($m['isEdited']) ? ' · edited' : '' }}</span>
                  <span class="text-muted" style="font-size: 10px;" title="Read by {{ count($m['readBy'] ?? []) }} members"><i class="ti ti-checks"></i></span>
                </div>
                <div class="msg-body-{{ $m['id'] }}" style="font-size: 13px; line-height: 1.5; word-break: break-word;">{{ $m['text'] }}</div>
                <form action="{{ url('/api/messages/'.$m['id'].'/update') }}" method="POST" class="d-none msg-edit-form-{{ $m['id'] }} d-flex gap-2 mt-2">
                  @csrf
                  <input type="text" name="text" class="form-control form-control-sm" value="{{ $m['text'] }}">
                  <button type="submit" class="btn btn-primary btn-sm">Save</button>
                  <button type="button" class="btn btn-wo-outline btn-sm" onclick="cancelEdit({{ $m['id'] }})">Cancel</button>
                </form>

                @if(count($m['attachments'] ?? []) > 0)
                  <div class="mt-2">
                    @foreach($m['attachments'] as $att)
                      <a href="{{ $att['url'] ?? '#' }}" class="wo-badge wo-badge-neutral text-decoration-none"><i class="ti ti-paperclip"></i>{{ $att['name'] }} ({{ $att['size'] }})</a>
                    @endforeach
                  </div>
                @endif

                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                  @foreach($m['reactions'] ?? [] as $r)
                    <button type="button" class="btn btn-wo-outline btn-sm py-0 px-2" style="font-size: 11px;" onclick="reactMsg('{{ $m['id'] }}', @js($r['emoji'] ?? ''))">{{ $r['emoji'] }} {{ $r['count'] }}</button>
                  @endforeach
                  <button type="button" class="btn btn-link btn-sm p-0 text-muted text-decoration-none" style="font-size: 11px;" onclick="reactMsg('{{ $m['id'] }}', '👍')"><i class="ti ti-mood-smile"></i></button>
                  <button type="button" class="btn btn-link btn-sm p-0 text-muted text-decoration-none" style="font-size: 11px;" data-bs-toggle="collapse" data-bs-target="#thread-{{ $m['id'] }}">
                    <i class="ti ti-arrow-back-up"></i> {{ count($m['replies'] ?? []) }}
                  </button>
                  @if($isOwn)
                    @if($m['canEdit'] ?? false)
                      <button type="button" class="btn btn-link btn-sm p-0 text-muted" style="font-size: 11px;" onclick="editMessage({{ $m['id'] }}, this)"><i class="ti ti-edit"></i></button>
                    @endif
                    @if($m['canDelete'] ?? false)
                      <form action="{{ url('/api/messages/'.$m['id']) }}" method="POST" class="d-inline" data-confirm="Delete this message?" data-confirm-btn="Yes, delete">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-link btn-sm p-0 text-muted" style="font-size: 11px;"><i class="ti ti-trash"></i></button>
                      </form>
                    @endif
                  @endif
                </div>
              </div>
            </div>

            {{-- Thread --}}
            <div class="collapse mb-2 {{ count($m['replies'] ?? []) ? 'show' : '' }} {{ $isOwn ? 'd-flex justify-content-end' : '' }}" id="thread-{{ $m['id'] }}">
              <div class="chat-list {{ $isOwn ? 'sent-message' : 'receive-message' }} p-2 px-3" style="max-width: 75%;">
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
          @endforeach
        @endif
      </div>

      {{-- Composer --}}
      <form action="{{ url('/api/messages') }}" method="POST" enctype="multipart/form-data" class="p-2 border-top bg-white d-flex gap-2 align-items-end" id="composerForm">
        @csrf
        <input type="hidden" name="channelId" value="{{ $activeChannel['id'] ?? '' }}">
        <label class="btn btn-wo-outline btn-sm mb-0" title="Attach file">
          <i class="ti ti-paperclip"></i>
          <input type="file" name="attachment" class="d-none" id="msgAttachment">
        </label>
        <div class="dropdown">
          <button type="button" class="btn btn-wo-outline btn-sm mb-0" data-bs-toggle="dropdown" title="Emoji"><i class="ti ti-mood-smile"></i></button>
          <ul class="dropdown-menu p-2" style="min-width: 180px;">
            @foreach(['👍','❤️','😂','😮','😢','🙏','🎉','🔥'] as $e)
              <button type="button" class="btn btn-sm p-1 emoji-pick">{{ $e }}</button>
            @endforeach
          </ul>
        </div>
        <textarea name="text" id="msgText" class="form-control" rows="1" placeholder="Type a message..." required
          style="resize: none; max-height: 120px;" onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();this.form.submit();}"></textarea>
        <button type="submit" class="btn btn-primary btn-sm mb-0" title="Send"><i class="ti ti-send"></i></button>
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

// Conversation search filter
document.getElementById('chatSearch')?.addEventListener('input', function () {
  const q = this.value.trim().toLowerCase();
  let visible = 0;
  document.querySelectorAll('#chatUserList .user-list').forEach((el) => {
    const show = !q || (el.dataset.search || '').includes(q);
    el.classList.toggle('d-none', !show);
    if (show) visible++;
  });
  document.getElementById('chatNoResults')?.classList.toggle('d-none', visible > 0);
});

// In-thread search: dim non-matching bubbles
document.getElementById('threadSearch')?.addEventListener('input', function () {
  const q = this.value.trim().toLowerCase();
  document.querySelectorAll('#messageThread .chat-list').forEach((el) => {
    el.style.opacity = !q || el.textContent.toLowerCase().includes(q) ? '1' : '.35';
  });
});

// Emoji picker inserts into composer
document.querySelectorAll('.emoji-pick').forEach((btn) => {
  btn.addEventListener('click', () => {
    const ta = document.getElementById('msgText');
    if (ta) { ta.value += btn.textContent.trim(); ta.focus(); }
  });
});

// Composer autosize
const msgText = document.getElementById('msgText');
msgText?.addEventListener('input', () => {
  msgText.style.height = 'auto';
  msgText.style.height = Math.min(msgText.scrollHeight, 120) + 'px';
});

// Mobile: back to conversation list
document.getElementById('chatBack')?.addEventListener('click', () => {
  document.getElementById('chatMain')?.classList.remove('show');
  document.getElementById('chatSidebar')?.classList.remove('hide');
});
if (window.innerWidth < 992 && document.getElementById('chatMain')) {
  document.getElementById('chatSidebar')?.classList.add('hide');
  document.getElementById('chatMain')?.classList.add('show');
}

async function reactMsg(id, emoji) {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const res = await fetch(`{{ url('/api/messages') }}/${id}/react`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
    body: JSON.stringify({ emoji })
  });
  if (res.ok) window.location.reload();
}

function editMessage(id, btn) {
  const bubble = btn.closest('.chat-list');
  bubble.querySelector(`.msg-body-${id}`)?.classList.add('d-none');
  bubble.querySelector(`.msg-edit-form-${id}`)?.classList.remove('d-none');
}
function cancelEdit(id) {
  const bubble = document.getElementById(`msg-${id}`)?.querySelector('.chat-list');
  bubble?.querySelector(`.msg-body-${id}`)?.classList.remove('d-none');
  bubble?.querySelector(`.msg-edit-form-${id}`)?.classList.add('d-none');
}

// Scroll thread to bottom on load
const thread = document.getElementById('messageThread');
if (thread) thread.scrollTop = thread.scrollHeight;

// Lightweight polling: reload the thread when a newer message arrives.
(function () {
  const channelId = {{ $activeChannel['id'] ?? 'null' }};
  if (!channelId) return;
  let lastId = {{ $messages->max('id') ?? 'null' }};
  setInterval(async () => {
    try {
      const res = await fetch(`{{ url('/api/messages/poll') }}?channel=${channelId}`, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) return;
      const data = await res.json();
      if (data.latestId && lastId && data.latestId > lastId) { window.location.reload(); }
      else if (data.latestId) { lastId = data.latestId; }
    } catch (e) { /* offline — retry next tick */ }
  }, 15000);
})();
</script>
@endpush
