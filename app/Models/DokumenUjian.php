<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DokumenUjian extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'dokumen_ujians';

    protected $fillable = [
        'jadwal_id',
        'mahasiswa_user_id',
        'judul',
        'tipe_kelas',
        'periode_id',
        'prodi',
        'file_pdf',
        'lembar_pengesahan',
        'file_doc',
        'link',
        'dokumen_pendukung',
        'verify',
        'verify_publish',
    ];

    protected $casts = [
        'verify' => 'boolean',
        'verify_publish' => 'boolean',
    ];

    public function jadwalUjian(): BelongsTo
    {
        return $this->belongsTo(JadwalUjian::class, 'jadwal_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_user_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_id');
    }
}
