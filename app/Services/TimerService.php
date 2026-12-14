<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\Tasks\Task;
use App\Models\TimeTracking\TaskTimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TimerService
{
    private const SESSION_KEY = 'workos_timer';

    /** Raw session state (snake_case keys). */
    private function raw(User $user): array
    {
        return session(self::SESSION_KEY, []);
    }

    /** Current timer state shaped for the topbar widget. */
    public function state(User $user): array
    {
        $timer = $this->raw($user);

        return [
            'isRunning' => (bool) ($timer['is_running'] ?? false),
            'startedAt' => $timer['started_at'] ?? null,
            'accumulatedSeconds' => (int) ($timer['accumulated_seconds'] ?? 0),
            'taskId' => $timer['task_id'] ?? null,
            'description' => $timer['description'] ?? '',
        ];
    }

    public function seconds(User $user): int
    {
        $timer = $this->raw($user);
        $elapsed = ($timer['is_running'] ?? false) && isset($timer['started_at'])
            ? (int) floor((now()->getTimestampMs() - $timer['started_at']) / 1000)
            : 0;

        return (int) ($timer['accumulated_seconds'] ?? 0) + max(0, $elapsed);
    }

    public function start(User $user, ?int $taskId, ?string $description): array
    {
        $timer = $this->raw($user);

        if ($taskId) {
            $timer['task_id'] = $taskId;
        }
        if ($description !== null) {
            $timer['description'] = $description;
        }

        if (! ($timer['is_running'] ?? false)) {
            if ((int) ($timer['accumulated_seconds'] ?? 0) === 0 && ! isset($timer['task_id'])) {
                $timer = ['task_id' => null, 'description' => '', 'accumulated_seconds' => 0];
            }
            $timer['is_running'] = true;
            $timer['started_at'] = now()->getTimestampMs();
        }

        session([self::SESSION_KEY => $timer]);

        return $this->state($user);
    }

    public function pause(User $user): array
    {
        $timer = $this->raw($user);

        if ($timer['is_running'] ?? false) {
            $timer['accumulated_seconds'] = $this->seconds($user);
            $timer['is_running'] = false;
            $timer['started_at'] = null;
            session([self::SESSION_KEY => $timer]);
        }

        return $this->state($user);
    }

    public function stop(User $user): array
    {
        $totalSeconds = $this->seconds($user);
        $timer = $this->raw($user);

        if ($totalSeconds > 0) {
            $task = isset($timer['task_id']) ? Task::find($timer['task_id']) : Task::latest()->first();

            if ($task) {
                $profile = $user->employeeProfile;
                $endedAt = now();

                TaskTimeEntry::create([
                    'employee_id' => $profile?->id,
                    'task_id' => $task->id,
                    'project_id' => $task->project_id,
                    'description' => ($timer['description'] ?? '') !== ''
                        ? $timer['description']
                        : 'Tracked session on '.$task->reference,
                    'started_at' => $endedAt->copy()->subSeconds($totalSeconds),
                    'ended_at' => $endedAt,
                    'duration_seconds' => $totalSeconds,
                    'is_manual' => false,
                    'source' => 'timer',
                ]);

                ActivityLog::create([
                    'actor_id' => $user->id,
                    'event_type' => 'time.logged',
                    'subject_type' => Task::class,
                    'subject_id' => $task->id,
                    'description' => 'Stopped timer and logged '.ceil($totalSeconds / 60).'m on '.$task->reference,
                    'ip_address' => request()->ip(),
                    'created_at' => now(),
                ]);
            }
        }

        session()->forget(self::SESSION_KEY);

        return ['loggedSeconds' => $totalSeconds];
    }
}
