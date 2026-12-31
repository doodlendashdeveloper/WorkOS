@extends('layouts.app')

@section('content')
@php
  $myEmployeeId = auth()->user()?->employeeProfile?->id;
  $me = auth()->user();
  $meEmp = $me?->employeeProfile;
  $initials = fn ($name) => strtoupper(mb_substr($name ?? '?', 0, 1));
  $voiceWaveHeights = [28, 42, 35, 58, 38, 72, 46, 31, 64, 44, 82, 52, 36, 68, 48, 92, 55, 40, 74, 34, 62, 45, 86, 51, 32, 70, 43, 96, 58, 37, 66, 49];
  $activeType = $activeChannel['type'] ?? null;
  $activeEmpId = $activeChannel['employeeId'] ?? null;
  $activeEmp = $activeType === 'Direct' ? getEmployeeById($activeEmpId) : null;
  $chatName = $activeType === 'Direct' ? ($activeChannel['name'] ?? '') : '#'.($activeChannel['name'] ?? '');
  $chatAvatar = function ($emp, $name) use ($initials) {
    $ini = $emp['initials'] ?? $initials($name);
    $color = $emp['color'] ?? 'var(--wo-primary)';
    return '<span class="d-inline-flex align-items-center justify-content-center w-100 h-100 fw-semibold" style="background:'.$color.';border-radius:50%;font-size:.7rem;color:#fff;">'.$ini.'</span>';
  };
@endphp

@push('styles')
<x-corepine.emoji.styles />
@endpush

