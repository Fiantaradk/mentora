<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_ujian', function (Blueprint $table) {
            if (! Schema::hasColumn('jadwal_ujian', 'ketua_penguji_id')) {
                $table->foreignId('ketua_penguji_id')->nullable()->after('koordinator_id')->constrained('users')->cascadeOnDelete();
            }
            if (! Schema::hasColumn('jadwal_ujian', 'status_final')) {
                $table->enum('status_final', ['scheduled', 'layak', 'tidak_layak'])->default('scheduled')->after('ruang');
            }
            if (! Schema::hasColumn('jadwal_ujian', 'catatan_final')) {
                $table->text('catatan_final')->nullable()->after('status_final');
            }
            if (! Schema::hasColumn('jadwal_ujian', 'decided_at')) {
                $table->timestamp('decided_at')->nullable()->after('catatan_final');
            }
            if (! Schema::hasColumn('jadwal_ujian', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('decided_at');
            }
            if (! Schema::hasColumn('jadwal_ujian', 'unlocked_by_koordinator_id')) {
                $table->foreignId('unlocked_by_koordinator_id')->nullable()->after('is_locked')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_ujian', function (Blueprint $table) {
            $table->dropForeign(['ketua_penguji_id']);
            $table->dropForeign(['unlocked_by_koordinator_id']);
            $table->dropColumn([
                'ketua_penguji_id',
                'status_final',
                'catatan_final',
                'decided_at',
                'is_locked',
                'unlocked_by_koordinator_id',
            ]);
        });
    }
};
