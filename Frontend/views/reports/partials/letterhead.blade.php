@php
    $logoUrl = \App\Models\SystemSetting::logoUrl();
    $office = \App\Models\SystemSetting::get('office_name', 'Department of Migrant Workers');
    $address = \App\Models\SystemSetting::get('office_address', 'San Fernando City, La Union');
    $contact = \App\Models\SystemSetting::get('office_contact');
    $email = \App\Models\SystemSetting::get('office_email');
@endphp
<div class="report-letterhead">
    <img src="{{ $logoUrl }}" alt="DMW seal">
    <div>
        <div class="gov">Republic of the Philippines</div>
        <div class="dept">{{ $office }}</div>
        <div class="addr">{{ $address }}@if ($contact) &bull; {{ $contact }}@endif @if ($email) &bull; {{ $email }}@endif</div>
    </div>
</div>

<h2 class="report-title">{{ strtoupper($report['title']) }}</h2>
<div class="report-period">Reporting period: {{ $report['period_label'] }}</div>

<div class="report-meta">
    <span><strong>Generated:</strong> {{ $report['generated_at']->format('F j, Y g:i A') }}</span>
    <span><strong>Total records:</strong> {{ number_format($report['total']) }}</span>
    <span><strong>Prepared by:</strong> {{ $report['prepared_by'] }}</span>
</div>
