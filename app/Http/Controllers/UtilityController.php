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

    public function notificationsReadAll(WorkOSStore $store)
    {
        foreach ($store->data['notifications'] as &$n) {
            $n['read'] = true;
        }
        unset($n);
        $store->save();

        return response()->json(['ok' => true]);
    }

    public function search(Request $request, WorkOSStore $store)
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $results = [];
        foreach ($store->data['projects'] ?? [] as $p) {
            if (str_contains(mb_strtolower($p['name'] ?? ''), $q) || str_contains(mb_strtolower($p['code'] ?? ''), $q)) {
                $results[] = ['type' => 'Project', 'title' => ($p['code'] ?? '').' — '.($p['name'] ?? ''), 'meta' => $p['status'] ?? '', 'href' => '/projects/'.($p['id'] ?? ''), 'icon' => 'bi-kanban'];
            }
        }
        foreach ($store->data['tasks'] ?? [] as $t) {
            if (str_contains(mb_strtolower($t['title'] ?? ''), $q) || str_contains(mb_strtolower($t['code'] ?? ''), $q)) {
                $results[] = ['type' => 'Task', 'title' => ($t['code'] ?? '').' — '.($t['title'] ?? ''), 'meta' => $t['status'] ?? '', 'href' => '/tasks/'.($t['id'] ?? ''), 'icon' => 'bi-check2-square'];
            }
        }
        foreach ($store->data['employees'] ?? [] as $e) {
            if (str_contains(mb_strtolower($e['name'] ?? ''), $q) || str_contains(mb_strtolower($e['designation'] ?? ''), $q)) {
                $results[] = ['type' => 'Employee', 'title' => $e['name'] ?? '', 'meta' => $e['designation'] ?? '', 'href' => '/employees/'.($e['id'] ?? ''), 'icon' => 'bi-person'];
            }
        }
        foreach ($store->data['files'] ?? [] as $f) {
            if (str_contains(mb_strtolower($f['name'] ?? ''), $q)) {
                $results[] = ['type' => 'File', 'title' => $f['name'] ?? '', 'meta' => $f['size'] ?? '', 'href' => '/files', 'icon' => 'bi-file-earmark-text'];
            }
        }
        foreach ($store->data['notes'] ?? [] as $n) {
            if (str_contains(mb_strtolower($n['title'] ?? ''), $q)) {
                $results[] = ['type' => 'Note', 'title' => $n['title'] ?? '', 'meta' => $n['category'] ?? '', 'href' => '/notes?id='.($n['id'] ?? ''), 'icon' => 'bi-journal-text'];
            }
        }

        return response()->json(['results' => array_slice($results, 0, 10)]);
    }
}
