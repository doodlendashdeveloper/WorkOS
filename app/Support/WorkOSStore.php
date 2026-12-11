<?php

namespace App\Support;

class WorkOSStore
{
    private const RUNTIME_FILE = 'workos/store.json';

    private const SEED_FILE = 'database/data/workos-store.seed.json';

    public array $data = [];

    public function __construct()
    {
        $path = storage_path('app/'.self::RUNTIME_FILE);

        if (! is_file($path) && is_file(base_path(self::SEED_FILE))) {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            copy(base_path(self::SEED_FILE), $path);
        }

        $this->data = is_file($path)
            ? (json_decode((string) file_get_contents($path), true) ?: [])
            : [];
    }

    public function save(): void
    {
        file_put_contents(
            storage_path('app/'.self::RUNTIME_FILE),
            json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    public function currentUser(): ?array
    {
        return $this->employee($this->data['currentUserId'] ?? null)
            ?? ($this->data['employees'][0] ?? null);
    }

    public function employee(?string $id): ?array
    {
        foreach ($this->data['employees'] ?? [] as $employee) {
            if (($employee['id'] ?? null) === $id) {
                return $employee;
            }
        }

        return null;
    }

    public function project(?string $id): ?array
    {
        foreach ($this->data['projects'] ?? [] as $project) {
            if (($project['id'] ?? null) === $id) {
                return $project;
            }
        }

        return null;
    }

    /**
     * Find a record by id inside a top-level collection, returned by reference
     * so callers can mutate it in place before save().
     */
    public function &findRef(string $collection, ?string $id): mixed
    {
        foreach ($this->data[$collection] ?? [] as &$item) {
            if (($item['id'] ?? null) === $id) {
                return $item;
            }
        }
        unset($item);
        $null = null;

        return $null;
    }

    public function canAccess(string $permission): bool
    {
        $user = $this->currentUser();
        if (! $user) {
            return false;
        }
        if (($user['role'] ?? null) === 'Admin') {
            return true;
        }
        if (($user['role'] ?? null) === 'Manager') {
            return in_array($permission, ['approve_requests', 'manage_projects', 'manage_kpis', 'view_reports'], true);
        }

        return $permission === 'view_workspace';
    }

    public function logActivity(?string $actorId, string $action, string $moduleName): void
    {
        array_unshift($this->data['activityLogs'], [
            'id' => 'log-'.(int) (microtime(true) * 1000),
            'actorId' => $actorId ?: ($this->data['currentUserId'] ?? null),
            'action' => $action,
            'module' => $moduleName,
            'ip' => '10.24.1.5',
            'timestamp' => now()->format('Y-m-d H:i'),
        ]);

        $this->data['activityLogs'] = array_slice($this->data['activityLogs'], 0, 60);
    }

    public function activeTimerSeconds(): int
    {
        $timer = $this->data['activeTimer'] ?? [];
        $seconds = (int) ($timer['accumulatedSeconds'] ?? 0);

        if (! empty($timer['isRunning']) && ! empty($timer['startedAt'])) {
            $elapsed = intdiv((int) (microtime(true) * 1000) - (int) $timer['startedAt'], 1000);
            $seconds += max(0, $elapsed);
        }

        return $seconds;
    }

    public function today(): string
    {
        return now()->toDateString();
    }
}
