<?php

namespace App\Services;

use App\Models\FormMBKM;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MbkmVerifikasiKoordinatorService
{
    /**
     * Restrict MBKM list for Koordinator strictly by status (excluding pre-upload statuses).
     *
     * @param  Builder<FormMBKM>  $query
     * @return Builder<FormMBKM>
     */
    public static function applyReadyForKoordinatorFilter(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['MENUNGGU_DOSEN_WALI', 'DISETUJUI_DOSEN_WALI']);
    }

    /**
     * Get MBKM applications, company confirmation proofs, student submission history, & Dosen options for Koordinator.
     */
    public function getKoordinatorMbkmData(?int $selectedProdiId = null): array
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
            ? ProdiService::getManagedAssignmentsForType($user, 'MBKM')
            : ['prodi_ids' => [], 'pairs' => []];
        $managedProdiIds = $managed['prodi_ids'];

        $query = FormMBKM::with(['programStudi', 'mahasiswa', 'lokasiKp', 'dosenWali', 'pembimbing', 'periode', 'kelompok']);
        KoordinatorPeriodeService::applyPeriodeFilter($query, '');
        self::applyReadyForKoordinatorFilter($query);

        if (! $isActingAdmin) {
            if (! empty($managedProdiIds)) {
                $targetProdiIds = ($selectedProdiId && in_array($selectedProdiId, $managedProdiIds, true))
                    ? [$selectedProdiId]
                    : $managedProdiIds;
                $targetProdis = Prodi::whereIn('id', $targetProdiIds)->get();

                $query->where(function ($q) use ($targetProdiIds, $targetProdis) {
                    $q->whereIn('prodi_id', $targetProdiIds)
                        ->orWhere(function ($sub) use ($targetProdis) {
                            $sub->whereNull('prodi_id')->where(function ($nimQ) use ($targetProdis) {
                                foreach ($targetProdis as $p) {
                                    $prefixes = array_filter(array_map('trim', explode(',', $p->nim_prefixes ?? $p->kode)));
                                    foreach ($prefixes as $prefix) {
                                        $nimQ->orWhere('nim', 'like', $prefix . '%');
                                    }
                                }
                            });
                        });
                });
            } else {
                $query->whereNull('prodi_id')->where('koordinator_id', $user?->id);
            }
        } elseif ($selectedProdiId) {
            $selectedProdi = Prodi::find($selectedProdiId);
            $query->where(function ($q) use ($selectedProdiId, $selectedProdi) {
                $q->where('prodi_id', $selectedProdiId);
                if ($selectedProdi) {
                    $prefixes = array_filter(array_map('trim', explode(',', $selectedProdi->nim_prefixes ?? $selectedProdi->kode)));
                    if (! empty($prefixes)) {
                        $q->orWhere(function ($sub) use ($prefixes) {
                            $sub->whereNull('prodi_id')->where(function ($nimQ) use ($prefixes) {
                                foreach ($prefixes as $prefix) {
                                    $nimQ->orWhere('nim', 'like', $prefix . '%');
                                }
                            });
                        });
                    }
                }
            });
        }

        $rawApplications = $query->orderBy('id', 'desc')->get();
        $mahasiswaIds = $rawApplications->pluck('mahasiswa_id')->unique()->values();

        // Load full FormMBKM history per student across periods to trace multi-attempts and rejection proof
        $historyByStudent = $mahasiswaIds->isNotEmpty()
            ? FormMBKM::with(['lokasiKp', 'periode'])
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

        $sortedApplications = $rawApplications->sort(function (FormMBKM $a, FormMBKM $b) use ($latestIdPerStudent) {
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

        $applications = $sortedApplications->map(function (FormMBKM $item) use ($historyEntriesByStudent, $attemptIndexByFormId) {
            $resolvedProdi = $item->programStudi ?? ProdiService::resolveModel(null, $item->nim);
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
                'prodi_id' => $item->prodi_id ?? $resolvedProdi?->id,
                'prodi_kode' => $resolvedProdi?->kode ?? '-',
                'mahasiswa_id' => $item->mahasiswa_id,
                'nim' => $item->nim,
                'nama' => $item->nama,
                'phone' => $item->mahasiswa?->phone ?: null,
                'prodi' => $item->prodi ?: ($resolvedProdi ? "{$resolvedProdi->nama} {$resolvedProdi->jenjang}" : '-'),
                'nama_perusahaan' => $item->lokasiKp?->nama_perusahaan ?? '-',
                'alamat_perusahaan' => $item->lokasiKp?->alamat ?? '-',
                'dosen_wali_id' => $item->dosen_wali_id,
                'dosen_wali_name' => $item->dosenWali?->name ?? '-',
                'pembimbing_id' => $item->pembimbing_id,
                'pembimbing_name' => $item->pembimbing?->name ?? '-',
                'link_berkas_gdrive' => $item->link_berkas_gdrive,
                'nomor_surat' => $item->nomor_surat,
                'status_diterima_perusahaan' => $item->status_diterima_perusahaan,
                'tanggal_lapor' => $item->tanggal_lapor ? $item->tanggal_lapor->format('d M Y') : null,
                'tanggal_mulai_aktual' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('d M Y') : null,
                'tanggal_selesai_aktual' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('d M Y') : null,
                'bukti_balasan_perusahaan' => $item->bukti_balasan_perusahaan ? StorageService::url($item->bukti_balasan_perusahaan) : null,
                'status' => $item->status,
                'status_label' => str_replace('_', ' ', $item->status),
                'rejection_source' => $this->resolveRejectionSource($item),
                'attempt_number' => $attemptNo,
                'total_attempts' => $totalAttempts,
                'has_multiple_attempts' => $totalAttempts > 1,
                'previous_status_summary' => $previousStatusSummary,
                'student_history' => array_reverse($historyEntries),
                'catatan_dosen_wali' => $item->catatan_dosen_wali,
                'catatan_koordinator' => $item->catatan_koordinator,
                'periode_label' => $item->periode ? "{$item->periode->tahun_ajaran} ({$item->periode->semester})" : '-',
                'created_at' => $item->created_at ? $item->created_at->format('d M Y H:i') : '-',
            ];
        });

        $prodiOptions = $isActingAdmin
            ? Prodi::where('is_active', true)->orderBy('nama')->get(['id', 'kode', 'nama', 'jenjang'])
            : Prodi::whereIn('id', $managedProdiIds)->where('is_active', true)->orderBy('nama')->get(['id', 'kode', 'nama', 'jenjang']);

        return [
            'applications' => $applications,
            'dosen_options' => $dosenOptions,
            'prodi_options' => $prodiOptions,
            'stats' => [
                'total' => $applications->count(),
                'pending' => $applications->where('status', 'MENUNGGU_KOORDINATOR')->count(),
                'approved' => $applications->whereIn('status', ['MENUNGGU_SEKERTARIAT', 'ONPROCESS', 'SURAT_DITERBITKAN', 'MENUNGGU_BALASAN_PERUSAHAAN', 'AKTIF', 'SELESAI', 'DISETUJUI'])->count(),
                'rejected' => $applications->where('status', 'DITOLAK')->count(),
                'balasan' => $applications->filter(fn ($a) => ! empty($a['status_diterima_perusahaan']))->count(),
                'confirmed_accepted' => $applications->where('status_diterima_perusahaan', 'DITERIMA')->count(),
                'confirmed_rejected' => $applications->where('status_diterima_perusahaan', 'DITOLAK')->count(),
                'multiple_attempts' => $applications->where('has_multiple_attempts', true)->count(),
            ],
        ];
    }

    /**
     * Build a normalized history entry for a FormMBKM attempt.
     */
    private function buildHistoryEntry(FormMBKM $item, int $attemptNumber): array
    {
        return [
            'id' => $item->id,
            'attempt_number' => $attemptNumber,
            'periode_label' => $item->periode ? "{$item->periode->tahun_ajaran} ({$item->periode->semester})" : '-',
            'nama_perusahaan' => $item->lokasiKp?->nama_perusahaan ?? '-',
            'alamat_perusahaan' => $item->lokasiKp?->alamat ?? '-',
            'rencana_topik' => null,
            'rencana_tgl_mulai' => null,
            'rencana_tgl_selesai' => null,
            'nomor_surat' => $item->nomor_surat,
            'status' => $item->status,
            'status_label' => str_replace('_', ' ', $item->status ?? ''),
            'status_diterima_perusahaan' => $item->status_diterima_perusahaan,
            'tanggal_lapor' => $item->tanggal_lapor ? $item->tanggal_lapor->format('d M Y') : null,
            'tanggal_mulai_aktual' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('d M Y') : null,
            'tanggal_selesai_aktual' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('d M Y') : null,
            'bukti_balasan_perusahaan' => $item->bukti_balasan_perusahaan ? StorageService::url($item->bukti_balasan_perusahaan) : null,
            'rejection_source' => $this->resolveRejectionSource($item),
            'rejection_note' => $item->catatan_koordinator ?: $item->catatan_dosen_wali,
            'created_at' => $item->created_at ? $item->created_at->format('d M Y H:i') : '-',
        ];
    }

    /**
     * Determine whether an MBKM rejection came from the company or an academic reviewer.
     */
    private function resolveRejectionSource(FormMBKM $item): ?string
    {
        if (strtoupper((string) $item->status_diterima_perusahaan) === 'DITOLAK') {
            return 'PERUSAHAAN';
        }

        if (strtoupper((string) $item->status) === 'DITOLAK') {
            return 'REVIEWER';
        }

        return null;
    }

    /**
     * Submit verification from Koordinator, plot Dosen Pembimbing, & forward to Admin for letter issuance.
     */
    public function verifyByKoordinator(FormMBKM $formMbkm, array $validatedData, int $koordinatorUserId): FormMBKM
    {
        if (in_array($formMbkm->status, ['MENUNGGU_DOSEN_WALI', 'DISETUJUI_DOSEN_WALI'], true)) {
            abort(422, 'Pengajuan MBKM belum dapat diverifikasi Koordinator sebelum mahasiswa mengunggah tautan berkas Google Drive.');
        }

        return DB::transaction(function () use ($formMbkm, $validatedData, $koordinatorUserId) {
            $statusChoice = $validatedData['status']; // DISETUJUI / DITOLAK
            $catatan = $validatedData['catatan'] ?? null;
            $pembimbingId = (int) ($validatedData['pembimbing_id'] ?? 0);

            if ($statusChoice === 'DISETUJUI') {
                $formMbkm->koordinator_id = $koordinatorUserId;
                $formMbkm->pembimbing_id = $pembimbingId;
                $formMbkm->catatan_koordinator = $catatan;
                $formMbkm->status = 'MENUNGGU_SEKERTARIAT';
            } else {
                $formMbkm->status = 'DITOLAK';
                $formMbkm->koordinator_id = $koordinatorUserId;
                $formMbkm->catatan_koordinator = $catatan;
            }

            $formMbkm->save();

            return $formMbkm;
        });
    }
}
