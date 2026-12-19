<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove legacy tables that the application no longer reads or writes:
     * unused office-section directory, unused password-reset tokens table, and
     * empty Laravel queue tables (the application runs jobs synchronously).
     *
     * Historical tables such as visit_status_histories are intentionally kept.
     */
    public function up(): void
    {
        Schema::dropIfExists('office_sections');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
    }

    public function down(): void
    {
        // Dropped legacy rows are intentionally not recreated on rollback.
        // Restore the pre-cleanup SQL backup if those tables must be recovered.
    }
};
