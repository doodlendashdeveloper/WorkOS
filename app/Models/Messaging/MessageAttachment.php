<?php

namespace App\Models\Messaging;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageAttachment extends Model
{
    protected $fillable = ['message_id', 'uploaded_by', 'file_name', 'disk', 'path', 'mime_type', 'size_bytes'];

    public function isInlineImage(): bool
    {
        return in_array(strtolower((string) $this->mime_type), [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ], true);
    }

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'uploaded_by');
    }
}
