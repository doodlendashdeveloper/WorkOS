<?php

namespace App\Policies;

use App\Models\Calendar\CalendarEvent;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use App\Services\CalendarService;

class CalendarEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('calendar.view');
    }

    public function view(User $user, CalendarEvent $event): bool
    {
        return $user->can('calendar.view')
            && app(CalendarService::class)->canView($event, $user);
    }

    public function create(User $user): bool
    {
        return $user->can('calendar.create');
    }

    public function update(User $user, CalendarEvent $event): bool
    {
        return $this->view($user, $event)
            && app(CalendarService::class)->canModify($event, $user);
    }

    public function delete(User $user, CalendarEvent $event): bool
    {
        return $this->view($user, $event)
            && app(CalendarService::class)->canDelete($event, $user);
    }
}
