@extends('layouts.app')

@section('title', 'Activity Logs')
@section('page_title', 'Activity Logs')
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Activity Logs</li>
@endsection

@section('content')
    <div class="page-heading">
        <div>
            <h1>System Activity Logs</h1>
            <p>Read-only audit trail of sign-ins, logbook saves, edits, and administrative actions.</p>
        </div>
        <span class="badge badge-gold align-self-start"><i class="bi bi-shield-lock me-1"></i> Protected records</span>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4">
            <div class="kpi-card">
                <span class="kpi-icon"><i class="bi bi-activity"></i></span>
                <div><div class="kpi-label">Activities today</div><div class="kpi-value">{{ number_format($stats['today']) }}</div></div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="kpi-card">
                <span class="kpi-icon gold"><i class="bi bi-calendar-week"></i></span>
                <div><div class="kpi-label">This week</div><div class="kpi-value">{{ number_format($stats['week']) }}</div></div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="kpi-card">
                <span class="kpi-icon green"><i class="bi bi-database-check"></i></span>
                <div><div class="kpi-label">Total recorded</div><div class="kpi-value">{{ number_format($stats['total']) }}</div></div>
            </div>
        </div>
    </div>

    <div class="card table-card">
        <form method="GET" action="{{ route('activities.index') }}" class="p-3 border-bottom">
            <div class="filter-bar">
                <div>
                    <label class="form-label" for="search">Search</label>
                    <div class="search-input">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" id="search" name="search" value="{{ $filters['search'] }}" placeholder="Description or personnel">
                    </div>
                </div>
                <div>
                    <label class="form-label" for="type">Activity type</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">All types</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected($filters['type'] === $type)>{{ ucwords(str_replace('_', ' ', $type)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="from">From</label>
                    <input type="date" class="form-control" id="from" name="from" value="{{ $filters['from'] }}">
                </div>
                <div>
                    <label class="form-label" for="to">To</label>
                    <input type="date" class="form-control" id="to" name="to" value="{{ $filters['to'] }}">
                </div>
                <div class="d-flex align-items-end gap-2 filter-actions">
                    <button class="btn btn-dmw flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('activities.index') }}" class="btn btn-soft"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date &amp; time</th>
                        <th>Personnel</th>
                        <th>Activity</th>
                        <th>Description</th>
                        <th>Record</th>
                        <th>IP address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        <tr>
                            <td class="text-nowrap">
                                {{ $activity->created_at?->format('M j, Y') }}
                                <div class="client-sub">{{ $activity->created_at?->format('g:i A') }}</div>
                            </td>
                            <td>
                                <div class="client-name">{{ $activity->actor_name }}</div>
                                <div class="client-sub">{{ $activity->actor_role }}</div>
                            </td>
                            <td><span class="badge badge-soft">{{ ucwords(str_replace('_', ' ', $activity->activity_type)) }}</span></td>
                            <td style="max-width:420px">{{ $activity->description }}</td>
                            <td class="text-nowrap">
                                @if ($activity->record_type)
                                    <span class="client-sub">{{ $activity->record_type }} #{{ $activity->record_id }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-nowrap" style="font-family:Consolas,monospace;font-size:.72rem">{{ $activity->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="table-empty"><i class="bi bi-clock-history"></i><strong>No activity records found</strong>System activity will appear here.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($activities->hasPages())
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2 border-top">
                <span class="text-muted" style="font-size:.72rem">Page {{ $activities->currentPage() }} of {{ $activities->lastPage() }}</span>
                {{ $activities->links() }}
            </div>
        @endif
    </div>

    <p class="text-muted mt-3" style="font-size:.72rem">
        <i class="bi bi-lock me-1"></i>Activity logs cannot be edited or deleted from the application. Retain according to the DMW records retention policy.
    </p>
@endsection
