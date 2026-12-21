<?php

namespace App\Services;

use App\Models\FormKP;
use App\Models\KpApproval;
use App\Notifications\SuratDiterbitkanNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PenerbitanSuratKpService
{
    /**
     * Get list of KP applications for secretariat / admin letter issuance.
     * Ordered by Lokasi KP and Rencana Tanggal KP.
     */
    public function getPenerbitanSuratData(): array
    {
        $eligibleStatuses = [
            'MENUNGGU_SEKERTARIAT',
            'ONPROCESS',
            'SURAT_DITERBITKAN',
            'SURAT_DITANDATANGANI',
            'MENUNGGU_BALASAN_PERUSAHAAN',
            'SELESAI',
            'AKTIF',
        ];

        $applications = FormKP::with([
            'mahasiswa.mahasiswa.academicInfo',
            'matakuliah',
            'periode',
            'lokasiKp',
            'dosenWali',
            'pembimbing',
            'koordinator',
            'admin',
            'approvals.reviewer',
        ])
        ->leftJoin('lokasi_kp', 'form_kp.lokasi_kp_id', '=', 'lokasi_kp.id')
        ->select('form_kp.*')
        ->whereIn('form_kp.status', $eligibleStatuses)
        ->whereDoesntHave('approvals', function ($query) {
            $query->where('status', 'DITOLAK');
        })
        ->orderBy('lokasi_kp.nama_perusahaan', 'asc')
        ->orderBy('form_kp.rencana_tgl_mulai', 'asc')
        ->orderBy('form_kp.created_at', 'asc')
        ->get()
        ->map(function ($item) {
            $studentUser = $item->mahasiswa;
            $mahasiswaModel = $studentUser?->mahasiswa;
            $academicInfo = $mahasiswaModel?->academicInfo;

            $dosenWaliApproval = $item->approvals->firstWhere('stage', 'DOSEN_WALI');
            $koordinatorApproval = $item->approvals->firstWhere('stage', 'KOORDINATOR');
            $pembimbingApproval = $item->approvals->firstWhere('stage', 'DOSEN_PEMBIMBING');
            $adminApproval = $item->approvals->firstWhere('stage', 'ADMIN');

            $statusUpper = strtoupper($item->status ?? '');
            $statusLabel = match ($statusUpper) {
                'ONPROCESS' => 'ON PROCESS',
                'SURAT_DITERBITKAN' => 'SURAT DITERBITKAN',
                'MENUNGGU_SEKERTARIAT' => 'MENUNGGU SEKRETARIAT',
                'MENUNGGU_BALASAN_PERUSAHAAN' => 'MENUNGGU BALASAN PERUSAHAAN',
                default => str_replace('_', ' ', $item->status ?? ''),
            };

            return [
                'id' => $item->id,
                'mahasiswa_id' => $item->mahasiswa_id,
                'mahasiswa_name' => $studentUser?->name ?? '-',
                'npp_nim' => $studentUser?->npp_nim ?? '-',
                'academic_info' => [
                    'semester' => $academicInfo?->semester ?? '-',
                    'ipk' => $academicInfo?->ipk ? sprintf('%.2f', $academicInfo->ipk) : '-',
                    'sks' => $academicInfo?->sks ?? '-',
                ],
                'matakuliah_kode' => $item->matakuliah?->kode ?? '-',
                'matakuliah_nama' => $item->matakuliah?->nama ?? 'Kerja Praktek',
                'periode_label' => $item->periode ? "{$item->periode->tahun_ajaran} ({$item->periode->semester})" : '-',
                'dosen_wali_id' => $item->dosen_wali_id,
                'dosen_wali_name' => $item->dosenWali?->name ?? '-',
                'pembimbing_id' => $item->pembimbing_id,
                'pembimbing_name' => $item->pembimbing?->name ?? '-',
                'koordinator_name' => $item->koordinator?->name ?? '-',
                'admin_name' => $item->admin?->name ?? '-',
                'lokasi_kp_id' => $item->lokasi_kp_id,
                'nama_perusahaan' => $item->lokasiKp?->nama_perusahaan ?? '-',
                'alamat_perusahaan' => $item->lokasiKp?->alamat ?? '-',
                'rencana_topik' => $item->rencana_topik,
                'rencana_tgl_mulai' => $item->rencana_tgl_mulai ? $item->rencana_tgl_mulai->format('d M Y') : '-',
                'rencana_tgl_selesai' => $item->rencana_tgl_selesai ? $item->rencana_tgl_selesai->format('d M Y') : '-',
                'contact_person' => $item->contact_person ?? '-',
                'nomor_surat' => $item->nomor_surat,
                'tanggal_penerbitan_surat' => $item->tanggal_penerbitan_surat ? $item->tanggal_penerbitan_surat->format('d M Y') : null,
                'tanggal_penerbitan_surat_raw' => $item->tanggal_penerbitan_surat ? $item->tanggal_penerbitan_surat->format('Y-m-d') : null,
                'notified_at' => $item->notified_at ? $item->notified_at->format('d M Y H:i') : null,
                'status' => $item->status,
                'status_label' => $statusLabel,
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
                'admin_approval' => $adminApproval ? [
                    'reviewer_name' => $adminApproval->reviewer?->name ?? '-',
                    'status' => $adminApproval->status,
                    'catatan' => $adminApproval->catatan,
                    'updated_at' => $adminApproval->updated_at ? $adminApproval->updated_at->format('d M Y H:i') : '-',
                ] : null,
            ];
        });

        $pendingCount = $applications->filter(function ($app) {
            return strtoupper($app['status'] ?? '') === 'MENUNGGU_SEKERTARIAT';
        })->count();

        $onProcessCount = $applications->filter(function ($app) {
            return strtoupper($app['status'] ?? '') === 'ONPROCESS';
        })->count();

        $issuedCount = $applications->filter(function ($app) {
            $st = strtoupper($app['status'] ?? '');
            return !in_array($st, ['MENUNGGU_SEKERTARIAT', 'ONPROCESS']);
        })->count();

        return [
            'applications' => $applications,
            'stats' => [
                'total' => $applications->count(),
                'pending' => $pendingCount,
                'on_process' => $onProcessCount,
                'issued' => $issuedCount,
            ],
        ];
    }

    /**
     * Issue letter number for one or multiple KP applications.
     */
    public function terbitkanNomorSurat(array $formKpIds, string $nomorSurat, ?string $tanggalPenerbitan, int $adminUserId): int
    {
        return DB::transaction(function () use ($formKpIds, $nomorSurat, $tanggalPenerbitan, $adminUserId) {
            $tglSurat = $tanggalPenerbitan ? Carbon::parse($tanggalPenerbitan) : now();
            $updatedCount = 0;

            $formKps = FormKP::whereIn('id', $formKpIds)->where('status', 'MENUNGGU_SEKERTARIAT')->get();

            if ($formKps->isEmpty()) {
                abort(400, 'Pengajuan KP yang dipilih tidak berstatus MENUNGGU_SEKERTARIAT atau sudah diproses.');
            }

            foreach ($formKps as $formKp) {
                $formKp->nomor_surat = $nomorSurat;
                $formKp->tanggal_penerbitan_surat = $tglSurat;
                $formKp->admin_id = $adminUserId;
                $formKp->status = 'ONPROCESS';
                $formKp->save();

                KpApproval::updateOrCreate(
                    [
                        'form_kp_id' => $formKp->id,
                        'stage' => 'ADMIN',
                    ],
                    [
                        'reviewer_id' => $adminUserId,
                        'status' => 'DISETUJUI',
                        'catatan' => "Nomor Surat: {$nomorSurat}",
                    ]
                );

                $updatedCount++;
            }

            return $updatedCount;
        });
    }

    /**
     * Update issued KP letter number and publication date without altering application status.
     */
    public function updateNomorSurat(
        FormKP $formKp,
        string $nomorSurat,
        ?string $tanggalPenerbitan,
        int $adminUserId,
        bool $updateGroup = false
    ): int {
        return DB::transaction(function () use ($formKp, $nomorSurat, $tanggalPenerbitan, $adminUserId, $updateGroup) {
            if (empty($formKp->nomor_surat)) {
                abort(400, 'Nomor surat belum pernah diterbitkan untuk pengajuan ini.');
            }

            $oldNomor = $formKp->nomor_surat;
            $cleanNomor = trim($nomorSurat);
            $tglSurat = $tanggalPenerbitan ? Carbon::parse($tanggalPenerbitan) : $formKp->tanggal_penerbitan_surat;

            $targets = ($updateGroup && $oldNomor)
                ? FormKP::where('nomor_surat', $oldNomor)->get()
                : collect([$formKp]);

            foreach ($targets as $target) {
                $target->nomor_surat = $cleanNomor;
                if ($tglSurat) {
                    $target->tanggal_penerbitan_surat = $tglSurat;
                }
                $target->admin_id = $adminUserId;
                $target->save();

                KpApproval::updateOrCreate(
                    [
                        'form_kp_id' => $target->id,
                        'stage' => 'ADMIN',
                    ],
                    [
                        'reviewer_id' => $adminUserId,
                        'status' => 'DISETUJUI',
                        'catatan' => "Nomor Surat: {$cleanNomor}",
                    ]
                );
            }

            return $targets->count();
        });
    }

    /**
     * Send notification to student that the letter is ready to be picked up at secretariat.
     */
    public function notifyMahasiswa(FormKP $formKp): FormKP
    {
        if (empty($formKp->nomor_surat)) {
            abort(400, 'Nomor surat belum diterbitkan untuk pengajuan ini.');
        }

        $formKp->notified_at = now();
        $formKp->status = 'SURAT_DITERBITKAN';
        $formKp->save();

        $formKp->loadMissing(['mahasiswa', 'lokasiKp']);

        if ($formKp->mahasiswa) {
            $formKp->mahasiswa->notify(new SuratDiterbitkanNotification(
                jenis: 'KP',
                nomorSurat: (string) $formKp->nomor_surat,
                namaPerusahaan: $formKp->lokasiKp?->nama_perusahaan ?? 'Instansi/Perusahaan Tujuan',
                formId: (int) $formKp->id,
                url: '/mahasiswa/kp-pengajuan',
            ));
        }

        return $formKp;
    }

    /**
     * Get data for printing KP Letter (single or group sharing the same letter number).
     */
    public function getPrintData(FormKP $targetFormKp): array
    {
        // If target has nomor_surat, fetch all form_kp sharing that nomor_surat
        if (!empty($targetFormKp->nomor_surat)) {
            $applications = FormKP::where('nomor_surat', $targetFormKp->nomor_surat)
                ->with(['mahasiswa.mahasiswa', 'lokasiKp', 'pembimbing'])
                ->get();
        } else {
            $applications = collect([$targetFormKp->load(['mahasiswa.mahasiswa', 'lokasiKp', 'pembimbing'])]);
        }

        $first = $applications->first();
        $lokasi = $first->lokasiKp;

        $tglPenerbitan = $first->tanggal_penerbitan_surat
            ? Carbon::parse($first->tanggal_penerbitan_surat)->locale('id')->isoFormat('D MMMM Y')
            : now()->locale('id')->isoFormat('D MMMM Y');

        $tglMulai = $first->rencana_tgl_mulai
            ? Carbon::parse($first->rencana_tgl_mulai)->locale('id')->isoFormat('D MMMM Y')
            : now()->locale('id')->isoFormat('D MMMM Y');

        $tglSelesai = $first->rencana_tgl_selesai
            ? Carbon::parse($first->rencana_tgl_selesai)->locale('id')->isoFormat('D MMMM Y')
            : now()->locale('id')->isoFormat('D MMMM Y');

        $mahasiswaList = $applications->map(function ($item) {
            $u = $item->mahasiswa;
            $nim = $u?->npp_nim ?? '-';
            $prodi = ProdiService::resolve(null, $nim);

            return [
                'id' => $item->id,
                'nama' => $u?->name ?? '-',
                'nim' => $nim,
                'prodi' => $prodi,
                'dosen_pembimbing' => $item->pembimbing?->name ?? '-',
            ];
        })->toArray();

        $verificationUrl = null;
        $verificationToken = null;
        $qrCodeDataUri = null;

        if (! empty($first->nomor_surat)) {
            $cryptoService = app(SuratCryptoService::class);
            $payload = $cryptoService->buildSuratPayload(
                jenis: 'kp',
                ids: $applications->pluck('id')->all(),
                noSurat: (string) $first->nomor_surat,
                namaPerusahaan: (string) ($lokasi?->nama_perusahaan ?? '-'),
                tglPenerbitan: $tglPenerbitan,
                tglMulai: $tglMulai,
                tglSelesai: $tglSelesai,
                nimList: array_column($mahasiswaList, 'nim'),
            );

            $verificationToken = $cryptoService->encryptSuratPayload($payload);
            $verificationUrl = route('verifikasi-surat.show', ['token' => $verificationToken]);
            $qrCodeDataUri = $cryptoService->generateQrDataUri($verificationUrl, 160);
        }

        return [
            'no_surat' => $first->nomor_surat ?? '-',
            'nama_perusahaan' => $lokasi?->nama_perusahaan ?? '-',
            'alamat_perusahaan' => $lokasi?->alamat ?? '-',
            'tgl_penerbitan' => $tglPenerbitan,
            'tgl_mulai' => $tglMulai,
            'tgl_selesai' => $tglSelesai,
            'contact_person' => $first->contact_person ?? '',
            'jumlah_mahasiswa' => count($mahasiswaList),
            'mahasiswa_list' => $mahasiswaList,
            'verification_url' => $verificationUrl,
            'verification_token' => $verificationToken,
            'qr_code_data_uri' => $qrCodeDataUri,
        ];
    }
}
