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
        Schema::create('berkas_ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_kelas_id')->constrained('peserta_kelas')->cascadeOnDelete();
            $table->string('link_berkas');
            $table->enum('status', ['pending', 'verified', 'not_verified'])->default('pending');
            $table->text('catatan')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('berkas_ujian');
    }
};
