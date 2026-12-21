<?php

namespace App\Services;

use App\Models\JadwalUjian;
use App\Models\Seminar;
use Illuminate\Support\Collection;

class PenilaianUjianScoreService
{
    public const SCHEME_COMBINED_100 = 'combined_100';

    public const SCHEME_AVERAGE = 'average';

    public const PASSING_SCORE = 60.0;

    public const SEMINAR_UNPUBLISHED_CAP = 80.0;

    /**
     * Analyze assessment component weights and automatically determine the scoring scheme.
     *
     * Rules:
     * - If both Pembimbing (> 0) and Penguji (> 0) components exist AND their combined
     *   weight is <= 100.01% (e.g., 40% + 60% = 100%), use `combined_100`:
     *   Final Score = Avg(Pembimbing) + Avg(Penguji).
     * - Otherwise (Penguji-only 100%, Pembimbing-only 100%, or Pembimbing 100% + Penguji 100%),
     *   use `average`:
     *   Final Score = Average of all active examiners in categories with components.
     *
     * @return array{
     *     skema: string,
     *     skema_label: string,
     *     bobot_pembimbing: float,
     *     bobot_penguji: float,
     *     total_bobot: float,
     *     ada_komponen_pembimbing: bool,
     *     ada_komponen_penguji: bool
     * }
     */
    public function analyzeKomponenSchema(Collection $komponenList): array
    {
        if ($komponenList->isEmpty()) {
            return [
                'skema' => self::SCHEME_AVERAGE,
                'skema_label' => 'Belum Ada Komponen',
                'bobot_pembimbing' => 0.0,
                'bobot_penguji' => 0.0,
                'total_bobot' => 0.0,
                'ada_komponen_pembimbing' => false,
                'ada_komponen_penguji' => false,
            ];
        }

        $groupedByMk = $komponenList->groupBy(fn ($k) => $k->matakuliah_id ?? 'default');
        $pembimbingPerMk = [];
        $pengujiPerMk = [];

        foreach ($groupedByMk as $mkKomponens) {
            $mkPembimbing = 0.0;
            $mkPenguji = 0.0;

            foreach ($mkKomponens as $komp) {
                $kat = strtolower((string) ($komp->kategori_penilai ?? 'penguji'));
                $bobot = (float) ($komp->bobot ?? 0);

                if ($kat === 'pembimbing') {
                    $mkPembimbing += $bobot;
                } else {
                    $mkPenguji += $bobot;
                }
            }

            $pembimbingPerMk[] = $mkPembimbing;
            $pengujiPerMk[] = $mkPenguji;
        }

        $mkCount = max(1, count($pembimbingPerMk));
        $bobotPembimbing = round(array_sum($pembimbingPerMk) / $mkCount, 2);
        $bobotPenguji = round(array_sum($pengujiPerMk) / $mkCount, 2);
        $totalBobot = round($bobotPembimbing + $bobotPenguji, 2);

        $adaPembimbing = $bobotPembimbing > 0;
        $adaPenguji = $bobotPenguji > 0;

        $isCombined = $adaPembimbing && $adaPenguji && $totalBobot <= 100.01;
        $skema = $isCombined ? self::SCHEME_COMBINED_100 : self::SCHEME_AVERAGE;

        if ($isCombined) {
            $label = 'Gabungan 100% (Pembimbing + Penguji)';
        } elseif ($adaPembimbing && $adaPenguji) {
            $label = 'Masing-masing 100% (Rata-rata Seluruh Penilai)';
        } elseif ($adaPenguji) {
            $label = 'Penguji 100% (Rata-rata Penguji)';
        } elseif ($adaPembimbing) {
            $label = 'Pembimbing 100% (Rata-rata Pembimbing)';
        } else {
            $label = 'Belum Ada Komponen';
        }

        return [
            'skema' => $skema,
            'skema_label' => $label,
            'bobot_pembimbing' => $bobotPembimbing,
            'bobot_penguji' => $bobotPenguji,
            'total_bobot' => $totalBobot,
            'ada_komponen_pembimbing' => $adaPembimbing,
            'ada_komponen_penguji' => $adaPenguji,
        ];
    }

