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
        if (! Schema::hasColumn('jadwal_ujian', 'penilai_konversi_dosen_ids')) {
            Schema::table('jadwal_ujian', function (Blueprint $table) {
                $table->json('penilai_konversi_dosen_ids')->nullable()->after('konversi_matakuliah_ids');
            });
        }

        if (! Schema::hasTable('nilai_konversi_mbkms')) {
            Schema::create('nilai_konversi_mbkms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jadwal_ujian_id')->constrained('jadwal_ujian')->onDelete('cascade');
                $table->foreignId('mahasiswa_user_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('matakuliah_id')->constrained('matakuliah')->onDelete('cascade');
                $table->foreignId('dosen_id')->nullable()->constrained('users')->onDelete('set null');
                $table->decimal('nilai_angka', 5, 2)->default(0);
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->unique(['jadwal_ujian_id', 'mahasiswa_user_id', 'matakuliah_id'], 'unique_jadwal_mhs_mk_konversi');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nilai_konversi_mbkms');

        if (Schema::hasColumn('jadwal_ujian', 'penilai_konversi_dosen_ids')) {
            Schema::table('jadwal_ujian', function (Blueprint $table) {
                $table->dropColumn('penilai_konversi_dosen_ids');
            });
        }
    }
};
