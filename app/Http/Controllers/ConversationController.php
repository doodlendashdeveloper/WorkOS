<?php

namespace App\Http\Controllers;

use App\Models\Messaging\Conversation;
use App\Models\Messaging\CallSession;
use App\Models\Organization\EmployeeProfile;
use App\Services\ConversationService;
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
                    && app(\App\Services\MessageService::class)->markRead($activeModel);
                // Chronological order for the thread view (query returns newest first).
                $messages = app(\App\Services\MessageService::class)->thread($activeModel)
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
                $messageState = app(\App\Services\MessageService::class)->latestState($activeModel);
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
    private function messageArray(\App\Models\Messaging\Message $m, $user): array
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
