<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrasiMk extends Model
{
    public $timestamps = true;

    protected $table = 'registrasi_mk';

    protected $fillable = [
        'user_id',
        'matakuliah_id',
        'periode_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function matakuliah()
    {
        return $this->belongsTo(Matakuliah::class);
    }

    public function periode()
    {
        return $this->belongsTo(PeriodeAkademik::class);
    }
}
