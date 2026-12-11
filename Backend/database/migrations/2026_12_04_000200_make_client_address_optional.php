<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->text('address')->nullable()->change();
            $table->string('municipality', 120)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('clients')->whereNull('address')->update(['address' => '']);
        DB::table('clients')->whereNull('municipality')->update(['municipality' => '']);

        Schema::table('clients', function (Blueprint $table) {
            $table->text('address')->nullable(false)->change();
            $table->string('municipality', 120)->nullable(false)->change();
        });
    }
};
