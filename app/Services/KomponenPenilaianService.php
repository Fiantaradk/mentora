<?php

namespace App\Services;

use App\Models\KomponenPenilaian;
use App\Models\SubKomponenPenilaian;

class KomponenPenilaianService
{
    public function __construct(
        protected PenilaianUjianScoreService $scoreService
    ) {}

    /**
     * Calculate remaining percentage weight for course assessment components.
     * When $kategoriPenilai is provided ('pembimbing' or 'penguji'), the 100% cap
     * is evaluated per category so courses can configure either:
     * - Combined 100% (e.g. Pembimbing 40% + Penguji 60% = 100%)
     * - Separate 100% per role (e.g. Pembimbing 100% + Penguji 100%)
     */
    public function getSisaBobotKomponen(int $matakuliahId, ?int $ignoreId = null, ?string $kategoriPenilai = null): float
    {
        $query = KomponenPenilaian::where('matakuliah_id', $matakuliahId);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($kategoriPenilai !== null && $kategoriPenilai !== '') {
            $normalized = strtolower($kategoriPenilai);
            if ($normalized === 'pembimbing') {
                $query->whereRaw('LOWER(kategori_penilai) = ?', ['pembimbing']);
            } else {
                $query->where(function ($q) {
                    $q->whereNull('kategori_penilai')
                        ->orWhereRaw('LOWER(kategori_penilai) != ?', ['pembimbing']);
                });
            }
        }

        $totalBobot = (float) $query->sum('bobot');

        return round(max(0.0, 100.0 - $totalBobot), 2);
    }

    /**
     * Get per-category weight summary and automatically detected scoring scheme.
     *
     * @return array{
     *     bobot_pembimbing: float,
     *     bobot_penguji: float,
     *     sisa_bobot_pembimbing: float,
     *     sisa_bobot_penguji: float,
     *     total_bobot: float,
     *     skema: string,
     *     skema_label: string,
     *     ada_komponen_pembimbing: bool,
     *     ada_komponen_penguji: bool
     * }
     */
    public function getBobotSummary(int $matakuliahId): array
    {
        $komponenList = KomponenPenilaian::where('matakuliah_id', $matakuliahId)->get();
        $schema = $this->scoreService->analyzeKomponenSchema($komponenList);

        return [
            'bobot_pembimbing' => $schema['bobot_pembimbing'],
            'bobot_penguji' => $schema['bobot_penguji'],
            'sisa_bobot_pembimbing' => round(max(0.0, 100.0 - $schema['bobot_pembimbing']), 2),
            'sisa_bobot_penguji' => round(max(0.0, 100.0 - $schema['bobot_penguji']), 2),
            'total_bobot' => $schema['total_bobot'],
            'skema' => $schema['skema'],
            'skema_label' => $schema['skema_label'],
            'ada_komponen_pembimbing' => $schema['ada_komponen_pembimbing'],
            'ada_komponen_penguji' => $schema['ada_komponen_penguji'],
        ];
    }

    /**
     * Calculate remaining percentage weight for sub assessment components.
     */
    public function getSisaBobotSubKomponen(int $komponenPenilaianId, ?int $ignoreId = null): float
    {
        $komponen = KomponenPenilaian::find($komponenPenilaianId);
        $maxBobot = $komponen?->bobot ?? 100;

        $query = SubKomponenPenilaian::where('komponen_penilaian_id', $komponenPenilaianId);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $totalBobot = (float) $query->sum('bobot');

        return max(0, $maxBobot - $totalBobot);
    }
}
