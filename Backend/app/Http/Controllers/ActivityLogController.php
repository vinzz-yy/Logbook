<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $filters = [
            'search' => trim((string) ($validated['search'] ?? '')) ?: null,
            'type' => trim((string) ($validated['type'] ?? '')) ?: null,
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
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
