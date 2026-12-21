<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KomponenKelayakan extends Model
{
    protected $table = 'komponen_kelayakan';

    protected $fillable = [
        'matakuliah_id',
        'komponen',
        'urutan',
    ];

    public function matakuliah(): BelongsTo
    {
        return $this->belongsTo(Matakuliah::class);
    }

    public function subKomponenKelayakan(): HasMany
    {
        return $this->hasMany(SubKomponenKelayakan::class, 'komponen_kelayakan_id')->orderBy('urutan', 'asc');
    }

    public function sub_komponen(): HasMany
    {
        return $this->hasMany(SubKomponenKelayakan::class, 'komponen_kelayakan_id')->orderBy('urutan', 'asc');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(PenilaianKelayakan::class, 'komponen_kelayakan_id');
    }
}
