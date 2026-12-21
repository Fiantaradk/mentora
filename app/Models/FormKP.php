<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormKP extends Model
{
    use HasFactory;

    protected $table = 'form_kp';

    protected $fillable = [
        'mahasiswa_id',
        'prodi_id',
        'matakuliah_id',
        'periode_id',
        'sks_snapshot',
        'ipk',
        'lokasi_kp_id',
        'rencana_topik',
        'rencana_tgl_mulai',
        'rencana_tgl_selesai',
        'dosen_wali_id',
        'pembimbing_id',
        'koordinator_id',
        'admin_id',
        'nomor_surat',
        'tanggal_penerbitan_surat',
        'status_diterima_perusahaan',
        'tanggal_lapor',
        'tanggal_mulai_aktual',
        'tanggal_selesai_aktual',
        'bukti_balasan_perusahaan',
        'notified_at',
        'status',
        'kelompok_id',
        'contact_person',
        'jenis_kp',
        'transkrip_nilai',
        'transkrip_data',
    ];

    protected $casts = [
        'sks_snapshot' => 'integer',
        'ipk' => 'decimal:2',
        'rencana_tgl_mulai' => 'date',
        'rencana_tgl_selesai' => 'date',
        'tanggal_penerbitan_surat' => 'date',
        'tanggal_lapor' => 'date',
        'tanggal_mulai_aktual' => 'date',
        'tanggal_selesai_aktual' => 'date',
        'notified_at' => 'datetime',
        'transkrip_data' => 'array',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function matakuliah(): BelongsTo
    {
        return $this->belongsTo(Matakuliah::class, 'matakuliah_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_id');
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

    public function approvals()
    {
        return $this->hasMany(KpApproval::class, 'form_kp_id');
    }

    public function kpA2s()
    {
        return $this->hasMany(KpA2::class, 'form_kp_id');
    }
}

