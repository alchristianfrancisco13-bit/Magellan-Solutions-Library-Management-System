<?php

namespace App\Http\Controllers;

use App\Services\DueDateReminderService;
use App\Services\LiveStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveStateController extends Controller
{
    /**
     * Return the lightweight real-time state version stamp for the current user.
     */
    public function __invoke(Request $request, LiveStateService $liveState, DueDateReminderService $reminderService): JsonResponse
    {
        $reminderService->sendAllIfDue();

        return response()
            ->json($liveState->snapshotFor($request->user()))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
