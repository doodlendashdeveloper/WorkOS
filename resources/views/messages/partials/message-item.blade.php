                      @php
                        $sender = getEmployeeById($m['senderId'] ?? null);
                        $isOwn = ($m['senderId'] ?? null) === $myEmployeeId;
                      @endphp

                      <div class="chat-list {{ $isOwn ? 'ms-auto' : 'mb-3' }}" id="msg-{{ $m['id'] }}" data-sort-at="{{ $m['sortAt'] ?? 0 }}" data-date-key="{{ $m['dateKey'] ?? '' }}">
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
