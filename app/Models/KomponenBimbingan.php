<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KomponenBimbingan extends Model
{
    protected $table = 'komponen_bimbingan';

    protected $timestamp = true;

    protected $fillable = [
        'matakuliah_id',
        'komponen',
        'urutan',
    ];

    public function matakuliah()
    {
        return $this->belongsTo(Matakuliah::class);
    }

    public function logbookBimbingan()
    {
        return $this->hasMany(Logbook::class, 'bimbingan_id');
    }
}
