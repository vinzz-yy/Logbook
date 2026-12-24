@php
    $office = \App\Models\SystemSetting::get('office_name', 'Department of Migrant Workers');
@endphp
<footer class="client-footer">
    <div>{{ $office }} &bull; San Fernando City, La Union</div>
    <div><a href="{{ route('privacy') }}">Privacy Notice</a></div>
</footer>
