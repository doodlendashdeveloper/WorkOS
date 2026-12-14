<?php

namespace App\Console\Commands;

use App\Models\Calendar\EventReminder;
use App\Notifications\WorkNotification;
use Illuminate\Console\Command;

class SendCalendarReminders extends Command
{
    protected $signature = 'calendar:send-reminders';

    protected $description = 'Dispatch due calendar event reminders to participants';

    public function handle(): int
    {
        $due = EventReminder::with(['event', 'employee.user'])
            ->whereNull('sent_at')
            ->where('remind_at', '<=', now())
            ->whereHas('event', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->limit(200)
            ->get();

        foreach ($due as $reminder) {
            $user = $reminder->employee?->user;
            $event = $reminder->event;
            if ($user && $event) {
                $user->notify(new WorkNotification(
                    'Event reminder',
                    '"'.$event->title.'" starts '.($event->start_at?->format('M j, g:i A') ?? 'soon').'.',
                    '/calendar?view=day&date='.$event->start_at?->toDateString()
                ));
            }
            // Mark sent even without a user account so it is not retried forever.
            $reminder->update(['sent_at' => now()]);
        }

        $this->info('Dispatched '.$due->count().' reminder(s).');

        return self::SUCCESS;
    }
}
