<?php

namespace App\Services;

use App\Models\Messaging\Conversation;
use App\Models\Messaging\ConversationMember;
use App\Models\Messaging\Message;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ConversationService
{
    /** Conversations the user belongs to, shaped for the inbox view. */
    public function inbox(User $user): array
    {
        $employee = app(EmployeeService::class)->ensureProfileForUser($user);

        $conversations = Conversation::with([
            'members.employee.user',
            'project', 'department', 'team',
        ])->whereHas('members', fn ($q) => $q->where('employee_id', $employee->id))
            ->orderByDesc('last_message_at')
            ->get();

        $unread = $this->unreadCounts($conversations->pluck('id'), $employee->id);

        return $conversations->map(fn (Conversation $c) => $this->channelArray($c, $employee->id, $unread[$c->id] ?? 0))->all();
    }

    /** Total unread messages across all of the user's conversations. */
    public function totalUnread(User $user): int
    {
        $employee = $user->employeeProfile;
        if (! $employee) {
            return 0;
        }

        return ConversationMember::where('employee_id', $employee->id)
            ->get()
            ->sum(fn (ConversationMember $m) => Message::where('conversation_id', $m->conversation_id)
                ->where('sender_id', '!=', $employee->id)
                ->whereNull('deleted_at')
                ->when($m->last_read_at, fn ($q, $at) => $q->where('created_at', '>', $at))
                ->count());
    }

    public function find(int $id): ?Conversation
    {
        return Conversation::with(['members.employee.user', 'project', 'department', 'team'])->find($id);
    }

    public function memberOf(Conversation $conversation, User $user): ?ConversationMember
    {
        $employee = $user->employeeProfile;
        if (! $employee) {
            return null;
        }

        return $conversation->members->firstWhere('employee_id', $employee->id)
            ?? ConversationMember::where('conversation_id', $conversation->id)
                ->where('employee_id', $employee->id)->first();
    }

    public function isMember(Conversation $conversation, User $user): bool
    {
        return $this->memberOf($conversation, $user) !== null;
    }

    /** Unread message counts per conversation for one employee (single query). */
    public function unreadCounts($conversationIds, int $employeeId): array
    {
        if ($conversationIds->isEmpty()) {
            return [];
        }

        $lastReads = ConversationMember::where('employee_id', $employeeId)
            ->whereIn('conversation_id', $conversationIds)
            ->pluck('last_read_at', 'conversation_id');

        // Only count messages created after each member's last_read_at;
        // conversations never opened count all non-self messages.
        $messages = Message::whereIn('conversation_id', $conversationIds)
            ->where('sender_id', '!=', $employeeId)
            ->whereNull('deleted_at')
            ->where(function ($q) use ($lastReads, $conversationIds) {
                foreach ($lastReads as $cid => $readAt) {
                    $q->orWhere(fn ($w) => $w->where('conversation_id', $cid)
                        ->when($readAt, fn ($x) => $x->where('created_at', '>', $readAt)));
                }
                // Conversations the member has no row for count all messages.
                $unreadConvs = $conversationIds->diff($lastReads->keys());
                if ($unreadConvs->isNotEmpty()) {
                    $q->orWhereIn('conversation_id', $unreadConvs);
                }
            })
            ->select('conversation_id', DB::raw('count(*) as c'))
            ->groupBy('conversation_id')
            ->pluck('c', 'conversation_id');

        return $messages->all();
    }

    /**
     * Find an existing 1:1 conversation between two employees or create one.
     */
    public function findOrCreateDirect(User $user, EmployeeProfile $target): Conversation
    {
        $me = $user->employeeProfile;
        abort_unless($me && $target->id !== $me->id, 422, 'Cannot start a conversation with yourself.');

        $existing = Conversation::where('type', 'direct')
            ->whereHas('members', fn ($q) => $q->where('employee_id', $me->id))
            ->whereHas('members', fn ($q) => $q->where('employee_id', $target->id))
            ->get()
            ->first(fn (Conversation $c) => $c->members->count() === 2);

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($user, $me, $target) {
            $conversation = Conversation::create([
                'type' => 'direct',
                'created_by' => $me->id,
            ]);
            foreach ([$me->id, $target->id] as $employeeId) {
                ConversationMember::create([
                    'conversation_id' => $conversation->id,
                    'employee_id' => $employeeId,
                    'role' => $employeeId === $me->id ? 'admin' : 'member',
                    'joined_at' => now(),
                ]);
            }

            return $conversation;
        });
    }

    public function createGroup(User $user, string $name, array $memberIds, ?string $description = null): Conversation
    {
        $me = $user->employeeProfile;
        abort_unless($me, 403);
        $memberIds = collect($memberIds)->map('intval')->filter(fn ($id) => $id > 0 && $id !== $me->id)->unique()->values();
        abort_if($memberIds->isEmpty(), 422, 'Select at least one member.');

        // Verify all members are real employees.
        $valid = EmployeeProfile::whereIn('id', $memberIds)->count();
        abort_unless($valid === $memberIds->count(), 422, 'Invalid member selected.');

        return DB::transaction(function () use ($me, $name, $memberIds, $description) {
            $conversation = Conversation::create([
                'type' => 'group',
                'name' => $name,
                'description' => $description,
                'created_by' => $me->id,
            ]);
            ConversationMember::create([
                'conversation_id' => $conversation->id,
                'employee_id' => $me->id,
                'role' => 'admin',
                'joined_at' => now(),
            ]);
            foreach ($memberIds as $employeeId) {
                ConversationMember::create([
                    'conversation_id' => $conversation->id,
                    'employee_id' => $employeeId,
                    'role' => 'member',
                    'joined_at' => now(),
                ]);
            }

            return $conversation;
        });
    }

    public function addMember(Conversation $conversation, int $employeeId): void
    {
        ConversationMember::firstOrCreate(
            ['conversation_id' => $conversation->id, 'employee_id' => $employeeId],
            ['role' => 'member', 'joined_at' => now()]
        );
    }

    public function removeMember(Conversation $conversation, int $employeeId): void
    {
        // Message history is preserved; only membership is removed.
        ConversationMember::where('conversation_id', $conversation->id)
            ->where('employee_id', $employeeId)->delete();
    }

    /** Shape a conversation for the inbox sidebar. */
    public function channelArray(Conversation $c, int $myEmployeeId, int $unread = 0): array
    {
        $others = $c->members->where('employee_id', '!=', $myEmployeeId)->values();
        $isDirect = $c->type === 'direct';
        $other = $isDirect ? $others->first()?->employee : null;

        $typeLabel = match ($c->type) {
            'direct' => 'Direct',
            'group' => 'Group',
            'team_channel' => 'Team',
            'department_channel' => 'Department',
            'project_channel' => 'Project',
            default => ucfirst($c->type),
        };

        return [
            'id' => $c->id,
            'name' => $isDirect ? ($other?->name ?? 'Direct message') : ($c->name ?: 'Group chat'),
            'type' => $typeLabel,
            'rawType' => $c->type,
            'unread' => $unread,
            'employeeId' => $other?->id,
            'description' => $c->description
                ?? ($isDirect ? 'Direct conversation' : ucfirst($c->type).' conversation'),
            'memberCount' => $c->members->count(),
            'lastMessageAt' => optional($c->last_message_at)->diffForHumans(),
        ];
    }
}
