<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class MilestoneController extends Controller
{
    public function index(WorkOSStore $store)
    {
        return view('projects.milestones', [
            'title' => 'Milestones',
            'breadcrumbs' => [['label' => 'Work Management'], ['label' => 'Milestones']],
            'milestones' => $store->data['milestones'] ?? [],
        ]);
    }

    public function store(Request $request, WorkOSStore $store)
    {
        $title = trim((string) $request->input('title', ''));
        if ($title !== '') {
            array_unshift($store->data['milestones'], [
                'id' => 'ms-'.(int) (microtime(true) * 1000),
                'projectId' => $request->input('projectId') ?: ($store->data['projects'][0]['id'] ?? null),
                'title' => $title,
                'dueDate' => $request->input('dueDate') ?: now()->addDays(20)->toDateString(),
                'ownerId' => $request->input('ownerId') ?: ($store->data['currentUserId'] ?? null),
                'status' => 'In Progress',
                'progress' => 25,
            ]);
            $store->logActivity($store->data['currentUserId'] ?? null, "Added milestone \"{$title}\"", 'Milestones');
            $store->save();
        }

        return redirect('/milestones');
    }

    public function toggle(WorkOSStore $store, string $id)
    {
        $ms = &$store->findRef('milestones', $id);
        if ($ms !== null) {
            if (($ms['status'] ?? null) === 'Completed') {
                $ms['status'] = 'In Progress';
                $ms['progress'] = 75;
            } else {
                $ms['status'] = 'Completed';
                $ms['progress'] = 100;
            }
            $store->logActivity($store->data['currentUserId'] ?? null, "Marked milestone \"{$ms['title']}\" as {$ms['status']}", 'Milestones');
            $store->save();
        }

        return redirect('/milestones');
    }
}
