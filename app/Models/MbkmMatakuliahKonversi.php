<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MbkmMatakuliahKonversi extends Model
{
    use HasFactory;

    protected $table = 'mbkm_matakuliah_konversi';

    protected $fillable = [
        'matakuliah_id',
        'kode_mk',
        'nama_mk',
        'sks',
        'semester',
        'is_active',
        'keterangan',
    ];

    protected $casts = [
        'sks' => 'integer',
        'semester' => 'integer',
        'is_active' => 'boolean',
    ];

    public function matakuliah(): BelongsTo
    {
        return $this->belongsTo(Matakuliah::class, 'matakuliah_id');
    }

    public function cpmks(): HasMany
    {
        return $this->hasMany(MbkmCpmk::class, 'mbkm_matakuliah_konversi_id')->orderBy('urutan', 'asc');
    }

    public function jadwalDosenMks(): HasMany
    {
        return $this->hasMany(MbkmJadwalDosenMk::class, 'mbkm_matakuliah_konversi_id');
    }

    public function nilaiMatakuliahs(): HasMany
    {
        return $this->hasMany(MbkmNilaiMatakuliah::class, 'mbkm_matakuliah_konversi_id');
    }
}
