@php
    $office = \App\Models\SystemSetting::get('office_name', 'Department of Migrant Workers');
@endphp
<footer class="app-footer">
    <span>&copy; {{ now()->year }} {{ $office }} — San Fernando City, La Union. All rights reserved.</span>
    <span>Digital Logbook Management System</span>
</footer>
