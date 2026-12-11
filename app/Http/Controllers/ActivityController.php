<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if ((int) $request->session()->get('admin_id', 0) < 1) {
            return response()->json(['error' => 'Admin sign-in is required.'], 401);
        }

        $activities = Activity::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get([
                'id', 'actor_type', 'actor_name', 'action', 'description',
                'subject_type', 'subject_id', 'metadata', 'created_at',
            ]);

        return response()->json([
            'activities' => $activities,
            'total' => Activity::query()->count(),
        ])->header('Cache-Control', 'no-store');
    }
}
