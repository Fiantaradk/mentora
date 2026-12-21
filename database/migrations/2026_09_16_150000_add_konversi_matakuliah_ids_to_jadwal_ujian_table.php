<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_ujian', function (Blueprint $table) {
            if (! Schema::hasColumn('jadwal_ujian', 'konversi_matakuliah_ids')) {
                $table->json('konversi_matakuliah_ids')->nullable()->after('ruang');
            }
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_ujian', function (Blueprint $table) {
            if (Schema::hasColumn('jadwal_ujian', 'konversi_matakuliah_ids')) {
                $table->dropColumn('konversi_matakuliah_ids');
            }
        });
    }
};
