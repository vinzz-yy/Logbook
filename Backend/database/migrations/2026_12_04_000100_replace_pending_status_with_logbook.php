<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Personal logbook entries are saved directly as "logbook" records.
     * The old "pending" status is no longer part of the workflow.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            // Temporarily allow both values so existing rows can be converted.
            DB::statement("ALTER TABLE `logbook_entries` MODIFY `status` ENUM('pending','logbook','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending'");
        }

        DB::table('logbook_entries')->where('status', 'pending')->update(['status' => 'logbook']);

        DB::table('visit_status_histories')->where('previous_status', 'pending')->update(['previous_status' => 'logbook']);
        DB::table('visit_status_histories')->where('new_status', 'pending')->update(['new_status' => 'logbook']);

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `logbook_entries` MODIFY `status` ENUM('logbook','in_progress','completed','cancelled') NOT NULL DEFAULT 'logbook'");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `logbook_entries` MODIFY `status` ENUM('pending','logbook','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending'");
        }

        DB::table('logbook_entries')->where('status', 'logbook')->update(['status' => 'pending']);
        DB::table('visit_status_histories')->where('previous_status', 'logbook')->update(['previous_status' => 'pending']);
        DB::table('visit_status_histories')->where('new_status', 'logbook')->update(['new_status' => 'pending']);

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `logbook_entries` MODIFY `status` ENUM('pending','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending'");
        }
    }
};
