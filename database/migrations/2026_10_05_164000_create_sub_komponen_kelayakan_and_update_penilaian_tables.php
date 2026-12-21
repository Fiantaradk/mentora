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
        // 1. Create sub_komponen_kelayakan table
        if (!Schema::hasTable('sub_komponen_kelayakan')) {
            Schema::create('sub_komponen_kelayakan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('komponen_kelayakan_id')->constrained('komponen_kelayakan')->onDelete('cascade');
                $table->text('sub_komponen');
                $table->boolean('is_kritis')->default(false);
                $table->integer('urutan')->default(0);
                $table->timestamps();
            });
        }

        // 2. Update penilaian_kelayakan table
        Schema::table('penilaian_kelayakan', function (Blueprint $table) {
            if (!Schema::hasColumn('penilaian_kelayakan', 'sub_komponen_kelayakan_id')) {
                $table->foreignId('sub_komponen_kelayakan_id')->nullable()->after('komponen_kelayakan_id')->constrained('sub_komponen_kelayakan')->onDelete('cascade');
            }
            if (!Schema::hasColumn('penilaian_kelayakan', 'hasil_penilaian')) {
                $table->string('hasil_penilaian', 10)->nullable()->after('is_layak'); // 'M', 'BM', 'TR'
            }
        });

        // 3. Update jadwal_uji_kelayakan table with decision details if not present
        Schema::table('jadwal_uji_kelayakan', function (Blueprint $table) {
            if (!Schema::hasColumn('jadwal_uji_kelayakan', 'revisi_wajib')) {
                $table->text('revisi_wajib')->nullable()->after('catatan_final');
            }
            if (!Schema::hasColumn('jadwal_uji_kelayakan', 'batas_penyelesaian')) {
                $table->date('batas_penyelesaian')->nullable()->after('revisi_wajib');
            }
            if (!Schema::hasColumn('jadwal_uji_kelayakan', 'tanggal_review_ulang')) {
                $table->date('tanggal_review_ulang')->nullable()->after('batas_penyelesaian');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jadwal_uji_kelayakan', function (Blueprint $table) {
            $table->dropColumn(['revisi_wajib', 'batas_penyelesaian', 'tanggal_review_ulang']);
        });

        Schema::table('penilaian_kelayakan', function (Blueprint $table) {
            if (Schema::hasColumn('penilaian_kelayakan', 'sub_komponen_kelayakan_id')) {
                $table->dropForeign(['sub_komponen_kelayakan_id']);
                $table->dropColumn('sub_komponen_kelayakan_id');
            }
            if (Schema::hasColumn('penilaian_kelayakan', 'hasil_penilaian')) {
                $table->dropColumn('hasil_penilaian');
            }
        });

        Schema::dropIfExists('sub_komponen_kelayakan');
    }
};
