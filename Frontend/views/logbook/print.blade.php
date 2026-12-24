@php
    $logoUrl = \App\Models\SystemSetting::logoUrl();
    $office = \App\Models\SystemSetting::get('office_name', 'Department of Migrant Workers');
    $address = \App\Models\SystemSetting::get('office_address', 'San Fernando City, La Union');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $entry->reference_number }} — Personal Logbook Record</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/app.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/reports.css') }}">
    <style>
        body { background: #f5f7fa; }
        .sheet { max-width: 820px; margin: 1.5rem auto; background: #fff; padding: 2rem; border: 1px solid var(--border); border-radius: 10px; }
        .kv { display: grid; grid-template-columns: 180px 1fr; gap: .55rem 1rem; font-size: .88rem; }
        .kv .k { color: var(--muted); font-weight: 600; }
        @media print {
            body { background: #fff; }
            .sheet { margin: 0; border: 0; padding: 0; max-width: none; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="no-print d-flex justify-content-between align-items-center p-3" style="max-width:820px;margin:0 auto">
    <a href="{{ url()->previous() }}" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <button class="btn btn-dmw btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print record</button>
</div>

<div class="sheet">
    <div class="report-letterhead">
        <img src="{{ $logoUrl }}" alt="DMW seal">
        <div>
            <div class="gov">Republic of the Philippines</div>
            <div class="dept">{{ $office }}</div>
            <div class="addr">{{ $address }}</div>
        </div>
        <div class="ms-auto text-end" style="font-size:.72rem;color:var(--muted)">
            <div>Personal Logbook Record</div>
            <div class="fw-bold" style="font-family:Consolas,monospace;color:var(--dmw-blue)">{{ $entry->reference_number }}</div>
        </div>
    </div>

    <h2 class="report-title">LOGBOOK RECORD</h2>
    <div class="report-period">{{ $entry->visit_date_label }} &bull; {{ $entry->arrival_time_label }}</div>

    <h6 class="detail-section-title">Personal information</h6>
    <div class="kv mt-2">
        <span class="k">Full name</span><span>{{ $entry->client->full_name }}</span>
        <span class="k">Sex</span><span>{{ $entry->client->sex_label }}</span>
        <span class="k">Age</span><span>{{ $entry->client->age ?? '—' }}</span>
        <span class="k">Contact number</span><span>{{ $entry->client->contact_number }}</span>
        <span class="k">Worker classification</span><span>{{ $entry->client->worker_type_label }}</span>
        <span class="k">Reference number</span><span>{{ $entry->reference_number }}</span>
        <span class="k">Date recorded</span><span>{{ $entry->visit_date_label }}</span>
        <span class="k">Time recorded</span><span>{{ $entry->arrival_time_label }}</span>
    </div>

    <h6 class="detail-section-title mt-4">Visit details</h6>
    <div class="kv mt-2">
        <span class="k">Purpose of visit</span><span>{{ $entry->purpose_label }}</span>
        <span class="k">Location / destination</span><span>{{ $entry->visit_location_label }}</span>
        <span class="k">Province</span><span>{{ $entry->province_label }}</span>
        <span class="k">Municipality</span><span>{{ $entry->municipality_label }}</span>
        <span class="k">Barangay</span><span>{{ $entry->barangay_label }}</span>
        <span class="k">Specific office / establishment</span><span>{{ $entry->office_label }}</span>
        <span class="k">Other visit information</span><span>{{ $entry->additional_concerns ?: 'Not recorded' }}</span>
    </div>

    <div class="mt-4 small text-muted">
        Privacy consent: {{ $entry->consent ? 'Acknowledged (v'.$entry->consent->privacy_notice_version.' on '.$entry->consent->consented_at?->format('M j, Y g:i A').')' : 'Not recorded' }}.
    </div>

    <div class="report-note">
        Generated {{ now()->format('F j, Y g:i A') }} &bull; {{ \App\Models\SystemSetting::get('system_name', 'DMW Digital Logbook') }} &bull; San Fernando City, La Union
    </div>
</div>
</body>
</html>
