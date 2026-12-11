<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('logbook_entry_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('privacy_notice_version', 30);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('consented_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_consents');
    }
};
