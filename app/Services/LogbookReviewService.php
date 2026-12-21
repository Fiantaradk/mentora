<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Logbook;
use App\Models\LogbookReview;

class LogbookReviewService
{
    public function __construct(
        protected LogbookService $logbookService
    ) {}

    /**
     * Get data for Dosen Logbook Review (filtered by active academic period).
     */
    public function getDosenLogbookReviewData(int $dosenUserId, ?int $selectedKelasId = null): array
    {
        // Fetch classes assigned to this lecturer where academic period is_active = true
        $activeClasses = Kelas::where('dosen_id', $dosenUserId)
            ->whereHas('periode', function ($query) {
                $query->where('is_active', true);
            })
            ->with([
                'matakuliah.komponen_bimbingan' => fn ($q) => $q->orderBy('urutan', 'asc'),
                'periode',
                'kelompoks.anggotaKelompok.mahasiswa',
                'kelompoks.logbookKelompok.mahasiswa',
                'kelompoks.logbookKelompok.bimbingan',
                'kelompoks.logbookKelompok.reviews.dosen',
            ])
            ->get();

        if ($activeClasses->isEmpty()) {
            return [
                'has_active_kelas' => false,
                'kelas_options' => [],
                'selected_kelas_id' => null,
                'kelas_info' => null,
                'kelompok_reviews' => [],
                'total_pending' => 0,
            ];
        }

        // Format active course options (grouped by matakuliah_id to avoid duplicates)
        $matakuliahGroups = $activeClasses->groupBy('matakuliah_id');

        $kelasOptions = $matakuliahGroups->map(function ($classes, $mkId) {
            $first = $classes->first();
            $mk = $first->matakuliah;
            $p = $first->periode;

            return [
                'id' => $mkId,
                'matakuliah_id' => $mkId,
                'matakuliah_kode' => $mk?->kode ?? '-',
                'matakuliah_nama' => $mk?->nama ?? '-',
                'periode' => $p ? ($p->tahun_ajaran.' '.$p->semester) : '-',
                'label' => "{$mk?->kode} - {$mk?->nama}".($p ? " ({$p->tahun_ajaran} {$p->semester})" : ''),
            ];
        })->values()->toArray();

        // Determine active selected_matakuliah_id
        $validMkIds = collect($kelasOptions)->pluck('id')->toArray();
        if ($selectedKelasId && in_array($selectedKelasId, $validMkIds)) {
            $activeMkId = $selectedKelasId;
        } else {
            $matchedKelas = $activeClasses->firstWhere('id', $selectedKelasId);
            $activeMkId = $matchedKelas ? $matchedKelas->matakuliah_id : $validMkIds[0];
        }

        $matchingClasses = $activeClasses->where('matakuliah_id', $activeMkId);
        $firstMatchingKelas = $matchingClasses->first();
        $matakuliah = $firstMatchingKelas->matakuliah;
        $periode = $firstMatchingKelas->periode;

        // Guidance components for this course ordered by urutan ASC
        $komponenList = $matakuliah?->komponen_bimbingan ?? collect();

        // Process groups across all classes matching this MataKuliah
        $kelompoks = $matchingClasses->pluck('kelompoks')->flatten();
        $totalPendingAllGroups = 0;

        $kelompokReviews = $kelompoks->map(function ($kelompok) use ($komponenList, &$totalPendingAllGroups) {
            // Group members with print capability status
            $anggotaList = $kelompok->anggotaKelompok->map(function ($ak) use ($kelompok) {
                $user = $ak->mahasiswa;
                $canPrint = $user ? $this->logbookService->canPrintLogbook($kelompok->id, $user->id) : false;

                return [
                    'id' => $user?->id,
                    'name' => $user?->name ?? '-',
                    'npp_nim' => $user?->npp_nim ?? '-',
                    'email' => $user?->email ?? '-',
                    'can_print' => $canPrint,
                ];
            });

            // Group submissions
            $allLogbooks = $kelompok->logbookKelompok;
            $groupPendingCount = 0;

            // Group logbooks by guidance component (ordered by urutan ASC)
            $komponenGroupings = $komponenList->map(function ($komp) use ($allLogbooks, &$groupPendingCount) {
                $submissions = $allLogbooks->where('bimbingan_id', $komp->id)
                    ->sortByDesc('created_at')
                    ->map(function ($log) use (&$groupPendingCount) {
                        $latestReview = $log->reviews->first();
                        $status = $latestReview ? $latestReview->status : 'pending';

                        if ($status === 'pending') {
                            $groupPendingCount++;
                        }

                        return [
                            'id' => $log->id,
                            'mahasiswa_name' => $log->mahasiswa?->name ?? '-',
                            'mahasiswa_nim' => $log->mahasiswa?->npp_nim ?? '-',
                            'deskripsi' => $log->deskripsi,
                            'link_drive' => $log->link_drive,
                            'created_at' => $log->created_at ? $log->created_at->format('d M Y H:i') : '-',
                            'status' => $status,
                            'catatan' => $latestReview?->catatan ?? null,
                            'dosen_name' => $latestReview?->dosen?->name ?? '-',
                            'reviewed_at' => $latestReview?->updated_at ? $latestReview->updated_at->format('d M Y H:i') : null,
                        ];
                    })->values()->toArray();

                return [
                    'bimbingan_id' => $komp->id,
                    'komponen' => $komp->komponen,
                    'urutan' => $komp->urutan,
                    'submissions' => $submissions,
                ];
            });

            $totalPendingAllGroups += $groupPendingCount;

            return [
                'id' => $kelompok->id,
                'nama_kelompok' => $kelompok->nama_kelompok,
                'total_anggota' => $anggotaList->count(),
                'anggota' => $anggotaList,
                'total_logbook' => $allLogbooks->count(),
                'pending_count' => $groupPendingCount,
                'komponen_grouping' => $komponenGroupings,
            ];
        });

        $kelasInfo = [
            'id' => $activeMkId,
            'matakuliah_kode' => $matakuliah?->kode ?? '-',
            'matakuliah_nama' => $matakuliah?->nama ?? '-',
            'matakuliah_sks' => $matakuliah?->sks ?? '-',
            'periode' => $periode ? ($periode->tahun_ajaran.' '.$periode->semester) : '-',
            'tipe_kelas' => $firstMatchingKelas->tipe_kelas,
        ];

        return [
            'has_active_kelas' => true,
            'kelas_options' => $kelasOptions,
            'selected_kelas_id' => $activeMkId,
            'kelas_info' => $kelasInfo,
            'kelompok_reviews' => $kelompokReviews,
            'total_pending' => $totalPendingAllGroups,
        ];
    }

    /**
     * Submit or update a lecturer review for a logbook submission.
     */
    public function storeOrUpdateReview(array $data, int $dosenUserId): LogbookReview
    {
        $logbookId = (int) $data['logbook_id'];
        $logbook = Logbook::with(['kelompok.kelas.periode'])->findOrFail($logbookId);

        $kelas = $logbook->kelompok?->kelas;

        if (! $kelas || (int) $kelas->dosen_id !== $dosenUserId) {
            abort(403, 'Anda tidak memiliki akses untuk mereview logbook kelompok kelas ini.');
        }

        if (! $kelas->periode || ! $kelas->periode->is_active) {
            abort(422, 'Tidak dapat memberikan review logbook pada kelas dengan periode akademik non-aktif.');
        }

        return LogbookReview::updateOrCreate(
            ['logbook_id' => $logbookId],
            [
                'dosen_id' => $dosenUserId,
                'status' => $data['status'],
                'catatan' => $data['catatan'] ?? null,
            ]
        );
    }
}
