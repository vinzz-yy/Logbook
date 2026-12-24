@php
    $logoPath = public_path('assets/images/dmw-logo.png');
    $office = \App\Models\SystemSetting::get('office_name', 'Department of Migrant Workers');
    $address = \App\Models\SystemSetting::get('office_address', 'San Fernando City, La Union');
    $contact = \App\Models\SystemSetting::get('office_contact');
    $email = \App\Models\SystemSetting::get('office_email');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        @page { margin: 22px 24px 26px 24px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #171717; }
        .letterhead { width: 100%; border-bottom: 2px solid #0038A8; padding-bottom: 8px; margin-bottom: 10px; }
        .letterhead td { vertical-align: middle; }
        .logo { width: 58px; height: 58px; }
        .gov { font-size: 7px; letter-spacing: 1px; text-transform: uppercase; color: #64748B; }
        .dept { font-size: 14px; font-weight: bold; color: #0038A8; }
        .addr { font-size: 8px; color: #64748B; }
        .report-title { text-align: center; font-size: 13px; font-weight: bold; margin: 4px 0 2px; text-transform: uppercase; }
        .period { text-align: center; font-size: 9px; color: #64748B; margin-bottom: 8px; }
        .meta { font-size: 8px; color: #475569; border-bottom: 1px solid #E5E7EB; padding-bottom: 5px; margin-bottom: 8px; }
        .meta span { margin-right: 18px; }
        h3 { font-size: 9px; text-transform: uppercase; color: #0038A8; margin: 10px 0 4px; }
        table.data { width: 100%; border-collapse: collapse; font-size: 8px; margin-bottom: 6px; }
        table.data th, table.data td { border: 1px solid #CBD5E1; padding: 3px 4px; text-align: left; vertical-align: top; }
        table.data th { background: #EEF2F7; font-size: 7px; text-transform: uppercase; }
        table.records { font-size: 6.6px; }
        table.records th, table.records td { padding: 2px 3px; }
        .num { text-align: right; }
        .signatures { width: 100%; margin-top: 22px; }
        .signatures td { width: 45%; text-align: center; font-size: 8px; vertical-align: bottom; padding-top: 26px; }
        .sig-line { border-top: 1px solid #333; padding-top: 3px; font-weight: bold; }
        .muted { color: #64748B; font-size: 7px; }
    </style>
</head>
<body>
<table class="letterhead">
    <tr>
        <td style="width:62px"><img src="{{ $logoPath }}" class="logo" alt="DMW"></td>
        <td>
            <div class="gov">Republic of the Philippines</div>
            <div class="dept">{{ $office }}</div>
            <div class="addr">{{ $address }}@if ($contact) &bull; {{ $contact }}@endif @if ($email) &bull; {{ $email }}@endif</div>
        </td>
    </tr>
</table>

<div class="report-title">{{ $report['title'] }}</div>
<div class="period">Reporting period: {{ $report['period_label'] }}</div>

<div class="meta">
    <span><strong>Generated:</strong> {{ $report['generated_at']->format('F j, Y g:i A') }}</span>
    <span><strong>Total records:</strong> {{ number_format($report['total']) }}</span>
    <span><strong>Prepared by:</strong> {{ $report['prepared_by'] }}</span>
</div>

<h3>Logbook records ({{ number_format($report['total']) }})</h3>
<table class="data records">
    <thead>
        <tr>
            <th>No.</th><th>Reference No.</th><th>Client name</th><th>Contact</th><th>Classification</th><th>Sex</th><th class="num">Age</th>
            <th>Purpose of visit</th><th>Province</th><th>Municipality</th><th>Barangay</th><th>Date recorded</th><th>Time (PHT)</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['entries'] as $entry)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $entry->reference_number }}</td>
                <td>{{ $entry->client->full_name }}</td>
                <td>{{ $entry->client->contact_number }}</td>
                <td>{{ $entry->client->worker_type_label }}</td>
                <td>{{ $entry->client->sex_label }}</td>
                <td class="num">{{ $entry->client->age ?? '—' }}</td>
                <td>{{ $entry->purpose_label }}</td>
                <td>{{ $entry->province_label }}</td>
                <td>{{ $entry->municipality_label }}</td>
                <td>{{ $entry->barangay_label }}</td>
                <td>{{ $entry->visit_date_label }}</td>
                <td>{{ $entry->arrival_time_label }}</td>
            </tr>
        @empty
            <tr><td colspan="13">No logbook records matched the selected filters.</td></tr>
        @endforelse
    </tbody>
</table>

<table class="signatures">
    <tr>
        <td>
            <div class="sig-line">{{ $report['prepared_by'] }}</div>
            <div class="muted">Prepared by / DMW Personnel</div>
        </td>
        <td>
            <div class="sig-line">&nbsp;</div>
            <div class="muted">Noted by / Authorized Official</div>
        </td>
    </tr>
</table>

@php($systemDescription = \App\Models\SystemSetting::get('system_description'))
@if ($systemDescription)
    <p class="muted" style="margin-top:4px">{{ $systemDescription }}</p>
@endif

<p class="muted">
    Generated from the DMW Digital Logbook database on {{ $report['generated_at']->format('F j, Y g:i A') }}.
    Covered by the Data Privacy Act of 2012 (RA 10173).
</p>
</body>
</html>
