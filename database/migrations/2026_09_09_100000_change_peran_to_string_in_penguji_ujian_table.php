<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penguji_ujian', function (Blueprint $table) {
            $table->string('peran')->default('penguji 1')->change();
        });
    }

    public function down(): void
    {
        Schema::table('penguji_ujian', function (Blueprint $table) {
            $table->enum('peran', ['ketua', 'anggota'])->default('anggota')->change();
        });
    }
};
