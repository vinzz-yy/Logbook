@extends('layouts.client')

@section('title', 'Welcome')

@section('content')
    <div class="row justify-content-center g-4">
        <div class="col-lg-10">
            <div class="reg-card welcome-card">
                <div class="reg-card-body text-center welcome-card-body">
                    <img src="{{ \App\Models\SystemSetting::logoUrl() }}" alt="DMW seal" class="welcome-logo">
                    <h1>Welcome to the DMW Digital Personal Logbook</h1>
                    <p class="welcome-office">
                        {{ \App\Models\SystemSetting::get('office_name', 'Department of Migrant Workers') }} — San Fernando, La Union.
                    </p>
                    <p class="welcome-copy">
                        Record your personal logbook entry and keep your information secure and up to date.
                    </p>

                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        <a href="{{ route('register') }}" class="btn btn-dmw welcome-cta">
                            <i class="bi bi-box-arrow-in-right"></i>
                            <span>Start Personal Logbook</span>
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-10">
            <div class="row g-3 welcome-steps">
                @foreach ([
                    ['icon' => 'bi-person-fill', 'title' => '1. Enter your Personal Information', 'text' => 'Provide your personal information and visit details on the digital form.'],
                    ['icon' => 'bi-save-fill', 'title' => '2. Click SAVE and Confirm', 'text' => 'Your record is saved only after you confirm the save dialog.'],
                    ['icon' => 'bi-check-lg', 'title' => '3. Review your saved entry', 'text' => 'Confirm the save dialog. Your entry is saved immediately and shown on the confirmation page.'],
                ] as $step)
                    <div class="col-md-4">
                        <div class="welcome-step h-100">
                            <span class="welcome-step-icon"><i class="bi {{ $step['icon'] }}"></i></span>
                            <div>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ $step['text'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="col-lg-10">
            <div class="privacy-note">
                <i class="bi bi-info-circle-fill"></i>
                <p>
                    Your personal information is protected under the
                    <a href="{{ route('privacy') }}"><strong>Data Privacy Act of 2012 (RA 10173)</strong></a>.
                </p>
            </div>
        </div>
    </div>
@endsection
