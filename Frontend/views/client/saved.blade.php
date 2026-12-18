@extends('layouts.client')

@section('title', 'My Logbook Record')

@section('content')
    <div class="reg-card">
        <div class="reg-card-head">
            <span class="reg-card-icon"><i class="bi bi-journal-check"></i></span>
            <div>
                <h2>My Logbook Record</h2>
                <p>Your personal information and visit details are saved in the DMW Logbook.</p>
            </div>
        </div>

        <div class="reg-card-body">
            <div class="d-flex gap-2 flex-wrap mb-3">
                <a href="{{ route('register.edit', array_merge(['reference' => $entry->reference_number], $kiosk ? ['kiosk' => 1] : [])) }}" class="btn btn-dmw">
                    <i class="bi bi-pencil-square me-1"></i> Edit this record
                </a>
                <a href="{{ route('register', $kiosk ? ['kiosk' => 1] : []) }}" class="btn btn-soft">
                    <i class="bi bi-plus-lg me-1"></i> New entry
                </a>
            </div>

            <div class="review-block">
                <div class="review-block-head">
                    <span>Personal information</span>
                    <span class="badge badge-blue">Logbook entry</span>
                </div>
                <div class="review-block-body">
                    <div><div class="l">Full name</div><div class="v">{{ $entry->client->full_name }}</div></div>
                    <div><div class="l">Sex</div><div class="v">{{ $entry->client->sex_label }}</div></div>
                    <div><div class="l">Age</div><div class="v">{{ $entry->client->age }} years old</div></div>
                    <div><div class="l">Contact number</div><div class="v">{{ $entry->client->contact_number }}</div></div>
                    <div><div class="l">Worker classification</div><div class="v">{{ $entry->client->worker_type_label }}</div></div>
                    <div><div class="l">Date recorded</div><div class="v">{{ $entry->visit_date?->format('F j, Y') }}</div></div>
                    <div><div class="l">Time recorded</div><div class="v">{{ $entry->arrival_time_label }}</div></div>
                </div>
            </div>

            <div class="review-block mt-3">
                <div class="review-block-head">
                    <span>Visit details</span>
                    <span class="badge badge-soft">{{ $entry->visit_date?->format('M j, Y') }}</span>
                </div>
                <div class="review-block-body">
                    <div><div class="l">Purpose of visit</div><div class="v">{{ $entry->purpose_label }}</div></div>
                    <div><div class="l">Province</div><div class="v">{{ $entry->province_label }}</div></div>
                    <div><div class="l">Municipality</div><div class="v">{{ $entry->municipality_label }}</div></div>
                    <div><div class="l">Barangay</div><div class="v">{{ $entry->barangay_label }}</div></div>
                </div>
            </div>

        </div>
    </div>

    @if ($kiosk)
        <div class="kiosk-note">
            This kiosk will reset in <strong id="kioskCountdown" data-seconds="{{ \App\Models\SystemSetting::get('kiosk_return_seconds', '30') }}">
                <span id="kioskSeconds">{{ \App\Models\SystemSetting::get('kiosk_return_seconds', '30') }}</span>
            </strong> seconds. Thank you!
        </div>
    @endif

    <div class="help-strip">
        <span><a href="{{ route('privacy') }}">Privacy notice</a></span>
    </div>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Asset::url('js/client.js') }}"></script>
@endpush
