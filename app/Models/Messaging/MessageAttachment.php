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

    public function isInlineAudio(): bool
    {
        $mimeType = strtolower((string) $this->mime_type);
        $extension = strtolower(pathinfo((string) $this->file_name, PATHINFO_EXTENSION));

        return in_array($mimeType, [
            'audio/webm',
            'video/webm',
            'audio/ogg',
            'application/ogg',
            'audio/mp4',
            'audio/x-m4a',
            'audio/mpeg',
            'audio/wav',
            'audio/x-wav',
        ], true) || in_array($extension, ['webm', 'ogg', 'mp3', 'm4a', 'wav'], true);
    }

    public function inlineAudioMimeType(): string
    {
        return match (strtolower(pathinfo((string) $this->file_name, PATHINFO_EXTENSION))) {
            'webm' => 'audio/webm',
            'ogg' => 'audio/ogg',
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'wav' => 'audio/wav',
            default => strtolower((string) $this->mime_type),
        };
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
