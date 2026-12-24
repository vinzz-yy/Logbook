@extends('layouts.app')

@section('title', 'Logbook Records')
@section('page_title', 'Logbook Records')
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Logbook Records</li>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/logbook.css') }}">
@endpush

@section('content')
    @php
        $currentSort = $filters['sort'] ?? 'date';
        $currentDirection = $filters['direction'] ?? 'desc';
        $sortLink = function (string $column) use ($currentSort, $currentDirection) {
            $query = request()->query();
            unset($query['page']);
            $query['sort'] = $column;
            $query['direction'] = $currentSort === $column && $currentDirection === 'asc' ? 'desc' : 'asc';

            return route('logbook.index', $query);
        };
        $sortIcon = function (string $column) use ($currentSort, $currentDirection) {
            if ($currentSort !== $column) {
                return 'bi-arrow-down-up';
            }

            return $currentDirection === 'asc' ? 'bi-sort-up' : 'bi-sort-down';
        };
        $alphaSortLink = function (string $direction) {
            $query = request()->query();
            unset($query['page']);
            $query['sort'] = 'client';
            $query['direction'] = $direction;

            return route('logbook.index', $query);
        };
    @endphp

    <div class="page-heading">
        <div>
            <h1>Logbook Records</h1>
            <p>Review saved personal information and visit details. Each row is one client visit.</p>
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
        </div>
    </div>

    <div class="logbook-stats">
        <div class="logbook-stat">
            <i class="bi bi-people"></i>
            <div><div class="n">{{ number_format($stats['today']) }}</div><div class="l">Records today</div></div>
        </div>
        <div class="logbook-stat">
            <i class="bi bi-journal-text" style="color:var(--dmw-blue)"></i>
            <div><div class="n">{{ number_format($stats['total']) }}</div><div class="l">Total records</div></div>
        </div>
        <div class="logbook-stat">
            <i class="bi bi-calendar-week"></i>
            <div><div class="n">{{ number_format($stats['week']) }}</div><div class="l">This week</div></div>
        </div>
        <div class="logbook-stat">
            <i class="bi bi-calendar-month" style="color:var(--dmw-green)"></i>
            <div><div class="n">{{ number_format($stats['month']) }}</div><div class="l">This month</div></div>
        </div>
    </div>

    <div class="card table-card">
        <form method="GET" action="{{ route('logbook.index') }}" id="logbookFilters" class="logbook-toolbar">
            <div class="filter-row">
                <div class="filter-field filter-search">
                    <label class="form-label" for="search">Search</label>
                    <div class="search-input">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" id="search" name="search" value="{{ $filters['search'] }}" placeholder="Name, reference, purpose...">
                    </div>
                </div>
                <div class="filter-field">
                    <label class="form-label" for="purpose">Purpose</label>
                    <select class="form-select" id="purpose" name="purpose">
                        <option value="">All purposes</option>
                        @foreach ($purposes as $purpose)
                            <option value="{{ $purpose->id }}" @selected((string) $filters['purpose'] === (string) $purpose->id)>{{ $purpose->purpose_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field">
                    <label class="form-label" for="municipality">Municipality</label>
                    <input type="text" class="form-control" id="municipality" name="municipality" value="{{ $filters['municipality'] }}" placeholder="Any municipality">
                </div>
                <div class="filter-field filter-field-sm">
                    <label class="form-label" for="from">From date</label>
                    <input type="date" class="form-control" id="from" name="from" value="{{ $filters['from'] ?? $filters['date'] }}" max="{{ now()->toDateString() }}">
                </div>
                <div class="filter-field filter-field-sm">
                    <label class="form-label" for="to">To date</label>
                    <input type="date" class="form-control" id="to" name="to" value="{{ $filters['to'] ?? $filters['date'] }}" max="{{ now()->toDateString() }}">
                </div>
                @if (auth()->user()->isSuperAdmin())
                    <div class="filter-field filter-field-sm">
                        <label class="form-label" for="archived">Status</label>
                        <select class="form-select" id="archived" name="archived">
                            <option value="0" @selected($filters['archived'] !== '1')>Active records</option>
                            <option value="1" @selected($filters['archived'] === '1')>Archived only</option>
                        </select>
                    </div>
                @endif
                <div class="filter-actions">
                    <button type="submit" class="btn btn-dmw"><i class="bi bi-funnel me-1"></i>Apply</button>
                    <a href="{{ route('logbook.index') }}" class="btn btn-soft" title="Reset filters"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </div>
        </form>

        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom" style="font-size:.75rem;color:var(--muted)">
            <span>Showing {{ $entries->firstItem() ?? 0 }}–{{ $entries->lastItem() ?? 0 }} of {{ number_format($entries->total()) }} records</span>
            <span class="d-none d-md-inline"><i class="bi bi-info-circle me-1"></i>Click a column heading to sort</span>
        </div>

        <div class="table-responsive">
            <table class="table align-middle logbook-table">
                <thead>
                    <tr>
                        <th style="width:48px">No.</th>
                        @foreach ([
                            'reference' => 'Reference',
                            'client' => 'Client',
                            'contact' => 'Contact',
                            'worker_type' => 'Classification',
                            'sex' => 'Sex',
                            'age' => 'Age',
                            'purpose' => 'Purpose of visit',
                            'province' => 'Province',
                            'municipality' => 'Municipality',
                            'barangay' => 'Barangay',
                            'date' => 'Date',
                            'time' => 'Time (PHT)',
                        ] as $column => $label)
                            <th>
                                <a href="{{ $sortLink($column) }}" class="sort-link {{ $currentSort === $column ? 'active' : '' }}" title="Sort by {{ strtolower($label) }}">
                                    {{ $label }} <i class="bi {{ $sortIcon($column) }}"></i>
                                </a>
                            </th>
                        @endforeach
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="text-muted">{{ $entries->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="ref-cell">
                                    <a href="#" class="ref text-decoration-none" data-view-entry="{{ $entry->id }}">{{ $entry->reference_number }}</a>
                                    @if ($entry->archived_at)
                                        <span class="badge badge-soft" style="font-size:.6rem">Archived</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="client-name">{{ $entry->client->full_name }}</span>
                            </td>
                            <td class="text-nowrap">{{ $entry->client->contact_number ?: '—' }}</td>
                            <td class="text-nowrap">{{ $entry->client->worker_type_label }}</td>
                            <td class="text-nowrap">{{ $entry->client->sex_label }}</td>
                            <td class="text-nowrap">{{ $entry->client->age ?? '—' }}</td>
                            <td>{{ $entry->purpose_label }}</td>
                            <td>{{ $entry->province_label }}</td>
                            <td>{{ $entry->municipality_label }}</td>
                            <td>{{ $entry->barangay_label }}</td>
                            <td class="text-nowrap">{{ $entry->visit_date_label }}</td>
                            <td class="text-nowrap">{{ $entry->arrival_time_label }}</td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-soft" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                            title="Actions for {{ $entry->reference_number }}"
                                            aria-label="Actions for {{ $entry->reference_number }}"
                                            data-bs-popper-config='{"strategy":"fixed","modifiers":[{"name":"preventOverflow","options":{"boundary":"viewport","rootBoundary":"viewport"}},{"name":"flip","options":{"boundary":"viewport"}}]}'>
                                        <i class="bi bi-three-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><button class="dropdown-item" type="button" data-view-entry="{{ $entry->id }}"><i class="bi bi-eye"></i> View details</button></li>
                                        <li><a class="dropdown-item" href="{{ route('logbook.print', $entry) }}" target="_blank"><i class="bi bi-printer"></i> Print record</a></li>
                                        @if (auth()->user()->isSuperAdmin())
                                            <li><hr class="dropdown-divider"></li>
                                            @if ($entry->archived_at)
                                                <li>
                                                    <form method="POST" action="{{ route('logbook.restore', $entry) }}">
                                                        @csrf
                                                        <button class="dropdown-item"><i class="bi bi-arrow-counterclockwise"></i> Restore record</button>
                                                    </form>
                                                </li>
                                            @else
                                                <li>
                                                    <form method="POST" action="{{ route('logbook.archive', $entry) }}"
                                                          data-confirm="Archive {{ $entry->reference_number }}? It will be hidden from the active logbook but retained for audit."
                                                          data-confirm-title="Archive logbook record">
                                                        @csrf
                                                        <button class="dropdown-item text-danger"><i class="bi bi-archive"></i> Archive record</button>
                                                    </form>
                                                </li>
                                            @endif
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14">
                                <div class="table-empty">
                                    <i class="bi bi-journal-x"></i>
                                    <strong>No logbook records found</strong>
                                    Adjust the filters or ask the client to submit a new logbook entry.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($entries->hasPages())
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2 border-top">
                <span class="text-muted" style="font-size:.72rem">Page {{ $entries->currentPage() }} of {{ $entries->lastPage() }}</span>
                {{ $entries->links() }}
            </div>
        @endif
    </div>

    {{-- Entry detail modal --}}
    <div class="modal fade" id="entryModal" tabindex="-1" aria-labelledby="entryModalLabel" aria-hidden="true"
         data-detail-url="{{ route('logbook.show', ['logbook' => '__ID__']) }}"
         data-print-url="{{ route('logbook.print', ['logbook' => '__ID__']) }}">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="entryModalLabel">Logbook record details</h5>
                        <p class="subtitle"><span class="detail-header-ref" id="detailRef">—</span></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6 class="detail-section-title mb-2">Personal information</h6>
                    <div class="detail-grid">
                        <div class="detail-item"><div class="label">Full name</div><div class="value" id="detailName">—</div></div>
                        <div class="detail-item"><div class="label">Sex</div><div class="value" id="detailSex">—</div></div>
                        <div class="detail-item"><div class="label">Age</div><div class="value" id="detailAge">—</div></div>
                        <div class="detail-item"><div class="label">Contact number</div><div class="value" id="detailContact">—</div></div>
                        <div class="detail-item"><div class="label">Worker classification</div><div class="value" id="detailWorkerType">—</div></div>
                        <div class="detail-item"><div class="label">Reference number</div><div class="value" id="detailReference">—</div></div>
                        <div class="detail-item"><div class="label">Date recorded</div><div class="value" id="detailDate">—</div></div>
                        <div class="detail-item"><div class="label">Time recorded</div><div class="value" id="detailTime">—</div></div>
                    </div>

                    <h6 class="detail-section-title mt-4 mb-2">Visit details</h6>
                    <div class="detail-grid">
                        <div class="detail-item"><div class="label">Purpose of visit</div><div class="value" id="detailPurpose">—</div></div>
                        <div class="detail-item"><div class="label">Location / destination</div><div class="value" id="detailLocation">—</div></div>
                        <div class="detail-item"><div class="label">Province</div><div class="value" id="detailProvince">—</div></div>
                        <div class="detail-item"><div class="label">Municipality</div><div class="value" id="detailMunicipality">—</div></div>
                        <div class="detail-item"><div class="label">Barangay</div><div class="value" id="detailBarangay">—</div></div>
                        <div class="detail-item"><div class="label">Specific office / establishment</div><div class="value" id="detailOffice">—</div></div>
                        <div class="detail-item"><div class="label">Other visit information</div><div class="value" id="detailConcerns">—</div></div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <a href="#" class="btn btn-soft" id="detailPrint" target="_blank"><i class="bi bi-printer me-1"></i>Print</a>
                    <button type="button" class="btn btn-dmw" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Asset::url('js/logbook.js') }}"></script>
@endpush
