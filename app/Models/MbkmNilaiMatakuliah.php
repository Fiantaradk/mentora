<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MbkmNilaiMatakuliah extends Model
{
    use HasFactory;

    protected $table = 'mbkm_nilai_matakuliah';

    protected $fillable = [
        'jadwal_ujian_id',
        'mahasiswa_user_id',
        'mbkm_matakuliah_konversi_id',
        'nilai_angka',
        'nilai_huruf',
        'bobot_mutu',
        'status',
    ];

    protected $casts = [
        'nilai_angka' => 'float',
        'bobot_mutu' => 'float',
    ];

    public function jadwalUjian(): BelongsTo
    {
        return $this->belongsTo(JadwalUjian::class, 'jadwal_ujian_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_user_id');
    }

    public function matakuliahKonversi(): BelongsTo
    {
        return $this->belongsTo(MbkmMatakuliahKonversi::class, 'mbkm_matakuliah_konversi_id');
    }

    /**
     * Helper to compute grade letter and grade point from numerical score.
     */
    public static function convertGrade(float $score): array
    {
        if ($score >= 85.0) {
            return ['huruf' => 'A', 'mutu' => 4.00, 'status' => 'LULUS'];
        } elseif ($score >= 80.0) {
            return ['huruf' => 'AB', 'mutu' => 3.50, 'status' => 'LULUS'];
        } elseif ($score >= 70.0) {
            return ['huruf' => 'B', 'mutu' => 3.00, 'status' => 'LULUS'];
        } elseif ($score >= 65.0) {
            return ['huruf' => 'BC', 'mutu' => 2.50, 'status' => 'LULUS'];
        } elseif ($score >= 60.0) {
            return ['huruf' => 'C', 'mutu' => 2.00, 'status' => 'LULUS'];
        } elseif ($score >= 50.0) {
            return ['huruf' => 'D', 'mutu' => 1.00, 'status' => 'TIDAK LULUS'];
        } else {
            return ['huruf' => 'E', 'mutu' => 0.00, 'status' => 'TIDAK LULUS'];
        }
    }
}
