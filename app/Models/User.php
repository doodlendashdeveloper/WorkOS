<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Organization\EmployeeProfile;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    public function notificationPreferences()
    {
        return $this->hasMany(\App\Models\User\NotificationPreference::class);
    }

    public function securityLogs()
    {
        return $this->hasMany(\App\Models\User\SecurityLog::class)->latest('created_at');
    }

    public function twoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    public function notificationPrefEnabled(?string $eventKey, string $channel, bool $default = true): bool
    {
        if ($eventKey !== null) {
            $specific = $this->notificationPreferences()
                ->where('channel', $channel)->where('event_key', $eventKey)->value('is_enabled');
            if ($specific !== null) return (bool) $specific;
        }
        $global = $this->notificationPreferences()
            ->where('channel', $channel)->whereNull('event_key')->value('is_enabled');

        return $global !== null ? (bool) $global : $default;
    }
}