    /**
     * Calculate a single examiner's score and itemized assessment details for a student.
     *
     * @return array{
     *     score: float,
     *     has_score: bool,
     *     has_applicable_components: bool,
     *     detail_nilai: array<int, array<string, mixed>>
     * }
     */
    public function calculateExaminerScore(
        Collection $dosenPenilaian,
        Collection $komponenList,
        string $peran = 'penguji',
        bool $includeDetail = false
    ): array {
        $isPembimbingPeran = strtolower($peran) === 'pembimbing';
        $groupedByMk = $komponenList->groupBy(fn ($k) => $k->matakuliah_id ?? 'default');
        $courseScores = [];
        $detailNilai = [];
        $anyHasScore = false;
        $hasApplicableComponents = false;

        foreach ($groupedByMk as $mkKomponens) {
            $filteredKomponens = $mkKomponens->filter(function ($komp) use ($isPembimbingPeran) {
                $kat = strtolower((string) ($komp->kategori_penilai ?? 'penguji'));

                return $isPembimbingPeran ? ($kat === 'pembimbing') : ($kat !== 'pembimbing');
            });

            if ($filteredKomponens->isEmpty()) {
                if ($isPembimbingPeran) {
                    continue;
                }
                $filteredKomponens = $mkKomponens;
            }

            if ($filteredKomponens->isEmpty()) {
                continue;
            }

            $hasApplicableComponents = true;
            $totalWeighted = 0.0;
            $mkHasScore = false;

            foreach ($filteredKomponens as $komp) {
                $subs = $komp->sub_komponen ?? collect([]);

                if ($subs->count() > 0) {
                    foreach ($subs as $sub) {
                        $p = $dosenPenilaian->firstWhere('sub_komponen_penilaian_id', $sub->id);
                        $skor = $p ? (float) $p->nilai : 0.0;
                        if ($p) {
                            $mkHasScore = true;
                            $anyHasScore = true;
                        }
                        $nilaiTerbobot = $skor * (float) $sub->bobot;
                        $totalWeighted += $nilaiTerbobot;

                        if ($includeDetail) {
                            $detailNilai[] = [
                                'nama_matakuliah' => $komp->matakuliah?->nama ?? null,
                                'nama_grup_komponen' => $komp->komponen,
                                'bobots' => $komp->bobot,
                                'nama_sub_komponen' => $sub->sub_komponen,
                                'bobot' => $sub->bobot,
                                'skor' => $skor,
                                'nilai_terbobot' => round($nilaiTerbobot, 2),
                            ];
                        }
                    }
                } else {
                    $p = $dosenPenilaian->firstWhere('komponen_penilaian_id', $komp->id);
                    $skor = $p ? (float) $p->nilai : 0.0;
                    if ($p) {
                        $mkHasScore = true;
                        $anyHasScore = true;
                    }
                    $nilaiTerbobot = $skor * (float) $komp->bobot;
                    $totalWeighted += $nilaiTerbobot;

                    if ($includeDetail) {
                        $detailNilai[] = [
                            'nama_matakuliah' => $komp->matakuliah?->nama ?? null,
                            'nama_grup_komponen' => $komp->komponen,
                            'bobots' => $komp->bobot,
                            'nama_sub_komponen' => $komp->komponen,
                            'bobot' => $komp->bobot,
                            'skor' => $skor,
                            'nilai_terbobot' => round($nilaiTerbobot, 2),
                        ];
                    }
                }
            }

            if ($mkHasScore || $includeDetail) {
                $courseScores[] = $totalWeighted / 4;
            }
        }

        $score = ! empty($courseScores)
            ? round(array_sum($courseScores) / count($courseScores), 2)
            : 0.0;

        return [
            'score' => $score,
            'has_score' => $anyHasScore,
            'has_applicable_components' => $hasApplicableComponents,
            'detail_nilai' => $detailNilai,
        ];
    }

