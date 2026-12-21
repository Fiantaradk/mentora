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
        if (! Schema::hasColumn('mahasiswa', 'prodi_id')) {
            Schema::table('mahasiswa', function (Blueprint $table) {
                $table->foreignId('prodi_id')->nullable()->after('user_id')->constrained('prodis')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('form_kp', 'prodi_id')) {
            Schema::table('form_kp', function (Blueprint $table) {
                $table->foreignId('prodi_id')->nullable()->after('mahasiswa_id')->constrained('prodis')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('form_kp', 'prodi_id')) {
            Schema::table('form_kp', function (Blueprint $table) {
                $table->dropForeign(['prodi_id']);
                $table->dropColumn('prodi_id');
            });
        }

        if (Schema::hasColumn('mahasiswa', 'prodi_id')) {
            Schema::table('mahasiswa', function (Blueprint $table) {
                $table->dropForeign(['prodi_id']);
                $table->dropColumn('prodi_id');
            });
        }
    }
};
