<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    /** Metadata keys that must never be persisted (secrets/tokens). */
    private const SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'current_password', 'token',
        'api_key', 'secret', 'two_factor_secret', 'two_factor_recovery_codes',
        'remember_token', 'pin', 'otp',
    ];

    /**
     * Record an auditable action. All writes go through here so IP, actor
     * resolution, module tagging, and sensitive-data scrubbing stay consistent.
     */
    public function record(
        string $eventType,
        ?Model $subject = null,
        ?string $description = null,
        array $metadata = [],
        ?User $actor = null,
    ): ActivityLog {
        $actor = $actor ?: Auth::user();
        $profile = $actor?->employeeProfile;

        return ActivityLog::create([
            'actor_id' => $profile?->id,
            'event_type' => $eventType,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'metadata' => $this->scrub($metadata) ?: null,
            'ip_address' => $this->clientIp(),
            'created_at' => now(),
        ]);
    }

    /** Convenience wrapper using an explicit request context. */
    public function recordFor(Request $request, string $eventType, ?Model $subject = null, ?string $description = null, array $metadata = []): ActivityLog
    {
        $log = $this->record($eventType, $subject, $description, $metadata);
        $log->forceFill(['ip_address' => $request->ip()])->save();

        return $log;
    }

    /** Derive a human module name from an event_type like "task.status_changed". */
    public function moduleOf(string $eventType): string
    {
        $map = [
            'auth' => 'Authentication', 'user' => 'Administration', 'role' => 'Administration',
            'permission' => 'Administration', 'employee' => 'Employees', 'department' => 'Organization',
            'task' => 'Tasks', 'kanban' => 'Kanban', 'project' => 'Projects', 'milestone' => 'Projects',
            'attendance' => 'Attendance', 'time' => 'Time Tracking', 'leave' => 'Attendance',
            'file' => 'File Manager', 'folder' => 'File Manager', 'kpi' => 'Performance',
            'review' => 'Performance', 'message' => 'Messages', 'note' => 'Notes',
            'calendar' => 'Calendar', 'notification' => 'Administration', 'setting' => 'Administration',
            'team' => 'Organization', 'report' => 'Reports',
        ];

        $prefix = strtolower(strtok($eventType, '.'));

        return $map[$prefix] ?? 'General';
    }

    /** Recursively strip sensitive keys from metadata. */
    private function scrub(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = $this->scrub($value);
            }
        }

        return $data;
    }

    private function clientIp(): ?string
    {
        try {
            return app('request')->ip();
        } catch (\Throwable) {
            return null;
        }
    }
}
