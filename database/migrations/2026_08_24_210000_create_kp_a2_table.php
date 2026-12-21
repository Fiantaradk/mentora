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
        Schema::create('kp_a2', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_kp_id')->constrained('form_kp')->cascadeOnDelete();
            $table->string('nama_mk');
            $table->string('kelompok');
            $table->string('nama_dosen');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kp_a2');
    }
};
