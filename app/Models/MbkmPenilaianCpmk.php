<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MbkmPenilaianCpmk extends Model
{
    use HasFactory;

    protected $table = 'mbkm_penilaian_cpmk';

    protected $fillable = [
        'jadwal_ujian_id',
        'mahasiswa_user_id',
        'mbkm_matakuliah_konversi_id',
        'mbkm_cpmk_id',
        'dosen_id',
        'nilai',
        'catatan',
    ];

    protected $casts = [
        'nilai' => 'float',
    ];

    public function jadwalUjian(): BelongsTo
    {
        return $this->belongsTo(JadwalUjian::class, 'jadwal_ujian_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_user_id');
    }

    public function matakuliahKonversi(): BelongsTo
    {
        return $this->belongsTo(MbkmMatakuliahKonversi::class, 'mbkm_matakuliah_konversi_id');
    }

    public function cpmk(): BelongsTo
    {
        return $this->belongsTo(MbkmCpmk::class, 'mbkm_cpmk_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }
}
