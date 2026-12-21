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
        // 1. Master Data Mata Kuliah Konversi MBKM
        if (! Schema::hasTable('mbkm_matakuliah_konversi')) {
            Schema::create('mbkm_matakuliah_konversi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('matakuliah_id')->nullable()->constrained('matakuliah')->nullOnDelete();
                $table->string('kode_mk');
                $table->string('nama_mk');
                $table->unsignedTinyInteger('sks')->default(3);
                $table->unsignedTinyInteger('semester')->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }

        // 2. Master Data CPMK per Mata Kuliah Konversi MBKM
        if (! Schema::hasTable('mbkm_cpmk')) {
            Schema::create('mbkm_cpmk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('mbkm_matakuliah_konversi_id')->constrained('mbkm_matakuliah_konversi')->cascadeOnDelete();
                $table->string('kode_cpmk'); // Contoh: CPMK 1, CPMK 2
                $table->text('deskripsi');
                $table->decimal('bobot', 5, 2)->default(0.00); // Bobot persen jika berbobot
                $table->unsignedSmallInteger('urutan')->default(1);
                $table->timestamps();
            });
        }

        // 3. Plotting Dosen Pengampu per MK pada Jadwal Ujian MBKM
        if (! Schema::hasTable('mbkm_jadwal_dosen_mk')) {
            Schema::create('mbkm_jadwal_dosen_mk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jadwal_ujian_id')->constrained('jadwal_ujian')->cascadeOnDelete();
                $table->foreignId('mbkm_matakuliah_konversi_id')->constrained('mbkm_matakuliah_konversi')->cascadeOnDelete();
                $table->foreignId('dosen_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['jadwal_ujian_id', 'mbkm_matakuliah_konversi_id'], 'uq_mbkm_jadwal_mk');
            });
        }

        // 4. Record Penilaian CPMK oleh Dosen Pengampu
        if (! Schema::hasTable('mbkm_penilaian_cpmk')) {
            Schema::create('mbkm_penilaian_cpmk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jadwal_ujian_id')->constrained('jadwal_ujian')->cascadeOnDelete();
                $table->foreignId('mahasiswa_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('mbkm_matakuliah_konversi_id')->constrained('mbkm_matakuliah_konversi')->cascadeOnDelete();
                $table->foreignId('mbkm_cpmk_id')->constrained('mbkm_cpmk')->cascadeOnDelete();
                $table->foreignId('dosen_id')->constrained('users')->cascadeOnDelete();
                $table->decimal('nilai', 5, 2); // Skala 1 - 100
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->unique(['jadwal_ujian_id', 'mahasiswa_user_id', 'mbkm_cpmk_id'], 'uq_mbkm_penilaian_mhs_cpmk');
            });
        }

        // 5. Rekap Nilai Akhir per Mata Kuliah Konversi MBKM
        if (! Schema::hasTable('mbkm_nilai_matakuliah')) {
            Schema::create('mbkm_nilai_matakuliah', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jadwal_ujian_id')->constrained('jadwal_ujian')->cascadeOnDelete();
                $table->foreignId('mahasiswa_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('mbkm_matakuliah_konversi_id')->constrained('mbkm_matakuliah_konversi')->cascadeOnDelete();
                $table->decimal('nilai_angka', 5, 2)->default(0.00); // Rata-rata CPMK
                $table->string('nilai_huruf', 5)->default('E'); // A, AB, B, BC, C, D, E
                $table->decimal('bobot_mutu', 3, 2)->default(0.00); // 4.00, 3.50, dst.
                $table->string('status', 20)->default('TIDAK LULUS'); // LULUS / TIDAK LULUS
                $table->timestamps();

                $table->unique(['jadwal_ujian_id', 'mahasiswa_user_id', 'mbkm_matakuliah_konversi_id'], 'uq_mbkm_nilai_mhs_mk');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mbkm_nilai_matakuliah');
        Schema::dropIfExists('mbkm_penilaian_cpmk');
        Schema::dropIfExists('mbkm_jadwal_dosen_mk');
        Schema::dropIfExists('mbkm_cpmk');
        Schema::dropIfExists('mbkm_matakuliah_konversi');
    }
};
