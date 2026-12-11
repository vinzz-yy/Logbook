<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\LogbookEntry;
use App\Models\ReferenceSequence;
use App\Models\User;
use App\Models\VisitPurpose;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Client::count() > 0) {
            $this->command?->info('Demo data already present; skipping DemoDataSeeder.');

            return;
        }

        $superAdmin = User::where('role', 'super_admin')->first();
        $clients = Client::factory()->count(55)->create();
        $sequences = [];

        $purposeIds = VisitPurpose::active()
            ->where('purpose_name', '!=', 'Other')
            ->pluck('id')
            ->all();
        if ($purposeIds === []) {
            $purposeIds = VisitPurpose::active()->pluck('id')->all();
        }

        $locations = [
            'DMW Regional Office I',
            'Public Assistance Desk',
            'OFW Welfare Section',
            'Employment Facilitation Unit',
            'Documentation Counter',
        ];
        $municipalities = [
            'San Fernando City', 'Agoo', 'Aringay', 'Bacnotan', 'Balaoan',
            'Bangar', 'Bauang', 'Caba', 'Luna', 'Naguilian', 'Rosario',
            'San Gabriel', 'San Juan', 'Santo Tomas', 'Tubao', 'Sudipen',
        ];
        $barangays = [
            'Barangay I', 'Barangay II', 'Barangay III', 'Barangay IV',
            'Poblacion', 'San Agustin', 'Santa Rita', 'San Nicolas',
        ];
        $offices = [
            'Front Desk / Registration',
            'OFW Welfare Assistance',
            'Employment Facilitation',
            'Documentation and Verification',
            'Legal Assistance',
        ];

        foreach ($clients as $client) {
            $entries = random_int(1, 4);

            for ($index = 0; $index < $entries; $index++) {
                $date = now()->subDays(random_int(0, 160))->startOfDay();

                if ($date->isWeekend()) {
                    $date->subDays(2);
                }

                $arrival = sprintf('%02d:%02d:00', random_int(8, 15), random_int(0, 59));
                $key = $date->toDateString();
                $sequences[$key] = ($sequences[$key] ?? 0) + 1;

                $entry = LogbookEntry::create([
                    'reference_number' => 'DMW-SFLU-'.$date->format('Ymd').'-'.str_pad((string) $sequences[$key], 4, '0', STR_PAD_LEFT),
                    'client_id' => $client->id,
                    'visit_date' => $date->toDateString(),
                    'arrival_time' => $arrival,
                    'status' => 'logbook',
                    'visit_purpose_id' => $purposeIds[array_rand($purposeIds)],
                    'visit_location' => $locations[array_rand($locations)],
                    'visit_province' => 'La Union',
                    'visit_municipality' => $municipalities[array_rand($municipalities)],
                    'visit_barangay' => $barangays[array_rand($barangays)],
                    'office_section' => $offices[array_rand($offices)],
                    'additional_concerns' => random_int(0, 3) === 0
                        ? 'Client requested assistance with follow-up requirements.'
                        : null,
                ]);

                $entry->timestamps = false;
                $entry->created_at = $date->copy()->setTimeFromTimeString($arrival);
                $entry->updated_at = $entry->created_at;
                $entry->save();
            }
        }

        foreach ($sequences as $date => $count) {
            ReferenceSequence::updateOrCreate(
                ['sequence_date' => $date],
                ['last_number' => $count]
            );
        }

        ActivityLog::create([
            'user_id' => $superAdmin?->id,
            'activity_type' => 'system_configuration',
            'description' => 'Demo dataset generated for dashboard and report walkthrough.',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);
    }
}
