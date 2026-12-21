<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KomponenPenilaian extends Model
{
    protected $table = 'komponen_penilaian';

    protected $timestamp = true;

    protected $fillable = [
        'matakuliah_id',
        'komponen',
        'kategori_penilai',
        'bobot',
        'urutan',
    ];

    public function matakuliah()
    {
        return $this->belongsTo(Matakuliah::class);
    }

    public function sub_komponen()
    {
        return $this->hasMany(SubKomponenPenilaian::class);
    }

    public function subKomponenPenilaian()
    {
        return $this->hasMany(SubKomponenPenilaian::class);
    }
}
