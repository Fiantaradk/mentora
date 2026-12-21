<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenilaianKelayakan extends Model
{
    protected $table = 'penilaian_kelayakan';

    protected $fillable = [
        'jadwal_uji_kelayakan_id',
        'dosen_id',
        'komponen_kelayakan_id',
        'sub_komponen_kelayakan_id',
        'is_layak',
        'hasil_penilaian',
        'catatan',
    ];

    protected $casts = [
        'is_layak' => 'boolean',
    ];

    public function jadwalUjiKelayakan(): BelongsTo
    {
        return $this->belongsTo(JadwalUjiKelayakan::class, 'jadwal_uji_kelayakan_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function komponenKelayakan(): BelongsTo
    {
        return $this->belongsTo(KomponenKelayakan::class, 'komponen_kelayakan_id');
    }

    public function subKomponenKelayakan(): BelongsTo
    {
        return $this->belongsTo(SubKomponenKelayakan::class, 'sub_komponen_kelayakan_id');
    }
}
