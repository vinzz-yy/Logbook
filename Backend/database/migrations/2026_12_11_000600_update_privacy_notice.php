<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Publish the current RA 10173 privacy notice and contact details.
     */
    public function up(): void
    {
        $now = now();

        $settings = [
            'privacy_version' => config('privacy.version', '1.2'),
            'privacy_notice' => config('privacy.notice'),
            'office_contact' => config('privacy.office_contact', '(072) 607-1234'),
            'office_email' => config('privacy.office_email', 'info@dmw.gov.ph'),
        ];

        $rows = [];

        foreach ($settings as $key => $value) {
            $rows[] = [
                'setting_key' => $key,
                'setting_value' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('system_settings')->upsert(
            $rows,
            ['setting_key'],
            ['setting_value', 'updated_at']
        );
    }

    public function down(): void
    {
        // Privacy notices are a content update; keep the published version on rollback.
    }
};
