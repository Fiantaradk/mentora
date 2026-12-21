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
        Schema::create('form_mbkm', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->string('nim');
            $table->string('nama');
            $table->string('prodi');
            $table->foreignId('lokasi_kp_id')->nullable()->constrained('lokasi_kp')->nullOnDelete();
            $table->foreignId('dosen_wali_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pembimbing_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('koordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('kelompok_id')->nullable()->constrained('kelompok')->nullOnDelete();
            $table->foreignId('periode_id')->nullable()->constrained('periode_akademik')->nullOnDelete();
            $table->text('link_berkas_gdrive')->nullable();
            $table->string('status')->default('MENUNGGU_DOSEN_WALI'); // MENUNGGU_DOSEN_WALI, DISETUJUI_DOSEN_WALI, MENUNGGU_KOORDINATOR, DISETUJUI, DITOLAK
            $table->text('catatan_dosen_wali')->nullable();
            $table->text('catatan_koordinator')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_mbkm');
    }
};
