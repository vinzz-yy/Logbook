@extends('layouts.client')

@section('title', 'Privacy Notice')

@section('content')
    @php
        $privacyVersion = \App\Models\SystemSetting::get('privacy_version', config('privacy.version', '1.2'));
        $privacyNotice = \App\Models\SystemSetting::get('privacy_notice', config('privacy.notice'));
    @endphp

    <div class="reg-card">
        <div class="reg-card-head">
            <span class="reg-card-icon"><i class="bi bi-shield-lock"></i></span>
            <div>
                <h2>Privacy Notice</h2>
                <p>In Compliance with Republic Act No. 10173 – Data Privacy Act of 2012</p>
                <p style="margin-top:.25rem;font-size:.82rem">Official Personal Logbook System – Department of Migrant Workers (DMW), San Fernando, La Union</p>
                <span class="badge badge-blue mt-2">Notice version {{ $privacyVersion }}</span>
            </div>
        </div>
        <div class="reg-card-body">
            <div class="privacy-box privacy-notice" style="max-height:none">
                {!! \App\Support\PrivacyNotice::render($privacyNotice) !!}
            </div>

            <div class="row g-3 mt-3">
                <div class="col-md-4">
                    <div class="review-block"><div class="review-block-head">Office</div>
                        <div class="review-block-body" style="grid-template-columns:1fr">
                            <div><div class="l">Office name</div><div class="v">{{ \App\Models\SystemSetting::get('office_name') }}</div></div>
                            <div><div class="l">Address</div><div class="v">{{ \App\Models\SystemSetting::get('office_address') }}</div></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="review-block"><div class="review-block-head">Contact</div>
                        <div class="review-block-body" style="grid-template-columns:1fr">
                            <div><div class="l">Telephone</div><div class="v">{{ \App\Models\SystemSetting::get('office_contact') ?? '—' }}</div></div>
                            <div><div class="l">Email</div><div class="v">{{ \App\Models\SystemSetting::get('office_email') ?? '—' }}</div></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="review-block"><div class="review-block-head">Notice information</div>
                        <div class="review-block-body" style="grid-template-columns:1fr">
                            <div><div class="l">Legal basis</div><div class="v">Republic Act No. 10173 – Data Privacy Act of 2012 and its Implementing Rules and Regulations.</div></div>
                            <div><div class="l">Notice version</div><div class="v">{{ $privacyVersion }}</div></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="reg-actions">
                <a href="{{ route('home') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> Back to home</a>
                <a href="{{ route('register') }}" class="btn btn-dmw"><i class="bi bi-journal-plus me-1"></i> Go to Personal Logbook</a>
            </div>
        </div>
    </div>
@endsection
