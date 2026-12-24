@php
    $user = auth()->user();
    $systemName = \App\Models\SystemSetting::get('system_name', 'DMW Digital Logbook');
    $logoUrl = \App\Models\SystemSetting::logoUrl();
@endphp
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <img src="{{ $logoUrl }}" alt="DMW seal">
        <span class="brand-divider" aria-hidden="true"></span>
        <div class="brand-text">
            <span class="brand-title">{{ $systemName }}</span>
            <span class="brand-sub">San Fernando City, La Union</span>
        </div>
    </div>

    <nav class="sidebar-scroll" aria-label="Main navigation">
        <div class="nav-section">Overview</div>
        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard', 'admin.dashboard', 'super-admin.dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2"></i> Dashboard
        </a>

        <div class="nav-section">Operations</div>
        <a href="{{ route('logbook.index') }}" class="nav-link {{ request()->routeIs('logbook.*') ? 'active' : '' }}">
            <i class="bi bi-database"></i> Logbook Records
        </a>
        <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-bar-graph"></i> Reports
        </a>
        <a href="{{ route('activities.index') }}" class="nav-link {{ request()->routeIs('activities.*') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i> Activity Logs
        </a>

        @if ($user->isSuperAdmin())
            <div class="nav-section">Administration</div>
            <a href="{{ route('super-admin.users.index') }}" class="nav-link {{ request()->routeIs('super-admin.users.*') ? 'active' : '' }}">
                <i class="bi bi-person-gear"></i> User Management
            </a>
            <a href="{{ route('super-admin.settings.index') }}" class="nav-link {{ request()->routeIs('super-admin.settings.*') ? 'active' : '' }}">
                <i class="bi bi-sliders"></i> System Settings
            </a>
        @endif
    </nav>

    <div class="sidebar-foot">
        <i class="bi bi-shield-check"></i>
        <span>DMW secured system &bull; v1.0</span>
    </div>
</aside>