<div class="chat-wrapper">
  <div class="card shadow-none mb-0">
    <div class="card-body p-0">
      <div class="d-lg-flex">

        {{-- ============ Conversation sidebar (chat-user-nav) ============ --}}
        <div class="chat-user-nav" id="chatSidebar">
          <div>
            <div class="d-flex align-items-center justify-content-between border-bottom p-3">
              <div class="d-flex align-items-center">
                <span class="avatar me-2 flex-shrink-0"><span class="d-inline-flex align-items-center justify-content-center w-100 h-100 fw-semibold" style="background:{{ $meEmp['color'] ?? 'var(--wo-primary)' }};border-radius:50%;font-size:.75rem;color:#fff;">{{ $initials($me?->name) }}</span></span>
                <div>
                  <h6 class="fs-14 mb-1">{{ $me?->name }}</h6>
                  <p class="mb-0">{{ $meEmp['designation']['name'] ?? 'Member' }}</p>
                </div>
              </div>
              <button type="button" class="btn btn-icon btn-primary" data-bs-toggle="modal" data-bs-target="#newConversationModal" data-bs-toggle="tooltip" data-bs-placement="top" title="New Chat"><i class="ti ti-plus"></i></button>
            </div>
            <div>
              <div class="input-group w-auto input-group-flat p-4 pb-0">
                <span class="input-group-text border-end-0"><i class="ti ti-search"></i></span>
                <input type="text" id="chatSearch" class="form-control" placeholder="Search Keyword">
              </div>
              <div class="chat-users p-4" id="chatUserList">
                <h6 class="mb-3">All Messages</h6>

                @foreach(array_filter($channels, fn ($c) => ($c['rawType'] ?? null) !== 'direct') as $ch)
                  <div class="d-flex align-items-center justify-content-between rounded p-3 user-list mb-1 {{ ($activeChannel['id'] ?? null) === $ch['id'] ? 'active' : '' }}" data-search="{{ strtolower($ch['name'] ?? '') }}">
                    <div class="d-flex align-items-center">
                      <a href="{{ url('/messages') }}?channel={{ $ch['id'] }}" class="avatar me-2 flex-shrink-0"><span class="d-inline-flex align-items-center justify-content-center w-100 h-100" style="background: var(--wo-primary-soft); color: var(--wo-primary); border-radius: 50%;"><i class="ti ti-hash"></i></span></a>
                      <div>
                        <h6 class="fs-14 mb-1"><a href="{{ url('/messages') }}?channel={{ $ch['id'] }}" class="text-dark text-decoration-none">{{ $ch['name'] }}</a></h6>
                        <p class="mb-0 text-truncate">{{ $ch['type'] ?? 'Channel' }}{{ $ch['description'] ?? '' ? ' · '.\Illuminate\Support\Str::limit($ch['description'], 30) : '' }}</p>
                      </div>
                    </div>
                    <div class="text-end">
                      <span class="text-dark d-block" style="font-size: 11px;">{{ $ch['lastMessageAt'] ?? '' }}</span>
                      @if(($ch['unread'] ?? 0) > 0)
                        <span class="badge ms-auto bg-danger rounded-circle message-count">{{ $ch['unread'] > 9 ? '9+' : $ch['unread'] }}</span>
                      @else
                        <span class="d-block text-light"><i class="ti ti-checks"></i></span>
                      @endif
                    </div>
                  </div>
                @endforeach

                @foreach(array_filter($channels, fn ($c) => ($c['rawType'] ?? null) === 'direct') as $ch)
                  @php
                    $emp = getEmployeeById($ch['employeeId'] ?? null);
                  @endphp
                  <div class="d-flex align-items-center justify-content-between rounded p-3 user-list mb-1 {{ ($activeChannel['id'] ?? null) === $ch['id'] ? 'active' : '' }}" data-search="{{ strtolower($ch['name'] ?? '') }}">
                    <div class="d-flex align-items-center">
                      <a href="{{ url('/messages') }}?channel={{ $ch['id'] }}" class="avatar me-2 flex-shrink-0">{!! $chatAvatar($emp, $ch['name'] ?? '') !!}</a>
                      <div>
                        <h6 class="fs-14 mb-1"><a href="{{ url('/messages') }}?channel={{ $ch['id'] }}" class="text-dark text-decoration-none">{{ $ch['name'] }}</a></h6>
                        <p class="mb-0 text-truncate">{{ $ch['lastMessageAt'] ?? 'Direct message' }}</p>
                      </div>
                    </div>
                    <div class="text-end">
                      <span class="text-dark d-block" style="font-size: 11px;">{{ $ch['lastMessageAt'] ?? '' }}</span>
                      @if(($ch['unread'] ?? 0) > 0)
                        <span class="badge ms-auto bg-danger rounded-circle message-count">{{ $ch['unread'] > 9 ? '9+' : $ch['unread'] }}</span>
                      @else
                        <span class="d-block text-light"><i class="ti ti-checks"></i></span>
                      @endif
                    </div>
                  </div>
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
          </div>
        </div>

        {{-- ============ Chat pane (chat-messages) ============ --}}
        <div class="flex-fill chat-messages" id="chatMain">
          @if(!$activeChannel)
            <div class="card border-0 mb-0 h-100">
              <div class="card-body d-flex flex-column align-items-center justify-content-center text-muted">
                <i class="ti ti-messages d-block mb-2" style="font-size: 2.5rem; opacity: .35;"></i>
                <div class="fw-semibold" style="color: var(--wo-text);">Select a conversation</div>
                <div class="small">Choose a channel or direct message, or start a new conversation.</div>
              </div>
            </div>
          @else
            <div class="card border-0 mb-0">

              {{-- Header --}}
              <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3 p-3">
                <div class="d-flex align-items-center">
                  <button type="button" class="btn btn-icon btn-light me-2 d-lg-none close-chat" id="chatBack" title="Back"><i class="ti ti-x"></i></button>
                  <span class="avatar me-2 flex-shrink-0">{!! $activeType === 'Direct' ? $chatAvatar($activeEmp, $chatName) : '<span class="d-inline-flex align-items-center justify-content-center w-100 h-100" style="background: var(--wo-primary-soft); color: var(--wo-primary); border-radius: 50%;"><i class="ti ti-hash"></i></span>' !!}</span>
                  <div>
                    <h6 class="fs-14 fw-semibold mb-1">{{ $chatName }}</h6>
                    <p class="mb-0 d-inline-flex align-items-center custom-dot"><i class="ti ti-point-filled {{ $activeType === 'Direct' ? 'text-success' : 'text-muted' }}"></i>{{ $activeType === 'Direct' ? 'Online' : $activeType }}</p>
                  </div>
                </div>
                <div class="gap-2 d-flex align-items-center flex-wrap">
                  <button type="button" class="btn btn-icon btn-light" id="voiceCallButton" data-conversation-id="{{ $activeChannel['id'] }}" data-bs-toggle="tooltip" data-bs-placement="top" title="Start voice call" aria-label="Start voice call"><i class="ti ti-phone"></i></button>
                  <button type="button" class="btn btn-icon btn-light" id="videoCallButton" data-conversation-id="{{ $activeChannel['id'] }}" data-bs-toggle="tooltip" data-bs-placement="top" title="Start video call" aria-label="Start video call"><i class="ti ti-video"></i></button>
                  <div class="dropdown">
                    <button type="button" class="btn btn-icon btn-light" data-bs-toggle="dropdown" data-bs-toggle="tooltip" data-bs-placement="top" title="Info"><i class="ti ti-info-circle"></i></button>
                    <ul class="dropdown-menu p-2">
                      <li><span class="dropdown-item-text small text-muted">{{ $activeChannel['type'] ?? '' }}{{ $activeChannel['description'] ?? '' ? ' — '.$activeChannel['description'] : '' }}</span></li>
                      <li><a class="dropdown-item" href="{{ url('/messages') }}?channel={{ $activeChannel['id'] }}"><i class="ti ti-refresh me-1"></i>Reload Thread</a></li>
                    </ul>
                  </div>
                  <button type="button" class="btn btn-icon btn-light close-chat d-md-none" id="chatBack2"><i class="ti ti-x"></i></button>
                </div>
              </div>

              <div class="card-body p-0">
                {{-- Messages --}}
                <div class="message-body p-4" id="messageThread">
                  @if(count($messages) === 0)
                    <div class="text-center text-muted py-5">
                      <i class="ti ti-messages d-block mb-2" style="font-size: 2rem; opacity: .4;"></i>
                      <div class="small">No messages yet — start the discussion below.</div>
                    </div>
                  @else
                    @php
                      $lastDay = null;
                    @endphp
                    @foreach($messages as $m)
                      @php
                        $msgDay = $m['dateKey'] ?? $m['timestamp'] ?? '';
                      @endphp
                      @if($msgDay !== $lastDay)
                        @php
                          $lastDay = $msgDay;
                        @endphp
                        <div class="wo-chat-date-divider" aria-label="{{ $m['dateLabel'] ?? '' }}">
                          <time datetime="{{ $msgDay }}">{{ $m['dateLabel'] ?? $m['timestamp'] ?? '' }}</time>
                        </div>
                      @endif

                      @if(($m['type'] ?? null) === 'call_log')
                        @php
                          $callMode = ($m['callType'] ?? 'audio') === 'video' ? 'video' : 'voice';
                          $callDirection = ($m['direction'] ?? 'incoming') === 'outgoing' ? 'Outgoing' : 'Incoming';
                          $callTitle = !empty($m['missed']) ? 'Missed '.$callMode.' call' : ucfirst($callMode).' call';
                          $callPeople = implode(', ', $m['participants'] ?? []);
                        @endphp
                        <div class="wo-chat-call-log {{ !empty($m['missed']) ? 'is-missed' : '' }}" id="chat-{{ $m['id'] }}" role="group" aria-label="{{ $callTitle }}">
                          <span class="wo-chat-call-log-icon"><i class="ti {{ ($m['callType'] ?? 'audio') === 'video' ? 'ti-video' : (!empty($m['missed']) ? 'ti-phone-x' : (($m['direction'] ?? 'incoming') === 'outgoing' ? 'ti-phone-outgoing' : 'ti-phone-incoming')) }}" aria-hidden="true"></i></span>
                          <span class="wo-chat-call-log-copy">
                            <strong>{{ $callTitle }}</strong>
                            <small>{{ $callDirection }}{{ !empty($m['missed']) ? ' · No answer' : ' · '.$m['duration'] }}{{ $callPeople !== '' ? ' · '.$callPeople : '' }}</small>
                          </span>
                          <time datetime="{{ $m['datetime'] }}">{{ $m['timestamp'] }}</time>
                        </div>
                        @continue
                      @endif

                      @php
                        $sender = getEmployeeById($m['senderId'] ?? null);
                        $isOwn = ($m['senderId'] ?? null) === $myEmployeeId;
                      @endphp

                      <div class="chat-list {{ $isOwn ? 'ms-auto' : 'mb-3' }}" id="msg-{{ $m['id'] }}">
                        <div class="d-flex align-items-start {{ $isOwn ? 'justify-content-end' : '' }}">
                          @if(!$isOwn)
                            <span class="avatar me-2 flex-shrink-0">{!! $chatAvatar($sender, $sender['name'] ?? '?') !!}</span>
                          @endif
                          <div>
                            <div class="d-flex align-items-center {{ $isOwn ? 'justify-content-end' : '' }} mb-1">
                              @if($isOwn)
                                <p class="mb-0 d-inline-flex align-items-center"><i class="ti {{ !empty($m['readBy']) ? 'ti-checks text-success' : 'ti-check' }} me-1"></i>{{ $m['timestamp'] }}{{ !empty($m['isEdited']) ? ' · edited' : '' }}<i class="ti ti-point-filled mx-2"></i></p>
                                <h6 class="fs-14 fw-semibold mb-0">You</h6>
                              @else
                                <h6 class="fs-14 mb-0">{{ $sender ? $sender['name'] : 'User' }}</h6>
                                <p class="mb-0 d-inline-flex align-items-center"><i class="ti ti-point-filled mx-2"></i>{{ $m['timestamp'] }}{{ !empty($m['isEdited']) ? ' · edited' : '' }}</p>
                              @endif
                            </div>
                            <div class="d-flex align-items-center {{ $isOwn ? 'flex-row-reverse' : '' }}">
                              <div class="message-box {{ $isOwn ? 'sent-message' : 'receive-message' }} p-3">
                                <div class="mb-0 fs-14 wo-chat-message-content msg-body-{{ $m['id'] }}">{!! $m['text'] !!}</div>
                                <form action="{{ url('/api/messages/'.$m['id'].'/update') }}" method="POST" class="d-none msg-edit-form-{{ $m['id'] }} gap-2 mt-2">
                                  @csrf
                                  <div class="wo-chat-edit-editor" aria-label="Edit message" data-edit-message="{{ $m['id'] }}">{!! $m['text'] !!}</div>
                                  <textarea name="text" class="d-none"></textarea>
                                  <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                  <button type="button" class="btn btn-light btn-sm" onclick="cancelEdit({{ $m['id'] }})">Cancel</button>
                                </form>

                                @if(count($m['attachments'] ?? []) > 0)
                                  <div class="wo-chat-attachments mt-2">
                                    @foreach($m['attachments'] as $att)
                                      @if($att['isImage'] ?? false)
                                        <a href="{{ $att['url'] ?? '#' }}" class="wo-chat-attachment-image" target="_blank" rel="noopener" aria-label="Open image: {{ $att['name'] }}">
                                          <img src="{{ $att['url'] ?? '#' }}" alt="{{ $att['name'] }}" loading="lazy">
                                        </a>
                                      @elseif($att['isAudio'] ?? false)
                                        <div class="wo-chat-voice-note" data-voice-note>
                                          <audio preload="metadata" aria-label="Voice message from {{ $sender['name'] ?? 'teammate' }}">
                                            <source src="{{ $att['url'] ?? '#' }}" type="{{ $att['mimeType'] ?? 'audio/webm' }}">
                                          </audio>
                                          <button type="button" class="wo-chat-voice-play" data-voice-toggle aria-label="Play voice message">
                                            <i class="ti ti-player-play-filled" aria-hidden="true"></i>
                                          </button>
                                          <div class="wo-chat-voice-content">
                                            <button type="button" class="wo-chat-voice-wave" data-voice-seek role="slider" tabindex="0" aria-label="Voice message position" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                              @foreach($voiceWaveHeights as $barIndex => $height)
                                                <span class="wo-chat-voice-bar" data-voice-bar style="--voice-bar-height: {{ $height }}%; --voice-bar-delay: {{ ($barIndex * 17) % 180 }}ms;"></span>
                                              @endforeach
                                            </button>
                                            <div class="wo-chat-voice-meta">
                                              <span data-voice-current>0:00</span>
                                              <span data-voice-duration>0:00</span>
                                            </div>
                                          </div>
                                          <i class="ti ti-microphone wo-chat-voice-mic" aria-hidden="true"></i>
                                        </div>
                                      @else
                                        <a href="{{ $att['url'] ?? '#' }}" class="wo-chat-attachment-file" aria-label="Download {{ $att['name'] }} ({{ $att['size'] }})">
                                          <i class="ti ti-paperclip" aria-hidden="true"></i>
                                          <span class="wo-chat-attachment-file-name">{{ $att['name'] }}</span>
                                          <small>{{ $att['size'] }}</small>
                                        </a>
                                      @endif
                                    @endforeach
                                  </div>
                                @endif

                                @if(count($m['reactions'] ?? []) > 0 || count($m['replies'] ?? []) > 0)
                                  <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                    @foreach($m['reactions'] ?? [] as $r)
                                      <button type="button" class="btn btn-sm py-0 px-2 {{ ($r['mine'] ?? false) ? 'btn-primary' : 'btn-light' }} border" style="font-size: 11px;" onclick="reactMsg('{{ $m['id'] }}', @js($r['emoji'] ?? ''))">{{ $r['emoji'] }} {{ $r['count'] }}</button>
                                    @endforeach
                                    <button type="button" class="btn btn-sm py-0 px-2 btn-light border text-muted" style="font-size: 11px;" data-bs-toggle="collapse" data-bs-target="#thread-{{ $m['id'] }}"><i class="ti ti-arrow-back-up"></i> {{ count($m['replies'] ?? []) }}</button>
                                  </div>
                                @endif
                              </div>

                              {{-- Message actions dropdown --}}
                              <div class="{{ $isOwn ? 'me-2' : 'ms-2' }}">
                                <a href="javascript:void(0);" data-bs-toggle="dropdown"><i class="ti ti-dots-vertical"></i></a>
                                <ul class="dropdown-menu p-2">
                                  <li><a class="dropdown-item" href="javascript:void(0);" onclick="reactMsg('{{ $m['id'] }}', '👍');"><i class="ti ti-heart me-1"></i>React</a></li>
                                  <li><a class="dropdown-item" href="javascript:void(0);" onclick="copyMsg({{ $m['id'] }})"><i class="ti ti-file-export me-1"></i>Copy</a></li>
                                  @if($m['canEdit'] ?? false)
                                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="editMessage({{ $m['id'] }})"><i class="ti ti-edit me-1"></i>Edit</a></li>
                                  @endif
                                  @if($m['canDelete'] ?? false)
                                    <li>
                                      <form action="{{ url('/api/messages/'.$m['id']) }}" method="POST" data-confirm="Delete this message?" data-confirm-btn="Yes, delete">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="dropdown-item"><i class="ti ti-trash me-1"></i>Delete</button>
                                      </form>
                                    </li>
                                  @endif
                                  <li><a class="dropdown-item" href="javascript:void(0);" data-bs-toggle="collapse" data-bs-target="#thread-{{ $m['id'] }}"><i class="ti ti-arrow-back-up me-1"></i>Reply in thread{{ count($m['replies'] ?? []) ? ' ('.count($m['replies']).')' : '' }}</a></li>
                                </ul>
                              </div>
                            </div>
                          </div>
                          @if($isOwn)
                            <span class="avatar ms-2 flex-shrink-0"><span class="d-inline-flex align-items-center justify-content-center w-100 h-100 fw-semibold" style="background:{{ $meEmp['color'] ?? 'var(--wo-primary)' }};border-radius:50%;font-size:.7rem;color:#fff;">{{ $initials($me?->name) }}</span></span>
                          @endif
                        </div>
                      </div>

                      {{-- Thread replies --}}
                      <div class="collapse mb-3 {{ count($m['replies'] ?? []) ? 'show' : '' }}" id="thread-{{ $m['id'] }}">
                        <div class="{{ $isOwn ? 'd-flex justify-content-end' : '' }}" style="{{ $isOwn ? 'max-width:75%;margin-left:auto;' : 'margin-left:48px;' }}">
                          <div class="message-box {{ $isOwn ? 'sent-message' : 'receive-message' }} p-2 px-3" style="width:100%;">
                            <div class="ps-3" style="border-left: 2px solid var(--wo-border);">
                              @foreach($m['replies'] ?? [] as $rep)
                                @php
                                  $rSender = getEmployeeById($rep['senderId'] ?? null);
                                @endphp
                                <div class="mb-1.5" style="font-size: 12px;">
                                  <span class="fw-semibold">{{ $rSender ? $rSender['name'] : 'User' }}:</span>
                                  <div class="wo-chat-message-content">{!! $rep['text'] !!}</div>
                                  <span class="text-muted ms-1" style="font-size: 10px;">{{ $rep['timestamp'] }}</span>
                                </div>
                              @endforeach
                              <form action="{{ url('/api/messages/'.$m['id'].'/reply') }}" method="POST" class="d-flex gap-2 mt-2">
                                @csrf
                                <input type="text" name="text" class="form-control form-control-sm" placeholder="Reply in thread..." required>
                                <button type="submit" class="btn btn-light btn-sm">Reply</button>
                              </form>
                            </div>
                          </div>
                        </div>
                      </div>
                    @endforeach
                  @endif
                </div>

                {{-- Composer (message-footer) --}}
                <form action="{{ url('/api/messages') }}" method="POST" enctype="multipart/form-data" class="message-footer border-top p-3" id="composerForm">
                  @csrf
                  <input type="hidden" name="channelId" value="{{ $activeChannel['id'] ?? '' }}">
                  <div class="wo-chat-composer">
                    <div class="wo-chat-editor-wrap wo-chat-composer-editor" data-toolbar-label="Message formatting">
                      <div id="snow-editor" class="wo-chat-quill-editor snow-editor" data-quill-theme="snow" aria-label="Message" data-placeholder="Message {{ $chatName }}"></div>
                      <textarea name="text" id="msgText" class="d-none" tabindex="-1" aria-hidden="true"></textarea>
                      <textarea id="corepineEmojiTarget" class="wo-chat-picker-target" tabindex="-1" aria-hidden="true"></textarea>
                    </div>
                    <div class="wo-chat-draft-attachments d-none" id="messageAttachmentPreview" aria-live="polite"></div>
                    <div class="wo-chat-composer-footer">
                      <div id="messageFormattingToolbar" class="wo-chat-formatting-toolbar wo-chat-composer-formatting"></div>
                      <div class="wo-chat-composer-actions">
                        <div class="d-flex align-items-center gap-2">
                          <label class="btn btn-icon btn-light mb-0 flex-shrink-0" title="Attach file" data-bs-toggle="tooltip">
                            <i class="ti ti-photo-plus"></i>
                            <input type="file" name="attachments[]" class="d-none" id="msgAttachment" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.txt,.csv,.doc,.docx,.xls,.xlsx,.zip,.webm,.ogg,.mp3,.m4a,.wav" multiple>
                          </label>
                          <button type="button" class="btn btn-icon btn-light mb-0 flex-shrink-0" id="voiceMessageRecord" title="Record voice message" aria-label="Record voice message" aria-pressed="false">
                            <i class="ti ti-microphone"></i>
                          </button>
                          <x-corepine.emoji target="corepineEmojiTarget" wrapper-class="wo-chat-emoji-picker" class="wo-chat-picker-panel">
                            <button type="button" class="btn btn-icon btn-light mb-0 wo-chat-emoji-trigger" title="Insert emoji" aria-label="Insert emoji" aria-haspopup="dialog" data-bs-toggle="tooltip">
                              <i class="ti ti-mood-smile-beam"></i>
                            </button>
                          </x-corepine.emoji>
                          <div class="dropdown flex-shrink-0">
                            <button type="button" class="btn btn-icon btn-light mb-0" data-bs-toggle="dropdown" aria-label="More message options" title="More options"><i class="ti ti-dots-vertical"></i></button>
                            <ul class="dropdown-menu p-2">
                              <li><a class="dropdown-item" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#newConversationModal"><i class="ti ti-edit me-2"></i>New Conversation</a></li>
                              <li><a class="dropdown-item" href="{{ url('/messages') }}?channel={{ $activeChannel['id'] }}"><i class="ti ti-refresh me-2"></i>Reload Thread</a></li>
                            </ul>
                          </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                          <span class="wo-chat-recording-state d-none" id="voiceMessageRecordingState" role="status" aria-live="polite"></span>
                          <span class="wo-chat-send-state" id="messageSendingState" aria-live="polite"></span>
                          <button type="submit" class="btn btn-primary wo-chat-send-button" id="sendMessageButton" title="Send message (Enter)" aria-label="Send message"><i class="ti ti-send"></i><span>Send</span></button>
                        </div>
                      </div>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          @endif
        </div>

      </div>
    </div>
  </div>
