@php
    $firstRow = method_exists($report['entries'], 'firstItem')
        ? ($report['entries']->firstItem() ?? 1)
        : 1;
@endphp
<div class="table-responsive">
    <table class="report-table report-data-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Reference No.</th>
                <th>Client name</th>
                <th>Contact</th>
                <th>Sex</th>
                <th class="num">Age</th>
                <th>Purpose of visit</th>
                <th>Province</th>
                <th>Municipality</th>
                <th>Barangay</th>
                <th>Date recorded</th>
                <th>Time</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['entries'] as $entry)
                <tr>
                    <td class="text-nowrap">{{ $firstRow + $loop->index }}</td>
                    <td class="text-nowrap">{{ $entry->reference_number }}</td>
                    <td>{{ $entry->client->full_name }}</td>
                    <td class="text-nowrap">{{ $entry->client->contact_number }}</td>
                    <td class="text-nowrap">{{ $entry->client->sex_label }}</td>
                    <td class="num text-nowrap">{{ $entry->client->age ?? '—' }}</td>
                    <td>{{ $entry->purpose_label }}</td>
                    <td>{{ $entry->province_label }}</td>
                    <td>{{ $entry->municipality_label }}</td>
                    <td>{{ $entry->barangay_label }}</td>
                    <td class="text-nowrap">{{ $entry->visit_date?->format('Y-m-d') }}</td>
                    <td class="text-nowrap">{{ $entry->arrival_time }}</td>
                </tr>
            @empty
                <tr><td colspan="12">No logbook records matched the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
