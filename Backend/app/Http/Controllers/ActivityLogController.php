<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'search' => $request->string('search')->toString() ?: null,
            'type' => $request->string('type')->toString() ?: null,
            'from' => $request->string('from')->toString() ?: null,
            'to' => $request->string('to')->toString() ?: null,
        ];

        $activities = ActivityLog::with('user')
            ->filter($filters)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('activities.index', [
            'activities' => $activities,
            'filters' => $filters,
            'types' => ActivityLog::query()->select('activity_type')->distinct()->orderBy('activity_type')->pluck('activity_type'),
            'stats' => [
                'today' => ActivityLog::whereDate('created_at', today())->count(),
                'week' => ActivityLog::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
                'total' => ActivityLog::count(),
            ],
        ]);
    }
}
