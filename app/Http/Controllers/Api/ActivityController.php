<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    /**
     * Get list of years and activities
     */
    public function index(Request $request): JsonResponse
    {
        $years = Activity::select('year')->distinct()->orderBy('year', 'desc')->pluck('year')->toArray();
        if (empty($years)) {
            $years = [(int)date('Y')];
        }

        $selectedYear = (int)$request->input('year', $years[0]);
        $activities = Activity::where('year', $selectedYear)
            ->orderBy('created_at', 'desc')
            ->get();

        $selectedActivityId = $request->input('activity_id');
        $currentActivity = null;

        if ($selectedActivityId) {
            $currentActivity = $activities->firstWhere('id', (int)$selectedActivityId);
        }

        if (!$currentActivity && $activities->isNotEmpty()) {
            $currentActivity = $activities->firstWhere('is_active', true) ?? $activities->first();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'years' => $years,
                'selected_year' => $selectedYear,
                'activities' => $activities,
                'current_activity' => $currentActivity,
            ],
        ]);
    }
}
