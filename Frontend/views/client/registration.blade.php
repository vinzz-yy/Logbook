@extends('layouts.client')

@section('title', $editing ? 'Edit Logbook Record' : 'Personal Logbook')

@section('content')
    <div class="reg-card">
        <div class="reg-card-head">
            <span class="reg-card-icon"><i class="bi bi-journal-plus"></i></span>
            <div>
                <h2>{{ $editing ? 'Edit your Logbook Record' : 'Create your Personal Logbook' }}</h2>
                <p>
                    {{ $editing
                        ? 'Update your personal information and visit details for this logbook record.'
                        : 'Fill out your personal information and visit details below. Your record is saved only after you click SAVE and confirm the details.' }}
                </p>
            </div>
        </div>

        <div class="reg-card-body">
            <form method="POST"
                  action="{{ $editing ? route('register.update', $entry->reference_number) : route('register.store') }}"
                  class="needs-validation"
                  novalidate
                  data-capitalize-text
                  data-confirm-title="{{ $editing ? 'Save changes to your logbook record' : 'Save Personal Logbook entry' }}"
                  data-confirm="{{ $editing
                        ? 'Do you want to save the changes to your personal information and visit details?'
                        : 'Do you want to save this logbook entry with your personal information and visit details?' }}"
                  data-confirm-accept="CONFIRM SAVE"
                  data-confirm-cancel="CANCEL"
                  data-confirm-tone="primary">
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif
                @if ($kiosk)
                    <input type="hidden" name="kiosk" value="1">
                @endif

                <div class="form-section">
                    <div class="form-section-title">
                        <span class="section-number">1</span>
                        <span class="section-heading">Personal Information</span>
                        <span class="info-pill"><i class="bi bi-info-circle-fill"></i> Your information stays confidential.</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="first_name">First name <span class="req">*</span></label>
                            <input type="text" class="form-control" id="first_name" name="first_name"
                                   value="{{ old('first_name', $client->first_name ?? '') }}" maxlength="100" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="middle_name">Middle name</label>
                            <input type="text" class="form-control" id="middle_name" name="middle_name"
                                   value="{{ old('middle_name', $client->middle_name ?? '') }}" maxlength="100">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="last_name">Last name <span class="req">*</span></label>
                            <input type="text" class="form-control" id="last_name" name="last_name"
                                   value="{{ old('last_name', $client->last_name ?? '') }}" maxlength="100" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="suffix">Suffix</label>
                            <select class="form-select" id="suffix" name="suffix">
                                <option value="">None</option>
                                @foreach (['Jr.', 'Sr.', 'II', 'III', 'IV', 'V'] as $suffixOption)
                                    <option value="{{ $suffixOption }}" @selected(old('suffix', $client->suffix ?? '') === $suffixOption)>{{ $suffixOption }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="sex">Sex <span class="req">*</span></label>
                            <select class="form-select" id="sex" name="sex" required>
                                <option value="">Select sex</option>
                                <option value="male" @selected(old('sex', $client->sex ?? '') === 'male')>Male</option>
                                <option value="female" @selected(old('sex', $client->sex ?? '') === 'female')>Female</option>
                                <option value="prefer_not_to_say" @selected(old('sex', $client->sex ?? '') === 'prefer_not_to_say')>Prefer not to say</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="age">Age <span class="req">*</span></label>
                            <input type="number" class="form-control" id="age" name="age"
                                   value="{{ old('age', $client->age ?? '') }}" min="0" max="120" required
                                   aria-describedby="ageFeedback">
                            <div class="invalid-feedback" id="ageFeedback">Age is invalid. Enter an age from 0 to 120.</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="contact_number">Contact number <span class="req">*</span></label>
                            <input type="text" class="form-control" id="contact_number" name="contact_number"
                                   value="{{ old('contact_number', $client->contact_number ?? '') }}" maxlength="30"
                                   placeholder="0917 123 4567" required aria-describedby="contactFeedback">
                            <div class="invalid-feedback" id="contactFeedback">The contact number is invalid. It must not exceed 11 digits.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label d-block" id="workerClassificationLabel">Worker classification <span class="req">*</span></label>
                            @php
                                $selectedWorkerTypes = (array) old('worker_types', $client->worker_types ?? []);
                            @endphp
                            <div class="dropdown worker-dropdown" id="workerClassification">
                                <button class="form-select worker-dropdown-toggle text-start"
                                        type="button" id="workerDropdownToggle"
                                        data-bs-toggle="dropdown" data-bs-auto-close="outside"
                                        aria-expanded="false" aria-haspopup="true"
                                        aria-labelledby="workerClassificationLabel workerDropdownLabel">
                                    <span id="workerDropdownLabel">Select classification</span>
                                </button>
                                <div class="dropdown-menu w-100" aria-labelledby="workerClassificationLabel">
                                    <label class="dropdown-item mb-0" for="worker_land_based">
                                        <input class="form-check-input" type="checkbox" name="worker_types[]" id="worker_land_based"
                                               value="land_based" @checked(in_array('land_based', $selectedWorkerTypes, true))>
                                        <span>Land-based</span>
                                    </label>
                                    <label class="dropdown-item mb-0" for="worker_sea_based">
                                        <input class="form-check-input" type="checkbox" name="worker_types[]" id="worker_sea_based"
                                               value="sea_based" @checked(in_array('sea_based', $selectedWorkerTypes, true))>
                                        <span>Sea-based</span>
                                    </label>
                                </div>
                            </div>
                            <div class="invalid-feedback" id="workerTypeFeedback">Select at least one worker classification (Land-based or Sea-based).</div>
                            <div class="form-text">Select one or both, if applicable.</div>
                        </div>
                    </div>
                </div>

                <div class="form-section mt-4">
                    <div class="form-section-title">
                        <span class="section-number">2</span>
                        <span class="section-heading">Visit Details</span>
                        <span class="info-pill"><i class="bi bi-geo-alt-fill"></i> Purpose of the visit</span>
                    </div>

                    @php
                        $normalizeChoice = static fn ($value): string => mb_strtolower(trim((string) $value));
                        $selectedProvince = (string) old('visit_province', $entry?->visit_province ?? 'La Union');
                        $selectedMunicipality = trim((string) old('visit_municipality', $entry?->visit_municipality ?? ''));
                        $selectedBarangay = (string) old('visit_barangay', $entry?->visit_barangay ?? '');

                        if (in_array($normalizeChoice($selectedMunicipality), ['san fernando', 'san fernando city'], true)) {
                            $selectedMunicipality = 'San Fernando City';
                        }

                        if (in_array($normalizeChoice($selectedMunicipality), ['la trinidad', 'baguio', 'baguio city'], true)) {
                            $selectedMunicipality = '';
                        }

                        $provinceChoices = collect($provinceOptions);
                        if ($selectedProvince !== '' && ! $provinceChoices->contains(fn ($value) => $normalizeChoice($value) === $normalizeChoice($selectedProvince))) {
                            $provinceChoices->push($selectedProvince);
                        }

                        $municipalityChoices = collect($municipalityOptions);
                        if ($selectedMunicipality !== '' && ! $municipalityChoices->contains(fn ($value) => $normalizeChoice($value) === $normalizeChoice($selectedMunicipality))) {
                            $municipalityChoices->push($selectedMunicipality);
                        }

                        $barangayChoices = collect($barangayMap)->first(
                            fn ($values, $municipality) => $normalizeChoice($municipality) === $normalizeChoice($selectedMunicipality)
                        );
                        $barangayChoices = collect(is_array($barangayChoices) ? $barangayChoices : [])
                            ->map(fn ($value) => trim((string) $value))
                            ->filter()
                            ->values();
                        if ($selectedMunicipality !== '' && $selectedBarangay !== '' && ! $barangayChoices->contains(fn ($value) => $normalizeChoice($value) === $normalizeChoice($selectedBarangay))) {
                            $barangayChoices->push($selectedBarangay);
                        }
                    @endphp

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="visit_purpose_id">Purpose of visit <span class="req">*</span></label>
                            <select class="form-select" id="visit_purpose_id" name="visit_purpose_id" required>
                                <option value="">Select purpose</option>
                                @foreach ($purposes as $purpose)
                                    <option value="{{ $purpose->id }}"
                                            data-purpose-name="{{ $purpose->purpose_name }}"
                                            @selected((string) old('visit_purpose_id', $entry?->visit_purpose_id ?? '') === (string) $purpose->id)>
                                        {{ $purpose->purpose_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4" id="otherPurposeWrap" hidden>
                            <label class="form-label" for="other_purpose">Please specify the purpose <span class="req">*</span></label>
                            <input type="text" class="form-control" id="other_purpose" name="other_purpose"
                                   value="{{ old('other_purpose', $entry?->other_purpose ?? '') }}" maxlength="255"
                                   placeholder="Enter the purpose of your visit">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="visit_province">Province <span class="req">*</span></label>
                            <select class="form-select" id="visit_province" name="visit_province" required>
                                <option value="">Select province</option>
                                @foreach ($provinceChoices as $province)
                                    <option value="{{ $province }}" @selected($normalizeChoice($province) === $normalizeChoice($selectedProvince))>{{ $province }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="visit_municipality">Municipality <span class="req">*</span></label>
                            <select class="form-select" id="visit_municipality" name="visit_municipality" required>
                                <option value="">Select municipality</option>
                                @foreach ($municipalityChoices as $municipality)
                                    <option value="{{ $municipality }}" @selected($normalizeChoice($municipality) === $normalizeChoice($selectedMunicipality))>{{ $municipality }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="visit_barangay">Barangay <span class="req">*</span></label>
                            <select class="form-select" id="visit_barangay" name="visit_barangay" required>
                                <option value="">{{ $barangayChoices->isEmpty() ? 'Select municipality first' : 'Select barangay' }}</option>
                                @foreach ($barangayChoices as $barangay)
                                    <option value="{{ $barangay }}" @selected($normalizeChoice($barangay) === $normalizeChoice($selectedBarangay))>{{ $barangay }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="visit_date_display">Visit date &amp; time</label>
                            <div class="d-flex gap-2">
                                <input type="text" class="form-control visit-locked" id="visit_date_display"
                                       value="{{ ($entry?->visit_date ?? now())->format('F j, Y') }}"
                                       readonly disabled tabindex="-1" aria-disabled="true" aria-label="Visit date">
                                <input type="text" class="form-control text-nowrap visit-locked" id="visit_time_display" style="max-width:125px"
                                       value="{{ $entry?->arrival_time ? $entry->arrival_time_label : now()->format('g:i A') }}"
                                       readonly disabled aria-disabled="true" aria-label="Visit time" tabindex="-1">
                            </div>
                            <div class="form-text"><i class="bi bi-lock me-1"></i>Recorded automatically and cannot be changed.</div>
                        </div>
                    </div>
                </div>

                @unless ($editing)
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" id="privacy" name="privacy" value="1"
                               @checked(old('privacy')) required>
                        <label class="form-check-label" for="privacy">
                            I have read and understood the <a href="{{ route('privacy') }}" target="_blank">privacy notice</a>
                            and I consent to the processing of my personal information and visit details for this logbook record.
                            <span class="req">*</span>
                        </label>
                    </div>
                @else
                    <div class="alert alert-light border mt-3 mb-0" style="font-size:.78rem">
                        <i class="bi bi-shield-check text-dmw me-1"></i>
                        Your privacy consent is already on file. Editing updates this record only.
                    </div>
                @endunless

                <div class="reg-actions">
                    <a href="{{ $editing ? route('register.show', array_merge(['reference' => $entry->reference_number], $kiosk ? ['kiosk' => 1] : [])) : route('home') }}" class="btn btn-soft btn-lg">
                        <i class="bi bi-arrow-left me-1"></i>
                        {{ $editing ? 'Back to my record' : 'Back to home' }}
                    </a>
                    <button type="submit" class="btn btn-dmw btn-lg">
                        <i class="bi bi-save me-1"></i> SAVE
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($kiosk)
        <div class="kiosk-note">Logbook kiosk mode &bull; Please inform the guard when you are done.</div>
    @endif
@endsection

@push('scripts')
    <script>window.DMW_BARANGAYS = @json($barangayMap);</script>
    <script src="{{ \App\Support\Asset::url('js/client.js') }}"></script>
@endpush
