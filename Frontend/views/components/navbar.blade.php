@php
    $user = auth()->user();
@endphp
<header class="topbar">
    <button class="icon-btn d-lg-none" type="button" data-sidebar-toggle aria-label="Toggle navigation">
        <i class="bi bi-list"></i>
    </button>

    <div class="page-context">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                @yield('breadcrumb')
            </ol>
        </nav>
        <h1 class="page-title">@yield('page_title', 'Dashboard')</h1>
    </div>

    <div class="topbar-actions">
        <div class="dropdown">
            <button class="profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="avatar">{{ $user->initials }}</span>
                <span class="profile-meta">
                    <span class="name">{{ $user->name }}</span>
                    <span class="role">{{ $user->role_label }}</span>
                </span>
                <i class="bi bi-chevron-down small text-muted"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right"></i> Sign out
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
