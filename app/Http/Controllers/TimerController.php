<?php

namespace App\Http\Controllers;

use App\Support\WorkOSStore;
use Illuminate\Http\Request;

class TimerController extends Controller
{
    public function start(Request $request, WorkOSStore $store)
    {
        if ($request->filled('taskId')) {
            $store->data['activeTimer']['taskId'] = $request->input('taskId');
        }
        if ($request->has('description')) {
            $store->data['activeTimer']['description'] = $request->input('description');
        }
        if (! ($store->data['activeTimer']['isRunning'] ?? false)) {
            $store->data['activeTimer']['isRunning'] = true;
            $store->data['activeTimer']['startedAt'] = (int) (microtime(true) * 1000);
        }
        $store->save();

        return response()->json([
            'ok' => true,
            'activeTimer' => $store->data['activeTimer'],
            'seconds' => $store->activeTimerSeconds(),
        ]);
    }

    public function pause(WorkOSStore $store)
    {
        if ($store->data['activeTimer']['isRunning'] ?? false) {
            $store->data['activeTimer']['accumulatedSeconds'] = $store->activeTimerSeconds();
            $store->data['activeTimer']['isRunning'] = false;
            $store->data['activeTimer']['startedAt'] = null;
        }
        $store->save();

        return response()->json([
            'ok' => true,
            'activeTimer' => $store->data['activeTimer'],
            'seconds' => $store->activeTimerSeconds(),
        ]);
    }

    public function stop(WorkOSStore $store)
    {
        $totalSec = $store->activeTimerSeconds();
        $mins = max(1, (int) round($totalSec / 60));

        $task = null;
        foreach ($store->data['tasks'] ?? [] as $t) {
            if (($t['id'] ?? null) === ($store->data['activeTimer']['taskId'] ?? null)) {
                $task = $t;
                break;
            }
        }
        $task = $task ?: ($store->data['tasks'][0] ?? null);

        if ($totalSec > 0 && $task) {
            array_unshift($store->data['timeLogs'], [
                'id' => 'tl-'.(int) (microtime(true) * 1000),
                'employeeId' => $store->data['currentUserId'] ?? null,
                'taskId' => $task['id'],
                'projectId' => $task['projectId'] ?? null,
                'date' => $store->today(),
                'durationMinutes' => $mins,
                'description' => ($store->data['activeTimer']['description'] ?? '') !== ''
                    ? $store->data['activeTimer']['description']
                    : "Tracked session on {$task['code']}",
                'billable' => true,
            ]);

            $taskRef = &$store->findRef('tasks', $task['id']);
            $taskRef['loggedHours'] = round(($taskRef['loggedHours'] ?? 0) + $mins / 60, 1);
            unset($taskRef);

            $store->logActivity($store->data['currentUserId'] ?? null, "Stopped timer and logged {$mins}m on {$task['code']}", 'Time Tracking');
        }

        $store->data['activeTimer']['isRunning'] = false;
        $store->data['activeTimer']['startedAt'] = null;
        $store->data['activeTimer']['accumulatedSeconds'] = 0;
        $store->save();

        return response()->json(['ok' => true, 'loggedMinutes' => $mins]);
    }
}
