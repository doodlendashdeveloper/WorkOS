<?php

namespace App\Policies;

use App\Models\Messaging\Message;
use App\Models\User;
use App\Services\ConversationService;

class MessagePolicy
{
    private function member(User $user, Message $message): bool
    {
        return $user->can('messages.view')
            && app(ConversationService::class)->isMember($message->conversation, $user);
    }

    public function view(User $user, Message $message): bool
    {
        return $this->member($user, $message);
    }

    public function create(User $user, Message $message): bool
    {
        // Creating inside an existing conversation = membership + send permission.
        return $user->can('messages.send') && $this->member($user, $message);
    }

    private function isSender(User $user, Message $message): bool
    {
        return $user->employeeProfile?->id === $message->sender_id;
    }

    public function update(User $user, Message $message): bool
    {
        return $this->member($user, $message)
            && $this->isSender($user, $message)
            && $user->can('messages.edit-own')
            && ! $message->deleted_at;
    }

    public function delete(User $user, Message $message): bool
    {
        if ($this->isSender($user, $message) && $user->can('messages.delete-own')) {
            return true;
        }

        // Group admins / managers may moderate.
        return $this->member($user, $message)
            && ($user->can('messages.manage-group') || $user->can('messages.manage-members'));
    }

    public function react(User $user, Message $message): bool
    {
        return $this->member($user, $message) && $user->can('messages.add-reactions');
    }

    public function reply(User $user, Message $message): bool
    {
        return $user->can('messages.send') && $this->member($user, $message);
    }
}
