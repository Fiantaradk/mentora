<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LokasiKp extends Model
{
    public $timestamp = true;

    protected $table = 'lokasi_kp';

    protected $fillable = [
        'nama_perusahaan',
        'alamat',
    ];
}
