<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    public $timestamps = true;

    protected $table = 'kelas';

    protected $fillable = [
        'matakuliah_id',
        'periode_id',
        'koordinator_id',
        'dosen_id',
        'tipe_kelas',
    ];

    public function matakuliah()
    {
        return $this->belongsTo(Matakuliah::class);
    }

    public function periode()
    {
        return $this->belongsTo(PeriodeAkademik::class);
    }

    public function koordinator()
    {
        return $this->belongsTo(User::class, 'koordinator_id');
    }

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function pesertaKelas()
    {
        return $this->hasMany(PesertaKelas::class, 'kelas_id');
    }

    public function kelompoks()
    {
        return $this->hasMany(Kelompok::class, 'kelas_id');
    }
}
