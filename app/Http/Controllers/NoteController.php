<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveNoteRequest;
use App\Models\Notes\Note;
use App\Models\Notes\NoteShare;
use App\Models\Notes\NoteVersion;
use App\Services\NoteService;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function __construct(private NoteService $notes) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Note::class);

        $category = in_array($request->query('category'), ['All', 'Personal', 'Shared', 'Team', 'Project'], true)
            ? $request->query('category', 'All') : 'All';
        $q = trim((string) $request->query('q', ''));
        $activeId = $request->query('id');

        $view = in_array($request->query('view'), ['all', 'important', 'pinned', 'trash'], true)
            ? $request->query('view', 'all') : 'all';

        if ($view === 'trash') {
            $employee = $request->user()->employeeProfile;
            $notes = Note::onlyTrashed()
                ->where('author_id', $employee?->id)
                ->when($request->user()->can('notes.delete'), fn ($q) => $q->orWhereRaw('1=1'))
                ->with(['author.user', 'tags', 'shares.sharedWithEmployee.user', 'shares.team', 'shares.department'])
                ->latest('deleted_at')
                ->get();
        } else {
            $notes = $this->notes->list($request->user(), $category, $q);
            if ($view === 'important') {
                $notes = $notes->filter(fn (Note $n) => $n->is_favorite)->values();
            } elseif ($view === 'pinned') {
                $notes = $notes->filter(fn (Note $n) => $n->is_pinned)->values();
            }
        }

        if ($request->query('export') === 'csv' && $view !== 'trash') {
            $rows = [['#', 'Title', 'Category', 'Tags', 'Visibility', 'Pinned', 'Important', 'Author', 'Updated']];
            foreach ($notes as $i => $n) {
                $rows[] = [
                    $i + 1, $n->title, ucfirst($n->category ?? 'general'),
                    $n->tags->pluck('name')->implode(', '), $n->visibility,
                    $n->is_pinned ? 'Yes' : 'No', $n->is_favorite ? 'Yes' : 'No',
                    $n->author?->name, optional($n->updated_at)->format('Y-m-d H:i'),
                ];
            }
            $csv = implode("\n", array_map(
                fn ($r) => implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"', $r)),
                $rows
            ));

            return response()->streamDownload(
                fn () => print($csv),
                'notes-'.now()->format('Ymd-His').'.csv',
                ['Content-Type' => 'text/csv']
            );
        }

        $activeId = $request->query('id');

        $selected = $notes->firstWhere('id', $activeId) ?? $notes->first();
        // Allow opening a note shared with me even if it falls outside filters.
        if (! $selected && $activeId) {
            $selected = Note::find($activeId);
            if ($selected && ! $this->notes->canView($selected, $request->user())) {
                $selected = null;
            }
        }

        return view('notes.index', [
            'title' => 'Notes',
            'breadcrumbs' => [['label' => 'Workspace'], ['label' => 'My Notes']],
            'notes' => $notes->map(fn (Note $n) => $this->noteArray($n, $request)),
            'selectedNote' => $selected ? $this->noteArray($selected->loadMissing(['tags', 'shares.sharedWithEmployee.user', 'shares.team', 'shares.department', 'versions.editedBy.user']), $request, true) : null,
            'category' => $category,
            'view' => $view,
            'q' => $q,
            'shareTargets' => \App\Models\Organization\EmployeeProfile::with('user')
                ->where('employment_status', 'active')->orderBy('employee_code')->get(),
        ]);
    }

    public function store(SaveNoteRequest $request)
    {
        $this->authorize('create', Note::class);

        $note = $this->notes->create($request->user(), $request->validated());

        return redirect('/notes?id='.$note->id)->with('success', 'Note created.');
    }

    public function update(SaveNoteRequest $request, Note $note)
    {
        $this->authorize('update', $note);

        $this->notes->update($note, $request->validated(), $request->user());

        return redirect('/notes?id='.$note->id)->with('success', 'Note saved.');
    }

    public function destroy(Request $request, Note $note)
    {
        $this->authorize('delete', $note);
        $note->delete();

        return redirect('/notes')->with('success', 'Note deleted.');
    }

    public function pin(Request $request, Note $note)
    {
        $this->authorize('update', $note);
        $this->notes->togglePin($note);

        return redirect('/notes?id='.$note->id);
    }

    public function favorite(Request $request, Note $note)
    {
        $this->authorize('update', $note);
        $this->notes->toggleFavorite($note);

        return redirect()->back();
    }

    public function restore(Request $request, $note)
    {
        $note = Note::withTrashed()->findOrFail($note);
        $this->authorize('delete', $note);
        $note->restore();

        return redirect('/notes')->with('success', 'Note restored.');
    }

    public function forceDestroy(Request $request, $note)
    {
        $note = Note::withTrashed()->findOrFail($note);
        $this->authorize('delete', $note);
        $note->forceDelete();

        return redirect('/notes?view=trash')->with('success', 'Note permanently deleted.');
    }

    public function share(Request $request, Note $note)
    {
        $this->authorize('share', $note);

        $data = $request->validate([
            'shared_with_employee_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'permission' => ['required', 'in:view,edit'],
        ]);
        abort_unless($data['shared_with_employee_id'] || $data['team_id'] || $data['department_id'], 422, 'Choose an employee, team, or department.');

        $this->notes->addShare($note, $data, $request->user());

        return redirect('/notes?id='.$note->id)->with('success', 'Note shared.');
    }

    public function unshare(Request $request, Note $note, NoteShare $share)
    {
        $this->authorize('share', $note);
        $this->notes->removeShare($note, $share);

        return redirect('/notes?id='.$note->id)->with('success', 'Share removed.');
    }

    public function restoreVersion(Request $request, Note $note, NoteVersion $version)
    {
        $this->authorize('restoreVersion', [$note, $version]);
        $this->notes->restoreVersion($note, $version, $request->user());

        return redirect('/notes?id='.$note->id)->with('success', 'Version restored.');
    }

    private function noteArray(Note $n, Request $request, bool $detailed = false): array
    {
        $user = $request->user();
        $employee = $user->employeeProfile;

        $array = [
            'id' => $n->id,
            'title' => $n->title,
            'content' => $n->content ?? '',
            'category' => ucfirst($n->category ?? 'general'),
            'tags' => $n->tags->pluck('name')->all(),
            'tagIds' => $n->tags->pluck('id')->all(),
            'pinned' => (bool) $n->is_pinned,
            'favorite' => (bool) $n->is_favorite,
            'visibility' => $n->visibility,
            'updatedAt' => optional($n->updated_at)->format('M j, Y H:i'),
            'authorId' => $n->author_id,
            'authorName' => $n->author?->name,
            'authorInitials' => $n->author?->initials ?? strtoupper(mb_substr($n->author?->name ?? '?', 0, 1)),
            'authorColor' => $n->author?->color ?? '#0d6efd',
            'attachments' => [],
            'canEdit' => $this->notes->canEdit($n, $user),
            'canDelete' => $n->author_id === $employee?->id || $user->can('notes.delete'),
            'shares' => $n->shares->map(fn (NoteShare $s) => [
                'id' => $s->id,
                'target' => $s->sharedWithEmployee?->name
                    ?? $s->team?->name
                    ?? $s->department?->name
                    ?? 'Unknown',
                'kind' => $s->shared_with_employee_id ? 'Employee' : ($s->team_id ? 'Team' : 'Department'),
                'permission' => $s->permission,
            ])->all(),
        ];

        if ($detailed) {
            $array['shares'] = $n->shares->map(fn (NoteShare $s) => [
                'id' => $s->id,
                'target' => $s->sharedWithEmployee?->name
                    ?? $s->team?->name
                    ?? $s->department?->name
                    ?? 'Unknown',
                'kind' => $s->shared_with_employee_id ? 'Employee' : ($s->team_id ? 'Team' : 'Department'),
                'permission' => $s->permission,
            ])->all();
            $array['versions'] = $n->versions->sortByDesc('version')->take(10)->map(fn (NoteVersion $v) => [
                'id' => $v->id,
                'version' => $v->version,
                'title' => $v->title,
                'editedBy' => $v->editedBy?->name ?? 'System',
                'createdAt' => optional($v->created_at)->format('M j, Y H:i'),
            ])->values()->all();
        }

        return $array;
    }
}
