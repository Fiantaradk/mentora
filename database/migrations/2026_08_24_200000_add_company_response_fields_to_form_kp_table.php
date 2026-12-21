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
            $table->enum('status_diterima_perusahaan', ['MENUNGGU', 'DITERIMA', 'DITOLAK'])->default('MENUNGGU')->after('nomor_surat');
            $table->date('tanggal_lapor')->nullable()->after('status_diterima_perusahaan');
            $table->date('tanggal_mulai_aktual')->nullable()->after('tanggal_lapor');
            $table->date('tanggal_selesai_aktual')->nullable()->after('tanggal_mulai_aktual');
            $table->string('bukti_balasan_perusahaan')->nullable()->after('tanggal_selesai_aktual');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('form_kp', function (Blueprint $table) {
            $table->dropColumn([
                'status_diterima_perusahaan',
                'tanggal_lapor',
                'tanggal_mulai_aktual',
                'tanggal_selesai_aktual',
                'bukti_balasan_perusahaan',
            ]);
        });
    }
};
