<?php

namespace App\Support;

use App\Models\Client;
use App\Models\VisitPurpose;
use Illuminate\Database\Eloquent\Builder;

class LogbookSort
{
    /**
     * Columns accepted from the sort query parameter.
     */
    public const COLUMNS = [
        'reference',
        'client',
        'contact',
        'worker_type',
        'sex',
        'age',
        'purpose',
        'province',
        'municipality',
        'barangay',
        'date',
        'time',
    ];

    public static function apply(Builder $query, ?string $sort, ?string $direction): Builder
    {
        $sort = in_array($sort, self::COLUMNS, true) ? $sort : 'date';
        $direction = strtolower((string) $direction) === 'asc' ? 'asc' : 'desc';

        $client = fn (string $column) => Client::query()
            ->select($column)
            ->whereColumn('clients.id', 'logbook_entries.client_id')
            ->limit(1);

        $purpose = VisitPurpose::query()
            ->select('purpose_name')
            ->whereColumn('visit_purposes.id', 'logbook_entries.visit_purpose_id')
            ->limit(1);

        $query = match ($sort) {
            'reference' => $query->orderBy('logbook_entries.reference_number', $direction),
            'client' => $query
                ->orderBy($client('last_name'), $direction)
                ->orderBy($client('first_name'), $direction),
            'contact' => $query->orderBy($client('contact_number'), $direction),
            'worker_type' => $query->orderBy($client('worker_types'), $direction),
            'sex' => $query->orderBy($client('sex'), $direction),
            'age' => $query->orderBy($client('age'), $direction),
            'purpose' => $query->orderBy($purpose, $direction),
            'province' => $query->orderBy('logbook_entries.visit_province', $direction),
            'municipality' => $query->orderBy('logbook_entries.visit_municipality', $direction),
            'barangay' => $query->orderBy('logbook_entries.visit_barangay', $direction),
            'time' => $query
                ->orderBy('logbook_entries.arrival_time', $direction)
                ->orderBy('logbook_entries.visit_date', $direction),
            default => $query
                ->orderBy('logbook_entries.visit_date', $direction)
                ->orderBy('logbook_entries.arrival_time', $direction),
        };

        return $query->orderBy('logbook_entries.id', $direction);
    }
}
