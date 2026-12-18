<?php

namespace App\Services;

use App\Models\LogbookEntry;
use App\Support\LogbookSort;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    public const TYPES = [
        'all' => 'All Records',
        'daily' => 'Daily Report',
        'weekly' => 'Weekly Report',
        'monthly' => 'Monthly Report',
        'yearly' => 'Yearly Report',
        'custom' => 'Custom Date Range Report',
    ];

    public function build(array $filters): array
    {
        $type = $filters['type'] ?? 'all';
        $type = array_key_exists($type, self::TYPES) ? $type : 'all';

        [$start, $end] = $this->resolveRange($type, $filters);

        $entries = $this->entries()
            ->with(['client', 'purpose'])
            ->whereBetween('visit_date', [$start->toDateString(), $end->toDateString()])
            ->when($filters['client'] ?? null, function ($q, $name) {
                $term = '%'.trim($name).'%';
                $q->whereHas('client', function ($clientQuery) use ($term) {
                    $clientQuery->whereRaw("CONCAT_WS(' ', first_name, middle_name, last_name) LIKE ?", [$term]);
                });
            })
            ->when($filters['purpose'] ?? null, fn ($q, $purpose) => $q->where('visit_purpose_id', $purpose))
            ->when($filters['municipality'] ?? null, function ($q, $municipality) {
                $municipality = trim($municipality);

                if (strcasecmp($municipality, 'Not recorded') === 0) {
                    return $q->where(function ($missing) {
                        $missing->whereNull('visit_municipality')->orWhere('visit_municipality', '');
                    });
                }

                return $q->where('visit_municipality', 'like', '%'.$municipality.'%');
            });

        $entries = LogbookSort::apply($entries, $filters['sort'] ?? null, $filters['direction'] ?? null)->get();

        return [
            'type' => $type,
            'title' => self::TYPES[$type],
            'start' => $start,
            'end' => $end,
            'period_label' => $start->isSameDay($end)
                ? $start->format('F j, Y')
                : $start->format('F j, Y').' – '.$end->format('F j, Y'),
            'entries' => $entries,
            'total' => $entries->count(),
            'generated_at' => now(),
            'filters' => $filters,
            'prepared_by' => auth()->user()?->name ?? 'DMW Personnel',
        ];
    }

    /**
     * Archived records are visible only to Super Admins. Centralising the
     * visibility rule here prevents reports from bypassing the logbook guard.
     */
    private function entries(): Builder
    {
        return LogbookEntry::query()
            ->when(auth()->user()?->isSuperAdmin() !== true, fn (Builder $query) => $query->whereNull('archived_at'));
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(string $type, array $filters): array
    {
        if ($type === 'all') {
            $bounds = $this->entries()
                ->selectRaw('MIN(visit_date) as min_date, MAX(visit_date) as max_date')
                ->first();

            $start = ! empty($filters['start'])
                ? Carbon::parse($filters['start'])
                : ($bounds?->min_date ? Carbon::parse($bounds->min_date) : now());
            $end = ! empty($filters['end'])
                ? Carbon::parse($filters['end'])
                : ($bounds?->max_date ? Carbon::parse($bounds->max_date) : now());

            return [$start->copy()->startOfDay(), $end->copy()->endOfDay()];
        }

        $start = ! empty($filters['start']) ? Carbon::parse($filters['start']) : now();
        $end = ! empty($filters['end']) ? Carbon::parse($filters['end']) : $start->copy();

        return match ($type) {
            'weekly' => [$start->copy()->startOfWeek(), $start->copy()->endOfWeek()],
            'monthly' => [$start->copy()->startOfMonth(), $start->copy()->endOfMonth()],
            'yearly' => [$start->copy()->startOfYear(), $start->copy()->endOfYear()],
            default => [$start->copy()->startOfDay(), $end->copy()->endOfDay()],
        };
    }
}
