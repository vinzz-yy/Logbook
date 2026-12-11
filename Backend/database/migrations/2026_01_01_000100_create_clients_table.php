<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100);
            $table->string('suffix', 20)->nullable();
            $table->enum('sex', ['male', 'female', 'prefer_not_to_say'])->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('contact_number', 30);
            $table->string('email')->nullable();
            $table->text('address');
            $table->string('barangay', 120)->nullable();
            $table->string('municipality', 120);
            $table->string('province', 120)->default('La Union');
            $table->timestamps();

            $table->index(['last_name', 'first_name']);
            $table->index(['contact_number', 'last_name']);
            $table->index('contact_number');
            $table->index('email');
            $table->index('municipality');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
