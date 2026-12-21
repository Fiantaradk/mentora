<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MbkmJadwalDosenMk extends Model
{
    use HasFactory;

    protected $table = 'mbkm_jadwal_dosen_mk';

    protected $fillable = [
        'jadwal_ujian_id',
        'mbkm_matakuliah_konversi_id',
        'dosen_id',
    ];

    public function jadwalUjian(): BelongsTo
    {
        return $this->belongsTo(JadwalUjian::class, 'jadwal_ujian_id');
    }

    public function matakuliahKonversi(): BelongsTo
    {
        return $this->belongsTo(MbkmMatakuliahKonversi::class, 'mbkm_matakuliah_konversi_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }
}
