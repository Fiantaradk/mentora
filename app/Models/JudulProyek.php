<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JudulProyek extends Model
{
    public $timestamps = true;
    protected $table= 'judul_proyek';

    protected $fillable = [
        'kelompok_id',
        'judul_proyek',
    ];

    public function kelompok()
    {
        return $this->belongsTo(Kelompok::class);
    }
}
