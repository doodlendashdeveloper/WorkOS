<?php

namespace App\Models\Messaging;

use App\Models\Organization\EmployeeProfile;
use App\Support\MessageContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use SoftDeletes;

    protected $fillable = ['conversation_id', 'sender_id', 'parent_id', 'body', 'is_edited', 'is_pinned', 'edited_at'];

    protected function casts(): array
    {
        return [
            'is_edited' => 'boolean',
            'is_pinned' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    public function setBodyAttribute(string $value): void
    {
        $this->attributes['body'] = app(MessageContent::class)->sanitize($value);
    }

    public function safeBody(): string
    {
        return app(MessageContent::class)->sanitize($this->body);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'sender_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(MessageRead::class);
    }
}
