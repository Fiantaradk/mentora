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
        Schema::create('kp_approval', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_kp_id')->constrained('form_kp')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->enum('stage', ['DOSEN_WALI','KOORDINATOR','DOSEN_PEMBIMBING','ADMIN'])->default('DOSEN_WALI');
            $table->enum('status', ['DISETUJUI','DITOLAK','MENUNGGU'])->default('MENUNGGU');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kp_approval');
    }
};
