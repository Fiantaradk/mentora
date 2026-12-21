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
        Schema::table('form_mbkm', function (Blueprint $table) {
            $table->foreignId('admin_id')->nullable()->after('koordinator_id')->constrained('users')->nullOnDelete();
            $table->string('nomor_surat')->nullable()->after('admin_id');
            $table->date('tanggal_penerbitan_surat')->nullable()->after('nomor_surat');
            $table->dateTime('notified_at')->nullable()->after('tanggal_penerbitan_surat');
            $table->string('status_diterima_perusahaan')->nullable()->after('notified_at');
            $table->date('tanggal_lapor')->nullable()->after('status_diterima_perusahaan');
            $table->date('tanggal_mulai_aktual')->nullable()->after('tanggal_lapor');
            $table->date('tanggal_selesai_aktual')->nullable()->after('tanggal_mulai_aktual');
            $table->string('bukti_balasan_perusahaan')->nullable()->after('tanggal_selesai_aktual');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('form_mbkm', function (Blueprint $table) {
            $table->dropForeign(['admin_id']);
            $table->dropColumn([
                'admin_id',
                'nomor_surat',
                'tanggal_penerbitan_surat',
                'notified_at',
                'status_diterima_perusahaan',
                'tanggal_lapor',
                'tanggal_mulai_aktual',
                'tanggal_selesai_aktual',
                'bukti_balasan_perusahaan',
            ]);
        });
    }
};
