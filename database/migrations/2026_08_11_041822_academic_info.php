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
        Schema::create('academic_info', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->onDelete('cascade');
            $table->integer('semester')->nullable();
            $table->integer('sks')->nullable();
            $table->decimal('ipk', 3, 2)->nullable();
            $table->boolean('lulus_statistika')->default(false);
            $table->boolean('ambil_metopel')->default(false);
            $table->boolean('ambil_ppt_2')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
