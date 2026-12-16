<?php

namespace App\Models\FileManagement;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileSecurityLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'file_security_logs';
    protected $fillable = ['user_id', 'folder_id', 'file_id', 'action', 'status', 'ip_address', 'user_agent', 'meta'];
    protected $casts = ['meta' => 'array'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function folder(): BelongsTo { return $this->belongsTo(Folder::class); }
    public function file(): BelongsTo { return $this->belongsTo(File::class); }

    public static function record(string $action, ?int $folderId = null, ?int $fileId = null, string $status = 'success', ?array $meta = null): void
    {
        $request = request();
        static::create([
            'user_id' => auth()->id(),
            'folder_id' => $folderId,
            'file_id' => $fileId,
            'action' => $action,
            'status' => $status,
            'ip_address' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 255),
            'meta' => $meta,
        ]);
    }
}
