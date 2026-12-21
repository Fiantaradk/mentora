<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormMBKM extends Model
{
    use HasFactory;

    protected $table = 'form_mbkm';

    protected $fillable = [
        'mahasiswa_id',
        'prodi_id',
        'nim',
        'nama',
        'prodi',
        'lokasi_kp_id',
        'dosen_wali_id',
        'pembimbing_id',
        'koordinator_id',
        'admin_id',
        'nomor_surat',
        'tanggal_penerbitan_surat',
        'notified_at',
        'status_diterima_perusahaan',
        'tanggal_lapor',
        'tanggal_mulai_aktual',
        'tanggal_selesai_aktual',
        'bukti_balasan_perusahaan',
        'kelompok_id',
        'periode_id',
        'link_berkas_gdrive',
        'status',
        'catatan_dosen_wali',
        'catatan_koordinator',
    ];

    protected $casts = [
        'tanggal_penerbitan_surat' => 'date',
        'tanggal_lapor' => 'date',
        'tanggal_mulai_aktual' => 'date',
        'tanggal_selesai_aktual' => 'date',
        'notified_at' => 'datetime',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function lokasiKp(): BelongsTo
    {
        return $this->belongsTo(LokasiKp::class, 'lokasi_kp_id');
    }

    public function dosenWali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_wali_id');
    }

    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembimbing_id');
    }

    public function koordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'koordinator_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class, 'kelompok_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_id');
    }
}
