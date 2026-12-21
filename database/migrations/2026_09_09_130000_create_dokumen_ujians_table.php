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
        Schema::create('dokumen_ujians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_id')->constrained('jadwal_ujian')->cascadeOnDelete();
            $table->foreignId('mahasiswa_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul', 255);
            $table->string('tipe_kelas', 50);
            $table->unsignedBigInteger('periode_id');
            $table->string('prodi', 100);
            $table->string('file_pdf', 255)->nullable();
            $table->string('lembar_pengesahan', 255)->nullable();
            $table->string('file_doc', 255)->nullable();
            $table->text('link')->nullable();
            $table->text('dokumen_pendukung')->nullable();
            $table->boolean('verify')->default(false);
            $table->boolean('verify_publish')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dokumen_ujians');
    }
};
