<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggotaKelompok extends Model
{
    public $timestamps = true;

    protected $table = 'anggota_kelompok';

    protected $fillable = [
        'kelompok_id',
        'mahasiswa_id',
        'jadwal_id',
        'ikut_ujian',
    ];

    public function kelompok()
    {
        return $this->belongsTo(Kelompok::class);
    }

    public function mahasiswa()
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function jadwal()
    {
        return $this->belongsTo(JadwalUjian::class, 'jadwal_id');
    }
}
