<?php

namespace App\Services;

use App\Events\ConversationChanged;
use App\Models\Messaging\CallSession;
use App\Models\Messaging\Conversation;
use App\Models\Messaging\ConversationMember;
use App\Models\Messaging\Message;
use App\Models\Messaging\MessageAttachment;
use App\Models\Messaging\MessageReaction;
use App\Models\Messaging\MessageRead;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use App\Notifications\WorkNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MessageService
{
    /** Root messages for a conversation with reactions, replies, attachments. */
    public function thread(Conversation $conversation, int $perPage = 50)
    {
        return Message::where('conversation_id', $conversation->id)
            ->whereNull('parent_id')
            ->whereNull('deleted_at')
            ->with([
                'sender.user',
                'attachments',
                'reads',
                'reactions' => fn ($q) => $q->select('id', 'message_id', 'employee_id', 'emoji'),
                'replies' => fn ($q) => $q->whereNull('deleted_at')->with('sender.user')->orderBy('created_at'),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /** Latest message timestamp/id for polling. */
    public function latestState(Conversation $conversation): array
    {
        $latest = Message::where('conversation_id', $conversation->id)
            ->whereNull('deleted_at')->latest('id')->first(['id', 'created_at']);
        $latestChanged = Message::withTrashed()
            ->where('conversation_id', $conversation->id)
            ->latest('updated_at')->first(['updated_at']);
        $latestCall = CallSession::where('conversation_id', $conversation->id)
            ->where('status', 'ended')
            ->latest('ended_at')
            ->first(['id', 'ended_at']);

        return [
            'latestId' => $latest?->id,
            'latestAt' => optional($latest?->created_at)->toIso8601String(),
            'latestChangedAt' => optional($latestChanged?->updated_at)->toIso8601String(),
            'latestCallId' => $latestCall?->id,
            'latestCallAt' => optional($latestCall?->ended_at)->toIso8601String(),
        ];
    }

    public function send(Conversation $conversation, User $user, string $body, array $files = []): Message
    {
        $employee = app(EmployeeService::class)->ensureProfileForUser($user);

        $message = DB::transaction(function () use ($conversation, $employee, $body, $files) {
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $employee->id,
                'body' => $body,
            ]);

            foreach ($files as $file) {
                $this->storeAttachment($message, $employee->id, $file);
            }

            $conversation->update(['last_message_at' => now()]);
            $this->markRead($conversation, $employee);
            $this->notifyMembers($conversation, $employee, $message);

            return $message->load('attachments');
        });

        ConversationChanged::dispatch($conversation->id, 'message.created', $employee->id, $message->id);

        return $message;
    }

    public function reply(Message $parent, User $user, string $body): Message
    {
        $conversation = $parent->conversation;
        $employee = app(EmployeeService::class)->ensureProfileForUser($user);

        $reply = DB::transaction(function () use ($parent, $conversation, $employee, $body) {
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $employee->id,
                'parent_id' => $parent->id,
                'body' => $body,
            ]);
            $conversation->update(['last_message_at' => now()]);
            $this->markRead($conversation, $employee);
            $this->notifyMembers($conversation, $employee, $message);

            return $message;
        });

        ConversationChanged::dispatch($conversation->id, 'reply.created', $employee->id, $parent->id);

        return $reply;
    }

    /** Toggle an emoji reaction (unique per user+message+emoji). */
    public function toggleReaction(Message $message, User $user, string $emoji): array
    {
        $employee = app(EmployeeService::class)->ensureProfileForUser($user);
        $emoji = Str::limit(trim($emoji), 16, '');
        abort_if($emoji === '', 422);

        $existing = MessageReaction::where('message_id', $message->id)
            ->where('employee_id', $employee->id)->where('emoji', $emoji)->first();

        if ($existing) {
            $existing->delete();
        } else {
            MessageReaction::create([
                'message_id' => $message->id,
                'employee_id' => $employee->id,
                'emoji' => $emoji,
            ]);
        }

        return $this->reactionSummary($message->id);
    }

    public function reactionSummary(int $messageId): array
    {
        return MessageReaction::where('message_id', $messageId)
            ->select('emoji', DB::raw('count(*) as count'))
            ->groupBy('emoji')->pluck('count', 'emoji')->all();
    }

    /** Mark every message in the conversation read for this member. */
    public function markRead(Conversation $conversation, ?EmployeeProfile $employee = null): void
    {
        $employee = $employee ?? request()->user()?->employeeProfile;
        if (! $employee) {
            return;
        }

        $newReadMessageIds = DB::transaction(function () use ($conversation, $employee) {
            $member = ConversationMember::where('conversation_id', $conversation->id)
                ->where('employee_id', $employee->id)->first();
            if (! $member) {
                return [];
            }

            $messageIds = Message::where('conversation_id', $conversation->id)
                ->where('sender_id', '!=', $employee->id)
                ->whereNull('deleted_at')->pluck('id');

            $existing = MessageRead::where('employee_id', $employee->id)
                ->whereIn('message_id', $messageIds)->pluck('message_id');
            $newMessageIds = $messageIds->diff($existing);
            $now = now();
            foreach ($newMessageIds as $messageId) {
                MessageRead::create(['message_id' => $messageId, 'employee_id' => $employee->id, 'read_at' => $now]);
            }
            $member->update(['last_read_at' => $now]);

            return $newMessageIds->map(fn ($id) => (int) $id)->all();
        });

        if ($newReadMessageIds !== []) {
            ConversationChanged::dispatch(
                $conversation->id,
                'messages.read',
                $employee->id,
                messageIds: $newReadMessageIds
            );
        }
    }

    public function unreadCount(Conversation $conversation, EmployeeProfile $employee): int
    {
        $member = $conversation->members->firstWhere('employee_id', $employee->id);

        return Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $employee->id)
            ->whereNull('deleted_at')
            ->when($member?->last_read_at, fn ($q, $at) => $q->where('created_at', '>', $at))
            ->count();
    }

    private function storeAttachment(Message $message, int $employeeId, UploadedFile $file): void
    {
        $path = $file->store('message-attachments', 'local');
        MessageAttachment::create([
            'message_id' => $message->id,
            'uploaded_by' => $employeeId,
            'file_name' => $file->getClientOriginalName(),
            'disk' => 'local',
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ]);
    }

    public function attachmentFile(MessageAttachment $attachment)
    {
        return Storage::disk($attachment->disk ?? 'local')->exists($attachment->path)
            ? Storage::disk($attachment->disk ?? 'local')->path($attachment->path)
            : null;
    }

    private function notifyMembers(Conversation $conversation, EmployeeProfile $sender, Message $message): void
    {
        $conversation->loadMissing('members.employee.user');
        $senderName = $sender->name ?? 'A teammate';
        $convName = $conversation->name ?: 'direct message';

        foreach ($conversation->members as $member) {
            if ($member->employee_id === $sender->id) {
                continue;
            }
            $user = $member->employee?->user;
            if (! $user) {
                continue;
            }
            $user->notify(new WorkNotification(
                'New message',
                $senderName.' sent a message in '.$convName.'.',
                '/messages?channel='.$conversation->id
            ));
        }
    }
}
