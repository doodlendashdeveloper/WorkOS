<?php

namespace App\Http\Controllers;

use App\Models\FileManagement\File;
use App\Models\FileManagement\Folder;
use App\Models\Projects\Project;
use App\Services\FileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function __construct(private FileService $files) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', File::class);

        $folderParam = $request->query('folder', 'root');
        $activeFolder = $folderParam !== 'root' ? Folder::find($folderParam) : null;
        // Unknown folder ids fall back to root listing.
        $folderId = $activeFolder?->id;

        $query = File::query()
            ->with(['uploadedBy.user', 'folder'])
            ->when($folderParam === 'root', fn ($q) => $q->whereNull('folder_id'), fn ($q) => $q->where('folder_id', $folderId));

        if ($q = trim((string) $request->query('q'))) {
            $query->where('name', 'like', "%{$q}%");
        }

        $files = $query->latest()->get();
        $folders = Folder::withCount('files')->orderBy('name')->get();
        $viewMode = $request->query('view') === 'list' ? 'list' : 'grid';

        return view('files.index', [
            'title' => 'File Manager',
            'breadcrumbs' => [['label' => 'Work Management'], ['label' => 'File Manager']],
            'folders' => $folders,
            'files' => $files,
            'activeFolderId' => $folderParam === 'root' ? 'root' : (string) ($activeFolder?->id ?? 'root'),
            'activeFolder' => $activeFolder,
            'projects' => Project::orderBy('name')->get(['id', 'name', 'code']),
            'q' => $request->query('q', ''),
            'viewMode' => $viewMode,
            'humanSize' => fn (int $bytes) => $this->files->humanSize($bytes),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', File::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'folder_id' => ['nullable', 'integer', 'exists:folders,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'visibility' => ['nullable', 'in:private,team,public'],
            'description' => ['nullable', 'string', 'max:2000'],
            'document' => ['nullable', 'file', 'max:20480'],
        ]);

        $this->files->upload($data, $request->file('document'), $request->user());

        return redirect('/files')->with('success', 'File added.');
    }

    public function download(File $file): StreamedResponse
    {
        $this->authorize('download', $file);

        abort_unless($file->path && ! str_starts_with($file->path, 'virtual/') && Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->download($file->path, $file->name);
    }

    public function destroy(File $file, Request $request): RedirectResponse
    {
        $this->authorize('delete', $file);

        $this->files->delete($file, $request->user());

        return redirect('/files')->with('success', 'File deleted.');
    }
}
