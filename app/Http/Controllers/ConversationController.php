<?php

namespace App\Http\Controllers;

use App\Models\Messaging\CallSession;
use App\Models\Messaging\Conversation;
use App\Models\Messaging\Message;
use App\Models\Organization\EmployeeProfile;
use App\Services\ConversationService;
use App\Services\MessageService;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function __construct(private ConversationService $conversations) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Conversation::class);

        $channels = $this->conversations->inbox($request->user());
        $activeId = $request->query('channel');
        $active = collect($channels)->firstWhere('id', (int) $activeId)
            ?? ($channels[0] ?? null);

        $messages = collect();
        $activeModel = null;
        $messageState = ['latestId' => null, 'latestAt' => null, 'latestChangedAt' => null];
        if ($active) {
            $activeModel = $this->conversations->find($active['id']);
            if ($activeModel) {
                // Mark the thread read once the user actually opens it.
                $this->conversations->isMember($activeModel, $request->user())
                    && app(MessageService::class)->markRead($activeModel);
                // Chronological order for the thread view (query returns newest first).
                $messages = app(MessageService::class)->thread($activeModel)
                    ->getCollection()->reverse()->values()
                    ->map(fn ($m) => $this->messageArray($m, $request->user()));
                $callLogs = CallSession::with(['participants.employee.user'])
                    ->where('conversation_id', $activeModel->id)
                    ->where('status', 'ended')
                    ->latest('ended_at')
                    ->limit(50)
                    ->get()
                    ->map(fn (CallSession $call) => $this->callLogArray($call, $request->user()->employeeProfile?->id))
                    ->filter();
                $messages = $messages->concat($callLogs)->sortBy('sortAt')->values();
                $messageState = app(MessageService::class)->latestState($activeModel);
                // Refresh unread badge after marking read.
                $channels = $this->conversations->inbox($request->user());
                $active = collect($channels)->firstWhere('id', $active['id']) ?? $active;
            }
        }

        return view('messages.index', [
            'title' => 'Messages',
            'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'Messages']],
            'channels' => $channels,
            'activeChannel' => $active,
            'messages' => $messages,
            'messageState' => $messageState,
            'messageEmployees' => EmployeeProfile::with('user')->where('employment_status', 'active')
                ->orderBy('employee_code')->get(),
        ]);
    }

    public function updates(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);
        $user = $request->user();
        $employee = $user->employeeProfile;
        abort_unless($employee, 403);

        $filters = $request->validate([
            'message_ids' => ['nullable', 'array', 'max:100'],
            'message_ids.*' => ['integer'],
            'call_ids' => ['nullable', 'array', 'max:50'],
            'call_ids.*' => ['uuid'],
            'since_id' => ['nullable', 'integer', 'min:0'],
            'changed_since' => ['nullable', 'date'],
            'call_since' => ['nullable', 'date'],
        ]);

        $conversation->loadMissing(['members.employee.user', 'project', 'department', 'team']);
        $messageIds = collect($filters['message_ids'] ?? [])->map(fn ($id) => (int) $id);
        if (isset($filters['since_id']) || isset($filters['changed_since'])) {
            $changedMessages = Message::withTrashed()
                ->where('conversation_id', $conversation->id)
                ->where(function ($query) use ($filters) {
                    if (isset($filters['since_id'])) {
                        $query->where('id', '>', $filters['since_id']);
                    }
                    if (isset($filters['changed_since'])) {
                        $method = isset($filters['since_id']) ? 'orWhere' : 'where';
                        $query->{$method}('updated_at', '>', $filters['changed_since']);
                    }
                })
                ->limit(100)
                ->get(['id', 'parent_id']);
            $messageIds = $messageIds->merge($changedMessages->map(fn (Message $message) => $message->parent_id ?: $message->id));
        }

        $messageIds = $messageIds->unique()->values();
        $messages = Message::withTrashed()
            ->where('conversation_id', $conversation->id)
            ->whereNull('parent_id')
            ->whereIn('id', $messageIds)
            ->with([
                'sender.user', 'attachments', 'reads',
                'reactions' => fn ($query) => $query->select('id', 'message_id', 'employee_id', 'emoji'),
                'replies' => fn ($query) => $query->whereNull('deleted_at')->with('sender.user')->orderBy('created_at'),
            ])
            ->get();

        $renderContext = $this->messageRenderContext($user);
        $items = $messages->map(function (Message $message) use ($user, $renderContext) {
            $data = $this->messageArray($message, $user);

            return [
                'id' => 'msg-'.$message->id,
                'kind' => 'message',
                'dateKey' => $data['dateKey'],
                'dateLabel' => $data['dateLabel'],
                'sortAt' => $data['sortAt'],
                'html' => view('messages.partials.message-item', ['m' => $data, ...$renderContext])->render(),
            ];
        })->all();

        $callIds = $filters['call_ids'] ?? [];
        $calls = CallSession::with(['participants.employee.user'])
            ->where('conversation_id', $conversation->id)
            ->where('status', 'ended')
            ->when($callIds !== [], fn ($query) => $query->whereIn('id', $callIds))
            ->when(isset($filters['call_since']), fn ($query) => $query->where('ended_at', '>', $filters['call_since']))
            ->when($callIds === [] && ! isset($filters['call_since']), fn ($query) => $query->whereRaw('1 = 0'))
            ->get()
            ->map(fn (CallSession $call) => $this->callLogArray($call, $employee->id))
            ->filter()
            ->map(fn (array $data) => [
                'id' => 'chat-'.$data['id'],
                'kind' => 'call',
                'dateKey' => $data['dateKey'],
                'dateLabel' => $data['dateLabel'],
                'sortAt' => $data['sortAt'],
                'html' => view('messages.partials.call-log-item', ['m' => $data])->render(),
            ])
            ->all();

        $unreadCounts = $this->conversations->unreadCounts(collect([$conversation->id]), $employee->id);
        $unread = (int) ($unreadCounts[$conversation->id] ?? 0);

        return response()->json([
            'items' => [...$items, ...$calls],
            'summary' => [
                ...$this->conversations->channelArray($conversation, $employee->id, $unread),
                'totalUnread' => $this->conversations->totalUnread($user),
            ],
            'latest' => app(MessageService::class)->latestState($conversation),
        ]);
    }

    private function messageRenderContext($user): array
    {
        $employeeId = $user->employeeProfile?->id;
        $initials = fn ($name) => strtoupper(mb_substr($name ?? '?', 0, 1));

        return [
            'myEmployeeId' => $employeeId,
            'me' => $user,
            'meEmp' => getEmployeeById($employeeId),
            'initials' => $initials,
            'chatAvatar' => function ($employee, $name) use ($initials) {
                $initial = $employee['initials'] ?? $initials($name);
                $color = $employee['color'] ?? 'var(--wo-primary)';

                return '<span class="d-inline-flex align-items-center justify-content-center w-100 h-100 fw-semibold" style="background:'.$color.';border-radius:50%;font-size:.7rem;color:#fff;">'.$initial.'</span>';
            },
            'voiceWaveHeights' => [28, 42, 35, 58, 38, 72, 46, 31, 64, 44, 82, 52, 36, 68, 48, 92, 55, 40, 74, 34, 62, 45, 86, 51, 32, 70, 43, 96, 58, 37, 66, 49],
        ];
    }

    /** Start a DM or create a group conversation. */
    public function store(Request $request)
    {
        $this->authorize('create', Conversation::class);

        $data = $request->validate([
            'type' => ['required', 'in:direct,group'],
            'employee_id' => ['required_if:type,direct', 'nullable', 'integer', 'exists:employee_profiles,id'],
            'name' => ['required_if:type,group', 'nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'member_ids' => ['required_if:type,group', 'nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:employee_profiles,id'],
        ]);

        if ($data['type'] === 'direct') {
            $target = EmployeeProfile::findOrFail($data['employee_id']);
            $conversation = $this->conversations->findOrCreateDirect($request->user(), $target);
        } else {
            $this->authorize('createGroup', Conversation::class);
            $conversation = $this->conversations->createGroup(
                $request->user(),
                $data['name'],
                $data['member_ids'] ?? [],
                $data['description'] ?? null
            );
        }

        return redirect('/messages?channel='.$conversation->id)->with('success', 'Conversation ready.');
    }

    /** Shape a message for the thread view (keeps the original array contract). */
    private function messageArray(Message $m, $user): array
    {
        $myId = $user->employeeProfile?->id;
        $createdAt = $m->created_at;
        $recentDateStart = now()->startOfDay()->subDays(6);
        $dateLabel = match (true) {
            ! $createdAt => '',
            $createdAt->isToday() => 'Today',
            $createdAt->isYesterday() => 'Yesterday',
            $createdAt->greaterThanOrEqualTo($recentDateStart) => $createdAt->format('l'),
            default => $createdAt->format('j M Y'),
        };
        $reactions = $m->reactions
            ->groupBy('emoji')
            ->map(fn ($group, $emoji) => [
                'emoji' => $emoji,
                'count' => $group->count(),
                'mine' => $group->contains('employee_id', $myId),
            ])->values();

        return [
            'id' => $m->id,
            'senderId' => $m->sender_id,
            'text' => $m->deleted_at ? 'This message was deleted.' : $m->safeBody(),
            'deleted' => (bool) $m->deleted_at,
            'isEdited' => (bool) $m->is_edited,
            'timestamp' => optional($createdAt)->format('g:i A'),
            'sortAt' => $createdAt?->timestamp ?? 0,
            'dateKey' => optional($createdAt)->toDateString(),
            'dateLabel' => $dateLabel,
            'readBy' => $m->reads->pluck('employee_id')->all(),
            'canEdit' => $m->sender_id === $myId && $user->can('messages.edit-own') && ! $m->deleted_at,
            'canDelete' => ($m->sender_id === $myId && $user->can('messages.delete-own'))
                || $user->can('messages.manage-group') || $user->can('messages.manage-members'),
            'attachments' => $m->attachments->map(fn ($a) => [
                'name' => $a->file_name,
                'size' => $a->size_bytes >= 1048576
                    ? round($a->size_bytes / 1048576, 1).' MB'
                    : round($a->size_bytes / 1024, 1).' KB',
                'mimeType' => $a->isInlineAudio() ? $a->inlineAudioMimeType() : $a->mime_type,
                'url' => url('/api/messages/attachments/'.$a->id),
                'isImage' => $a->isInlineImage(),
                'isAudio' => $a->isInlineAudio(),
            ])->all(),
            'reactions' => $reactions->all(),
            'replies' => $m->replies->map(fn ($r) => [
                'id' => $r->id,
                'senderId' => $r->sender_id,
                'text' => $r->deleted_at ? 'This message was deleted.' : $r->safeBody(),
                'timestamp' => optional($r->created_at)->format('g:i A'),
            ])->all(),
        ];
    }

    private function callLogArray(CallSession $call, ?int $employeeId): ?array
    {
        if (! $employeeId || ! $call->ended_at) {
            return null;
        }

        $isOutgoing = $call->caller_employee_id === $employeeId;
        $isMissed = ! $call->connected_at && in_array($call->end_reason, ['caller_left', 'declined', 'no_answer'], true);
        $seconds = $call->connected_at ? max(0, (int) $call->connected_at->diffInSeconds($call->ended_at)) : 0;
        $date = $call->ended_at;
        $recentDateStart = now()->startOfDay()->subDays(6);
        $dateLabel = match (true) {
            $date->isToday() => 'Today',
            $date->isYesterday() => 'Yesterday',
            $date->greaterThanOrEqualTo($recentDateStart) => $date->format('l'),
            default => $date->format('j M Y'),
        };
        $participants = $call->participants
            ->where('employee_id', '!=', $employeeId)
            ->pluck('employee.name')
            ->filter()
            ->values();

        return [
            'type' => 'call_log',
            'id' => 'call-'.$call->id,
            'dateKey' => $date->toDateString(),
            'dateLabel' => $dateLabel,
            'timestamp' => $date->format('g:i A'),
            'datetime' => $date->toIso8601String(),
            'sortAt' => $date->timestamp,
            'callType' => $call->call_type,
            'direction' => $isOutgoing ? 'outgoing' : 'incoming',
            'missed' => $isMissed,
            'duration' => sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60),
            'participants' => $participants->all(),
        ];
    }
}
