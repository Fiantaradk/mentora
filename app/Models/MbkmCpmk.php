<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MbkmCpmk extends Model
{
    use HasFactory;

    protected $table = 'mbkm_cpmk';

    protected $fillable = [
        'mbkm_matakuliah_konversi_id',
        'kode_cpmk',
        'deskripsi',
        'bobot',
        'urutan',
    ];

    protected $casts = [
        'bobot' => 'float',
        'urutan' => 'integer',
    ];

    public function matakuliahKonversi(): BelongsTo
    {
        return $this->belongsTo(MbkmMatakuliahKonversi::class, 'mbkm_matakuliah_konversi_id');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(MbkmPenilaianCpmk::class, 'mbkm_cpmk_id');
    }
}
