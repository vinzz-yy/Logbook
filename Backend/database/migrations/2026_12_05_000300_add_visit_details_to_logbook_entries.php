<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logbook_entries', function (Blueprint $table) {
            $table->string('visit_location', 150)->nullable()->after('office_section');
            $table->string('visit_municipality', 120)->nullable()->after('visit_location');
            $table->string('visit_barangay', 120)->nullable()->after('visit_municipality');

            $table->index('visit_municipality');
            $table->index('visit_barangay');
        });
    }

    public function down(): void
    {
        Schema::table('logbook_entries', function (Blueprint $table) {
            $table->dropIndex(['visit_municipality']);
            $table->dropIndex(['visit_barangay']);
            $table->dropColumn(['visit_location', 'visit_municipality', 'visit_barangay']);
        });
    }
};
