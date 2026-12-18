<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\LogbookEntry;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    /**
     * Resolve the dashboard period into a date range.
     *
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    public function range(string $period, ?string $from = null, ?string $to = null): array
    {
        $today = now()->startOfDay();

        return match ($period) {
            'today' => [$today->copy(), $today->copy()->endOfDay(), 'Today'],
            'week' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek(), 'This week'],
            'year' => [$today->copy()->startOfYear(), $today->copy()->endOfYear(), 'This year'],
            'custom' => [
                Carbon::parse($from ?: $today)->startOfDay(),
                Carbon::parse($to ?: $today)->endOfDay(),
                'Custom range',
            ],
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth(), 'This month'],
        };
    }

    public function data(string $period, ?string $from = null, ?string $to = null): array
    {
        [$start, $end] = $this->range($period, $from, $to);

        $inRange = fn () => $this->entries()
            ->whereBetween('visit_date', [$start->toDateString(), $end->toDateString()]);

        $days = (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;

        // Very long ranges are grouped by month to keep the chart readable and
        // avoid running one query per day across multi-year ranges.
        if ($days > 62) {
            $daily = $inRange()
                ->selectRaw("DATE_FORMAT(visit_date, '%Y-%m') as bucket, COUNT(*) as total")
                ->groupBy('bucket')
                ->orderBy('bucket')
                ->get()
                ->map(fn ($row) => [
                    'label' => Carbon::createFromFormat('Y-m', $row->bucket)->format('M Y'),
                    'value' => (int) $row->total,
                ]);
        } else {
            $daily = collect(CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()))
                ->map(function (Carbon $day) {
                    return [
                        'label' => $day->format('M j'),
                        'value' => $this->entries()->whereDate('visit_date', $day)->count(),
                    ];
                });
        }

        $weekly = collect(range(7, 0))->map(function (int $offset) {
            $weekStart = now()->startOfWeek()->subWeeks($offset);

            return [
                'label' => $weekStart->format('M j'),
                'value' => $this->entries()->whereBetween('visit_date', [
                    $weekStart->toDateString(),
                    $weekStart->copy()->endOfWeek()->toDateString(),
                ])->count(),
            ];
        });

        $monthly = collect(range(11, 0))->map(function (int $offset) {
            $month = now()->copy()->subMonths($offset);

            return [
                'label' => $month->format('M Y'),
                'value' => $this->entries()->whereBetween('visit_date', [
                    $month->copy()->startOfMonth()->toDateString(),
                    $month->copy()->endOfMonth()->toDateString(),
                ])->count(),
            ];
        });

        $recentEntries = $this->entries()
            ->with(['client', 'purpose'])
            ->latest('id')
            ->limit(8)
            ->get();

        $recentActivities = ActivityLog::with('user')->latest('id')->limit(8)->get();

        return [
            'range' => [
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'start_label' => $start->format('F j, Y'),
                'end_label' => $end->format('F j, Y'),
                'label' => $this->range($period, $from, $to)[2],
            ],
            'kpis' => [
                'total_entries' => $inRange()->count(),
                'total_visitors' => $inRange()->distinct('client_id')->count('client_id'),
                'today' => $this->entries()->whereDate('visit_date', today())->count(),
                'month' => $this->entries()->whereBetween('visit_date', [
                    now()->startOfMonth()->toDateString(),
                    now()->endOfMonth()->toDateString(),
                ])->count(),
            ],
            'charts' => [
                'daily' => $daily->values(),
                'weekly' => $weekly->values(),
                'monthly' => $monthly->values(),
            ],
            'recent_entries' => $recentEntries,
            'recent_activities' => $recentActivities,
        ];
    }

    /**
     * Archived logbook records are visible only to Super Admins.
     */
    private function entries(): Builder
    {
        return LogbookEntry::query()
            ->when(auth()->user()?->isSuperAdmin() !== true, fn (Builder $query) => $query->whereNull('archived_at'));
    }
}
