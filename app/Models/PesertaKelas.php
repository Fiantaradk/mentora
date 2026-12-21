<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesertaKelas extends Model
{
    public $timestamps = true;

    protected $table = 'peserta_kelas';

    protected $fillable = [
        'kelas_id',
        'mahasiswa_id',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function mahasiswa()
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }
    public function berkasUjian()
    {
        return $this->hasOne(BerkasUjian::class, 'peserta_kelas_id');
    }
}
