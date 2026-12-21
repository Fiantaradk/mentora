<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BerkasUjian extends Model
{
    public $timestamps = true;
    protected $table = "berkas_ujian";
    protected $fillable = [
        'peserta_kelas_id',
        'link_berkas',
        'status',
        'catatan',
        'verified_by'
    ];

    public function pesertaKelas(): BelongsTo
    {
        return $this->belongsTo(PesertaKelas::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
