<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengujiUjian extends Model
{
    protected $table = 'penguji_ujian';

    protected $fillable = [
        'jadwal_ujian_id',
        'dosen_id',
        'peran',
    ];

    public function jadwalUjian()
    {
        return $this->belongsTo(JadwalUjian::class, 'jadwal_ujian_id');
    }

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }
}
