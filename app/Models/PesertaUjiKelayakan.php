<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesertaUjiKelayakan extends Model
{
    protected $table = 'peserta_uji_kelayakan';

    protected $fillable = [
        'jadwal_uji_kelayakan_id',
        'mahasiswa_id',
    ];

    public function jadwalUjiKelayakan(): BelongsTo
    {
        return $this->belongsTo(JadwalUjiKelayakan::class, 'jadwal_uji_kelayakan_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }
}
