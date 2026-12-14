<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Bootstrap the initial Super Admin account.
     *
     * Credentials come from env (ADMIN_EMAIL / ADMIN_PASSWORD) so nothing
     * sensitive is committed. Existing accounts keep their password —
     * only the Super Admin role is (re)assigned.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@workos.local');
        $password = env('ADMIN_PASSWORD');

        $user = User::where('email', $email)->first();

        if (! $user) {
            if (! $password) {
                $this->command?->warn("ADMIN_PASSWORD not set — skipping Super Admin creation for {$email}. Set ADMIN_EMAIL/ADMIN_PASSWORD in .env or use: php artisan workos:make-admin {$email}");

                return;
            }

            $user = User::create([
                'name' => env('ADMIN_NAME', 'Administrator'),
                'email' => $email,
                'password' => Hash::make($password),
                'is_active' => true,
            ]);
        }

        $user->forceFill(['is_active' => true])->save();
        $user->syncRoles(['Super Admin']);
        app(\App\Services\EmployeeService::class)->ensureProfileForUser($user);

        $this->command?->info("Super Admin ready: {$email}");
    }
}
