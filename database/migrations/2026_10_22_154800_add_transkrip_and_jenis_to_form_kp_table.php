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
        Schema::table('form_kp', function (Blueprint $table) {
            $table->string('jenis_kp')->default('KP')->after('matakuliah_id');
            $table->string('transkrip_nilai')->nullable()->after('bukti_balasan_perusahaan');
            $table->json('transkrip_data')->nullable()->after('transkrip_nilai');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('form_kp', function (Blueprint $table) {
            $table->dropColumn(['jenis_kp', 'transkrip_nilai', 'transkrip_data']);
        });
    }
};
