@extends('layouts.client')

@section('title', 'Privacy Notice')

@section('content')
    <div class="reg-card">
        <div class="reg-card-head">
            <span class="reg-card-icon"><i class="bi bi-shield-lock"></i></span>
            <div>
                <h2>Privacy Notice</h2>
                <p>Data Privacy Act of 2012 (Republic Act No. 10173) &bull; Notice version {{ \App\Models\SystemSetting::get('privacy_version', '1.0') }}</p>
            </div>
        </div>
        <div class="reg-card-body">
            @php($systemDescription = \App\Models\SystemSetting::get('system_description'))
            @if ($systemDescription)
                <p class="text-muted mb-3">{{ $systemDescription }}</p>
            @endif
            <div class="privacy-box" style="max-height:none">{!! nl2br(e(\App\Models\SystemSetting::get('privacy_notice'))) !!}</div>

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
                    <div class="review-block"><div class="review-block-head">Your rights</div>
                        <div class="review-block-body" style="grid-template-columns:1fr">
                            <div class="v">To be informed, to object, to access, to rectify, to erase or block, to damages, and to data portability under RA 10173.</div>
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
