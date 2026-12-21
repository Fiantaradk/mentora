<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengujiUjiKelayakan extends Model
{
    protected $table = 'penguji_uji_kelayakan';

    protected $fillable = [
        'jadwal_uji_kelayakan_id',
        'dosen_id',
        'peran',
    ];

    public function jadwalUjiKelayakan(): BelongsTo
    {
        return $this->belongsTo(JadwalUjiKelayakan::class, 'jadwal_uji_kelayakan_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }
}
