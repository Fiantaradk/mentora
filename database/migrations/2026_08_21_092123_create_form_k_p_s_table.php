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
        Schema::create('form_kp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('matakuliah_id')->constrained('matakuliah')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode_akademik')->cascadeOnDelete();
            $table->integer('sks_snapshot');
            $table->decimal('ipk', 3, 2);   
            $table->foreignId('lokasi_kp_id')->constrained('lokasi_kp')->cascadeOnDelete();
            $table->text('rencana_topik');
            $table->date('rencana_tgl_mulai')->nullable();
            $table->date('rencana_tgl_selesai')->nullable();
            $table->foreignId('dosen_wali_id')->constrained('users')->nullable()->cascadeOnDelete();
            $table->foreignId('pembimbing_id')->constrained('users')->nullable()->cascadeOnDelete();
            $table->foreignId('koordinator_id')->constrained('users')->nullable()->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('users')->nullable()->cascadeOnDelete();
            $table->date('tanggal_penerbitan_surat')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->enum('status',[
                'MENUNGGU_DOSEN_WALI',
                'MENUNGGU_KOORDINATOR',
                'MENUNGGU_SEKERTARIAT',
                'SURAT_DITERBITKAN',
                'SURAT_DITANDATANGANI',
                'MENUNGGU_BALASAN_PERUSAHAAN',
                'SELESAI',
                'DITOLAK',
                'AKTIF'
            ])->default('MENUNGGU_DOSEN_WALI');
            $table->foreignId('kelompok_id')->constrained('kelompok')->nullable()->cascadeOnDelete();
            $table->string('contact_person')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_kp');
    }
};
