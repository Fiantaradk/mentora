<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Matakuliah extends Model
{
    public $timestamps = true;

    protected $table = 'matakuliah';

    protected $fillable = [
        'kode',
        'nama',
        'koordinator_id',
    ];

    public function koordinator()
    {
        return $this->belongsTo(User::class, 'koordinator_id');
    }

    public function komponen_penilaian()
    {
        return $this->hasMany(KomponenPenilaian::class, 'matakuliah_id');
    }

    public function komponen_bimbingan()
    {
        return $this->hasMany(KomponenBimbingan::class, 'matakuliah_id');
    }

    public function komponenBimbingan()
    {
        return $this->hasMany(KomponenBimbingan::class, 'matakuliah_id');
    }

    public function registrasiMk()
    {
        return $this->hasMany(RegistrasiMk::class, 'matakuliah_id');
    }
    public function seminar()
    {
        return $this->hasMany(Seminar::class, 'matakuliah_id');
    }
}
