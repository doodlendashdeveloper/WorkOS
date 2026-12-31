<?php

use App\Models\Messaging\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversation.{conversation}', function (User $user, Conversation $conversation): bool {
    $employeeId = $user->employeeProfile?->id;

    return $employeeId !== null
        && $conversation->members()->where('employee_id', $employeeId)->exists();
});

Broadcast::channel('user.{employee}', function (User $user, string $employee): bool {
    return (int) ($user->employeeProfile?->id ?? 0) === (int) $employee;
});
