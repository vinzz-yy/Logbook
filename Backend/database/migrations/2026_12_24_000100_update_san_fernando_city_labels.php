<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Publish the updated office location wording and normalize legacy
     * "san fernando" municipality values to "San Fernando City".
     */
    public function up(): void
    {
        $now = now();

        foreach (DB::table('system_settings')->get(['id', 'setting_value']) as $setting) {
            if ($setting->setting_value === null) {
                continue;
            }

            $updated = preg_replace('/San Fernando(?! City)/i', 'San Fernando City', $setting->setting_value);

            if ($updated !== null && $updated !== $setting->setting_value) {
                DB::table('system_settings')
                    ->where('id', $setting->id)
                    ->update([
                        'setting_value' => $updated,
                        'updated_at' => $now,
                    ]);
            }
        }

        DB::table('clients')
            ->whereRaw('LOWER(TRIM(municipality)) = ?', ['san fernando'])
            ->update([
                'municipality' => 'San Fernando City',
                'updated_at' => $now,
            ]);

        DB::table('logbook_entries')
            ->whereRaw('LOWER(TRIM(visit_municipality)) = ?', ['san fernando'])
            ->update([
                'visit_municipality' => 'San Fernando City',
                'updated_at' => $now,
            ]);
    }

    public function down(): void
    {
        // Keep the published wording and normalized historical records on rollback.
    }
};
