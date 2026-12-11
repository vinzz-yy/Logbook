@extends('layouts.client')

@section('title', 'Find My Logbook Record')

@section('content')
    <div class="reg-card">
        <div class="reg-card-head">
            <span class="reg-card-icon"><i class="bi bi-search"></i></span>
            <div>
                <h2>Find my logbook record</h2>
                <p>Enter the reference number from your logbook record together with your surname to view or edit your saved personal information.</p>
            </div>
        </div>

        <div class="reg-card-body">
            <form method="POST" action="{{ route('status.lookup') }}" class="needs-validation" novalidate>
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="reference_number">Reference number <span class="req">*</span></label>
                        <input type="text" class="form-control text-uppercase" id="reference_number" name="reference_number"
                               value="{{ old('reference_number') }}" placeholder="DMW-SFLU-20261201-0001" required maxlength="40">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="last_name">Surname <span class="req">*</span></label>
                        <input type="text" class="form-control" id="last_name" name="last_name"
                               value="{{ old('last_name') }}" placeholder="e.g. dela Cruz" required maxlength="100">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-dmw"><i class="bi bi-search me-1"></i> Open my record</button>
                        <a href="{{ route('home') }}" class="btn btn-soft">Back</a>
                    </div>
                </div>
            </form>

            <div class="alert alert-light border mt-4 mb-0" style="font-size:.78rem">
                <i class="bi bi-shield-lock text-dmw me-1"></i>
                For your privacy, your record opens only after the reference number and surname match.
            </div>
        </div>
    </div>
@endsection
