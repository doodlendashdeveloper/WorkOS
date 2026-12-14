<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmployeeService
{
    /** Statuses that block application login. */
    private const LOGIN_BLOCKING = ['inactive', 'terminated'];

    public function nextEmployeeCode(): string
    {
        $max = EmployeeProfile::max('id') ?? 0;

        return 'EMP-'.str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create a User account + EmployeeProfile in one transaction.
     * Every employee_profiles.user_id is a required FK, so an account is
     * always created. The Employee role is assigned; privileged roles are
     * never granted here.
     */
    public function create(array $data, User $actor): EmployeeProfile
    {
        return DB::transaction(function () use ($data, $actor) {
            $password = $data['password'] ?? null;
            $needsReset = blank($password);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $password ? Hash::make($password) : Hash::make(Str::random(40)),
                'is_active' => $data['employment_status'] === 'active',
            ]);
            $user->assignRole('Employee');

            if ($needsReset) {
                Password::sendResetLink(['email' => $user->email]);
            }

            $profile = EmployeeProfile::create($this->profileAttributes($data) + [
                'user_id' => $user->id,
                'employee_code' => $this->nextEmployeeCode(),
            ]);

            $this->syncTeam($profile, $data['team_id'] ?? null);
            $this->storeImage($profile, $data['profile_image'] ?? null);
            $this->log($actor, 'employee.created', $profile, 'Created employee '.$profile->employee_code);

            return $profile->fresh(['user', 'department', 'designation', 'team', 'reportingManager', 'workSchedule']);
        });
    }

    public function update(EmployeeProfile $employee, array $data, User $actor): EmployeeProfile
    {
        return DB::transaction(function () use ($employee, $data, $actor) {
            $user = $employee->user;
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);
            if (! blank($data['password'] ?? null)) {
                $user->password = Hash::make($data['password']);
            }
            $user->is_active = ! in_array($data['employment_status'], self::LOGIN_BLOCKING, true);
            $user->save();

            $employee->fill($this->profileAttributes($data));
            $employee->save();

            $this->syncTeam($employee, $data['team_id'] ?? null);

            if (! empty($data['remove_image'])) {
                $this->deleteImage($employee);
            } elseif (! empty($data['profile_image'])) {
                $this->storeImage($employee, $data['profile_image']);
            }

            $changed = collect(['department_id', 'team_id', 'reporting_manager_id', 'employment_status'])
                ->filter(fn ($f) => $employee->wasChanged($f))
                ->keys()->implode(', ');

            $this->log($actor, 'employee.updated', $employee,
                'Updated employee '.$employee->employee_code.($changed ? " (changed: {$changed})" : ''));

            return $employee->fresh(['user', 'department', 'designation', 'team', 'reportingManager', 'workSchedule']);
        });
    }

    /**
     * Ensure a User account has an EmployeeProfile. Collaboration modules
     * (notes, messages, calendar) key off employee_profiles, so accounts
     * created outside Employee Management (e.g. the Super Admin bootstrap)
     * get a minimal profile on demand. Idempotent.
     */
    public function ensureProfileForUser(User $user): EmployeeProfile
    {
        return $user->employeeProfile ?? EmployeeProfile::create([
            'user_id' => $user->id,
            'employee_code' => $this->nextEmployeeCode(),
            'employment_status' => 'active',
        ]);
    }

    /** Change employment status; keeps user account + history intact. */
    public function updateStatus(EmployeeProfile $employee, string $status, User $actor): EmployeeProfile
    {
        return DB::transaction(function () use ($employee, $status, $actor) {
            $employee->employment_status = $status;
            $employee->save();

            $employee->user?->forceFill([
                'is_active' => ! in_array($status, self::LOGIN_BLOCKING, true),
            ])->save();

            $this->log($actor, 'employee.status_changed', $employee,
                "Status changed to {$status} for {$employee->employee_code}");

            return $employee;
        });
    }

    private function profileAttributes(array $data): array
    {
        $emergency = array_filter([
            'name' => $data['emergency_name'] ?? null,
            'phone' => $data['emergency_phone'] ?? null,
            'relationship' => $data['emergency_relationship'] ?? null,
        ]);

        return [
            'phone' => $data['phone'] ?? null,
            'department_id' => $data['department_id'],
            'designation_id' => $data['designation_id'] ?? null,
            'team_id' => $data['team_id'] ?? null,
            'reporting_manager_id' => $data['reporting_manager_id'] ?? null,
            'work_schedule_id' => $data['work_schedule_id'] ?? null,
            'joining_date' => $data['joining_date'] ?? null,
            'employment_status' => $data['employment_status'],
            'skills' => $this->parseSkills($data['skills'] ?? null),
            'emergency_contact' => $emergency ?: null,
        ];
    }

    private function parseSkills(?string $skills): ?array
    {
        if (blank($skills)) {
            return null;
        }

        return collect(explode(',', $skills))
            ->map(fn ($s) => trim($s))
            ->filter()
            ->values()
            ->all();
    }

    /** Keep team_members pivot in sync with the primary team_id. */
    private function syncTeam(EmployeeProfile $employee, ?int $teamId): void
    {
        $employee->teamMemberships()->delete();
        if ($teamId) {
            $employee->teamMemberships()->create([
                'team_id' => $teamId,
                'role' => 'member',
                'joined_at' => now(),
            ]);
        }
    }

    private function storeImage(EmployeeProfile $employee, ?UploadedFile $file): void
    {
        if (! $file) {
            return;
        }

        $this->deleteImage($employee);
        $path = $file->store('profile-images', 'public');
        $employee->profile_image = $path;
        $employee->save();
    }

    private function deleteImage(EmployeeProfile $employee): void
    {
        if ($employee->profile_image) {
            Storage::disk('public')->delete($employee->profile_image);
            $employee->profile_image = null;
            $employee->save();
        }
    }

    public function imageUrl(EmployeeProfile $employee): string
    {
        return $employee->profile_image
            ? Storage::disk('public')->url($employee->profile_image)
            : '';
    }

    private function log(User $actor, string $event, EmployeeProfile $employee, string $description): void
    {
        ActivityLog::create([
            'actor_id' => $actor->id,
            'event_type' => $event,
            'subject_type' => EmployeeProfile::class,
            'subject_id' => $employee->id,
            'description' => $description,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
