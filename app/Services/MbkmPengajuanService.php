<?php

namespace App\Services;

use App\Models\AnggotaKelompok;
use App\Models\FormMBKM;
use App\Models\JudulProyek;
use App\Models\Kelas;
use App\Models\Kelompok;
use App\Models\LokasiKp;
use App\Models\Matakuliah;
use App\Models\PeriodeAkademik;
use App\Models\PesertaKelas;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MbkmPengajuanService
{
    /**
     * Helper to determine prodi automatically based on the first 3 characters of NIM.
     * E11 = Teknik Elektro
     * E12 = Teknik Industri
     * E13 = Teknik Biomedis
     */
    public function detectProdiFromNim(?string $nim): string
    {
        return ProdiService::resolve(null, $nim);
    }

    /**
     * Data needed for Mahasiswa MBKM application page.
     */
    public function getMahasiswaMbkmData(int $mahasiswaUserId): array
    {
        $user = User::with('mahasiswa')->findOrFail($mahasiswaUserId);
        $nim = $user->npp_nim ?? '';
        $nama = $user->name ?? '';
        $prodi = $this->detectProdiFromNim($nim);

        $activePeriod = PeriodeAkademik::where('is_active', true)->first();

        $periodeOptions = PeriodeAkademik::orderBy('tahun_ajaran', 'desc')
            ->orderBy('semester', 'desc')
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'tahun_ajaran' => $p->tahun_ajaran,
                    'semester' => $p->semester,
                    'is_active' => (bool) $p->is_active,
                    'label' => "{$p->tahun_ajaran} ({$p->semester})" . ($p->is_active ? ' - Aktif' : ''),
                ];
            });

        // Dosen options (Users with role Dosen)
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

        // Lokasi magang / KP options
        $lokasiKpOptions = LokasiKp::orderBy('nama_perusahaan', 'asc')
            ->get()
            ->map(function ($l) {
                return [
                    'id' => $l->id,
                    'nama_perusahaan' => $l->nama_perusahaan,
                    'alamat' => $l->alamat,
                ];
            });

        // MBKM history for this student
        $mbkmHistory = FormMBKM::where('mahasiswa_id', $mahasiswaUserId)
            ->with(['lokasiKp', 'dosenWali', 'pembimbing', 'periode', 'kelompok'])
            ->latest('created_at')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'nim' => $item->nim,
                    'nama' => $item->nama,
                    'prodi' => $item->prodi,
                    'nama_perusahaan' => $item->lokasiKp?->nama_perusahaan ?? '-',
                    'alamat_perusahaan' => $item->lokasiKp?->alamat ?? '-',
                    'dosen_wali_name' => $item->dosenWali?->name ?? '-',
                    'pembimbing_name' => $item->pembimbing?->name ?? '-',
                    'link_berkas_gdrive' => $item->link_berkas_gdrive,
                    'status' => $item->status,
                    'status_label' => str_replace('_', ' ', $item->status),
                    'catatan_dosen_wali' => $item->catatan_dosen_wali,
                    'catatan_koordinator' => $item->catatan_koordinator,
                    'periode_label' => $item->periode ? "{$item->periode->tahun_ajaran} ({$item->periode->semester})" : '-',
                    'nomor_surat' => $item->nomor_surat,
                    'tanggal_penerbitan_surat' => $item->tanggal_penerbitan_surat ? $item->tanggal_penerbitan_surat->format('d M Y') : null,
                    'tanggal_penerbitan_surat_raw' => $item->tanggal_penerbitan_surat ? $item->tanggal_penerbitan_surat->format('Y-m-d') : null,
                    'notified_at' => $item->notified_at ? $item->notified_at->format('d M Y H:i') : null,
                    'status_diterima_perusahaan' => $item->status_diterima_perusahaan,
                    'tanggal_lapor' => $item->tanggal_lapor ? $item->tanggal_lapor->format('d M Y') : null,
                    'tanggal_mulai_aktual' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('d M Y') : null,
                    'tanggal_mulai_aktual_raw' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('Y-m-d') : null,
                    'tanggal_selesai_aktual' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('d M Y') : null,
                    'tanggal_selesai_aktual_raw' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('Y-m-d') : null,
                    'bukti_balasan_perusahaan' => $item->bukti_balasan_perusahaan ? \App\Services\StorageService::url($item->bukti_balasan_perusahaan) : null,
                    'kelompok_id' => $item->kelompok_id,
                    'created_at' => $item->created_at ? $item->created_at->format('d M Y H:i') : '-',
                ];
            });

        $hasActiveSubmission = $mbkmHistory->whereIn('status', [
            'MENUNGGU_DOSEN_WALI',
            'DISETUJUI_DOSEN_WALI',
            'MENUNGGU_KOORDINATOR',
            'MENUNGGU_SEKERTARIAT',
            'SURAT_DITERBITKAN',
            'AKTIF',
        ])->count() > 0;

        $templateFiles = $this->getTemplateFiles();

        return [
            'student_info' => [
                'nim' => $nim,
                'nama' => $nama,
                'prodi' => $prodi,
            ],
            'active_periode' => $activePeriod ? [
                'id' => $activePeriod->id,
                'label' => "{$activePeriod->tahun_ajaran} ({$activePeriod->semester})",
            ] : null,
            'periode_options' => $periodeOptions,
            'dosen_options' => $dosenOptions,
            'lokasi_kp_options' => $lokasiKpOptions,
            'mbkm_history' => $mbkmHistory,
            'has_active_submission' => $hasActiveSubmission,
            'template_files' => $templateFiles,
        ];
    }

    /**
     * Store new MBKM application.
     */
    public function storeMbkmPengajuan(array $validatedData, int $mahasiswaUserId): FormMBKM
    {
        $user = User::findOrFail($mahasiswaUserId);
        $nim = $user->npp_nim ?? '';
        $nama = $user->name ?? '';
        $studentProdi = $user->mahasiswa?->prodi ?? ProdiService::resolveModel(null, $nim);
        $prodi = $studentProdi ? "{$studentProdi->nama} {$studentProdi->jenjang}" : $this->detectProdiFromNim($nim);
        $activePeriod = PeriodeAkademik::where('is_active', true)->first();

        $periodeOptions = PeriodeAkademik::orderBy('tahun_ajaran', 'desc')
            ->orderBy('semester', 'desc')
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'tahun_ajaran' => $p->tahun_ajaran,
                    'semester' => $p->semester,
                    'is_active' => (bool) $p->is_active,
                    'label' => "{$p->tahun_ajaran} ({$p->semester})" . ($p->is_active ? ' - Aktif' : ''),
                ];
            });

        return DB::transaction(function () use ($validatedData, $mahasiswaUserId, $nim, $nama, $prodi, $studentProdi, $activePeriod) {
            // Handle Lokasi
            $lokasiKpId = null;
            if (($validatedData['lokasi_kp_option'] ?? '') === 'new') {
                $newLoks = LokasiKp::create([
                    'nama_perusahaan' => $validatedData['new_nama_perusahaan'],
                    'alamat' => $validatedData['new_alamat_perusahaan'],
                ]);
                $lokasiKpId = $newLoks->id;
            } else {
                $lokasiKpId = (int) $validatedData['lokasi_kp_id'];
            }

            $mbkmMatakuliah = ProdiService::findMatakuliahForProdiByType($studentProdi, 'MBKM');
            $koordinatorUser = ProdiService::resolveActiveKoordinator($studentProdi, $mbkmMatakuliah, 'KOORDINATOR_MBKM');

            return FormMBKM::create([
                'mahasiswa_id' => $mahasiswaUserId,
                'prodi_id' => $studentProdi?->id,
                'nim' => $nim,
                'nama' => $nama,
                'prodi' => $prodi,
                'lokasi_kp_id' => $lokasiKpId,
                'dosen_wali_id' => $validatedData['dosen_wali_id'],
                'koordinator_id' => $koordinatorUser?->id ?? $mbkmMatakuliah?->koordinator_id,
                'periode_id' => $validatedData['periode_id'] ?? $activePeriod?->id,
                'status' => 'MENUNGGU_DOSEN_WALI',
            ]);
        });
    }

    /**
     * Upload / Save Google Drive link after Dosen Wali approval.
     * Allows uploading a missing link on later stages without downgrading status,
     * while locking changes once a link is already stored and the stage has moved on.
     */
    public function uploadLinkDrive(FormMBKM $formMbkm, string $gdriveUrl): FormMBKM
    {
        $allowedStatuses = [
            'DISETUJUI_DOSEN_WALI',
            'MENUNGGU_KOORDINATOR',
            'MENUNGGU_SEKERTARIAT',
            'ONPROCESS',
            'SURAT_DITERBITKAN',
            'MENUNGGU_BALASAN_PERUSAHAAN',
            'AKTIF',
            'DISETUJUI',
        ];

        if (! in_array($formMbkm->status, $allowedStatuses, true)) {
            abort(422, 'Unggah link berkas hanya dapat dilakukan setelah diajukan dan disetujui Dosen Wali.');
        }

        $hasExistingLink = trim((string) $formMbkm->link_berkas_gdrive) !== '';
        $isPastDriveStep = $formMbkm->status !== 'DISETUJUI_DOSEN_WALI';

        if ($isPastDriveStep && $hasExistingLink) {
            abort(422, 'Tautan Google Drive sudah tersimpan dan tahap unggah berkas telah terlewat.');
        }

        $updateData = ['link_berkas_gdrive' => $gdriveUrl];
        if ($formMbkm->status === 'DISETUJUI_DOSEN_WALI') {
            $updateData['status'] = 'MENUNGGU_KOORDINATOR';
        }

        $formMbkm->update($updateData);

        return $formMbkm;
    }

    /**
     * Data needed for printing MBKM form.
     */
    public function getCetakData(FormMBKM $formMbkm): array
    {
        $formMbkm->load(['mahasiswa', 'lokasiKp', 'dosenWali.digitalSign', 'pembimbing.digitalSign', 'periode']);

        $getTtdUrl = function (?User $user) {
            if ($user && $user->digitalSign && $user->digitalSign->signature) {
                return \App\Services\StorageService::url($user->digitalSign->signature);
            }
            return null;
        };

        return [
            'form_mbkm' => [
                'id' => $formMbkm->id,
                'nim' => $formMbkm->nim,
                'nama' => $formMbkm->nama,
                'prodi' => $formMbkm->prodi,
                'nama_perusahaan' => $formMbkm->lokasiKp?->nama_perusahaan ?? '-',
                'alamat_perusahaan' => $formMbkm->lokasiKp?->alamat ?? '-',
                'dosen_wali_name' => $formMbkm->dosenWali?->name ?? '-',
                'dosen_wali_npp' => $formMbkm->dosenWali?->npp_nim ?? '-',
                'dosen_wali_ttd' => $getTtdUrl($formMbkm->dosenWali),
                'pembimbing_name' => $formMbkm->pembimbing?->name ?? '-',
                'pembimbing_npp' => $formMbkm->pembimbing?->npp_nim ?? '-',
                'pembimbing_ttd' => $getTtdUrl($formMbkm->pembimbing),
                'status' => $formMbkm->status,
                'created_at' => $formMbkm->created_at ? $formMbkm->created_at->format('d M Y') : '-',
                'updated_at' => $formMbkm->updated_at ? $formMbkm->updated_at->format('d M Y') : '-',
                'periode_label' => $formMbkm->periode ? "{$formMbkm->periode->tahun_ajaran} ({$formMbkm->periode->semester})" : '-',
            ],
        ];
    }

    /**
     * Submit company acceptance response verification from Mahasiswa.
     */
    public function submitVerifikasiBalasan(FormMBKM $formMbkm, array $validatedData, $file = null): FormMBKM
    {
        return DB::transaction(function () use ($formMbkm, $validatedData, $file) {
            if ($file) {
                $diskName = config('filesystems.default', 'public');
                $path = $file->store('bukti_balasan_mbkm', $diskName);
                $formMbkm->bukti_balasan_perusahaan = $path;
            }

            $statusChoice = $validatedData['status_diterima_perusahaan']; // DITERIMA / DITOLAK

            $formMbkm->status_diterima_perusahaan = $statusChoice;
            $formMbkm->tanggal_lapor = now();
            if (!empty($validatedData['tanggal_mulai_aktual'])) {
                $formMbkm->tanggal_mulai_aktual = $validatedData['tanggal_mulai_aktual'];
            }
            if (!empty($validatedData['tanggal_selesai_aktual'])) {
                $formMbkm->tanggal_selesai_aktual = $validatedData['tanggal_selesai_aktual'];
            }

            if ($statusChoice === 'DITERIMA') {
                $formMbkm->status = 'AKTIF';

                // Automatically create individual class & group for Logbook bimbingan if not created yet
                if (! $formMbkm->kelompok_id) {
                    $dosenId = $formMbkm->pembimbing_id ?? $formMbkm->dosen_wali_id;
                    $studentUser = User::find($formMbkm->mahasiswa_id);

                    // 1. Find or create MBKM Matakuliah
                    $studentProdi = $formMbkm->programStudi ?? $studentUser?->mahasiswa?->prodi ?? ProdiService::resolveModel(null, $formMbkm->nim);
                    $mbkmMatakuliah = ProdiService::findMatakuliahForProdiByType($studentProdi, 'MBKM');

                    if (! $mbkmMatakuliah) {
                        $mbkmMatakuliah = Matakuliah::create([
                            'kode' => 'MBKM01',
                            'nama' => 'Magang MBKM',
                        ]);
                    }

                    // 2. Create individual class
                    $kelas = Kelas::create([
                        'matakuliah_id' => $mbkmMatakuliah->id,
                        'periode_id' => $formMbkm->periode_id,
                        'koordinator_id' => $formMbkm->koordinator_id ?? $dosenId,
                        'dosen_id' => $dosenId,
                        'tipe_kelas' => 'Individu',
                    ]);

                    // 3. Create PesertaKelas
                    PesertaKelas::firstOrCreate([
                        'kelas_id' => $kelas->id,
                        'mahasiswa_id' => $formMbkm->mahasiswa_id,
                    ]);

                    // 4. Create Kelompok
                    $namaMhs = $studentUser?->npp_nim ?? $studentUser?->name ?? 'Mahasiswa';
                    $kelompok = Kelompok::create([
                        'kelas_id' => $kelas->id,
                        'nama_kelompok' => "MBKM - {$namaMhs}",
                    ]);

                    // 5. Create AnggotaKelompok
                    AnggotaKelompok::firstOrCreate([
                        'kelompok_id' => $kelompok->id,
                        'mahasiswa_id' => $formMbkm->mahasiswa_id,
                    ]);

                    // 6. Create JudulProyek
                    $namaPerusahaan = $formMbkm->lokasiKp?->nama_perusahaan ?? 'Perusahaan';
                    JudulProyek::create([
                        'kelompok_id' => $kelompok->id,
                        'judul_proyek' => "Magang MBKM di {$namaPerusahaan}",
                    ]);

                    $formMbkm->kelompok_id = $kelompok->id;
                }
            } else {
                $formMbkm->status = 'DITOLAK';
            }

            $formMbkm->save();

            return $formMbkm;
        });
    }

    /**
     * Get curated MBKM template files available in public/template.
     */
    public function getTemplateFiles(): array
    {
        $catalog = [
            [
                'code' => 'Form MBKM 01',
                'name' => 'Formulir Rekognisi Magang Berdampak',
                'description' => 'Formulir Rekognisi (Form MBKM 01) untuk pengajuan konversi mata kuliah Program Magang Berdampak.',
                'filename' => 'Formulir_Rekognisi_Magang_Berdampak.pdf',
            ],
            [
                'code' => 'Form MBKM 11',
                'name' => 'Formulir Magang Berdampak UDINUS',
                'description' => 'Template paket formulir Program Magang Berdampak UDINUS (termasuk Form MBKM 11 dan kelengkapan berkas).',
                'filename' => 'Formulir_Magang_Berdampak_UDINUS.pdf',
            ],
        ];

        $templateFiles = [];
        foreach ($catalog as $item) {
            $filePath = public_path('template'.DIRECTORY_SEPARATOR.$item['filename']);
            if (is_file($filePath)) {
                $templateFiles[] = [
                    'code' => $item['code'],
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'filename' => $item['filename'],
                    'url' => '/template/'.rawurlencode($item['filename']),
                ];
            }
        }

        return $templateFiles;
    }
}
