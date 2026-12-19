@php
    $firstRow = method_exists($report['entries'], 'firstItem')
        ? ($report['entries']->firstItem() ?? 1)
        : 1;
    $tableFilters = $filters ?? ($report['filters'] ?? []);
    $currentSort = $tableFilters['sort'] ?? 'date';
    $currentDirection = $tableFilters['direction'] ?? 'desc';
    $sortLink = function (string $column) use ($currentSort, $currentDirection) {
        $query = request()->query();
        unset($query['page']);
        $query['sort'] = $column;
        $query['direction'] = $currentSort === $column && $currentDirection === 'asc' ? 'desc' : 'asc';

        return route('reports.index', $query);
    };
    $sortIcon = function (string $column) use ($currentSort, $currentDirection) {
        if ($currentSort !== $column) {
            return 'bi-arrow-down-up';
        }

        return $currentDirection === 'asc' ? 'bi-sort-up' : 'bi-sort-down';
    };
@endphp
<div class="table-responsive">
    <table class="report-table report-data-table">
        <thead>
            <tr>
                <th>No.</th>
                @foreach ([
                    'reference' => 'Reference No.',
                    'client' => 'Client name',
                    'contact' => 'Contact',
                    'worker_type' => 'Classification',
                    'sex' => 'Sex',
                    'age' => 'Age',
                    'purpose' => 'Purpose of visit',
                    'province' => 'Province',
                    'municipality' => 'Municipality',
                    'barangay' => 'Barangay',
                    'date' => 'Date recorded',
                    'time' => 'Time (PHT)',
                ] as $column => $label)
                    <th class="{{ $column === 'age' ? 'num' : '' }}">
                        <a href="{{ $sortLink($column) }}" class="sort-link {{ $currentSort === $column ? 'active' : '' }}" title="Sort by {{ strtolower($label) }}">
                            {{ $label }} <i class="bi {{ $sortIcon($column) }}"></i>
                        </a>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['entries'] as $entry)
                <tr>
                    <td class="text-nowrap">{{ $firstRow + $loop->index }}</td>
                    <td class="text-nowrap">{{ $entry->reference_number }}</td>
                    <td>{{ $entry->client->full_name }}</td>
                    <td class="text-nowrap">{{ $entry->client->contact_number }}</td>
                    <td class="text-nowrap">{{ $entry->client->worker_type_label }}</td>
                    <td class="text-nowrap">{{ $entry->client->sex_label }}</td>
                    <td class="num text-nowrap">{{ $entry->client->age ?? '—' }}</td>
                    <td>{{ $entry->purpose_label }}</td>
                    <td>{{ $entry->province_label }}</td>
                    <td>{{ $entry->municipality_label }}</td>
                    <td>{{ $entry->barangay_label }}</td>
                    <td class="text-nowrap">{{ $entry->visit_date_label }}</td>
                    <td class="text-nowrap">{{ $entry->arrival_time_label }}</td>
                </tr>
            @empty
                <tr><td colspan="13">No logbook records matched the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
