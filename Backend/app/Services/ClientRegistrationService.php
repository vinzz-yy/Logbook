<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientConsent;
use App\Models\LogbookEntry;
use App\Models\SystemSetting;
use App\Models\VisitPurpose;
use Illuminate\Support\Facades\DB;

class ClientRegistrationService
{
    public function __construct(private ReferenceNumberService $references)
    {
    }

    /**
     * Save a personal logbook record. Existing clients are matched on exact
     * name + contact number so the same person does not create duplicate
     * client profiles.
     *
     * @return array{client: Client, entry: LogbookEntry, returning: bool, duplicate: bool}
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $client = $this->matchClient($data);
            $returning = (bool) $client;

            if (! $client) {
                $client = Client::create($this->clientAttributes($data));
            } else {
                $client->fill($this->clientAttributes($data));
                $client->save();
            }

            // Prevent accidental double submissions from the kiosk.
            $duplicate = LogbookEntry::query()
                ->where('client_id', $client->id)
                ->where('created_at', '>=', now()->subMinutes(2))
                ->latest('id')
                ->first();

            if ($duplicate) {
                return [
                    'client' => $client,
                    'entry' => $duplicate,
                    'returning' => $returning,
                    'duplicate' => true,
                ];
            }

            $recordedAt = now();

            $entry = LogbookEntry::create(array_merge([
                'reference_number' => $this->references->next(),
                'client_id' => $client->id,
                'visit_date' => $recordedAt->toDateString(),
                'arrival_time' => $recordedAt->format('H:i:s'),
                'status' => 'logbook',
            ], $this->entryAttributes($data)));

            ClientConsent::create([
                'client_id' => $client->id,
                'logbook_entry_id' => $entry->id,
                'privacy_notice_version' => SystemSetting::get('privacy_version', config('privacy.version', '1.0')),
                'ip_address' => request()->ip(),
                'consented_at' => now(),
            ]);

            return [
                'client' => $client,
                'entry' => $entry,
                'returning' => $returning,
                'duplicate' => false,
            ];
        });
    }

    /**
     * Update the personal and visit information attached to an existing record.
     */
    public function updateLogbookEntry(LogbookEntry $entry, array $data): LogbookEntry
    {
        return DB::transaction(function () use ($entry, $data) {
            $entry->loadMissing('client');
            $entry->client->fill($this->clientAttributes($data));
            $entry->client->save();

            $entry->fill($this->entryAttributes($data));
            $entry->save();

            return $entry->fresh(['client', 'purpose']);
        });
    }

    private function matchClient(array $data): ?Client
    {
        return Client::query()
            ->where('contact_number', $this->normalizeContact($data['contact_number']))
            ->whereRaw('LOWER(first_name) = ?', [mb_strtolower(trim($data['first_name']))])
            ->whereRaw('LOWER(last_name) = ?', [mb_strtolower(trim($data['last_name']))])
            ->first();
    }

    private function clientAttributes(array $data): array
    {
        return [
            'first_name' => $this->titleCase($data['first_name']),
            'middle_name' => filled($data['middle_name'] ?? null) ? $this->titleCase($data['middle_name']) : null,
            'last_name' => $this->titleCase($data['last_name']),
            'suffix' => filled($data['suffix'] ?? null) ? trim($data['suffix']) : null,
            'sex' => $data['sex'] ?? null,
            'age' => $data['age'] ?? null,
            'contact_number' => $this->normalizeContact($data['contact_number']),
            'worker_types' => $this->normalizeWorkerTypes($data['worker_types'] ?? []),
        ];
    }

    private function titleCase(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $lower = mb_strtolower($value, 'UTF-8');
        $formatted = preg_replace_callback(
            '/(^|[\s\'’\-])(\p{L})/u',
            fn (array $matches): string => $matches[1].mb_strtoupper($matches[2], 'UTF-8'),
            $lower
        );

        return $formatted ?? $lower;
    }

    private function normalizeWorkerTypes(mixed $types): array
    {
        $allowed = ['land_based', 'sea_based'];

        return collect(is_array($types) ? $types : [])
            ->filter(fn ($type) => is_string($type) && in_array($type, $allowed, true))
            ->unique()
            ->values()
            ->all();
    }

    private function entryAttributes(array $data): array
    {
        $purpose = VisitPurpose::find($data['visit_purpose_id']);

        return [
            'visit_purpose_id' => $data['visit_purpose_id'],
            'other_purpose' => $purpose?->purpose_name === 'Other' && filled($data['other_purpose'] ?? null)
                ? $this->titleCase($data['other_purpose'])
                : null,
            'visit_province' => trim($data['visit_province']),
            'visit_municipality' => $this->normalizeMunicipality($data['visit_municipality']),
            'visit_barangay' => trim($data['visit_barangay']),
        ];
    }

    private function normalizeMunicipality(string $municipality): string
    {
        $municipality = trim($municipality);

        return in_array(mb_strtolower($municipality), ['san fernando', 'san fernando city'], true)
            ? 'San Fernando City'
            : $municipality;
    }

    private function normalizeContact(string $contact): string
    {
        $digits = preg_replace('/\D+/', '', $contact);

        if (str_starts_with($digits, '63')) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }
}
