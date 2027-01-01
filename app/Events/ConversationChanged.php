<?php

namespace App\Events;

use App\Models\Messaging\ConversationMember;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConversationChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $conversationId,
        public string $change,
        public ?int $actorEmployeeId = null,
        public int|string|null $messageId = null,
        public array $messageIds = [],
    ) {}

    public function broadcastOn(): array
    {
        return ConversationMember::where('conversation_id', $this->conversationId)
            ->pluck('employee_id')
            ->map(fn ($employeeId) => new PrivateChannel('user.'.$employeeId))
            ->all();
    }

    public function broadcastAs(): string
    {
        return 'chat.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'conversationId' => $this->conversationId,
            'change' => $this->change,
            'actorEmployeeId' => $this->actorEmployeeId,
            'messageId' => $this->messageId,
            'messageIds' => $this->messageIds,
        ];
    }

    public function broadcastWhen(): bool
    {
        return config('broadcasting.default') === 'reverb'
            && filled(config('broadcasting.connections.reverb.key'))
            && filled(config('broadcasting.connections.reverb.secret'))
            && filled(config('broadcasting.connections.reverb.app_id'));
    }
}
