<?php

namespace App\Http\Controllers;

use App\Models\FileManagement\File;
use App\Models\FileManagement\FileSecurityLog;
use App\Models\FileManagement\Folder;
use App\Models\FileManagement\FolderPermission;
use App\Models\Projects\Project;
use App\Services\FileSecurity\FolderSecurityService;
use App\Services\FileSecurity\SecureFileEncryptionService;
use App\Services\FileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function __construct(
        private FileService $files,
        private FolderSecurityService $vault,
        private SecureFileEncryptionService $encryption,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', File::class);

        $folderParam = $request->query('folder', 'root');
        $activeFolder = $folderParam !== 'root' ? Folder::find($folderParam) : null;
        // Unknown folder ids fall back to root listing.
        $folderId = $activeFolder?->id;

        // Secure-folder gate: show PIN prompt instead of contents when vault access is missing.
        $vaultGate = null;
        if ($activeFolder && ($secure = $this->vault->requiresVault($activeFolder, $request->user()))) {
            $vaultGate = $secure;
            $files = collect();
            $folders = collect();
        } else {
            $section = $request->query('section', 'all');
            $query = File::query()
                ->with(['uploadedBy.user', 'folder', 'project:id,name'])
                ->when($folderParam === 'root', fn ($q) => $q->whereNull('folder_id'), fn ($q) => $q->where('folder_id', $folderId));

            $empId = $request->user()->employeeProfile?->id;
            match ($section) {
                'mine' => $query->where('uploaded_by', $empId),
                'secure' => $query->where('is_encrypted', true),
                'documents' => $query->whereNotNull('mime_type')
                    ->where('mime_type', 'not like', 'image/%')->where('mime_type', 'not like', 'video/%')
                    ->where('mime_type', 'not like', 'audio/%')->where('mime_type', 'not like', '%zip%')
                    ->where('mime_type', 'not like', '%rar%')->where('mime_type', 'not like', '%7z%'),
                'images' => $query->where('mime_type', 'like', 'image/%'),
                'videos' => $query->where('mime_type', 'like', 'video/%'),
                'audio' => $query->where('mime_type', 'like', 'audio/%'),
                'archives' => $query->where(function ($q) {
                    $q->where('mime_type', 'like', '%zip%')->orWhere('mime_type', 'like', '%rar%')
                      ->orWhere('mime_type', 'like', '%7z%')->orWhere('mime_type', 'like', '%gzip%');
                }),
                default => null,
            };

            if ($request->query('type') === 'encrypted') {
                $query->where('is_encrypted', true);
            }
            if ($q = trim((string) $request->query('q'))) {
                $query->where('name', 'like', "%{$q}%");
            }

            $files = $query->latest()->paginate(24)->withQueryString();
            // Folder cards = children of the active folder (root-level when at root).
            $folders = Folder::where('parent_id', $folderId)->withCount('files')->orderBy('name')->get();
        }
        $officeViewerUrls = [];
        foreach ($files as $file) {
            if ($this->canOpenInOfficeOnline($file)) {
                $sourceUrl = URL::temporarySignedRoute(
                    'files.office-source',
                    now()->addMinutes(10),
                    ['file' => $file]
                );
                $officeViewerUrls[$file->id] = 'https://view.officeapps.live.com/op/view.aspx?'.http_build_query([
                    'src' => $sourceUrl,
                ]);
            }
        }
        $viewMode = $request->query('view') === 'list' ? 'list' : 'grid';

        return view('files.index', [
            'title' => 'File Manager',
            'breadcrumbs' => [['label' => 'Work Management'], ['label' => 'File Manager']],
            'folders' => $folders ?? Folder::where('parent_id', $folderId)->withCount('files')->orderBy('name')->get(),
            'allFolders' => Folder::orderBy('name')->get(['id', 'name', 'parent_id', 'is_secure']),
            'files' => $files,
            'officeViewerUrls' => $officeViewerUrls,
            'activeFolderId' => $folderParam === 'root' ? 'root' : (string) ($activeFolder?->id ?? 'root'),
            'activeFolder' => $activeFolder,
            'vaultGate' => $vaultGate,
            'vaultLocked' => $vaultGate ? $this->vault->hasGrant($vaultGate, $request->user()) : false,
            'projects' => Project::orderBy('name')->visibleTo($request->user())->get(['id', 'name', 'code']),
            'q' => $request->query('q', ''),
            'section' => $request->query('section', 'all'),
            'typeFilter' => $request->query('type'),
            'stats' => [
                'files' => File::count(),
                'folders' => Folder::count(),
                'secure' => File::where('is_encrypted', true)->count() + Folder::where('is_secure', true)->count(),
                'size' => (int) File::sum('size_bytes'),
            ],
            'viewMode' => $viewMode,
            'encryptionConfigured' => $this->encryption->isConfigured(),
            'humanSize' => fn (int $bytes) => $this->files->humanSize($bytes),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', File::class);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:191'],
            'folder_id' => ['nullable', 'integer', 'exists:folders,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'visibility' => ['nullable', 'in:private,team,public'],
            'description' => ['nullable', 'string', 'max:2000'],
            'document' => ['nullable', 'file', 'max:20480'],
            'documents' => ['nullable', 'array', 'max:10'],
            'documents.*' => ['file', 'max:20480'],
            'encrypt' => ['nullable', 'boolean'],
        ]);

        if (! empty($data['project_id'])) {
            $project = Project::findOrFail($data['project_id']);
            $this->authorize('view', $project);
        }

        // Uploading into a secure folder requires vault access.
        if (!empty($data['folder_id'])) {
            $target = Folder::find($data['folder_id']);
            if ($target && ($secure = $this->vault->requiresVault($target, $request->user()))) {
                return back()->withErrors(['document' => 'This folder is PIN-protected. Unlock it first.'])->withInput();
            }
        }

        $uploads = $request->file('documents') ?? [];
        if ($request->hasFile('document')) {
            array_unshift($uploads, $request->file('document'));
        }

        if (empty($uploads)) {
            return back()->withErrors(['document' => 'Please choose at least one file.']);
        }

        $ok = 0;
        $failed = [];
        foreach ($uploads as $i => $binary) {
            try {
                $this->files->upload([
                    'name' => $data['name'] ?? $binary->getClientOriginalName(),
                    'folder_id' => $data['folder_id'] ?? null,
                    'project_id' => $data['project_id'] ?? null,
                    'visibility' => $data['visibility'] ?? 'private',
                    'description' => $data['description'] ?? null,
                    'encrypt' => $data['encrypt'] ?? false,
                ], $binary, $request->user());
                $ok++;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('File upload failed', ['file' => $binary->getClientOriginalName(), 'error' => $e->getMessage()]);
                $failed[] = $binary->getClientOriginalName();
            }
        }

        if ($failed) {
            return back()->with('warning', "Uploaded {$ok} file(s). Failed: " . implode(', ', $failed));
        }

        $destination = ! empty($data['project_id'])
            ? url('/projects/'.$data['project_id'].'?tab=files')
            : '/files';

        return redirect($destination)->with('success', $ok === 1 ? 'File uploaded.' : "{$ok} files uploaded.");
    }

    /* ---------- Folder management ---------- */

    public function storeFolder(Request $request): RedirectResponse
    {
        $this->authorize('create', File::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'parent_id' => ['nullable', 'integer', 'exists:folders,id'],
            'visibility' => ['nullable', 'in:private,team,public'],
            'is_secure' => ['nullable', 'boolean'],
            'pin' => ['nullable', 'digits_between:4,8', 'required_if:is_secure,1'],
            'pin_confirm' => ['nullable', 'same:pin', 'required_if:is_secure,1'],
        ]);

        // Vault check on parent
        if (!empty($data['parent_id'])) {
            $parent = Folder::find($data['parent_id']);
            if ($parent && ($secure = $this->vault->requiresVault($parent, $request->user()))) {
                return back()->withErrors(['name' => 'Parent folder is PIN-protected.'])->withInput();
            }
        }

        $folder = $this->files->createFolder($data, $request->user());

        if ($request->boolean('is_secure') && !empty($data['pin'])) {
            $this->vault->secure($folder, $data['pin'], $request->user());
        }

        return back()->with('success', 'Folder created.');
    }

    public function updateFolder(Request $request, Folder $folder): RedirectResponse
    {
        $this->authorizeFolderManage($folder);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
        ]);
        $folder->name = $data['name'];
        $folder->path = trim(($folder->parent?->path ?? '').'/'.$data['name'], '/');
        $folder->save();

        return back()->with('success', 'Folder renamed.');
    }

    public function destroyFolder(Request $request, Folder $folder): RedirectResponse
    {
        $this->authorizeFolderManage($folder);

        // Collect all descendant folders (deepest first) so contents are removed recursively.
        $descendants = collect();
        $stack = $folder->children()->get();
        while ($stack->isNotEmpty()) {
            $next = collect();
            foreach ($stack as $child) {
                $descendants->push($child);
                $next = $next->merge($child->children()->get());
            }
            $stack = $next;
        }

        foreach ($descendants->merge([$folder])->reverse() as $f) {
            $f->files()->each(fn ($file) => $this->files->delete($file, $request->user()));
            $f->delete();
        }
        FileSecurityLog::record('folder.deleted', $folder->id, null, 'success', ['recursive' => $descendants->count()]);

        return redirect('/files')->with('success', 'Folder deleted.');
    }

    public function download(File $file): StreamedResponse
    {
        $this->authorize('download', $file);

        // Enforce vault access for files inside secure folders.
        if ($file->folder && ($secure = $this->vault->requiresVault($file->folder, request()->user()))) {
            abort(403, 'This file is inside a PIN-protected folder.');
        }

        $disk = $file->disk ?: 'local';
        abort_unless($file->path && ! str_starts_with($file->path, 'virtual/') && Storage::disk($disk)->exists($file->path), 404);

        FileSecurityLog::record('file.download', $file->folder_id, $file->id);

        if ($file->is_encrypted) {
            return $this->streamDecrypted($file, $disk);
        }

        return Storage::disk($disk)->download($file->path, $file->name);
    }

    public function view(File $file): StreamedResponse
    {
        $this->authorize('view', $file);

        if ($file->folder && ($secure = $this->vault->requiresVault($file->folder, request()->user()))) {
            abort(403, 'This file is inside a PIN-protected folder.');
        }

        $disk = $file->disk ?: 'local';
        abort_unless($file->path && ! str_starts_with($file->path, 'virtual/') && Storage::disk($disk)->exists($file->path), 404);
        abort_unless($file->supportsPreview(), 415, 'This file type cannot be previewed.');

        FileSecurityLog::record('file.view', $file->folder_id, $file->id);

        if ($file->is_encrypted) {
            return $this->streamDecrypted($file, $disk, true);
        }

        return Storage::disk($disk)->response($file->path, $file->name, $this->previewHeaders($file), 'inline');
    }

    public function officeSource(File $file): StreamedResponse
    {
        abort_unless($this->canOpenInOfficeOnline($file), 404);

        $disk = $file->disk ?: 'local';
        abort_unless(Storage::disk($disk)->exists($file->path), 404);

        FileSecurityLog::record('file.office_view', $file->folder_id, $file->id);

        return Storage::disk($disk)->response($file->path, $file->name, [
            'Content-Type' => $file->officeOnlinePreviewMimeType(),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    private function canOpenInOfficeOnline(File $file): bool
    {
        if (! $file->supportsOfficeOnlinePreview()) {
            return false;
        }

        return ! $file->folder || $this->vault->secureAncestors($file->folder)->isEmpty();
    }

    private function previewHeaders(File $file): array
    {
        return [
            'Content-Type' => $file->mime_type === 'text/plain' ? 'text/plain; charset=UTF-8' : $file->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];
    }

    private function streamDecrypted(File $file, string $disk, bool $inline = false): StreamedResponse
    {
        $src = Storage::disk($disk)->path($file->path);
        $tmp = tempnam(sys_get_temp_dir(), 'woe_');
        $this->encryption->decryptFile($src, $tmp);

        $stream = function () use ($tmp) {
            try {
                readfile($tmp);
            } finally {
                @unlink($tmp);
            }
        };

        if (! $inline) {
            return response()->streamDownload($stream, $file->name, [
                'Content-Type' => $file->mime_type ?: 'application/octet-stream',
            ]);
        }

        $response = response()->stream($stream, 200, $this->previewHeaders($file));
        $response->headers->set(
            'Content-Disposition',
            $response->headers->makeDisposition('inline', $file->name)
        );

        return $response;
    }

    /* ---------- Secure folder endpoints ---------- */

    public function verifyFolderPin(Request $request, Folder $folder)
    {
        $this->authorizeFolderAccess($folder);
        $data = $request->validate(['pin' => ['required', 'string', 'digits_between:4,8']]);

        [$ok, $msg] = $this->vault->verifyPin($folder, $data['pin'], $request->user());

        return $ok
            ? back()->with('success', $msg)
            : back()->withErrors(['pin' => $msg]);
    }

    public function folderSecurity(Folder $folder)
    {
        $this->authorizeFolderManage($folder);

        return view('files.security', [
            'title' => 'Folder Security',
            'breadcrumbs' => [['label' => 'Work Management'], ['label' => 'File Manager'], ['label' => $folder->name]],
            'folder' => $folder->load(['permissions.user', 'permissions.role', 'permissions.granter', 'securityLogs' => fn ($q) => $q->latest()->limit(30)]),
            'users' => \App\Models\User::with('employeeProfile')->orderBy('name')->get(['id', 'name', 'email']),
            'roles' => \Spatie\Permission\Models\Role::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function updateFolderSecurity(Request $request, Folder $folder)
    {
        $this->authorizeFolderManage($folder);
        $action = $request->input('action');

        if ($action === 'secure') {
            $data = $request->validate(['pin' => ['required', 'digits_between:4,8'], 'pin_confirm' => ['required', 'same:pin']]);
            $this->vault->secure($folder, $data['pin'], $request->user());
            return back()->with('success', 'Folder secured with a PIN.');
        }
        if ($action === 'unsecure') {
            $data = $request->validate(['pin' => ['required', 'string']]);
            $this->vault->changePin($folder, $data['pin'], $data['pin'], $request->user()); // verify then remove
            $this->vault->unsecure($folder, $request->user());
            return back()->with('success', 'Folder protection removed.');
        }
        if ($action === 'change_pin') {
            $data = $request->validate([
                'current_pin' => ['required', 'string'],
                'new_pin' => ['required', 'digits_between:4,8'],
                'new_pin_confirm' => ['required', 'same:new_pin'],
            ]);
            $this->vault->changePin($folder, $data['current_pin'], $data['new_pin'], $request->user());
            return back()->with('success', 'PIN changed.');
        }
        if ($action === 'reset_pin') {
            $data = $request->validate(['new_pin' => ['required', 'digits_between:4,8'], 'new_pin_confirm' => ['required', 'same:new_pin']]);
            $this->vault->resetPin($folder, $data['new_pin'], $request->user());
            return back()->with('success', 'PIN reset.');
        }
        if ($action === 'grant') {
            $data = $request->validate(['user_id' => ['nullable', 'exists:users,id'], 'role_id' => ['nullable', 'exists:roles,id']]);
            $this->vault->grant($folder, $data['user_id'] ?? null, $data['role_id'] ?? null, $request->user());
            return back()->with('success', 'Access granted.');
        }
        if ($action === 'revoke') {
            $data = $request->validate(['permission_id' => ['required', 'exists:folder_permissions,id']]);
            $this->vault->revoke($folder, $data['permission_id'], $request->user());
            return back()->with('success', 'Access revoked.');
        }

        return back()->withErrors(['action' => 'Unknown action.']);
    }

    private function authorizeFolderAccess(Folder $folder): void
    {
        $user = request()->user();
        abort_unless($this->vault->canAccess($folder, $user) || $this->vault->canManage($folder, $user), 403);
    }

    private function authorizeFolderManage(Folder $folder): void
    {
        abort_unless($this->vault->canManage($folder, request()->user()), 403);
    }

    public function destroy(File $file, Request $request): RedirectResponse
    {
        $this->authorize('delete', $file);

        $this->files->delete($file, $request->user());

        return redirect('/files')->with('success', 'File deleted.');
    }

    public function linkProject(Request $request, File $file): RedirectResponse
    {
        // Only Super Admin may (re)link files to projects.
        abort_unless($request->user()->hasRole('Super Admin'), 403);
        $this->authorize('update', $file);

        $data = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
        ]);

        $file->project_id = $data['project_id'] ?? null;
        $file->save();

        FileSecurityLog::record('file.linked_project', $file->folder_id, $file->id, 'success', ['project_id' => $file->project_id]);

        return back()->with('success', $file->project_id ? 'File linked to project.' : 'File unlinked from project.');
    }
}
