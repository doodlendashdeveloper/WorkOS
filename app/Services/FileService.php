<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\FileManagement\File;
use App\Models\FileManagement\FileActivity;
use App\Models\FileManagement\FileVersion;
use App\Models\FileManagement\Folder;
use App\Models\User;
use App\Services\FileSecurity\SecureFileEncryptionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileService
{
    public function __construct(private SecureFileEncryptionService $encryption) {}

    /**
     * Store an uploaded document (or a metadata placeholder when no binary
     * is supplied) and record version 1.
     */
    public function upload(array $data, ?UploadedFile $binary, User $actor): File
    {
        return DB::transaction(function () use ($data, $binary, $actor) {
            $profile = $actor->employeeProfile;
            $folder = isset($data['folder_id']) ? Folder::find($data['folder_id']) : null;

            if ($binary) {
                $encrypt = !empty($data['encrypt']) && $this->encryption->isConfigured();
                if ($encrypt) {
                    // Store plaintext temporarily, encrypt to private disk, then remove temp.
                    $tmp = $binary->store('files/tmp', 'local');
                    $plainPath = Storage::disk('local')->path($tmp);
                    $encRel = 'files/'.Str::uuid()->toString().'.woe1';
                    $encAbs = Storage::disk(config('file-security.disk'))->path($encRel);
                    @mkdir(dirname($encAbs), 0755, true);
                    $this->encryption->encryptFile($plainPath, $encAbs);
                    Storage::disk('local')->delete($tmp);
                    $path = $encRel;
                    $disk = config('file-security.disk');
                } else {
                    $path = $binary->store('files', 'local');
                    $disk = 'local';
                }
                $size = $binary->getSize() ?: 0;
                $mime = $binary->getMimeType();
            } else {
                $path = 'virtual/'.Str::uuid()->toString();
                $disk = 'local';
                $size = 0;
                $mime = null;
            }

            $file = File::create([
                'folder_id' => $folder?->id,
                'project_id' => $data['project_id'] ?? null,
                'name' => $data['name'],
                'disk' => $disk,
                'path' => $path,
                'mime_type' => $mime,
                'size_bytes' => $size,
                'uploaded_by' => $profile?->id,
                'visibility' => $this->normalizeVisibility($data['visibility'] ?? $data['sharing'] ?? 'private'),
                'current_version' => 1,
                'description' => $data['description'] ?? null,
                'is_encrypted' => $encrypt ?? false,
                'encryption_algorithm' => ($encrypt ?? false) ? 'AES-256-GCM' : null,
                'encryption_key_id' => ($encrypt ?? false) ? $this->encryption->keyId() : null,
                'encrypted_by' => ($encrypt ?? false) ? $actor->id : null,
                'encrypted_at' => ($encrypt ?? false) ? now() : null,
            ]);

            FileVersion::create([
                'file_id' => $file->id,
                'version_number' => 1,
                'disk' => $disk,
                'path' => $path,
                'size_bytes' => $size,
                'uploaded_by' => $profile?->id,
                'created_at' => now(),
            ]);

            FileActivity::create([
                'file_id' => $file->id,
                'actor_id' => $profile?->id,
                'action' => 'uploaded',
                'metadata' => ['name' => $file->name, 'size_bytes' => $size],
                'created_at' => now(),
            ]);

            ActivityLog::create([
                'actor_id' => $actor->id,
                'event_type' => 'file.uploaded',
                'subject_type' => File::class,
                'subject_id' => $file->id,
                'description' => 'Uploaded file '.$file->name,
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $file;
        });
    }

    public function createFolder(array $data, User $actor): Folder
    {
        $parent = isset($data['parent_id']) ? Folder::find($data['parent_id']) : null;

        return Folder::create([
            'parent_id' => $parent?->id,
            'name' => $data['name'],
            'path' => trim(($parent?->path ?? '').'/'.$data['name'], '/'),
            'owner_id' => $actor->employeeProfile?->id,
            'visibility' => $this->normalizeVisibility($data['visibility'] ?? 'private'),
        ]);
    }

    public function delete(File $file, User $actor): void
    {
        DB::transaction(function () use ($file, $actor) {
            if ($file->path && ! str_starts_with($file->path, 'virtual/')) {
                Storage::disk($file->disk ?: 'local')->delete($file->path);
            }
            $file->versions()->each(function (FileVersion $v) {
                if (! str_starts_with($v->path, 'virtual/')) {
                    Storage::disk($v->disk ?: 'local')->delete($v->path);
                }
            });
            $file->delete();

            ActivityLog::create([
                'actor_id' => $actor->id,
                'event_type' => 'file.deleted',
                'subject_type' => File::class,
                'subject_id' => $file->id,
                'description' => 'Deleted file '.$file->name,
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);
        });
    }

    public function humanSize(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 KB';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));

        return round($bytes / (1024 ** $i), $i === 0 ? 0 : 1).' '.$units[min($i, 3)];
    }

    private function normalizeVisibility(string $value): string
    {
        return match (mb_strtolower($value)) {
            'public' => 'public',
            'team', 'shared' => 'team',
            default => 'private',
        };
    }
}
