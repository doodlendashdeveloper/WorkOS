<?php

namespace App\Http\Controllers;

use App\Services\TimerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimerController extends Controller
{
    public function __construct(private TimerService $timer) {}

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'taskId' => ['nullable', 'integer'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        return response()->json([
            'ok' => true,
            'activeTimer' => $this->timer->start($request->user(), $data['taskId'] ?? null, $data['description'] ?? null),
            'seconds' => $this->timer->seconds($request->user()),
        ]);
    }

    public function pause(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'activeTimer' => $this->timer->pause($request->user()),
            'seconds' => $this->timer->seconds($request->user()),
        ]);
    }

    public function stop(Request $request): JsonResponse
    {
        $result = $this->timer->stop($request->user());

        return response()->json([
            'ok' => true,
            'loggedMinutes' => (int) round($result['loggedSeconds'] / 60),
        ]);
    }
}
