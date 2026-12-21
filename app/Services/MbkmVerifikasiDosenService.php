<?php

namespace App\Services;

use App\Models\FormMBKM;
use Illuminate\Support\Facades\DB;

class MbkmVerifikasiDosenService
{
    /**
     * Get MBKM applications assigned to the logged-in Dosen Wali.
     */
    public function getDosenMbkmData(int $dosenUserId): array
    {
        $applications = FormMBKM::where('dosen_wali_id', $dosenUserId)
            ->whereHas('periode', fn ($q) => $q->where('is_active', true))
            ->with(['mahasiswa', 'lokasiKp', 'periode'])
            ->latest('created_at')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'mahasiswa_id' => $item->mahasiswa_id,
                    'nim' => $item->nim,
                    'nama' => $item->nama,
                    'prodi' => $item->prodi,
                    'nama_perusahaan' => $item->lokasiKp?->nama_perusahaan ?? '-',
                    'alamat_perusahaan' => $item->lokasiKp?->alamat ?? '-',
                    'link_berkas_gdrive' => $item->link_berkas_gdrive,
                    'status' => $item->status,
                    'status_label' => str_replace('_', ' ', $item->status),
                    'catatan_dosen_wali' => $item->catatan_dosen_wali,
                    'catatan_koordinator' => $item->catatan_koordinator,
                    'periode_label' => $item->periode ? "{$item->periode->tahun_ajaran} ({$item->periode->semester})" : '-',
                    'created_at' => $item->created_at ? $item->created_at->format('d M Y H:i') : '-',
                ];
            });

        return [
            'applications' => $applications,
            'stats' => [
                'total' => $applications->count(),
                'pending' => $applications->where('status', 'MENUNGGU_DOSEN_WALI')->count(),
                'approved' => $applications->whereIn('status', ['DISETUJUI_DOSEN_WALI', 'MENUNGGU_KOORDINATOR', 'DISETUJUI'])->count(),
                'rejected' => $applications->where('status', 'DITOLAK')->count(),
            ],
        ];
    }

    /**
     * Verify / process MBKM submission by Dosen Wali.
     */
    public function verifyByDosenWali(FormMBKM $formMbkm, array $validatedData, int $dosenUserId): FormMBKM
    {
        if ($formMbkm->dosen_wali_id !== $dosenUserId) {
            abort(403, 'Anda bukan Dosen Wali untuk pengajuan MBKM ini.');
        }

        return DB::transaction(function () use ($formMbkm, $validatedData) {
            $choice = $validatedData['status']; // DISETUJUI / DITOLAK
            $catatan = $validatedData['catatan'] ?? null;

            if ($choice === 'DISETUJUI') {
                $formMbkm->status = 'DISETUJUI_DOSEN_WALI';
            } else {
                $formMbkm->status = 'DITOLAK';
            }

            $formMbkm->catatan_dosen_wali = $catatan;
            $formMbkm->save();

            return $formMbkm;
        });
    }
}
