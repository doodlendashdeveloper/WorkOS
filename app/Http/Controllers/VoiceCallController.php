<?php

namespace App\Http\Controllers;

use Agence104\LiveKit\AccessToken;
use Agence104\LiveKit\AccessTokenOptions;
use Agence104\LiveKit\VideoGrant;
use App\Events\ConversationChanged;
use App\Models\Messaging\CallSession;
use App\Models\Messaging\CallSessionParticipant;
use App\Models\Messaging\Conversation;
use App\Models\Messaging\ConversationMember;
use App\Models\Organization\EmployeeProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VoiceCallController extends Controller
{
    public function start(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);
        $employee = $this->employeeFor($request);
        $this->ensureLiveKitConfigured();
        $callType = $request->validate(['call_type' => ['required', 'in:audio,video']])['call_type'];

        $memberIds = ConversationMember::where('conversation_id', $conversation->id)
            ->pluck('employee_id')->map(fn ($id) => (int) $id)->all();
        abort_if(count($memberIds) < 2, 422, 'A voice call needs at least one other conversation member.');

        $call = DB::transaction(function () use ($conversation, $employee, $memberIds, $callType) {
            Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
            CallSession::where('conversation_id', $conversation->id)
                ->where('status', 'ringing')
                ->where('created_at', '<', now()->subSeconds(60))
                ->update(['status' => 'ended', 'end_reason' => 'no_answer', 'ended_at' => now()]);
            CallSession::where('conversation_id', $conversation->id)
                ->where('status', 'active')
                ->where('created_at', '<', now()->subHours(8))
                ->update(['status' => 'ended', 'end_reason' => 'timeout', 'ended_at' => now()]);
            $activeCall = CallSession::where('conversation_id', $conversation->id)
                ->whereIn('status', ['ringing', 'active'])
                ->latest()->first();
            abort_if($activeCall, 409, 'A voice call is already active in this conversation.');

            $call = CallSession::create([
                'id' => (string) Str::uuid(),
                'conversation_id' => $conversation->id,
                'caller_employee_id' => $employee->id,
                'room_name' => 'workos-call-'.Str::uuid(),
                'call_type' => $callType,
                'status' => 'ringing',
            ]);

            foreach ($memberIds as $memberId) {
                $call->participants()->create([
                    'employee_id' => $memberId,
                    'state' => $memberId === $employee->id ? 'accepted' : 'invited',
                    'responded_at' => $memberId === $employee->id ? now() : null,
                ]);
            }

            return $call;
        });

        ConversationChanged::dispatch($conversation->id, 'call.started', $employee->id, $call->id);

        return response()->json([
            'call' => $this->callPayload($call->load('participants.employee.user'), $employee->id),
            ...$this->credentials($call, $employee),
        ], 201);
    }

    public function incoming(Request $request): JsonResponse
    {
        $employee = $this->employeeFor($request);

        $invite = CallSessionParticipant::with(['call.caller.user', 'call.conversation'])
            ->where('employee_id', $employee->id)
            ->where('state', 'invited')
            ->whereHas('call', fn ($query) => $query
                ->where(fn ($status) => $status
                    ->where(fn ($ringing) => $ringing
                        ->where('status', 'ringing')
                        ->where('created_at', '>=', now()->subSeconds(60)))
                    ->orWhere(fn ($active) => $active
                        ->where('status', 'active')
                        ->where('created_at', '>=', now()->subHours(8))))
                ->whereHas('conversation.members', fn ($members) => $members->where('employee_id', $employee->id)))
            ->latest()
            ->first();

        if (! $invite?->call) {
            return response()->json(['call' => null]);
        }

        return response()->json([
            'call' => [
                'id' => $invite->call->id,
                'callerName' => $invite->call->caller?->name ?? 'A teammate',
                'conversationName' => $invite->call->conversation?->name ?: 'this conversation',
                'status' => $invite->call->status,
                'callType' => $invite->call->call_type,
            ],
        ]);
    }

    public function show(Request $request, CallSession $call): JsonResponse
    {
        $employee = $this->employeeFor($request);
        $this->authorizeCallParticipant($call, $employee);
        $this->expireIfStale($call);

        return response()->json([
            'call' => $this->callPayload(
                $call->fresh()->load('participants.employee.user'),
                $employee->id
            ),
        ]);
    }

    public function accept(Request $request, CallSession $call): JsonResponse
    {
        $employee = $this->employeeFor($request);
        $participant = $this->authorizeCallParticipant($call, $employee);
        $this->ensureLiveKitConfigured();
        $this->expireIfStale($call);
        $call->refresh();
        abort_if($call->status === 'ended', 410, 'This voice call has ended.');

        DB::transaction(function () use ($call, $participant) {
            $lockedCall = CallSession::whereKey($call->id)->lockForUpdate()->firstOrFail();
            $locked = CallSessionParticipant::whereKey($participant->id)->lockForUpdate()->firstOrFail();
            abort_if($lockedCall->status === 'ended', 410, 'This voice call has ended.');
            abort_unless($locked->state === 'invited', 409, 'This invitation is no longer available.');
            $locked->update(['state' => 'accepted', 'responded_at' => now()]);

            if ($lockedCall->status === 'ringing') {
                $lockedCall->update(['status' => 'active', 'connected_at' => now()]);
            }
        });

        return response()->json([
            'call' => $this->callPayload($call->fresh()->load('participants.employee.user'), $employee->id),
            ...$this->credentials($call, $employee),
        ]);
    }

    public function decline(Request $request, CallSession $call): JsonResponse
    {
        $employee = $this->employeeFor($request);
        $participant = $this->authorizeCallParticipant($call, $employee);

        DB::transaction(function () use ($call, $participant) {
            $lockedCall = CallSession::whereKey($call->id)->lockForUpdate()->firstOrFail();
            $lockedParticipant = CallSessionParticipant::whereKey($participant->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedParticipant->state === 'invited', 409, 'This invitation is no longer available.');
            $lockedParticipant->update(['state' => 'declined', 'responded_at' => now()]);

            $pendingInvites = $lockedCall->participants()->where('state', 'invited')->exists();
            $acceptedInvitees = $lockedCall->participants()
                ->where('employee_id', '!=', $lockedCall->caller_employee_id)
                ->where('state', 'accepted')->exists();
            if (! $pendingInvites && ! $acceptedInvitees && $lockedCall->status !== 'ended') {
                $lockedCall->update(['status' => 'ended', 'end_reason' => 'declined', 'ended_at' => now()]);
            }
        });

        if ($call->fresh()->status === 'ended') {
            ConversationChanged::dispatch($call->conversation_id, 'call.ended', $employee->id, $call->id);
        }

        return response()->json(['ok' => true]);
    }

    public function leave(Request $request, CallSession $call): JsonResponse
    {
        $employee = $this->employeeFor($request);
        $participant = $this->authorizeCallParticipant($call, $employee);

        DB::transaction(function () use ($call, $participant, $employee) {
            $lockedCall = CallSession::whereKey($call->id)->lockForUpdate()->firstOrFail();
            $lockedParticipant = CallSessionParticipant::whereKey($participant->id)->lockForUpdate()->firstOrFail();
            if (! in_array($lockedParticipant->state, ['left', 'declined'], true)) {
                $lockedParticipant->update(['state' => 'left', 'responded_at' => now()]);
            }

            if ($lockedCall->caller_employee_id === $employee->id && $lockedCall->status !== 'ended') {
                $lockedCall->update(['status' => 'ended', 'end_reason' => 'caller_left', 'ended_at' => now()]);
            } elseif ($lockedCall->status !== 'ended') {
                $pendingInvites = $lockedCall->participants()->where('state', 'invited')->exists();
                $acceptedInvitees = $lockedCall->participants()
                    ->where('employee_id', '!=', $lockedCall->caller_employee_id)
                    ->where('state', 'accepted')->exists();
                if (! $pendingInvites && ! $acceptedInvitees) {
                    $lockedCall->update(['status' => 'ended', 'end_reason' => 'remote_left', 'ended_at' => now()]);
                }
            }
        });

        if ($call->fresh()->status === 'ended') {
            ConversationChanged::dispatch($call->conversation_id, 'call.ended', $employee->id, $call->id);
        }

        return response()->json(['ok' => true]);
    }

    public function history(Request $request)
    {
        $employee = $this->employeeFor($request);
        $filters = $request->validate([
            'filter' => ['nullable', 'in:all,incoming,outgoing,missed,video'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $filter = $filters['filter'] ?? 'all';
        $search = trim($filters['search'] ?? '');

        $calls = CallSession::query()
            ->where('status', 'ended')
            ->whereHas('participants', fn ($participants) => $participants->where('employee_id', $employee->id))
            ->with(['conversation', 'caller.user', 'participants.employee.user'])
            ->when($filter === 'outgoing', fn ($query) => $query->where('caller_employee_id', $employee->id))
            ->when($filter === 'incoming', fn ($query) => $query
                ->where('caller_employee_id', '!=', $employee->id)
                ->whereNotNull('connected_at'))
            ->when($filter === 'missed', fn ($query) => $query
                ->where('caller_employee_id', '!=', $employee->id)
                ->whereNull('connected_at')
                ->whereIn('end_reason', ['no_answer', 'declined']))
            ->when($filter === 'video', fn ($query) => $query->where('call_type', 'video'))
            ->when($search !== '', fn ($query) => $query->where(function ($matches) use ($search) {
                $matches->whereHas('conversation', fn ($conversation) => $conversation->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('participants', fn ($participants) => $participants
                        ->whereHas('employee.user', fn ($users) => $users->where('name', 'like', "%{$search}%")));
            }))
            ->latest('ended_at')
            ->paginate(15)
            ->withQueryString();

        return view('calls.history', [
            'title' => 'Call History',
            'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'Call History']],
            'calls' => $calls,
            'employeeId' => $employee->id,
            'filter' => $filter,
            'search' => $search,
        ]);
    }

    private function employeeFor(Request $request): EmployeeProfile
    {
        $employee = $request->user()?->employeeProfile;
        abort_unless($employee, 403, 'An employee profile is required to join a voice call.');

        return $employee;
    }

    private function authorizeCallParticipant(CallSession $call, EmployeeProfile $employee): CallSessionParticipant
    {
        $this->authorize('view', $call->conversation);
        $participant = $call->participants()->where('employee_id', $employee->id)->first();
        abort_unless($participant, 403, 'You are not invited to this voice call.');

        return $participant;
    }

    private function ensureLiveKitConfigured(): void
    {
        abort_unless(
            config('services.livekit.url') && config('services.livekit.api_key') && config('services.livekit.api_secret'),
            503,
            'Voice calling is not configured yet. Add the LiveKit URL, API key, and API secret to the server environment.'
        );
    }

    private function credentials(CallSession $call, EmployeeProfile $employee): array
    {
        $this->ensureLiveKitConfigured();

        $tokenOptions = (new AccessTokenOptions)
            ->setIdentity('workos-employee-'.$employee->id)
            ->setName($employee->name ?? 'WorkOS teammate')
            ->setTtl(10 * 60);
        $grant = (new VideoGrant)
            ->setRoomJoin()
            ->setRoomName($call->room_name)
            ->setCanPublish()
            ->setCanSubscribe()
            ->setCanPublishSources($call->call_type === 'video'
                ? ['microphone', 'camera', 'screen_share']
                : ['microphone', 'screen_share']);
        $token = (new AccessToken(config('services.livekit.api_key'), config('services.livekit.api_secret')))
            ->init($tokenOptions)
            ->setGrant($grant)
            ->toJwt();

        $serverUrl = rtrim((string) config('services.livekit.url'), '/');
        $serverUrl = preg_replace('/^https:/i', 'wss:', $serverUrl);
        $serverUrl = preg_replace('/^http:/i', 'ws:', $serverUrl);

        return ['serverUrl' => $serverUrl, 'participantToken' => $token];
    }

    private function expireIfStale(CallSession $call): void
    {
        if ($call->status === 'ringing' && $call->created_at?->lt(now()->subSeconds(60))) {
            $call->update(['status' => 'ended', 'end_reason' => 'no_answer', 'ended_at' => now()]);
        } elseif ($call->status === 'active' && $call->created_at?->lt(now()->subHours(8))) {
            $call->update(['status' => 'ended', 'end_reason' => 'timeout', 'ended_at' => now()]);
        }
    }

    private function callPayload(CallSession $call, int $employeeId): array
    {
        return [
            'id' => $call->id,
            'status' => $call->status,
            'callType' => $call->call_type,
            'endReason' => $call->end_reason,
            'caller' => $call->caller_employee_id === $employeeId,
            'participants' => $call->participants->map(fn (CallSessionParticipant $participant) => [
                'id' => $participant->employee_id,
                'name' => $participant->employee?->name ?? 'Teammate',
                'avatar' => $participant->employee?->profile_image
                    ? asset('storage/'.$participant->employee->profile_image)
                    : null,
                'state' => $participant->state,
                'self' => $participant->employee_id === $employeeId,
            ])->values(),
        ];
    }
}
