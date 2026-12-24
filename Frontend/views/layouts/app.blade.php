@php
    $systemName = \App\Models\SystemSetting::get('system_name', 'DMW Digital Logbook');
    $systemSubtitle = \App\Models\SystemSetting::get('system_subtitle', 'San Fernando City, La Union');
    $logoUrl = \App\Models\SystemSetting::logoUrl();
    $themeAccent = \App\Models\SystemSetting::get('theme_accent', '#0038A8');
    if (! preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $themeAccent)) {
        $themeAccent = '#0038A8';
    }
    [$themeR, $themeG, $themeB] = sscanf($themeAccent, '#%02x%02x%02x');
    $themeDark = sprintf('#%02x%02x%02x', round($themeR * 0.85), round($themeG * 0.85), round($themeB * 0.85));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $themeAccent }}">
    <title>@yield('title', 'Dashboard') — {{ $systemName }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/app.css') }}">
    <style>
        :root {
            --dmw-blue: {{ $themeAccent }};
            --dmw-blue-dark: {{ $themeDark }};
            --dmw-blue-soft: rgba({{ $themeR }}, {{ $themeG }}, {{ $themeB }}, 0.12);
        }
    </style>
    @stack('styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/responsive.css') }}">
</head>
<body>
<div class="app-shell">
    @include('components.sidebar')

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="main-area">
        @include('components.navbar')

        <main class="content">
            @include('components.notification')
            @yield('content')
        </main>

        @include('components.footer')
    </div>
</div>

@include('components.modal')

<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}" data-dmw-core></script>
<script src="{{ \App\Support\Asset::url('js/app.js') }}" data-dmw-core></script>
<script data-dmw-core>window.DMW_NOTIFICATIONS = {{ \App\Models\SystemSetting::get('notifications_enabled', '1') === '1' ? 'true' : 'false' }};</script>
<script src="{{ \App\Support\Asset::url('js/notifications.js') }}" data-dmw-core></script>
<script src="{{ \App\Support\Asset::url('js/validation.js') }}" data-dmw-core></script>
@stack('scripts')
</body>
</html>
