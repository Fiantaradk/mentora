<?php

namespace App\Services;

use App\Models\FormKP;
use App\Models\KpApproval;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DosenKpVerifikasiService
{
    /**
     * Get list of KP applications for the logged-in Dosen Wali or Dosen Pembimbing.
     */
    public function getPerwalianKpData(int $dosenUserId): array
    {
        $applications = FormKP::where(function ($q) use ($dosenUserId) {
            $q->where('dosen_wali_id', $dosenUserId)
                ->orWhere('pembimbing_id', $dosenUserId);
        })
        ->whereHas('periode', fn ($q) => $q->where('is_active', true))
        ->with(['mahasiswa.mahasiswa.academicInfo', 'matakuliah', 'periode', 'lokasiKp', 'dosenWali', 'pembimbing', 'approvals.reviewer'])
        ->latest('created_at')
        ->get()
        ->map(function ($item) use ($dosenUserId) {
            $studentUser = $item->mahasiswa;
            $mahasiswaModel = $studentUser?->mahasiswa;
            $academicInfo = $mahasiswaModel?->academicInfo;

            $dosenWaliApproval = $item->approvals->firstWhere('stage', 'DOSEN_WALI');
            $koordinatorApproval = $item->approvals->firstWhere('stage', 'KOORDINATOR');
            $pembimbingApproval = $item->approvals->firstWhere('stage', 'DOSEN_PEMBIMBING');

            return [
                'id' => $item->id,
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
                'nama_perusahaan' => $item->lokasiKp?->nama_perusahaan ?? '-',
                'alamat_perusahaan' => $item->lokasiKp?->alamat ?? '-',
                'rencana_topik' => $item->rencana_topik,
                'rencana_tgl_mulai' => $item->rencana_tgl_mulai ? $item->rencana_tgl_mulai->format('d M Y') : '-',
                'rencana_tgl_selesai' => $item->rencana_tgl_selesai ? $item->rencana_tgl_selesai->format('d M Y') : '-',
                'contact_person' => $item->contact_person ?? '-',
                'pembimbing_id' => $item->pembimbing_id,
                'pembimbing_name' => $item->pembimbing?->name ?? '-',
                'is_dosen_wali' => $item->dosen_wali_id === $dosenUserId,
                'is_dosen_pembimbing' => $item->pembimbing_id === $dosenUserId,
                'status_diterima_perusahaan' => $item->status_diterima_perusahaan,
                'tanggal_lapor' => $item->tanggal_lapor ? $item->tanggal_lapor->format('d M Y') : null,
                'tanggal_mulai_aktual' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('d M Y') : null,
                'tanggal_selesai_aktual' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('d M Y') : null,
                'bukti_balasan_perusahaan' => $item->bukti_balasan_perusahaan ? StorageService::url($item->bukti_balasan_perusahaan) : null,
                'status' => $item->status,
                'jenis_kp' => $item->jenis_kp ?? 'KP',
                'jenis_kp_label' => ($item->jenis_kp === 'PRA_KP') ? 'Pra KP (Semester 5)' : 'Kerja Praktik (Semester ≥ 6)',
                'has_transkrip' => ! empty($item->transkrip_nilai),
                'transkrip_data' => $item->transkrip_data,
                'status_label' => match (strtoupper($item->status ?? '')) {
                    'ONPROCESS' => 'ON PROCESS',
                    'SURAT_DITERBITKAN' => 'SURAT DITERBITKAN',
                    'MENUNGGU_SEKERTARIAT' => 'MENUNGGU SEKRETARIAT',
                    'MENUNGGU_BALASAN_PERUSAHAAN' => 'MENUNGGU BALASAN PERUSAHAAN',
                    default => str_replace('_', ' ', $item->status ?? ''),
                },
                'created_at' => $item->created_at ? $item->created_at->format('d M Y H:i') : '-',
                'dosen_wali_approval' => $dosenWaliApproval ? [
                    'status' => $dosenWaliApproval->status,
                    'catatan' => $dosenWaliApproval->catatan,
                    'updated_at' => $dosenWaliApproval->updated_at ? $dosenWaliApproval->updated_at->format('d M Y H:i') : '-',
                ] : null,
                'koordinator_approval' => $koordinatorApproval ? [
                    'status' => $koordinatorApproval->status,
                    'catatan' => $koordinatorApproval->catatan,
                    'updated_at' => $koordinatorApproval->updated_at ? $koordinatorApproval->updated_at->format('d M Y H:i') : '-',
                ] : null,
                'pembimbing_approval' => $pembimbingApproval ? [
                    'status' => $pembimbingApproval->status,
                    'catatan' => $pembimbingApproval->catatan,
                    'updated_at' => $pembimbingApproval->updated_at ? $pembimbingApproval->updated_at->format('d M Y H:i') : '-',
                ] : null,
            ];
        });

        $pendingWali = $applications->where('is_dosen_wali', true)->where('status', 'MENUNGGU_DOSEN_WALI')->count();
        $pendingPembimbing = $applications->where('is_dosen_pembimbing', true)->where('status', 'MENUNGGU_DOSEN_PEMBIMBING')->count();
        $verifiedCount = $applications->count() - ($pendingWali + $pendingPembimbing);

        return [
            'applications' => $applications,
            'stats' => [
                'total' => $applications->count(),
                'pending_wali' => $pendingWali,
                'pending_pembimbing' => $pendingPembimbing,
                'verified' => $verifiedCount,
            ],
        ];
    }

    /**
     * Submit verification from Dosen Wali for a KP application.
     */
    public function verifyByDosenWali(FormKP $formKp, array $validatedData, int $dosenUserId): FormKP
    {
        if ($formKp->dosen_wali_id !== $dosenUserId) {
            abort(403, 'Anda bukan Dosen Wali dari mahasiswa pengaju KP ini.');
        }

        if ($formKp->status !== 'MENUNGGU_DOSEN_WALI') {
            abort(403, 'Status pengajuan ini sudah diproses dan tidak dapat diubah lagi oleh Dosen Wali.');
        }

        return DB::transaction(function () use ($formKp, $validatedData, $dosenUserId) {
            $statusChoice = $validatedData['status']; // DISETUJUI / DITOLAK
            $catatan = $validatedData['catatan'] ?? null;
            $isPembimbing = (bool) ($validatedData['is_pembimbing'] ?? false);

            // 1. Record KpApproval
            KpApproval::updateOrCreate(
                [
                    'form_kp_id' => $formKp->id,
                    'stage' => 'DOSEN_WALI',
                ],
                [
                    'reviewer_id' => $dosenUserId,
                    'status' => $statusChoice,
                    'catatan' => $catatan,
                ]
            );

            // 2. Update FormKP status & pembimbing
            if ($statusChoice === 'DISETUJUI') {
                $formKp->status = 'MENUNGGU_KOORDINATOR';
                if ($isPembimbing) {
                    $formKp->pembimbing_id = $dosenUserId;
                }
            } else {
                // If Dosen Wali rejects -> return directly to Mahasiswa
                $formKp->status = 'DITOLAK';
            }

            // 3. Hapus permanen file PDF transkrip nilai dari storage disk public agar zero storage load
            if ($formKp->transkrip_nilai) {
                if (Storage::disk('public')->exists($formKp->transkrip_nilai)) {
                    Storage::disk('public')->delete($formKp->transkrip_nilai);
                }
                $formKp->transkrip_nilai = null;
            }

            $formKp->save();

            return $formKp;
        });
    }

    /**
     * Submit verification from Dosen Pembimbing for a KP application.
     */
    public function verifyByDosenPembimbing(FormKP $formKp, array $validatedData, int $dosenUserId): FormKP
    {
        if ($formKp->pembimbing_id !== $dosenUserId) {
            abort(403, 'Anda bukan Dosen Pembimbing yang ditunjuk untuk pengajuan KP ini.');
        }

        if ($formKp->status !== 'MENUNGGU_DOSEN_PEMBIMBING') {
            abort(403, 'Status pengajuan ini sudah diproses dan tidak dapat diubah lagi oleh Dosen Pembimbing.');
        }

        return DB::transaction(function () use ($formKp, $validatedData, $dosenUserId) {
            $statusChoice = $validatedData['status']; // DISETUJUI / DITOLAK
            $catatan = $validatedData['catatan'] ?? null;

            // 1. Record KpApproval
            KpApproval::updateOrCreate(
                [
                    'form_kp_id' => $formKp->id,
                    'stage' => 'DOSEN_PEMBIMBING',
                ],
                [
                    'reviewer_id' => $dosenUserId,
                    'status' => $statusChoice,
                    'catatan' => $catatan,
                ]
            );

            // 2. Update FormKP status
            if ($statusChoice === 'DISETUJUI') {
                $formKp->status = 'MENUNGGU_SEKERTARIAT';
            } else {
                // RULE: If Dosen Pembimbing rejects / not agree -> return to Koordinator!
                $formKp->status = 'MENUNGGU_KOORDINATOR';
            }

            $formKp->save();

            return $formKp;
        });
    }
}
