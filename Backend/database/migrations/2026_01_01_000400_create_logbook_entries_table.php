<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbook_entries', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 40)->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visit_purpose_id')->nullable()->constrained()->nullOnDelete();
            $table->string('other_purpose')->nullable();
            $table->string('office_section', 150)->nullable();
            $table->string('person_to_visit', 150)->nullable();
            $table->text('additional_concerns')->nullable();
            $table->date('visit_date');
            $table->time('arrival_time');
            $table->time('departure_time')->nullable();
            $table->enum('status', ['logbook', 'in_progress', 'completed', 'cancelled'])->default('logbook');
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['visit_date', 'status']);
            $table->index(['client_id', 'visit_date']);
            $table->index('processed_by');
            $table->index('visit_date');
            $table->index('status');
            $table->index('archived_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logbook_entries');
    }
};
