<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalUjiKelayakan extends Model
{
    protected $table = 'jadwal_uji_kelayakan';

    protected $fillable = [
        'kelompok_id',
        'koordinator_id',
        'ketua_penguji_id',
        'tanggal_uji',
        'jam_mulai',
        'jam_selesai',
        'ruang',
        'status_final',
        'catatan_final',
        'revisi_wajib',
        'batas_penyelesaian',
        'tanggal_review_ulang',
        'decided_at',
        'is_locked',
        'unlocked_by_koordinator',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
        'batas_penyelesaian' => 'date',
        'tanggal_review_ulang' => 'date',
        'is_locked' => 'boolean',
        'unlocked_by_koordinator' => 'boolean',
    ];

    public function isEffectiveLocked(): bool
    {
        if ($this->is_locked) {
            return true;
        }

        if ($this->unlocked_by_koordinator) {
            return false;
        }

        if (!$this->tanggal_uji) {
            return false;
        }

        $deadline = \Carbon\Carbon::parse($this->tanggal_uji)->addDay()->endOfDay();

        return now()->greaterThan($deadline);
    }

    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class);
    }

    public function koordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'koordinator_id');
    }

    public function ketuaPenguji(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ketua_penguji_id');
    }

    public function timPenguji(): HasMany
    {
        return $this->hasMany(PengujiUjiKelayakan::class, 'jadwal_uji_kelayakan_id');
    }

    public function pesertaUji(): HasMany
    {
        return $this->hasMany(PesertaUjiKelayakan::class, 'jadwal_uji_kelayakan_id');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(PenilaianKelayakan::class, 'jadwal_uji_kelayakan_id');
    }
}