</div>

<dialog class="wo-chat-lightbox" id="messageImageLightbox" aria-label="Image viewer">
  <button type="button" class="wo-chat-lightbox-close" id="messageLightboxClose" aria-label="Close image viewer">
    <i class="ti ti-x" aria-hidden="true"></i>
  </button>
  <button type="button" class="wo-chat-lightbox-nav wo-chat-lightbox-previous" id="messageLightboxPrevious" aria-label="Previous image">
    <i class="ti ti-chevron-left" aria-hidden="true"></i>
  </button>
  <figure class="wo-chat-lightbox-figure">
    <img id="messageLightboxImage" alt="">
    <figcaption class="wo-chat-lightbox-caption">
      <span id="messageLightboxName"></span>
      <span id="messageLightboxPosition" aria-live="polite"></span>
    </figcaption>
  </figure>
  <button type="button" class="wo-chat-lightbox-nav wo-chat-lightbox-next" id="messageLightboxNext" aria-label="Next image">
    <i class="ti ti-chevron-right" aria-hidden="true"></i>
  </button>
</dialog>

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
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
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

// Mobile: back to conversation list
document.getElementById('chatBack')?.addEventListener('click', () => {
  document.getElementById('chatMain')?.classList.remove('show');
  document.getElementById('chatSidebar')?.classList.remove('hide');
});
document.getElementById('chatBack2')?.addEventListener('click', () => {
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

function copyMsg(id) {
  const body = document.querySelector(`#msg-${id} .msg-body-${id}`);
  if (body && navigator.clipboard) navigator.clipboard.writeText(body.textContent.trim());
}

function editMessage(id) {
  const row = document.getElementById(`msg-${id}`);
  row?.querySelector(`.msg-body-${id}`)?.classList.add('d-none');
  const form = row?.querySelector(`.msg-edit-form-${id}`);
  form?.classList.remove('d-none');
  form?.classList.add('d-flex');
  form?.querySelector('[contenteditable="true"]')?.focus();
}
function cancelEdit(id) {
  const row = document.getElementById(`msg-${id}`);
  row?.querySelector(`.msg-body-${id}`)?.classList.remove('d-none');
  const form = row?.querySelector(`.msg-edit-form-${id}`);
  form?.classList.add('d-none');
  form?.classList.remove('d-flex');
}

// Scroll thread to bottom on load
const thread = document.getElementById('messageThread');
if (thread) thread.scrollTop = thread.scrollHeight;

// Lightweight polling: reload the thread when a newer message arrives.
(function () {
  const channelId = {{ $activeChannel['id'] ?? 'null' }};
  if (!channelId) return;
  let lastId = @json($messageState['latestId'] ?? null);
  let lastChangedAt = @json($messageState['latestChangedAt'] ?? null);
  let lastCallId = @json($messageState['latestCallId'] ?? null);
  setInterval(async () => {
    try {
      const res = await fetch(`{{ url('/api/messages/poll') }}?channel=${channelId}`, { headers: { 'Accept': 'application/json' } });
      if (!res.ok) return;
      const data = await res.json();
      const newMessage = data.latestId && lastId && data.latestId > lastId;
      const changedMessage = data.latestChangedAt && lastChangedAt
        && Date.parse(data.latestChangedAt) > Date.parse(lastChangedAt);
      const newCallLog = data.latestCallId && data.latestCallId !== lastCallId;
      if (newMessage || changedMessage || newCallLog) { window.location.reload(); }
      if (data.latestId) lastId = data.latestId;
      if (data.latestChangedAt) lastChangedAt = data.latestChangedAt;
      if (data.latestCallId) lastCallId = data.latestCallId;
    } catch (e) { /* offline — retry next tick */ }
  }, 15000);
})();
</script>
@endpush
