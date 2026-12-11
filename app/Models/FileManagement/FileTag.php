<?php

namespace App\Models\FileManagement;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileTag extends Model
{
    protected $fillable = ['name', 'color'];

    public function files()
    {
        return $this->belongsToMany(File::class, 'file_tag')->withTimestamps();
    }
}
