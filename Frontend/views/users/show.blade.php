@extends('layouts.app')

@section('title', 'Account Activity')
@section('page_title', 'Account Activity')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.users.index') }}">Users</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $user->username }}</li>
@endsection

@section('content')
    <div class="page-heading">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('super-admin.users.index') }}" class="btn btn-soft btn-icon"><i class="bi bi-arrow-left"></i></a>
            <span class="avatar avatar-lg">{{ $user->initials }}</span>
            <div>
                <h1 class="mb-0">{{ $user->name }}</h1>
                <p>{{ $user->username }} &bull; <span class="role-chip {{ $user->role }}">{{ $user->role_label }}</span></p>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="kpi-card"><span class="kpi-icon"><i class="bi bi-journal-check"></i></span><div><div class="kpi-label">Entries processed</div><div class="kpi-value">{{ $stats['processed'] }}</div></div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card"><span class="kpi-icon gold"><i class="bi bi-arrow-repeat"></i></span><div><div class="kpi-label">Status changes</div><div class="kpi-value">{{ $stats['status_changes'] }}</div></div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card"><span class="kpi-icon green"><i class="bi bi-activity"></i></span><div><div class="kpi-label">Logged activities</div><div class="kpi-value">{{ $stats['activities'] }}</div></div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card"><span class="kpi-icon"><i class="bi bi-shield-check"></i></span><div><div class="kpi-label">Account</div><div class="kpi-value" style="font-size:1rem">{{ $user->isActive() ? 'Active' : 'Inactive' }}</div></div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Account information</h2></div>
                <div class="card-body">
                    <div class="detail-grid" style="grid-template-columns:1fr">
                        <div class="detail-item"><div class="label">Full name</div><div class="value">{{ $user->name }}</div></div>
                        <div class="detail-item"><div class="label">Username</div><div class="value">{{ $user->username }}</div></div>
                        <div class="detail-item"><div class="label">Email address</div><div class="value">{{ $user->email }}</div></div>
                        <div class="detail-item"><div class="label">Contact number</div><div class="value">{{ $user->contact_number ?? '—' }}</div></div>
                        <div class="detail-item"><div class="label">Role</div><div class="value">{{ $user->role_label }}</div></div>
                        <div class="detail-item"><div class="label">Last sign-in</div><div class="value">{{ $user->last_login_at?->format('F j, Y g:i A') ?? 'Never' }}</div></div>
                        <div class="detail-item"><div class="label">Account created</div><div class="value">{{ $user->created_at?->format('F j, Y g:i A') }}</div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Recorded activity</h2></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Date</th><th>Activity</th><th>Description</th><th>IP</th></tr></thead>
                        <tbody>
                            @forelse ($activities as $activity)
                                <tr>
                                    <td class="text-nowrap">{{ $activity->created_at?->format('M j, Y g:i A') }}</td>
                                    <td><span class="badge badge-soft">{{ ucwords(str_replace('_', ' ', $activity->activity_type)) }}</span></td>
                                    <td>{{ $activity->description }}</td>
                                    <td style="font-family:Consolas,monospace;font-size:.7rem">{{ $activity->ip_address ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><div class="table-empty"><i class="bi bi-clock-history"></i><strong>No activity yet</strong></div></td></tr>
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
        </div>
    </div>
@endsection
