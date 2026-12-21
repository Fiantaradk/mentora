<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Logbook extends Model
{
    public $timestamps = true;

    protected $table = 'logbook';

    protected $fillable = [
        'kelompok_id',
        'bimbingan_id',
        'mahasiswa_id',
        'deskripsi',
        'link_drive',
    ];

    public function kelompok()
    {
        return $this->belongsTo(Kelompok::class, 'kelompok_id');
    }

    public function bimbingan()
    {
        return $this->belongsTo(KomponenBimbingan::class, 'bimbingan_id');
    }

    public function mahasiswa()
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function reviews()
    {
        return $this->hasMany(LogbookReview::class, 'logbook_id');
    }
}
