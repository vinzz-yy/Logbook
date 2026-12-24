@php
    $systemName = \App\Models\SystemSetting::get('system_name', 'DMW Digital Logbook');
    $logoUrl = \App\Models\SystemSetting::logoUrl();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0038A8">
    <title>Sign In — {{ $systemName }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/app.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/auth.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/responsive.css') }}">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <section class="auth-brand">
        <div>
            <img src="{{ $logoUrl }}" alt="Department of Migrant Workers seal" class="seal">
            <div class="gov">Republic of the Philippines</div>
            <h1>Department of Migrant Workers</h1>
            <p>Digital Logbook Management System for the DMW office in San Fernando City, La Union.</p>

            <ul class="auth-points">
                <li><i class="bi bi-shield-check"></i><span>Role-based access for Super Administrators and Front Desk Administrators.</span></li>
                <li><i class="bi bi-journal-check"></i><span>Live logbook monitoring, personal record management, and audit tracking.</span></li>
                <li><i class="bi bi-bar-chart-line"></i><span>Official daily, weekly, monthly, and yearly reports with exports.</span></li>
            </ul>
        </div>
        <div class="brand-footer">
            <div>DMW Regional Office I &bull; San Fernando City, La Union</div>
            <div>Authorized personnel only. All activity is recorded.</div>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <img src="{{ $logoUrl }}" alt="DMW seal" class="mobile-seal">
            <span class="auth-badge mb-2"><i class="bi bi-lock-fill"></i> Secure administrator access</span>
            <h2>Sign in</h2>
            <p class="sub">Use your assigned administrative account.</p>

            @if (session('error'))
                <div class="alert alert-danger py-2 px-3" style="font-size:.8rem">{{ session('error') }}</div>
            @endif
            @if (session('success'))
                <div class="alert alert-success py-2 px-3" style="font-size:.8rem">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" id="loginForm" class="needs-validation" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="username" class="form-label">Email or username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control @error('username') is-invalid @enderror"
                               id="username" name="username" value="{{ old('username') }}"
                               placeholder="superadmin@dmw.gov.ph" autocomplete="username" required autofocus>
                        @error('username')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                               id="password" name="password" autocomplete="current-password" required>
                        <button class="btn password-toggle" type="button" data-toggle-password="password" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="auth-links mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                        <label class="form-check-label" for="remember">Keep me signed in</label>
                    </div>
                    <span class="text-muted">Forgot password? Contact the Super Admin.</span>
                </div>

                <button type="submit" class="btn btn-dmw w-100 btn-lg">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign in
                </button>
            </form>

            <div class="d-flex justify-content-between mt-3" style="font-size:.78rem">
                <a href="{{ route('register') }}"><i class="bi bi-journal-plus me-1"></i>Start Logbook</a>
            </div>

            <div class="auth-footer">
                {{ $systemName }} &bull; {{ now()->year }}<br>
                Authorized access only. Sessions and activities are audited.
            </div>
        </div>
    </section>
</div>

<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ \App\Support\Asset::url('js/app.js') }}"></script>
<script src="{{ \App\Support\Asset::url('js/validation.js') }}"></script>
<script src="{{ \App\Support\Asset::url('js/auth.js') }}"></script>
</body>
</html>
