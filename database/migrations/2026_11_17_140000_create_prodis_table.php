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
        Schema::create('prodis', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->string('jenjang', 20)->default('S1');
            $table->string('fakultas', 100)->default('Teknologi Cerdas');
            $table->string('nim_prefixes')->nullable()->comment('Comma-separated prefixes, e.g. E11,E11D3');
            $table->string('kode_surat', 30)->nullable()->comment('Contoh: FT-TE');
            $table->string('format_nomor_surat', 150)->nullable()->comment('Template penomoran surat');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prodis');
    }
};

