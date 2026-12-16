<?php

namespace App\Models\FileManagement;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FolderPermission extends Model
{
    protected $table = 'folder_permissions';
    protected $fillable = ['folder_id', 'user_id', 'role_id', 'granted_by'];

    public function folder(): BelongsTo { return $this->belongsTo(Folder::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function granter(): BelongsTo { return $this->belongsTo(User::class, 'granted_by'); }
}
