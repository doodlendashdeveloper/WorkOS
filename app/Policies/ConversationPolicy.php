<?php

namespace App\Policies;

use App\Models\Messaging\Conversation;
use App\Models\User;
use App\Services\ConversationService;

class ConversationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('messages.view');
    }

    public function view(User $user, Conversation $conversation): bool
    {
        return $user->can('messages.view')
            && app(ConversationService::class)->isMember($conversation, $user);
    }

    public function create(User $user): bool
    {
        return $user->can('messages.send');
    }

    public function createGroup(User $user): bool
    {
        return $user->can('messages.create-group');
    }

    /** Group settings / membership management. */
    public function manage(User $user, Conversation $conversation): bool
    {
        if (! $this->view($user, $conversation)) {
            return false;
        }
        $member = app(ConversationService::class)->memberOf($conversation, $user);

        return $member?->role === 'admin' || $user->can('messages.manage-group');
    }

    public function manageMembers(User $user, Conversation $conversation): bool
    {
        if (! $this->view($user, $conversation)) {
            return false;
        }
        $member = app(ConversationService::class)->memberOf($conversation, $user);

        return $member?->role === 'admin'
            || $user->can('messages.manage-members')
            || $user->can('messages.manage-group');
    }
}