    /**
     * Calculate a student's final exam result automatically using the detected scheme.
     *
     * @param  array<int, array{role: string, score: float, has_score?: bool, nama?: string|null}>  $examinerEntries
     * @return array{
     *     nilai_akhir: float,
     *     nilai_akhir_sebelum_cap: float,
     *     is_capped_seminar: bool,
     *     skema: string,
     *     skema_label: string,
     *     bobot_pembimbing: float,
     *     bobot_penguji: float,
     *     ada_komponen_pembimbing: bool,
     *     nilai_pembimbing: float|null,
     *     nilai_penguji: float|null,
     *     rumus_pembagi: int,
     *     rumus_text: string,
     *     status_lulus: string,
     *     has_any_score: bool
     * }
     */
    public function calculateStudentFinalResult(
        array $examinerEntries,
        Collection $komponenList,
        bool $applySeminarCap = false,
        bool $includeUnsubmittedAsZero = false
    ): array {
        $schema = $this->analyzeKomponenSchema($komponenList);
        $pembimbingScores = [];
        $pengujiScores = [];
        $hasAnyScore = false;

        foreach ($examinerEntries as $entry) {
            $role = strtolower((string) ($entry['role'] ?? 'penguji'));
            $isPembimbing = $role === 'pembimbing';
            $hasScore = (bool) ($entry['has_score'] ?? ((float) ($entry['score'] ?? 0) > 0));
            $score = round((float) ($entry['score'] ?? 0), 2);

            if ($isPembimbing && ! $schema['ada_komponen_pembimbing']) {
                continue;
            }
            if (! $isPembimbing && ! $schema['ada_komponen_penguji']) {
                continue;
            }

            if ($hasScore) {
                $hasAnyScore = true;
            }

            if (! $hasScore && ! $includeUnsubmittedAsZero) {
                continue;
            }

            if ($isPembimbing) {
                $pembimbingScores[] = $score;
            } else {
                $pengujiScores[] = $score;
            }
        }

        $nilaiPembimbing = ! empty($pembimbingScores)
            ? round(array_sum($pembimbingScores) / count($pembimbingScores), 2)
            : null;
        $nilaiPenguji = ! empty($pengujiScores)
            ? round(array_sum($pengujiScores) / count($pengujiScores), 2)
            : null;

        if ($schema['skema'] === self::SCHEME_COMBINED_100) {
            $rawNilaiAkhir = round(($nilaiPembimbing ?? 0.0) + ($nilaiPenguji ?? 0.0), 2);
            $rumusPembagi = max(1, count($pengujiScores));

            $partPembimbing = $this->formatCategoryFormulaPart('Pembimbing', $pembimbingScores, $nilaiPembimbing);
            $partPenguji = $this->formatCategoryFormulaPart('Penguji', $pengujiScores, $nilaiPenguji);
            $rumusBase = "{$partPembimbing} + {$partPenguji}";
        } else {
            $allActiveScores = array_merge($pembimbingScores, $pengujiScores);
            $rumusPembagi = max(1, count($allActiveScores));
            $rawNilaiAkhir = ! empty($allActiveScores)
                ? round(array_sum($allActiveScores) / count($allActiveScores), 2)
                : 0.0;

            if (! empty($allActiveScores)) {
                $joined = implode(' + ', array_map(fn ($s) => $this->formatNumber($s), $allActiveScores));
                $rumusBase = "( {$joined} ) / {$rumusPembagi}";
            } else {
                $rumusBase = '0 / 1';
            }
        }

        $nilaiAkhir = $rawNilaiAkhir;
        $isCappedSeminar = false;
        if ($applySeminarCap && $nilaiAkhir > self::SEMINAR_UNPUBLISHED_CAP) {
            $nilaiAkhir = self::SEMINAR_UNPUBLISHED_CAP;
            $isCappedSeminar = true;
        }

        $rumusText = "{$rumusBase} = ".$this->formatNumber($nilaiAkhir);
        if ($isCappedSeminar) {
            $rumusText .= ' (dibatasi maks 80.00 karena belum publikasi)';
        }

        return [
            'nilai_akhir' => $nilaiAkhir,
            'nilai_akhir_sebelum_cap' => $rawNilaiAkhir,
            'is_capped_seminar' => $isCappedSeminar,
            'skema' => $schema['skema'],
            'skema_label' => $schema['skema_label'],
            'bobot_pembimbing' => $schema['bobot_pembimbing'],
            'bobot_penguji' => $schema['bobot_penguji'],
            'ada_komponen_pembimbing' => $schema['ada_komponen_pembimbing'],
            'nilai_pembimbing' => $nilaiPembimbing,
            'nilai_penguji' => $nilaiPenguji,
            'rumus_pembagi' => $rumusPembagi,
            'rumus_text' => $rumusText,
            'status_lulus' => $nilaiAkhir >= self::PASSING_SCORE ? 'LULUS' : 'TIDAK LULUS',
            'has_any_score' => $hasAnyScore,
        ];
    }

    /**
     * Determine whether Seminar Publikasi unpublished cap (max 80) applies to a student.
     */
    public function shouldApplySeminarCap(JadwalUjian $jadwalUjian, int $mhsId, ?Collection $seminarMap = null): bool
    {
        $mkName = strtolower((string) ($jadwalUjian->kelompok?->kelas?->matakuliah?->nama ?? ''));
        $isSeminarPublikasi = str_contains($mkName, 'seminar') || str_contains($mkName, 'publikasi');

        if (! $isSeminarPublikasi) {
            return false;
        }

        $seminar = $seminarMap
            ? $seminarMap->get($mhsId)
            : Seminar::where('mahasiswa_id', $mhsId)->latest('id')->first();

        return $seminar !== null && (int) $seminar->status_publikasi !== 1;
    }

    /**
     * Format a human-readable category formula fragment for combined_100 Berita Acara.
     *
     * @param  array<int, float>  $scores
     */
    private function formatCategoryFormulaPart(string $label, array $scores, ?float $avg): string
    {
        if (empty($scores)) {
            return "Nilai {$label} (0)";
        }

        if (count($scores) === 1) {
            return "Nilai {$label} (".$this->formatNumber($scores[0]).')';
        }

        $joined = implode(' + ', array_map(fn ($s) => $this->formatNumber($s), $scores));
        $count = count($scores);

        return "Rata-rata {$label} (({$joined}) / {$count} = ".$this->formatNumber($avg ?? 0.0).')';
    }

    private function formatNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}

