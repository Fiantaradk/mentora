<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubKomponenPenilaian extends Model
{
    protected $table = 'sub_komponen_penilaian';

    protected $timestamp = true;

    protected $fillable = [
        'komponen_penilaian_id',
        'sub_komponen',
        'bobot',
        'urutan',
    ];

    public function komponen_penilaian()
    {
        return $this->belongsTo(KomponenPenilaian::class);
    }
}
