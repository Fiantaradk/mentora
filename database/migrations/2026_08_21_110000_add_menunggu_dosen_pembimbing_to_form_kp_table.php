<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE form_kp MODIFY COLUMN status ENUM(
            'MENUNGGU_DOSEN_WALI',
            'MENUNGGU_KOORDINATOR',
            'MENUNGGU_DOSEN_PEMBIMBING',
            'MENUNGGU_SEKERTARIAT',
            'SURAT_DITERBITKAN',
            'SURAT_DITANDATANGANI',
            'MENUNGGU_BALASAN_PERUSAHAAN',
            'SELESAI',
            'DITOLAK',
            'AKTIF'
        ) NOT NULL DEFAULT 'MENUNGGU_DOSEN_WALI'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE form_kp MODIFY COLUMN status ENUM(
            'MENUNGGU_DOSEN_WALI',
            'MENUNGGU_KOORDINATOR',
            'MENUNGGU_SEKERTARIAT',
            'SURAT_DITERBITKAN',
            'SURAT_DITANDATANGANI',
            'MENUNGGU_BALASAN_PERUSAHAAN',
            'SELESAI',
            'DITOLAK',
            'AKTIF'
        ) NOT NULL DEFAULT 'MENUNGGU_DOSEN_WALI'");
    }
};
