<?php

namespace App\Services;

use App\Models\FormKP;
use App\Models\KpApproval;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KoordinatorKpVerifikasiService
{
    /**
     * Get list of KP applications, company confirmation proofs, student submission history, and lecturers for Koordinator review.
     */
    public function getKoordinatorKpData(?int $selectedProdiId = null): array
    {
        $dosenOptions = User::whereHas('roles', function ($q) {
            $q->where('name', 'Dosen');
        })
        ->orderBy('name', 'asc')
        ->get()
        ->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'npp_nim' => $u->npp_nim ?? '-',
                'label' => $u->name . ($u->npp_nim ? " ({$u->npp_nim})" : ''),
            ];
        });

        /** @var User|null $user */
        $user = Auth::user();
        $isActingAdmin = ProdiService::isActingAsAdmin($user);

        $managed = $user
            ? ProdiService::getManagedAssignmentsForType($user, 'KP')
            : ['prodi_ids' => [], 'pairs' => []];
        $managedProdiIds = $managed['prodi_ids'];

        $query = FormKP::with([
            'prodi',
            'mahasiswa.mahasiswa.academicInfo',
            'matakuliah',
            'periode',
            'lokasiKp',
            'dosenWali',
            'pembimbing',
            'koordinator',
            'approvals.reviewer',
        ]);
        KoordinatorPeriodeService::applyPeriodeFilter($query, '');

        if (! $isActingAdmin) {
            if (! empty($managed['pairs'])) {
                $query->where(function ($q) use ($managed) {
                    foreach ($managed['pairs'] as $pair) {
                        $q->orWhere(function ($sub) use ($pair) {
                            $sub->where('prodi_id', $pair['prodi_id']);
                            if (! empty($pair['matakuliah_id'])) {
                                $sub->where('matakuliah_id', $pair['matakuliah_id']);
                            }
                        });
                    }
                });

                if ($selectedProdiId && in_array($selectedProdiId, $managedProdiIds, true)) {
                    $query->where('prodi_id', $selectedProdiId);
                }
            } else {
                $query->whereNull('prodi_id')->where('koordinator_id', $user?->id);
            }
        } elseif ($selectedProdiId) {
            $query->where('prodi_id', $selectedProdiId);
        }

        $rawApplications = $query->orderBy('id', 'desc')->get();
        $mahasiswaIds = $rawApplications->pluck('mahasiswa_id')->unique()->values();

        // Load full FormKP history per student across periods to trace multi-attempts and rejection proof
        $historyByStudent = $mahasiswaIds->isNotEmpty()
            ? FormKP::with(['lokasiKp', 'periode', 'approvals.reviewer'])
                ->whereIn('mahasiswa_id', $mahasiswaIds)
                ->orderBy('id', 'asc')
                ->get()
                ->groupBy('mahasiswa_id')
            : collect();

        $historyEntriesByStudent = [];
        $attemptIndexByFormId = [];
        $latestIdPerStudent = [];

        foreach ($historyByStudent as $mhsId => $items) {
            $entries = [];
            foreach ($items->values() as $idx => $historyItem) {
                $attemptNo = $idx + 1;
                $entries[] = $this->buildHistoryEntry($historyItem, $attemptNo);
                $attemptIndexByFormId[$historyItem->id] = $attemptNo;
            }
            $historyEntriesByStudent[$mhsId] = $entries;
            $latestIdPerStudent[$mhsId] = $items->max('id');
        }

        // Group submissions from the same student together (newest students first, newest attempt first per student)
        $sortedApplications = $rawApplications->sort(function (FormKP $a, FormKP $b) use ($latestIdPerStudent) {
            $maxA = $latestIdPerStudent[$a->mahasiswa_id] ?? $a->id;
            $maxB = $latestIdPerStudent[$b->mahasiswa_id] ?? $b->id;
            if ($maxA !== $maxB) {
                return $maxB <=> $maxA;
            }
            if ($a->mahasiswa_id !== $b->mahasiswa_id) {
                return $a->mahasiswa_id <=> $b->mahasiswa_id;
            }

            return $b->id <=> $a->id;
        })->values();

        $applications = $sortedApplications->map(function (FormKP $item) use ($historyEntriesByStudent, $attemptIndexByFormId) {
            $studentUser = $item->mahasiswa;
            $mahasiswaModel = $studentUser?->mahasiswa;
            $academicInfo = $mahasiswaModel?->academicInfo;

            $dosenWaliApproval = $item->approvals->firstWhere('stage', 'DOSEN_WALI');
            $koordinatorApproval = $item->approvals->firstWhere('stage', 'KOORDINATOR');
            $pembimbingApproval = $item->approvals->firstWhere('stage', 'DOSEN_PEMBIMBING');

            $historyEntries = $historyEntriesByStudent[$item->mahasiswa_id] ?? [$this->buildHistoryEntry($item, 1)];
            $totalAttempts = count($historyEntries);
            $attemptNo = $attemptIndexByFormId[$item->id] ?? $totalAttempts;

            $prevEntry = $attemptNo > 1 ? ($historyEntries[$attemptNo - 2] ?? null) : null;
            $previousStatusSummary = $prevEntry ? [
                'id' => $prevEntry['id'],
                'attempt_number' => $prevEntry['attempt_number'],
                'nama_perusahaan' => $prevEntry['nama_perusahaan'],
                'status' => $prevEntry['status'],
                'status_label' => $prevEntry['status_label'],
                'status_diterima_perusahaan' => $prevEntry['status_diterima_perusahaan'],
                'rejection_source' => $prevEntry['rejection_source'],
                'has_proof' => ! empty($prevEntry['bukti_balasan_perusahaan']),
                'bukti_balasan_perusahaan' => $prevEntry['bukti_balasan_perusahaan'],
            ] : null;

            return [
                'id' => $item->id,
                'prodi_id' => $item->prodi_id,
                'prodi_kode' => $item->prodi?->kode ?? '-',
                'prodi_nama' => $item->prodi ? "{$item->prodi->nama} {$item->prodi->jenjang}" : ProdiService::resolve($item->matakuliah?->kode, $studentUser?->npp_nim),
                'mahasiswa_id' => $item->mahasiswa_id,
                'mahasiswa_name' => $studentUser?->name ?? '-',
                'npp_nim' => $studentUser?->npp_nim ?? '-',
                'academic_info' => [
                    'semester' => $academicInfo?->semester ?? '-',
                    'ipk' => $academicInfo?->ipk ? sprintf('%.2f', $academicInfo->ipk) : '-',
                    'sks' => $academicInfo?->sks ?? '-',
                    'lulus_statistika' => (bool) ($academicInfo?->lulus_statistika ?? false),
                    'ambil_metopel' => (bool) ($academicInfo?->ambil_metopel ?? false),
                ],
                'matakuliah_kode' => $item->matakuliah?->kode ?? '-',
                'matakuliah_nama' => $item->matakuliah?->nama ?? 'Kerja Praktek',
                'periode_label' => $item->periode ? "{$item->periode->tahun_ajaran} ({$item->periode->semester})" : '-',
                'dosen_wali_id' => $item->dosen_wali_id,
                'dosen_wali_name' => $item->dosenWali?->name ?? '-',
                'pembimbing_id' => $item->pembimbing_id,
                'pembimbing_name' => $item->pembimbing?->name ?? '-',
                'nama_perusahaan' => $item->lokasiKp?->nama_perusahaan ?? '-',
                'alamat_perusahaan' => $item->lokasiKp?->alamat ?? '-',
                'rencana_topik' => $item->rencana_topik,
                'rencana_tgl_mulai' => $item->rencana_tgl_mulai ? $item->rencana_tgl_mulai->format('d M Y') : '-',
                'rencana_tgl_selesai' => $item->rencana_tgl_selesai ? $item->rencana_tgl_selesai->format('d M Y') : '-',
                'contact_person' => $item->contact_person ?? '-',
                'nomor_surat' => $item->nomor_surat,
                'status_diterima_perusahaan' => $item->status_diterima_perusahaan,
                'tanggal_lapor' => $item->tanggal_lapor ? $item->tanggal_lapor->format('d M Y') : null,
                'tanggal_mulai_aktual' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('d M Y') : null,
                'tanggal_selesai_aktual' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('d M Y') : null,
                'bukti_balasan_perusahaan' => $item->bukti_balasan_perusahaan ? StorageService::url($item->bukti_balasan_perusahaan) : null,
                'status' => $item->status,
                'status_label' => $this->formatStatusLabel($item->status),
                'rejection_source' => $this->resolveRejectionSource($item),
                'attempt_number' => $attemptNo,
                'total_attempts' => $totalAttempts,
                'has_multiple_attempts' => $totalAttempts > 1,
                'previous_status_summary' => $previousStatusSummary,
                'student_history' => array_reverse($historyEntries),
                'created_at' => $item->created_at ? $item->created_at->format('d M Y H:i') : '-',
                'dosen_wali_approval' => $dosenWaliApproval ? [
                    'reviewer_name' => $dosenWaliApproval->reviewer?->name ?? '-',
                    'status' => $dosenWaliApproval->status,
                    'catatan' => $dosenWaliApproval->catatan,
                    'updated_at' => $dosenWaliApproval->updated_at ? $dosenWaliApproval->updated_at->format('d M Y H:i') : '-',
                ] : null,
                'koordinator_approval' => $koordinatorApproval ? [
                    'reviewer_name' => $koordinatorApproval->reviewer?->name ?? '-',
                    'status' => $koordinatorApproval->status,
                    'catatan' => $koordinatorApproval->catatan,
                    'updated_at' => $koordinatorApproval->updated_at ? $koordinatorApproval->updated_at->format('d M Y H:i') : '-',
                ] : null,
                'pembimbing_approval' => $pembimbingApproval ? [
                    'reviewer_name' => $pembimbingApproval->reviewer?->name ?? '-',
                    'status' => $pembimbingApproval->status,
                    'catatan' => $pembimbingApproval->catatan,
                    'updated_at' => $pembimbingApproval->updated_at ? $pembimbingApproval->updated_at->format('d M Y H:i') : '-',
                ] : null,
            ];
        });

        $pendingKoordinator = $applications->where('status', 'MENUNGGU_KOORDINATOR')->count();
        $approvedKoordinator = $applications->whereIn('status', [
            'MENUNGGU_DOSEN_PEMBIMBING',
            'MENUNGGU_SEKERTARIAT',
            'ONPROCESS',
            'SURAT_DITERBITKAN',
            'SURAT_DITANDATANGANI',
            'MENUNGGU_BALASAN_PERUSAHAAN',
            'SELESAI',
            'AKTIF',
            'DISETUJUI',
        ])->count();

        $prodiOptions = $isActingAdmin
            ? Prodi::where('is_active', true)->orderBy('nama')->get(['id', 'kode', 'nama', 'jenjang'])
            : Prodi::whereIn('id', $managedProdiIds)->where('is_active', true)->orderBy('nama')->get(['id', 'kode', 'nama', 'jenjang']);

        return [
            'applications' => $applications,
            'dosen_options' => $dosenOptions,
            'prodi_options' => $prodiOptions,
            'user_managed_prodi_ids' => $managedProdiIds,
            'stats' => [
                'total' => $applications->count(),
                'pending' => $pendingKoordinator,
                'approved' => $approvedKoordinator,
                'rejected' => $applications->where('status', 'DITOLAK')->count(),
                'balasan' => $applications->filter(fn ($a) => ! empty($a['status_diterima_perusahaan']))->count(),
                'confirmed_accepted' => $applications->where('status_diterima_perusahaan', 'DITERIMA')->count(),
                'confirmed_rejected' => $applications->where('status_diterima_perusahaan', 'DITOLAK')->count(),
                'multiple_attempts' => $applications->where('has_multiple_attempts', true)->count(),
            ],
        ];
    }

    /**
     * Build a normalized history entry for a FormKP attempt.
     */
    private function buildHistoryEntry(FormKP $item, int $attemptNumber): array
    {
        return [
            'id' => $item->id,
            'attempt_number' => $attemptNumber,
            'periode_label' => $item->periode ? "{$item->periode->tahun_ajaran} ({$item->periode->semester})" : '-',
            'nama_perusahaan' => $item->lokasiKp?->nama_perusahaan ?? '-',
            'alamat_perusahaan' => $item->lokasiKp?->alamat ?? '-',
            'rencana_topik' => $item->rencana_topik ?? '-',
            'rencana_tgl_mulai' => $item->rencana_tgl_mulai ? $item->rencana_tgl_mulai->format('d M Y') : '-',
            'rencana_tgl_selesai' => $item->rencana_tgl_selesai ? $item->rencana_tgl_selesai->format('d M Y') : '-',
            'nomor_surat' => $item->nomor_surat,
            'status' => $item->status,
            'status_label' => $this->formatStatusLabel($item->status),
            'status_diterima_perusahaan' => $item->status_diterima_perusahaan,
            'tanggal_lapor' => $item->tanggal_lapor ? $item->tanggal_lapor->format('d M Y') : null,
            'tanggal_mulai_aktual' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('d M Y') : null,
            'tanggal_selesai_aktual' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('d M Y') : null,
            'bukti_balasan_perusahaan' => $item->bukti_balasan_perusahaan ? StorageService::url($item->bukti_balasan_perusahaan) : null,
            'rejection_source' => $this->resolveRejectionSource($item),
            'rejection_note' => $this->resolveRejectionNote($item),
            'created_at' => $item->created_at ? $item->created_at->format('d M Y H:i') : '-',
        ];
    }

    /**
     * Determine whether a FormKP rejection came from the company or an academic reviewer.
     */
    private function resolveRejectionSource(FormKP $item): ?string
    {
        if (strtoupper((string) $item->status_diterima_perusahaan) === 'DITOLAK') {
            return 'PERUSAHAAN';
        }

        $rejectedApproval = $item->approvals->first(fn ($a) => strtoupper((string) $a->status) === 'DITOLAK');
        if ($rejectedApproval) {
            return strtoupper((string) $rejectedApproval->stage);
        }

        if (strtoupper((string) $item->status) === 'DITOLAK') {
            return 'SISTEM';
        }

        return null;
    }

    /**
     * Extract reviewer rejection note if any.
     */
    private function resolveRejectionNote(FormKP $item): ?string
    {
        $rejectedApproval = $item->approvals->first(fn ($a) => strtoupper((string) $a->status) === 'DITOLAK');

        return $rejectedApproval?->catatan;
    }

    /**
     * Format FormKP status string to human-readable label.
     */
    private function formatStatusLabel(?string $status): string
    {
        return match (strtoupper((string) $status)) {
            'ONPROCESS' => 'ON PROCESS',
            'SURAT_DITERBITKAN' => 'SURAT DITERBITKAN',
            'MENUNGGU_SEKERTARIAT' => 'MENUNGGU SEKRETARIAT',
            'MENUNGGU_BALASAN_PERUSAHAAN' => 'MENUNGGU BALASAN PERUSAHAAN',
            default => str_replace('_', ' ', $status ?? ''),
        };
    }

    /**
     * Submit verification from Koordinator for a KP application.
     */
    public function verifyByKoordinator(FormKP $formKp, array $validatedData, int $koordinatorUserId): FormKP
    {
        return DB::transaction(function () use ($formKp, $validatedData, $koordinatorUserId) {
            $statusChoice = $validatedData['status']; // DISETUJUI / DITOLAK
            $catatan = $validatedData['catatan'] ?? null;
            $pembimbingId = (int) ($validatedData['pembimbing_id'] ?? 0);

            // 1. Record KpApproval
            KpApproval::updateOrCreate(
                [
                    'form_kp_id' => $formKp->id,
                    'stage' => 'KOORDINATOR',
                ],
                [
                    'reviewer_id' => $koordinatorUserId,
                    'status' => $statusChoice,
                    'catatan' => $catatan,
                ]
            );

            // 2. Update FormKP status, pembimbing, & koordinator
            if ($statusChoice === 'DISETUJUI') {
                $formKp->koordinator_id = $koordinatorUserId;
                if ($pembimbingId > 0) {
                    $formKp->pembimbing_id = $pembimbingId;
                }

                // RULE: If Dosen Wali == Dosen Pembimbing -> MENUNGGU_SEKERTARIAT
                // Else (Dosen Wali != Dosen Pembimbing) -> MENUNGGU_DOSEN_PEMBIMBING
                if ($formKp->dosen_wali_id === $pembimbingId) {
                    $formKp->status = 'MENUNGGU_SEKERTARIAT';
                } else {
                    $formKp->status = 'MENUNGGU_DOSEN_PEMBIMBING';
                }
            } else {
                $formKp->status = 'DITOLAK';
                $formKp->koordinator_id = $koordinatorUserId;
            }

            $formKp->save();

            return $formKp;
        });
    }
}
