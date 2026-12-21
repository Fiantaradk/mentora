<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalUjian extends Model
{
    public $timestamps = true;

    protected $table = 'jadwal_ujian';

    protected $fillable = [
        'kelompok_id',
        'koordinator_id',
        'ketua_penguji_id',
        'tanggal_ujian',
        'jam_mulai',
        'jam_selesai',
        'ruang',
        'status',
        'tipe_ujian',
        'status_final',
        'catatan_final',
        'decided_at',
        'is_locked',
        'unlocked_by_koordinator_id',
        'konversi_matakuliah_ids',
    ];

    protected $casts = [
        'is_locked' => 'boolean',
        'decided_at' => 'datetime',
        'konversi_matakuliah_ids' => 'array',
    ];

    public function kelompok()
    {
        return $this->belongsTo(Kelompok::class);
    }

    public function koordinator()
    {
        return $this->belongsTo(User::class, 'koordinator_id');
    }

    public function ketuaPenguji()
    {
        return $this->belongsTo(User::class, 'ketua_penguji_id');
    }

    public function pengujiUjian()
    {
        return $this->hasMany(PengujiUjian::class, 'jadwal_ujian_id');
    }

    public function timPenguji()
    {
        return $this->belongsToMany(User::class, 'penguji_ujian', 'jadwal_ujian_id', 'dosen_id')
            ->withPivot('peran')
            ->withTimestamps();
    }

    public function pesertaUjian()
    {
        return $this->hasMany(PesertaUjian::class, 'jadwal_ujian_id');
    }

    public function peserta()
    {
        return $this->belongsToMany(User::class, 'peserta_ujian', 'jadwal_ujian_id', 'mahasiswa_user_id')
            ->withTimestamps();
    }

    public function penilaian()
    {
        return $this->hasMany(PenilaianUjian::class, 'jadwal_ujian_id');
    }

    public function dokumenUjian()
    {
        return $this->hasMany(DokumenUjian::class, 'jadwal_id');
    }

    public function mbkmPlotDosenMk()
    {
        return $this->hasMany(MbkmJadwalDosenMk::class, 'jadwal_ujian_id');
    }

    public function mbkmPenilaianCpmk()
    {
        return $this->hasMany(MbkmPenilaianCpmk::class, 'jadwal_ujian_id');
    }

    public function mbkmNilaiMatakuliah()
    {
        return $this->hasMany(MbkmNilaiMatakuliah::class, 'jadwal_ujian_id');
    }

    /**
     * Check if schedule is locked.
     * Auto locked if current date > tanggal_ujian + 1 day, unless manually unlocked.
     */
    public function isEffectiveLocked(): bool
    {
        if ($this->is_locked) {
            return true;
        }

        if ($this->unlocked_by_koordinator_id !== null) {
            return false;
        }

        if ($this->tanggal_ujian) {
            $examDate = \Carbon\Carbon::parse($this->tanggal_ujian)->startOfDay();
            $cutoff = $examDate->copy()->addDays(2)->startOfDay(); // Past + 1 day (on day + 2 start of day)

            if (\Carbon\Carbon::now()->greaterThanOrEqualTo($cutoff)) {
                return true;
            }
        }

        return false;
    }
}
