<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelompok extends Model
{
    public $timestamps = true;

    protected $table = 'kelompok';

    protected $fillable = [
        'kelas_id',
        'nama_kelompok',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function anggotaKelompok()
    {
        return $this->hasMany(AnggotaKelompok::class);
    }

    public function jadwalUjian()
    {
        return $this->hasMany(JadwalUjian::class);
    }

    public function logbookKelompok()
    {
        return $this->hasMany(Logbook::class, 'kelompok_id');
    }

    public function judul()
    {
        return $this->hasOne(JudulProyek::class, 'kelompok_id');
    }
    public function seminar()
    {
        return $this->hasMany(Seminar::class, 'kelompok_id');
    }
}
