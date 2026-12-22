<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class UtilityController extends Controller
{
    public function switchRole(Request $request, WorkOSStore $store)
    {
        $role = $request->input('role');
        foreach ($store->data['employees'] ?? [] as $e) {
            if (($e['role'] ?? null) === $role) {
                $store->data['currentUserId'] = $e['id'];
                $store->logActivity($e['id'] ?? null, "Switched workspace session to {$e['name']} ({$e['role']})", 'Administration');
                break;
            }
        }
        $store->save();

        return redirect($request->headers->get('referer') ?: '/');
    }

    public function notificationsReadAll(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->unreadNotifications->markAsRead();
        } else {
            $store = app(WorkOSStore::class);
            foreach ($store->data['notifications'] as &$n) {
                $n['read'] = true;
            }
            unset($n);
            $store->save();
        }

        return response()->json(['ok' => true]);
    }

    public function search(Request $request, WorkOSStore $store)
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
        $results = [];

        $base = rtrim(url('/'), '/');
        foreach (\App\Models\Projects\Project::where('name', 'like', $like)->orWhere('code', 'like', $like)
            ->visibleTo($request->user())->limit(4)->get() as $p) {
            $results[] = ['type' => 'Project', 'title' => $p->code.' — '.$p->name, 'meta' => $p->status, 'href' => $base.'/projects/'.$p->id, 'icon' => 'ti-layout-kanban'];
        }
        foreach (\App\Models\Tasks\Task::with('status')->where('title', 'like', $like)->orWhere('reference', 'like', $like)->limit(4)->get() as $t) {
            $results[] = ['type' => 'Task', 'title' => $t->reference.' — '.$t->title, 'meta' => $t->status?->name ?? '', 'href' => $base.'/tasks/'.$t->id, 'icon' => 'ti-list-check'];
        }
        foreach (\App\Models\Organization\EmployeeProfile::with('user', 'designation')
            ->whereHas('user', fn ($u) => $u->where('name', 'like', $like))
            ->orWhereHas('designation', fn ($d) => $d->where('name', 'like', $like))
            ->limit(4)->get() as $e) {
            $results[] = ['type' => 'Employee', 'title' => $e->user?->name ?? '', 'meta' => $e->designation?->name ?? '', 'href' => $base.'/employees/'.$e->id, 'icon' => 'ti-user'];
        }
        foreach (\App\Models\FileManagement\File::where('name', 'like', $like)->limit(4)->get() as $f) {
            $results[] = ['type' => 'File', 'title' => $f->name, 'meta' => $this->fileSize($f->size_bytes ?? 0), 'href' => $base.'/files', 'icon' => 'ti-file-description'];
        }
        foreach ($store->data['notes'] ?? [] as $n) {
            if (str_contains(mb_strtolower($n['title'] ?? ''), $q)) {
                $results[] = ['type' => 'Note', 'title' => $n['title'] ?? '', 'meta' => $n['category'] ?? '', 'href' => $base.'/notes?id='.($n['id'] ?? ''), 'icon' => 'ti-notes'];
            }
        }

        return response()->json(['results' => array_slice($results, 0, 10)]);
    }

    private function fileSize(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 KB';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));

        return round($bytes / (1024 ** $i), $i === 0 ? 0 : 1).' '.$units[min($i, 3)];
    }
}
