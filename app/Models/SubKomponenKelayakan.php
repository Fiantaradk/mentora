<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubKomponenKelayakan extends Model
{
    protected $table = 'sub_komponen_kelayakan';

    protected $fillable = [
        'komponen_kelayakan_id',
        'sub_komponen',
        'is_kritis',
        'urutan',
    ];

    protected $casts = [
        'is_kritis' => 'boolean',
        'urutan' => 'integer',
    ];

    public function komponenKelayakan(): BelongsTo
    {
        return $this->belongsTo(KomponenKelayakan::class, 'komponen_kelayakan_id');
    }

    public function komponen_kelayakan(): BelongsTo
    {
        return $this->belongsTo(KomponenKelayakan::class, 'komponen_kelayakan_id');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(PenilaianKelayakan::class, 'sub_komponen_kelayakan_id');
    }
}
