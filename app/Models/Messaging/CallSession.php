<?php

namespace App\Models\Messaging;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CallSession extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'conversation_id', 'caller_employee_id', 'room_name', 'call_type', 'status', 'end_reason', 'ended_at', 'connected_at',
    ];

    protected function casts(): array
    {
        return ['ended_at' => 'datetime', 'connected_at' => 'datetime'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function caller(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'caller_employee_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(CallSessionParticipant::class);
    }
}
