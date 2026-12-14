<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Console\Command;

class SyncEmployeeProfilesCommand extends Command
{
    protected $signature = 'workos:sync-employee-profiles {--all : Include inactive users}';

    protected $description = 'Backfill employee_profiles for user accounts that lack one';

    public function handle(EmployeeService $employees): int
    {
        $query = User::whereDoesntHave('employeeProfile');
        if (! $this->option('all')) {
            $query->where('is_active', true);
        }

        $created = 0;
        foreach ($query->get() as $user) {
            $employees->ensureProfileForUser($user);
            $created++;
            $this->line("Profile created for {$user->email}");
        }

        $this->info("Done — {$created} profile(s) created.");

        return self::SUCCESS;
    }
}
