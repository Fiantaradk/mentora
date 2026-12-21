<?php

namespace App\Services;

use App\Models\FormMBKM;
use App\Notifications\SuratDiterbitkanNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PenerbitanSuratMbkmService
{
    /**
     * Get list of MBKM applications for secretariat / admin letter issuance.
     * Ordered by Lokasi KP and created_at.
     */
    public function getPenerbitanSuratMbkmData(): array
    {
        $eligibleStatuses = [
            'MENUNGGU_SEKERTARIAT',
            'ONPROCESS',
            'SURAT_DITERBITKAN',
            'MENUNGGU_BALASAN_PERUSAHAAN',
            'AKTIF',
            'SELESAI',
        ];

        $applications = FormMBKM::with([
            'mahasiswa',
            'lokasiKp',
            'dosenWali',
            'pembimbing',
            'koordinator',
            'admin',
            'periode',
        ])
        ->leftJoin('lokasi_kp', 'form_mbkm.lokasi_kp_id', '=', 'lokasi_kp.id')
        ->select('form_mbkm.*')
        ->whereIn('form_mbkm.status', $eligibleStatuses)
        ->orderBy('lokasi_kp.nama_perusahaan', 'asc')
        ->orderBy('form_mbkm.created_at', 'asc')
        ->get()
        ->map(function ($item) {
            $studentUser = $item->mahasiswa;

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
                'mahasiswa_name' => $studentUser?->name ?? $item->nama ?? '-',
                'npp_nim' => $studentUser?->npp_nim ?? $item->nim ?? '-',
                'prodi' => $item->prodi ?? '-',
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
                'link_berkas_gdrive' => $item->link_berkas_gdrive,
                'nomor_surat' => $item->nomor_surat,
                'tanggal_penerbitan_surat' => $item->tanggal_penerbitan_surat ? $item->tanggal_penerbitan_surat->format('d M Y') : null,
                'tanggal_penerbitan_surat_raw' => $item->tanggal_penerbitan_surat ? $item->tanggal_penerbitan_surat->format('Y-m-d') : null,
                'notified_at' => $item->notified_at ? $item->notified_at->format('d M Y H:i') : null,
                'status' => $item->status,
                'status_label' => $statusLabel,
                'status_diterima_perusahaan' => $item->status_diterima_perusahaan,
                'tanggal_lapor' => $item->tanggal_lapor ? $item->tanggal_lapor->format('d M Y') : null,
                'tanggal_mulai_aktual' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('d M Y') : null,
                'tanggal_mulai_aktual_raw' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('Y-m-d') : null,
                'tanggal_selesai_aktual' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('d M Y') : null,
                'tanggal_selesai_aktual_raw' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('Y-m-d') : null,
                'created_at' => $item->created_at ? $item->created_at->format('d M Y H:i') : '-',
            ];
        });

        $total = $applications->count();
        $pending = $applications->where('status', 'MENUNGGU_SEKERTARIAT')->count();
        $onProcess = $applications->where('status', 'ONPROCESS')->count();
        $issued = $applications->whereIn('status', ['SURAT_DITERBITKAN', 'MENUNGGU_BALASAN_PERUSAHAAN', 'AKTIF', 'SELESAI'])->count();

        return [
            'applications' => $applications->values()->toArray(),
            'stats' => [
                'total' => $total,
                'pending' => $pending,
                'on_process' => $onProcess,
                'issued' => $issued,
            ],
        ];
    }

    /**
     * Issue letter number and internship dates for one or multiple MBKM applications.
     */
    public function terbitkanNomorSurat(
        array $formMbkmIds,
        string $nomorSurat,
        ?string $tanggalPenerbitan,
        int $adminUserId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): int {
        return DB::transaction(function () use ($formMbkmIds, $nomorSurat, $tanggalPenerbitan, $adminUserId, $tanggalMulai, $tanggalSelesai) {
            $tglSurat = $tanggalPenerbitan ? Carbon::parse($tanggalPenerbitan) : now();
            $tglMulai = $tanggalMulai ? Carbon::parse($tanggalMulai) : null;
            $tglSelesai = $tanggalSelesai ? Carbon::parse($tanggalSelesai) : null;
            $updatedCount = 0;

            $formMbkms = FormMBKM::whereIn('id', $formMbkmIds)->where('status', 'MENUNGGU_SEKERTARIAT')->get();

            if ($formMbkms->isEmpty()) {
                abort(400, 'Pengajuan MBKM yang dipilih tidak berstatus MENUNGGU_SEKERTARIAT atau sudah diproses.');
            }

            foreach ($formMbkms as $formMbkm) {
                $formMbkm->nomor_surat = $nomorSurat;
                $formMbkm->tanggal_penerbitan_surat = $tglSurat;
                $formMbkm->admin_id = $adminUserId;
                if ($tglMulai) {
                    $formMbkm->tanggal_mulai_aktual = $tglMulai;
                }
                if ($tglSelesai) {
                    $formMbkm->tanggal_selesai_aktual = $tglSelesai;
                }
                $formMbkm->status = 'ONPROCESS';
                $formMbkm->save();

                $updatedCount++;
            }

            return $updatedCount;
        });
    }

    /**
     * Update issued MBKM letter number and dates without altering application status.
     */
    public function updateNomorSurat(
        FormMBKM $formMbkm,
        string $nomorSurat,
        ?string $tanggalPenerbitan,
        int $adminUserId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        bool $updateGroup = false
    ): int {
        return DB::transaction(function () use ($formMbkm, $nomorSurat, $tanggalPenerbitan, $adminUserId, $tanggalMulai, $tanggalSelesai, $updateGroup) {
            if (empty($formMbkm->nomor_surat)) {
                abort(400, 'Nomor surat belum pernah diterbitkan untuk pengajuan MBKM ini.');
            }

            $oldNomor = $formMbkm->nomor_surat;
            $cleanNomor = trim($nomorSurat);
            $tglSurat = $tanggalPenerbitan ? Carbon::parse($tanggalPenerbitan) : $formMbkm->tanggal_penerbitan_surat;
            $tglMulai = $tanggalMulai ? Carbon::parse($tanggalMulai) : null;
            $tglSelesai = $tanggalSelesai ? Carbon::parse($tanggalSelesai) : null;

            $targets = ($updateGroup && $oldNomor)
                ? FormMBKM::where('nomor_surat', $oldNomor)->get()
                : collect([$formMbkm]);

            foreach ($targets as $target) {
                $target->nomor_surat = $cleanNomor;
                if ($tglSurat) {
                    $target->tanggal_penerbitan_surat = $tglSurat;
                }
                if ($tglMulai) {
                    $target->tanggal_mulai_aktual = $tglMulai;
                }
                if ($tglSelesai) {
                    $target->tanggal_selesai_aktual = $tglSelesai;
                }
                $target->admin_id = $adminUserId;
                $target->save();
            }

            return $targets->count();
        });
    }

    /**
     * Send notification to student that the MBKM letter is ready to be picked up at secretariat.
     */
    public function notifyMahasiswa(FormMBKM $formMbkm): FormMBKM
    {
        if (empty($formMbkm->nomor_surat)) {
            abort(400, 'Nomor surat belum diterbitkan untuk pengajuan MBKM ini.');
        }

        $formMbkm->notified_at = now();
        $formMbkm->status = 'SURAT_DITERBITKAN';
        $formMbkm->save();

        $formMbkm->loadMissing(['mahasiswa', 'lokasiKp']);

        if ($formMbkm->mahasiswa) {
            $formMbkm->mahasiswa->notify(new SuratDiterbitkanNotification(
                jenis: 'MBKM',
                nomorSurat: (string) $formMbkm->nomor_surat,
                namaPerusahaan: $formMbkm->lokasiKp?->nama_perusahaan ?? 'Instansi/Mitra Tujuan',
                formId: (int) $formMbkm->id,
                url: '/mahasiswa/mbkm-pengajuan',
            ));
        }

        return $formMbkm;
    }

    /**
     * Get data for printing MBKM Letter (single or group sharing the same letter number).
     */
    public function getPrintData(FormMBKM $targetFormMbkm): array
    {
        if (! empty($targetFormMbkm->nomor_surat)) {
            $applications = FormMBKM::where('nomor_surat', $targetFormMbkm->nomor_surat)
                ->with(['mahasiswa', 'lokasiKp', 'pembimbing', 'dosenWali'])
                ->get();
        } else {
            $applications = collect([$targetFormMbkm->load(['mahasiswa', 'lokasiKp', 'pembimbing', 'dosenWali'])]);
        }

        $first = $applications->first();
        $lokasi = $first->lokasiKp;
        $firstNim = $first?->nim ?? $first?->mahasiswa?->npp_nim ?? '';

        $tglPenerbitan = $first->tanggal_penerbitan_surat
            ? Carbon::parse($first->tanggal_penerbitan_surat)->locale('id')->isoFormat('D MMMM Y')
            : now()->locale('id')->isoFormat('D MMMM Y');

        $tglMulai = $first->tanggal_mulai_aktual
            ? Carbon::parse($first->tanggal_mulai_aktual)->locale('id')->isoFormat('D MMMM Y')
            : now()->locale('id')->isoFormat('D MMMM Y');

        $tglSelesai = $first->tanggal_selesai_aktual
            ? Carbon::parse($first->tanggal_selesai_aktual)->locale('id')->isoFormat('D MMMM Y')
            : now()->addMonths(4)->locale('id')->isoFormat('D MMMM Y');

        $mahasiswaList = $applications->map(function ($item) {
            $u = $item->mahasiswa;
            $nim = $item->nim ?? $u?->npp_nim ?? '-';
            // Resolusi nama prodi dinamis berdasarkan NIM mahasiswa
            $prodi = ProdiService::resolve(null, $nim);

            return [
                'id' => $item->id,
                'nama' => $item->nama ?? $u?->name ?? '-',
                'nim' => $nim,
                'prodi' => $prodi,
                'dosen_pembimbing' => $item->pembimbing?->name ?? '-',
            ];
        })->values()->toArray();

        // Kumpulkan nama prodi unik dari seluruh NIM mahasiswa untuk paragraf pertama surat
        $uniqueProdis = collect($mahasiswaList)
            ->pluck('prodi')
            ->filter()
            ->unique()
            ->values();

        $resolvedProdi = $uniqueProdis->isNotEmpty()
            ? $uniqueProdis->implode(' dan ')
            : ProdiService::resolve(null, $firstNim);

        $verificationUrl = null;
        $verificationToken = null;
        $qrCodeDataUri = null;

        if (! empty($first->nomor_surat)) {
            $cryptoService = app(SuratCryptoService::class);
            $payload = $cryptoService->buildSuratPayload(
                jenis: 'mbkm',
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
            'prodi' => $resolvedProdi,
            'jumlah_mahasiswa' => count($mahasiswaList),
            'mahasiswa_list' => $mahasiswaList,
            'verification_url' => $verificationUrl,
            'verification_token' => $verificationToken,
            'qr_code_data_uri' => $qrCodeDataUri,
        ];
    }
}
