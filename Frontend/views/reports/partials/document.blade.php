@include('reports.partials.letterhead')

<div class="report-section-title">Logbook records ({{ number_format($report['total']) }})</div>

@include('reports.partials.table')

<div class="signature-row">
    <div class="sig">
        <div class="line"></div>
        <div class="name">{{ $report['prepared_by'] }}</div>
        <div class="role">Prepared by / DMW Personnel</div>
    </div>
    <div class="sig">
        <div class="line"></div>
        <div class="name">&nbsp;</div>
        <div class="role">Noted by / Authorized Official</div>
    </div>
</div>

@php($systemDescription = \App\Models\SystemSetting::get('system_description'))
@if ($systemDescription)
    <div class="report-note">{{ $systemDescription }}</div>
@endif

<div class="report-note">
    This report was generated from the DMW Digital Logbook database on {{ $report['generated_at']->format('F j, Y g:i A') }}.
    Records are covered by the Data Privacy Act of 2012 (RA 10173) and must be handled accordingly.
</div>
