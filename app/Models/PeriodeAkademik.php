<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodeAkademik extends Model
{
    public $timestamps = true;

    protected $table = 'periode_akademik';

    protected $fillable = [
        'tahun_ajaran',
        'semester',
        'is_active',
    ];

    public function registrasiMk()
    {
        return $this->hasMany(RegistrasiMk::class);
    }
    public function seminar(){
        return $this->hasMany(Seminar::class,'periode_id');
    }
}
