@php
    $logoUrl = \App\Models\SystemSetting::logoUrl();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }} — {{ $report['period_label'] }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/app.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/reports.css') }}">
</head>
<body style="background:#f5f7fa">
<div class="no-print d-flex justify-content-between align-items-center p-3" style="max-width:1100px;margin:0 auto">
    <a href="{{ route('reports.index', request()->query()) }}" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to reports</a>
    <button class="btn btn-dmw btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print report</button>
</div>

<div class="print-sheet" style="max-width:1100px;margin:0 auto 2rem">
    @include('reports.partials.document')
</div>

<script>window.addEventListener('load', function () { window.setTimeout(function () { window.print(); }, 600); });</script>
</body>
</html>
