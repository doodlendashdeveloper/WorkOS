<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class MakeAdminCommand extends Command
{
    protected $signature = 'workos:make-admin
                            {email : Account email address}
                            {--name= : Display name (defaults to email)}
                            {--password= : Password (prefer WORKOS_ADMIN_PASSWORD env or prompt)}';

    protected $description = 'Create or promote a Super Admin account (idempotent bootstrap).';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));

        $password = $this->option('password')
            ?? env('WORKOS_ADMIN_PASSWORD')
            ?? $this->secret('Password');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email'], 'password' => ['required', 'min:8']]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (! Role::where('name', 'Super Admin')->where('guard_name', 'web')->exists()) {
            $this->error('Super Admin role missing — run: php artisan db:seed --class=RolesAndPermissionsSeeder');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name' => $this->option('name') ?: $email,
                'email' => $email,
                'password' => Hash::make($password),
                'is_active' => true,
            ]);
            $this->info("Created user {$email}");
        } else {
            $user->forceFill(['is_active' => true])->save();
            $this->info("Existing user {$email} reactivated");
        }

        $user->syncRoles(['Super Admin']);
        app(\App\Services\EmployeeService::class)->ensureProfileForUser($user);
        $this->info("Granted Super Admin role to {$email}");

        return self::SUCCESS;
    }
}
