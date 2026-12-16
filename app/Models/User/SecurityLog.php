<?php

namespace App\Models\User;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'user_security_logs';
    protected $fillable = ['user_id', 'event', 'description', 'ip_address', 'user_agent', 'meta'];
    protected $casts = ['meta' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $event, ?string $description = null, ?array $meta = null): void
    {
        $request = request();
        static::create([
            'user_id' => auth()->id(),
            'event' => $event,
            'description' => $description,
            'ip_address' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 255),
            'meta' => $meta,
        ]);
    }
}
