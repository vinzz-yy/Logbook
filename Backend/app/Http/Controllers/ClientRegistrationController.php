<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePersonalLogbookRequest;
use App\Http\Requests\UpdatePersonalLogbookRequest;
use App\Models\Client;
use App\Models\LogbookEntry;
use App\Models\VisitPurpose;
use App\Services\ActivityLogger;
use App\Services\ClientRegistrationService;
use App\Support\LogbookAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClientRegistrationController extends Controller
{
    public function create(Request $request)
    {
        // A fresh public registration starts a new kiosk visitor's session;
        // drop access left by any previous record viewed on this browser.
        LogbookAccess::clear($request);

        return $this->privateView('client.registration', array_merge([
            'entry' => null,
            'client' => null,
            'editing' => false,
            'kiosk' => $request->boolean('kiosk'),
        ], $this->formOptions()));
    }

    public function store(StorePersonalLogbookRequest $request, ClientRegistrationService $service)
    {
        $result = $service->register($request->validated());

        $this->grantAccess($request, $result['entry']->reference_number);

        ActivityLogger::record(
            'personal_logbook_saved',
            'Personal logbook record saved for '.$result['client']->full_name.' ('.$result['entry']->reference_number.').',
            $result['entry']
        );

        $showParams = ['reference' => $result['entry']->reference_number];
        if ($request->boolean('kiosk')) {
            $showParams['kiosk'] = 1;
        }

        return redirect()
            ->route('register.show', $showParams)
            ->with('success', $result['duplicate']
                ? 'This entry was already saved a moment ago.'
                : 'Your personal and visit information has been saved to the logbook.');
    }

    public function show(Request $request, string $reference)
    {
        $entry = $this->findEntry($reference);

        if ($redirect = $this->authorizeAccess($request, $entry)) {
            return $redirect;
        }

        return $this->privateView('client.saved', [
            'entry' => $entry,
            'kiosk' => $request->boolean('kiosk'),
        ]);
    }

    public function edit(Request $request, string $reference)
    {
        $entry = $this->findEntry($reference);

        if ($redirect = $this->authorizeAccess($request, $entry)) {
            return $redirect;
        }

        return $this->privateView('client.registration', array_merge([
            'entry' => $entry,
            'client' => $entry->client,
            'editing' => true,
            'kiosk' => $request->boolean('kiosk'),
        ], $this->formOptions()));
    }

    public function update(UpdatePersonalLogbookRequest $request, string $reference, ClientRegistrationService $service)
    {
        $entry = $this->findEntry($reference);

        if ($redirect = $this->authorizeAccess($request, $entry)) {
            return $redirect;
        }

        $before = $this->auditSnapshot($entry);
        $entry = $service->updateLogbookEntry($entry, $request->validated());
        $after = $this->auditSnapshot($entry);

        ActivityLogger::record(
            'personal_logbook_updated',
            'Logbook record updated for '.$entry->client->full_name.' ('.$entry->reference_number.').',
            $entry,
            null,
            $before,
            $after
        );

        $showParams = ['reference' => $entry->reference_number];
        if ($request->boolean('kiosk')) {
            $showParams['kiosk'] = 1;
        }

        return redirect()
            ->route('register.show', $showParams)
            ->with('success', 'Your personal and visit information has been updated.');
    }

    private function findEntry(string $reference): LogbookEntry
    {
        return LogbookEntry::with(['client', 'purpose'])
            ->where('reference_number', strtoupper(trim($reference)))
            ->whereNull('archived_at')
            ->firstOrFail();
    }

    private function privateView(string $view, array $data)
    {
        return response()
            ->view($view, $data)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Pragma', 'no-cache');
    }

    /**
     * Keep audit values limited to the fields the public form can change.
     */
    private function auditSnapshot(LogbookEntry $entry): array
    {
        $entry->loadMissing('client');

        return [
            'client' => $entry->client->only([
                'first_name', 'middle_name', 'last_name', 'suffix', 'sex', 'age', 'contact_number', 'worker_types',
            ]),
            'entry' => $entry->only([
                'visit_purpose_id', 'other_purpose', 'visit_province', 'visit_municipality',
                'visit_barangay', 'visit_date',
            ]),
        ];
    }

    /**
     * Options shared by the create and edit forms.
     */
    private function formOptions(): array
    {
        $directory = collect(config('la_union.municipalities', []));
        $isExcludedMunicipality = static fn ($value): bool => in_array(
            mb_strtolower(trim((string) $value)),
            ['la trinidad', 'baguio', 'baguio city'],
            true
        );
        $canonicalMunicipality = static function ($value): string {
            $value = trim((string) $value);

            if (in_array(mb_strtolower($value), ['san fernando', 'san fernando city'], true)) {
                return 'San Fernando City';
            }

            return $value;
        };

        $historicalMunicipalities = Client::query()
            ->whereNotNull('municipality')
            ->where('municipality', '<>', '')
            ->distinct()
            ->pluck('municipality')
            ->concat(
                LogbookEntry::query()
                    ->whereNotNull('visit_municipality')
                    ->where('visit_municipality', '<>', '')
                    ->distinct()
                    ->pluck('visit_municipality')
            );

        $municipalities = $historicalMunicipalities
            ->merge($directory->keys())
            ->map($canonicalMunicipality)
            ->reject(fn ($value) => $isExcludedMunicipality($value))
            ->filter()
            ->unique(fn ($value) => mb_strtolower($value))
            ->sort()
            ->values();

        // Use the complete La Union directory for known municipalities, but
        // retain any historical municipality/barangay values from old records.
        $barangayMap = $directory->map(
            fn ($rows) => collect($rows)->map(fn ($value) => trim((string) $value))->filter()->values()
        );

        $mergeHistoricalBarangay = function ($municipality, $barangay) use ($barangayMap, $isExcludedMunicipality) {
            $municipality = trim((string) $municipality);
            $barangay = trim((string) $barangay);

            if (
                $municipality === ''
                || $barangay === ''
                || $isExcludedMunicipality($municipality)
                || mb_strtolower($municipality) === 'san fernando'
            ) {
                return;
            }

            $mapKey = $barangayMap->keys()->first(
                fn ($key) => mb_strtolower((string) $key) === mb_strtolower($municipality)
            ) ?? $municipality;

            $existing = collect($barangayMap->get($mapKey, []))
                ->map(fn ($value) => trim((string) $value))
                ->filter()
                ->values();

            if (! $existing->contains(fn ($value) => mb_strtolower($value) === mb_strtolower($barangay))) {
                $existing->push($barangay);
            }

            $barangayMap->put($mapKey, $existing->values());
        };

        Client::query()
            ->whereNotNull('municipality')
            ->where('municipality', '<>', '')
            ->whereNotNull('barangay')
            ->where('barangay', '<>', '')
            ->select('municipality', 'barangay')
            ->distinct()
            ->get()
            ->each(fn ($row) => $mergeHistoricalBarangay($row->municipality, $row->barangay));

        LogbookEntry::query()
            ->whereNotNull('visit_municipality')
            ->where('visit_municipality', '<>', '')
            ->whereNotNull('visit_barangay')
            ->where('visit_barangay', '<>', '')
            ->select('visit_municipality as municipality', 'visit_barangay as barangay')
            ->distinct()
            ->get()
            ->each(fn ($row) => $mergeHistoricalBarangay($row->municipality, $row->barangay));

        $historicalProvinces = Client::query()
            ->whereNotNull('province')
            ->where('province', '<>', '')
            ->distinct()
            ->pluck('province')
            ->concat(
                LogbookEntry::query()
                    ->whereNotNull('visit_province')
                    ->where('visit_province', '<>', '')
                    ->distinct()
                    ->pluck('visit_province')
            )
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->sort()
            ->values();

        $provinceOptions = collect([
            'La Union', 'Ilocos Sur', 'Ilocos Norte', 'Pangasinan', 'Abra', 'Benguet', 'Mountain Province',
        ])
            ->merge($historicalProvinces)
            ->unique(fn ($value) => mb_strtolower((string) $value))
            ->values();

        return [
            'purposes' => VisitPurpose::active()->orderBy('sort_order')->orderBy('purpose_name')->get(),
            'provinceOptions' => $provinceOptions,
            'municipalityOptions' => $municipalities,
            'barangayMap' => $barangayMap,
        ];
    }

    private function authorizeAccess(Request $request, LogbookEntry $entry): ?RedirectResponse
    {
        if (LogbookAccess::allows($request, $entry->reference_number)) {
            return null;
        }

        return redirect()
            ->route('status.form')
            ->with('error', 'For your privacy, please look up your record using your reference number and surname.');
    }

    private function grantAccess(Request $request, string $reference): void
    {
        // Rotate the public kiosk session after a successful lookup/save so a
        // planted session identifier cannot be reused to inherit record access.
        $request->session()->regenerate();
        LogbookAccess::grant($request, $reference);
    }
}
