<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicInfo extends Model
{
    public $timestamps = false;

    protected $table = 'academic_info';

    protected $fillable = [
        'mahasiswa_id',
        'sks',
        'ipk',
        'lulus_statistika',
        'ambil_metopel',
        'ambil_ppt_2',
        'semester',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }
}
