<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenilaianUjian extends Model
{
    protected $table = 'penilaian_ujian';

    protected $fillable = [
        'jadwal_ujian_id',
        'dosen_id',
        'mahasiswa_user_id',
        'komponen_penilaian_id',
        'sub_komponen_penilaian_id',
        'nilai',
        'catatan',
    ];

    public function jadwalUjian()
    {
        return $this->belongsTo(JadwalUjian::class, 'jadwal_ujian_id');
    }

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function mahasiswa()
    {
        return $this->belongsTo(User::class, 'mahasiswa_user_id');
    }

    public function komponenPenilaian()
    {
        return $this->belongsTo(KomponenPenilaian::class, 'komponen_penilaian_id');
    }

    public function subKomponenPenilaian()
    {
        return $this->belongsTo(SubKomponenPenilaian::class, 'sub_komponen_penilaian_id');
    }
}
