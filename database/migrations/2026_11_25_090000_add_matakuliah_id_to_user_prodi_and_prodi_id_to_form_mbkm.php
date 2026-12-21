<?php

use App\Models\FormMBKM;
use App\Models\Prodi;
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
        if (! Schema::hasColumn('user_prodi', 'matakuliah_id')) {
            Schema::table('user_prodi', function (Blueprint $table) {
                $table->foreignId('matakuliah_id')
                    ->nullable()
                    ->after('prodi_id')
                    ->constrained('matakuliah')
                    ->nullOnDelete();
                $table->index(['prodi_id', 'matakuliah_id', 'is_active'], 'idx_user_prodi_mk_active');
            });
        }

        if (! Schema::hasColumn('form_mbkm', 'prodi_id')) {
            Schema::table('form_mbkm', function (Blueprint $table) {
                $table->foreignId('prodi_id')
                    ->nullable()
                    ->after('mahasiswa_id')
                    ->constrained('prodis')
                    ->nullOnDelete();
            });
        }

        // Safely backfill null form_mbkm.prodi_id rows without modifying other data
        if (Schema::hasTable('prodis') && Schema::hasColumn('form_mbkm', 'prodi_id')) {
            $allProdis = Prodi::all();
            if ($allProdis->isNotEmpty()) {
                FormMBKM::whereNull('prodi_id')->each(function (FormMBKM $mbkm) use ($allProdis) {
                    $nim = $mbkm->nim;
                    if (empty($nim)) {
                        return;
                    }

                    $cleanNim = strtoupper(str_replace(['.', '-', ' '], '', trim($nim)));
                    $matchedProdi = $allProdis->first(function (Prodi $p) use ($cleanNim) {
                        $prefixes = array_map('trim', explode(',', $p->nim_prefixes ?? $p->kode));
                        foreach ($prefixes as $prefix) {
                            if (! empty($prefix) && str_starts_with($cleanNim, strtoupper($prefix))) {
                                return true;
                            }
                        }

                        return false;
                    });

                    if ($matchedProdi) {
                        $mbkm->update(['prodi_id' => $matchedProdi->id]);
                    }
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('form_mbkm', 'prodi_id')) {
            Schema::table('form_mbkm', function (Blueprint $table) {
                $table->dropForeign(['prodi_id']);
                $table->dropColumn('prodi_id');
            });
        }

        if (Schema::hasColumn('user_prodi', 'matakuliah_id')) {
            Schema::table('user_prodi', function (Blueprint $table) {
                $table->dropIndex('idx_user_prodi_mk_active');
                $table->dropForeign(['matakuliah_id']);
                $table->dropColumn('matakuliah_id');
            });
        }
    }
};

