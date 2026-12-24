@extends('layouts.app')

@section('title', 'Reports')
@section('page_title', 'Reports')
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Reports</li>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/reports.css') }}">
@endpush

@section('content')
    @php
        $exportQuery = request()->query();
        unset($exportQuery['format']);
        $currentSort = $filters['sort'] ?? 'date';
        $currentDirection = $filters['direction'] ?? 'desc';
        $alphaSortLink = function (string $direction) {
            $query = request()->query();
            unset($query['page']);
            $query['sort'] = 'client';
            $query['direction'] = $direction;

            return route('reports.index', $query);
        };
    @endphp

    <div class="page-heading">
        <div>
            <h1>Reports</h1>
            <p>Review and export live logbook records for the selected period.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="sort-caption">Sort client</span>
            <div class="btn-group sort-alpha" role="group" aria-label="Sort client name">
                <a href="{{ $alphaSortLink('asc') }}"
                   class="btn btn-soft {{ $currentSort === 'client' && $currentDirection === 'asc' ? 'active' : '' }}"
                   title="Sort client name from A to Z"
                   @if ($currentSort === 'client' && $currentDirection === 'asc') aria-current="true" @endif>
                    <i class="bi bi-sort-alpha-down"></i> A to Z
                </a>
                <a href="{{ $alphaSortLink('desc') }}"
                   class="btn btn-soft {{ $currentSort === 'client' && $currentDirection === 'desc' ? 'active' : '' }}"
                   title="Sort client name from Z to A"
                   @if ($currentSort === 'client' && $currentDirection === 'desc') aria-current="true" @endif>
                    <i class="bi bi-sort-alpha-down-alt"></i> Z to A
                </a>
            </div>
            <div class="dropdown">
                <button class="btn btn-dmw dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download me-1"></i> Generate Report
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="{{ route('reports.export', array_merge($exportQuery, ['format' => 'pdf'])) }}" data-no-ajax>
                            <i class="bi bi-file-earmark-pdf"></i> PDF
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('reports.export', array_merge($exportQuery, ['format' => 'xlsx'])) }}" data-no-ajax>
                            <i class="bi bi-file-earmark-excel"></i> Excel (XLSX)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('reports.export', array_merge($exportQuery, ['format' => 'csv'])) }}" data-no-ajax>
                            <i class="bi bi-filetype-csv"></i> CSV
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('reports.export', array_merge($exportQuery, ['format' => 'docx'])) }}" data-no-ajax>
                            <i class="bi bi-file-earmark-word"></i> Word (DOCX)
                        </a>
                    </li>
                </ul>
            </div>
            <a href="{{ route('reports.print', request()->query()) }}" target="_blank" class="btn btn-soft">
                <i class="bi bi-printer me-1"></i> Print
            </a>
        </div>
    </div>

    <div class="card report-filter-card">
        <form method="GET" action="{{ route('reports.index') }}" id="reportFilters">
            <div class="card-body">
                <div class="filter-row">
                    <div class="filter-field">
                        <label class="form-label" for="type">Report type</label>
                        <select class="form-select" id="type" name="type" data-auto-submit>
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['type'] ?? 'all') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-field filter-field-sm">
                        <label class="form-label" for="reportStart">Start date</label>
                        <input type="date" class="form-control" id="reportStart" name="start"
                               value="{{ old('start', $report['start']->toDateString()) }}">
                    </div>
                    <div class="filter-field filter-field-sm">
                        <label class="form-label" for="reportEnd">End date</label>
                        <input type="date" class="form-control" id="reportEnd" name="end"
                               value="{{ old('end', $report['end']->toDateString()) }}">
                    </div>
                    <div class="filter-field">
                        <label class="form-label" for="purpose">Purpose of visit</label>
                        <select class="form-select" id="purpose" name="purpose" data-auto-submit>
                            <option value="">All purposes</option>
                            @foreach ($purposes as $purpose)
                                <option value="{{ $purpose->id }}" @selected((string) ($filters['purpose'] ?? '') === (string) $purpose->id)>{{ $purpose->purpose_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-field">
                        <label class="form-label" for="municipality">Municipality</label>
                        <input type="text" class="form-control" id="municipality" name="municipality" value="{{ $filters['municipality'] ?? '' }}" placeholder="Any municipality">
                    </div>
                    <div class="filter-field filter-client">
                        <label class="form-label" for="client">Client name</label>
                        <input type="text" class="form-control" id="client" name="client" value="{{ $filters['client'] ?? '' }}" placeholder="Search by name">
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-dmw"><i class="bi bi-funnel me-1"></i>Generate</button>
                        <a href="{{ route('reports.index') }}" class="btn btn-soft" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="card-title mb-0">Report data</h2>
                <div class="text-muted" style="font-size:.72rem">{{ $report['title'] }} &bull; {{ $report['period_label'] }} &bull; Click a column heading to sort</div>
            </div>
            <span class="badge badge-blue">{{ number_format($report['total']) }} records</span>
        </div>
        <div class="card-body p-0">
            @include('reports.partials.table')
        </div>
        @if (method_exists($report['entries'], 'hasPages') && $report['entries']->hasPages())
            <div class="px-3 py-2 border-top">
                {{ $report['entries']->links() }}
            </div>
        @endif
        <div class="px-3 py-2 border-top" style="font-size:.7rem;color:var(--muted)">
            Generated {{ $report['generated_at']->format('F j, Y g:i A') }} &bull; Prepared by {{ $report['prepared_by'] }}
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Asset::url('js/reports.js') }}"></script>
@endpush
