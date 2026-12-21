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
        Schema::dropIfExists('penilaian_kelayakan');
        Schema::dropIfExists('penguji_uji_kelayakan');
        Schema::dropIfExists('jadwal_uji_kelayakan');
        Schema::dropIfExists('komponen_kelayakan');

        Schema::create('komponen_kelayakan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matakuliah_id')->constrained('matakuliah')->onDelete('cascade');
            $table->string('komponen');
            $table->integer('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('jadwal_uji_kelayakan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelompok_id')->constrained('kelompok')->onDelete('cascade');
            $table->foreignId('koordinator_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('ketua_penguji_id')->constrained('users')->onDelete('cascade');
            $table->date('tanggal_uji');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('ruang');
            $table->string('status_final')->default('scheduled'); // scheduled, layak, tidak_layak, revisi
            $table->text('catatan_final')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('penguji_uji_kelayakan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_uji_kelayakan_id')->constrained('jadwal_uji_kelayakan')->onDelete('cascade');
            $table->foreignId('dosen_id')->constrained('users')->onDelete('cascade');
            $table->string('peran')->default('anggota'); // ketua, anggota
            $table->timestamps();
        });

        Schema::create('penilaian_kelayakan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_uji_kelayakan_id')->constrained('jadwal_uji_kelayakan')->onDelete('cascade');
            $table->foreignId('dosen_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('komponen_kelayakan_id')->constrained('komponen_kelayakan')->onDelete('cascade');
            $table->boolean('is_layak')->default(true);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penilaian_kelayakan');
        Schema::dropIfExists('penguji_uji_kelayakan');
        Schema::dropIfExists('jadwal_uji_kelayakan');
        Schema::dropIfExists('komponen_kelayakan');
    }
};
