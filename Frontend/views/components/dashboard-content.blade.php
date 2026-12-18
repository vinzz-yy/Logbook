@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/dashboard.css') }}">
@endpush

<div class="page-heading">
    <div>
        <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }}</h1>
        <p>Live statistical overview of logbook activity for {{ $data['range']['label'] }}.</p>
    </div>
</div>

<div class="dash-toolbar no-print">
    <div class="period-tabs" role="group" aria-label="Dashboard period">
        @foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'year' => 'This year', 'custom' => 'Custom'] as $value => $label)
            <button type="button" data-period="{{ $value }}" class="{{ ($filters['period'] ?? 'month') === $value ? 'active' : '' }}">{{ $label }}</button>
        @endforeach
    </div>

    <div class="dash-custom-range {{ ($filters['period'] ?? 'month') === 'custom' ? '' : 'd-none' }}" id="customRange">
        <input type="date" class="form-control" id="rangeFrom" value="{{ $filters['from'] ?? $data['range']['start'] }}" max="{{ now()->toDateString() }}">
        <span class="text-muted small">to</span>
        <input type="date" class="form-control" id="rangeTo" value="{{ $filters['to'] ?? $data['range']['end'] }}" max="{{ now()->toDateString() }}">
        <button type="button" class="btn btn-dmw btn-sm" id="applyRange">Apply</button>
    </div>

    <div class="text-muted small">
        <i class="bi bi-calendar3 me-1"></i><span data-range-label>{{ $data['range']['start_label'] }} to {{ $data['range']['end_label'] }}</span>
    </div>
</div>

<div id="dashboardRegion">
    <div class="row g-3 mb-3">
        @php
            $cards = [
                ['key' => 'total_entries', 'label' => 'Logbook entries', 'icon' => 'bi-journal-text', 'tone' => ''],
                ['key' => 'total_visitors', 'label' => 'Total visitors', 'icon' => 'bi-people', 'tone' => 'gold'],
                ['key' => 'today', 'label' => 'Records today', 'icon' => 'bi-person-check', 'tone' => 'green'],
                ['key' => 'month', 'label' => 'Records this month', 'icon' => 'bi-calendar-month', 'tone' => ''],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="col-6 col-xl-3">
                <div class="kpi-card">
                    <span class="kpi-icon {{ $card['tone'] }}"><i class="bi {{ $card['icon'] }}"></i></span>
                    <div>
                        <div class="kpi-label">{{ $card['label'] }}</div>
                        <div class="kpi-value" data-kpi="{{ $card['key'] }}">{{ number_format($data['kpis'][$card['key']]) }}</div>
                        <div class="kpi-meta">Live database record</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card chart-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Daily activity</h2>
                        <p class="subtitle">Logbook records across the selected period</p>
                    </div>
                    <span class="badge badge-blue">{{ number_format($data['kpis']['total_entries']) }} entries</span>
                </div>
                <div class="card-body"><div class="chart-wrap"><canvas id="dailyChart" aria-label="Daily logbook records"></canvas></div></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card chart-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Weekly trend</h2>
                        <p class="subtitle">Last eight weeks</p>
                    </div>
                </div>
                <div class="card-body"><div class="chart-wrap"><canvas id="weeklyChart" aria-label="Weekly logbook records"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12">
            <div class="card chart-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Monthly activity</h2>
                        <p class="subtitle">Last twelve months</p>
                    </div>
                </div>
                <div class="card-body"><div class="chart-wrap"><canvas id="monthlyChart" aria-label="Monthly logbook records"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Recent logbook records</h2>
                        <p class="subtitle">Latest visits recorded in the system</p>
                    </div>
                    <a href="{{ route('logbook.index') }}" class="btn btn-sm btn-soft">View all</a>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Client</th>
                                <th>Purpose of visit</th>
                                <th>Date recorded</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data['recent_entries'] as $entry)
                                <tr>
                                    <td><span class="ref">{{ $entry->reference_number }}</span></td>
                                    <td><span class="client-name">{{ $entry->client->full_name }}</span></td>
                                    <td>{{ $entry->purpose_label }}</td>
                                    <td class="text-nowrap">{{ $entry->visit_date_label }} &bull; {{ $entry->arrival_time_label }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><div class="table-empty"><i class="bi bi-journal-x"></i><strong>No logbook records yet</strong>New records will appear here.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Recent activity</h2>
                        <p class="subtitle">System audit trail</p>
                    </div>
                    <a href="{{ route('activities.index') }}" class="btn btn-sm btn-soft">All</a>
                </div>
                <div class="card-body">
                    <ul class="mini-list">
                        @forelse ($data['recent_activities'] as $activity)
                            <li>
                                <span class="mini-avatar">{{ strtoupper(substr($activity->user?->name ?? 'S', 0, 1)) }}{{ strtoupper(substr($activity->user?->name ?? 'Y', -1)) }}</span>
                                <div class="mini-body">
                                    <span class="mini-title">{{ $activity->description }}</span>
                                    <span class="mini-meta">{{ $activity->actor_name }} &bull; {{ $activity->created_at?->diffForHumans() }}</span>
                                </div>
                            </li>
                        @empty
                            <li><div class="mini-meta">No recorded activity yet.</div></li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
    <script>
        window.DMW_DASHBOARD = {
            endpoint: "{{ route('dashboard.data') }}",
            period: "{{ $filters['period'] ?? 'month' }}",
            initial: @json(['kpis' => $data['kpis'], 'charts' => $data['charts'], 'range' => $data['range']])
        };
    </script>
    <script src="{{ \App\Support\Asset::url('js/dashboard.js') }}"></script>
@endpush
