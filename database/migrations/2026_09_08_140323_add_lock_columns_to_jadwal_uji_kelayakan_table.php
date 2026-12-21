<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('jadwal_uji_kelayakan', function (Blueprint $table) {
            $table->boolean('is_locked')->default(false)->after('catatan_final');
            $table->boolean('unlocked_by_koordinator')->default(false)->after('is_locked');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jadwal_uji_kelayakan', function (Blueprint $table) {
            $table->dropColumn(['is_locked', 'unlocked_by_koordinator']);
        });
    }
};
