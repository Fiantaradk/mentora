<?php

namespace App\Services;

use App\Models\AcademicInfo;
use App\Models\AnggotaKelompok;
use App\Models\FormKP;
use App\Models\JudulProyek;
use App\Models\Kelas;
use App\Models\Kelompok;
use App\Models\KpA2;
use App\Models\LokasiKp;
use App\Models\Matakuliah;
use App\Models\PeriodeAkademik;
use App\Models\PesertaKelas;
use App\Models\User;
use App\Services\TranskripParserService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KpPengajuanService
{
    public function __construct(
        protected MahasiswaEligibilityService $eligibilityService
    ) {}

    /**
     * Get all data required for the Mahasiswa KP Application page.
     */
    public function getMahasiswaKpData(int $mahasiswaUserId): array
    {
        $activePeriod = PeriodeAkademik::where('is_active', true)->first();
        $eligibility = $this->eligibilityService->checkEligibility($mahasiswaUserId);

        // Fetch Dosen options (dosen_wali)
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

        // Default Dosen Wali if assigned in Mahasiswa table
        $user = User::find($mahasiswaUserId);
        $defaultDosenWaliId = $user?->mahasiswa?->pembimbing_id;
        $studentProdi = $user?->mahasiswa?->prodi ?? ProdiService::resolveModel(null, $user?->npp_nim);

        // Available periods dropdown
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

        // Lokasi KP options
        $lokasiKpOptions = LokasiKp::orderBy('nama_perusahaan', 'asc')
            ->get()
            ->map(function ($loc) {
                return [
                    'id' => $loc->id,
                    'nama_perusahaan' => $loc->nama_perusahaan,
                    'alamat' => $loc->alamat,
                ];
            });

        // Matakuliah for KP
        $kpMatakuliah = ProdiService::findMatakuliahForProdiByType($studentProdi, 'KP')
            ?? Matakuliah::first();

        // Submitted KP Applications history
        $kpHistory = FormKP::where('mahasiswa_id', $mahasiswaUserId)
            ->with(['matakuliah', 'periode', 'lokasiKp', 'dosenWali', 'kpA2s'])
            ->latest('created_at')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'matakuliah_kode' => $item->matakuliah?->kode ?? '-',
                    'matakuliah_nama' => $item->matakuliah?->nama ?? 'Kerja Praktek',
                    'periode_label' => $item->periode ? "{$item->periode->tahun_ajaran} ({$item->periode->semester})" : '-',
                    'dosen_wali_name' => $item->dosenWali?->name ?? '-',
                    'nama_perusahaan' => $item->lokasiKp?->nama_perusahaan ?? '-',
                    'alamat_perusahaan' => $item->lokasiKp?->alamat ?? '-',
                    'rencana_topik' => $item->rencana_topik,
                    'rencana_tgl_mulai' => $item->rencana_tgl_mulai ? $item->rencana_tgl_mulai->format('d M Y') : '-',
                    'rencana_tgl_selesai' => $item->rencana_tgl_selesai ? $item->rencana_tgl_selesai->format('d M Y') : '-',
                    'contact_person' => $item->contact_person ?? '-',
                    'nomor_surat' => $item->nomor_surat,
                    'tanggal_penerbitan_surat' => $item->tanggal_penerbitan_surat ? $item->tanggal_penerbitan_surat->format('d M Y') : null,
                    'notified_at' => $item->notified_at ? $item->notified_at->format('d M Y H:i') : null,
                    'status_diterima_perusahaan' => $item->status_diterima_perusahaan,
                    'tanggal_lapor' => $item->tanggal_lapor ? $item->tanggal_lapor->format('d M Y') : null,
                    'tanggal_mulai_aktual' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('d M Y') : null,
                    'tanggal_mulai_aktual_raw' => $item->tanggal_mulai_aktual ? $item->tanggal_mulai_aktual->format('Y-m-d') : null,
                    'tanggal_selesai_aktual' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('d M Y') : null,
                    'tanggal_selesai_aktual_raw' => $item->tanggal_selesai_aktual ? $item->tanggal_selesai_aktual->format('Y-m-d') : null,
                    'bukti_balasan_perusahaan' => $item->bukti_balasan_perusahaan ? StorageService::url($item->bukti_balasan_perusahaan) : null,
                    'status' => $item->status,
                    'jenis_kp' => $item->jenis_kp ?? 'KP',
                    'jenis_kp_label' => ($item->jenis_kp === 'PRA_KP') ? 'Pra KP (Semester 5)' : 'Kerja Praktik (Semester ≥ 6)',
                    'transkrip_nilai' => $item->transkrip_nilai,
                    'transkrip_data' => $item->transkrip_data,
                    'status_label' => match (strtoupper($item->status ?? '')) {
                        'ONPROCESS' => 'ON PROCESS',
                        'SURAT_DITERBITKAN' => 'SURAT DITERBITKAN',
                        'MENUNGGU_SEKERTARIAT' => 'MENUNGGU SEKRETARIAT',
                        'MENUNGGU_BALASAN_PERUSAHAAN' => 'MENUNGGU BALASAN PERUSAHAAN',
                        default => str_replace('_', ' ', $item->status ?? ''),
                    },
                    'kp_a2_list' => $item->kpA2s->map(fn ($a2) => [
                        'id' => $a2->id,
                        'nama_mk' => $a2->nama_mk,
                        'kelompok' => $a2->kelompok,
                        'nama_dosen' => $a2->nama_dosen,
                    ]),
                    'created_at' => $item->created_at ? $item->created_at->format('d M Y H:i') : '-',
                ];
            });

        $hasActiveForm = FormKP::where('mahasiswa_id', $mahasiswaUserId)
            ->whereNotIn('status', ['DITOLAK'])
            ->where(function ($q) {
                $q->whereNull('status_diterima_perusahaan')
                  ->orWhere('status_diterima_perusahaan', '!=', 'DITOLAK');
            })
            ->exists();

        return [
            'active_periode' => $activePeriod ? [
                'id' => $activePeriod->id,
                'tahun_ajaran' => $activePeriod->tahun_ajaran,
                'semester' => $activePeriod->semester,
                'label' => "{$activePeriod->tahun_ajaran} ({$activePeriod->semester})",
            ] : null,
            'periode_options' => $periodeOptions,
            'dosen_options' => $dosenOptions,
            'default_dosen_wali_id' => $defaultDosenWaliId,
            'lokasi_kp_options' => $lokasiKpOptions,
            'matakuliah' => $kpMatakuliah ? [
                'id' => $kpMatakuliah->id,
                'kode' => $kpMatakuliah->kode,
                'nama' => $kpMatakuliah->nama,
            ] : null,
            'eligibility' => $eligibility,
            'kp_history' => $kpHistory,
            'has_active_form' => $hasActiveForm,
        ];
    }

    /**
     * Store new KP Application (FormKP) with Transcript upload & auto-parsing.
     */
    public function storeKpPengajuan(array $validatedData, int $mahasiswaUserId, $transkripFile = null): FormKP
    {
        $user = User::findOrFail($mahasiswaUserId);
        $academicInfo = $user->mahasiswa?->academicInfo;

        return DB::transaction(function () use ($user, $validatedData, $mahasiswaUserId, $academicInfo, $transkripFile) {
            // 1. Process Transcript PDF upload & auto-parsing
            $transkripPath = null;
            $transkripData = null;
            if ($transkripFile) {
                $transkripPath = $transkripFile->store('transkrip_kp_temp', 'public');
                $fullPath = storage_path('app/public/' . $transkripPath);
                $transkripData = TranskripParserService::parse($fullPath);
            }

            // 2. Handle Lokasi KP
            $lokasiKpId = null;
            if ($validatedData['lokasi_kp_option'] === 'new') {
                $newLoks = LokasiKp::create([
                    'nama_perusahaan' => $validatedData['new_nama_perusahaan'],
                    'alamat' => $validatedData['new_alamat_perusahaan'],
                ]);
                $lokasiKpId = $newLoks->id;
            } else {
                $lokasiKpId = (int) $validatedData['lokasi_kp_id'];
            }

            // 3. Find KP Matakuliah & Resolve Prodi & Koordinator
            $studentProdi = $user->mahasiswa?->prodi ?? ProdiService::resolveModel(null, $user->npp_nim);
            $prodiId = $studentProdi?->id;

            $matakuliah = ProdiService::findMatakuliahForProdiByType($studentProdi, 'KP')
                ?? Matakuliah::firstOrFail();

            // Lookup active Koordinator for this (prodi, matakuliah) in user_prodi
            $koordinatorUser = ProdiService::resolveActiveKoordinator($studentProdi, $matakuliah, 'KOORDINATOR_KP');

            $koordinatorId = $koordinatorUser?->id
                ?? $matakuliah->koordinator_id;

            // SKS & IPK priority: dari hasil ekstraksi transkrip, fallback ke AcademicInfo
            $extractedSks = $transkripData['sks'] ?? null;
            $extractedIpk = $transkripData['ipk'] ?? null;

            // 4. Create FormKP
            $formKp = FormKP::create([
                'mahasiswa_id' => $mahasiswaUserId,
                'prodi_id' => $prodiId,
                'matakuliah_id' => $matakuliah->id,
                'koordinator_id' => $koordinatorId,
                'periode_id' => $validatedData['periode_id'],
                'jenis_kp' => $validatedData['jenis_kp'] ?? 'KP',
                'transkrip_nilai' => $transkripPath,
                'transkrip_data' => $transkripData,
                'sks_snapshot' => $extractedSks ?? ($academicInfo?->sks ?? 0),
                'ipk' => $extractedIpk ?? ($academicInfo?->ipk ?? 0.00),
                'lokasi_kp_id' => $lokasiKpId,
                'rencana_topik' => $validatedData['rencana_topik'],
                'rencana_tgl_mulai' => $validatedData['rencana_tgl_mulai'],
                'rencana_tgl_selesai' => $validatedData['rencana_tgl_selesai'],
                'dosen_wali_id' => $validatedData['dosen_wali_id'],
                'contact_person' => $validatedData['contact_person'],
                'status' => 'MENUNGGU_DOSEN_WALI',
            ]);

            return $formKp;
        });
    }

    /**
     * Submit company acceptance response verification from Mahasiswa.
     */
    public function submitVerifikasiBalasan(FormKP $formKp, array $validatedData, $file = null): FormKP
    {
        return DB::transaction(function () use ($formKp, $validatedData, $file) {
            if ($file) {
                $diskName = config('filesystems.default', 'public');
                $path = $file->store('bukti_balasan_kp', $diskName);
                $formKp->bukti_balasan_perusahaan = $path;
            }

            $statusChoice = $validatedData['status_diterima_perusahaan']; // DITERIMA / DITOLAK

            $formKp->status_diterima_perusahaan = $statusChoice;
            $formKp->tanggal_lapor = now();
            $formKp->tanggal_mulai_aktual = $validatedData['tanggal_mulai_aktual'];
            $formKp->tanggal_selesai_aktual = $validatedData['tanggal_selesai_aktual'];

            if ($statusChoice === 'DITERIMA') {
                $formKp->status = 'AKTIF';

                // Automatically create individual class & group for Logbook bimbingan if not created yet
                if (! $formKp->kelompok_id) {
                    $dosenId = $formKp->pembimbing_id ?? $formKp->dosen_wali_id;
                    $studentUser = User::find($formKp->mahasiswa_id);

                    // 1. Create individual class
                    $kelas = Kelas::create([
                        'matakuliah_id' => $formKp->matakuliah_id,
                        'periode_id' => $formKp->periode_id,
                        'koordinator_id' => $formKp->koordinator_id ?? $dosenId,
                        'dosen_id' => $dosenId,
                        'tipe_kelas' => 'Individu',
                    ]);

                    // 2. Create PesertaKelas
                    PesertaKelas::firstOrCreate([
                        'kelas_id' => $kelas->id,
                        'mahasiswa_id' => $formKp->mahasiswa_id,
                    ]);

                    // 3. Create Kelompok
                    $namaMhs = $studentUser?->npp_nim ?? $studentUser?->name ?? 'Mahasiswa';
                    $kelompok = Kelompok::create([
                        'kelas_id' => $kelas->id,
                        'nama_kelompok' => "KP - {$namaMhs}",
                    ]);

                    // 4. Create AnggotaKelompok
                    AnggotaKelompok::firstOrCreate([
                        'kelompok_id' => $kelompok->id,
                        'mahasiswa_id' => $formKp->mahasiswa_id,
                    ]);

                    // 5. Create JudulProyek
                    JudulProyek::create([
                        'kelompok_id' => $kelompok->id,
                        'judul_proyek' => $formKp->rencana_topik,
                    ]);

                    $formKp->kelompok_id = $kelompok->id;
                }
            } else {
                $formKp->status = 'DITOLAK';
            }

            $formKp->save();

            return $formKp;
        });
    }

    /**
     * Get print data for KP-A1 form.
     */
    public function getKpa1PrintData(FormKP $formKp): array
    {
        $formKp->load([
            'mahasiswa.digitalSign',
            'mahasiswa.mahasiswa.academicInfo',
            'periode',
            'lokasiKp',
            'dosenWali.digitalSign',
            'pembimbing.digitalSign',
            'koordinator.digitalSign',
            'admin.digitalSign',
        ]);

        $studentUser = $formKp->mahasiswa;
        $mhsProfile = $studentUser?->mahasiswa;
        $academicInfo = $mhsProfile?->academicInfo;

        $koordinatorUser = $formKp->koordinator ?? User::whereHas('roles', fn ($q) => $q->where('name', 'Koordinator'))->with('digitalSign')->first();
        $dosbingUser = $formKp->pembimbing ?? $formKp->dosenWali;
        $adminUser = $formKp->admin ?? User::whereHas('roles', fn ($q) => $q->where('name', 'Admin'))->with('digitalSign')->first();

        $getTtdUrl = function (?User $user) {
            if ($user && $user->digitalSign && $user->digitalSign->signature) {
                return \App\Services\StorageService::url($user->digitalSign->signature);
            }
            return null;
        };

        return [
            'pengajuan' => [
                'id' => $formKp->id,
                'nama_mahasiswa' => $studentUser?->name ?? '',
                'npp_nim' => $studentUser?->npp_nim ?? '-',
                'mhs_id' => $studentUser?->npp_nim ?? '-',
                'semester_periode' => $formKp->periode?->semester ?? null,
                'tahun_ajaran_periode' => $formKp->periode?->tahun_ajaran ?? null,
                'nama_dosbing' => $dosbingUser?->name ?? '-',
                'nama_perusahaan' => $formKp->lokasiKp?->nama_perusahaan ?? '-',
                'rencana_topik' => $formKp->rencana_topik,
                'rencana_tgl_mulai' => $formKp->rencana_tgl_mulai ? $formKp->rencana_tgl_mulai->format('Y-m-d') : null,
                'rencana_tgl_selesai' => $formKp->rencana_tgl_selesai ? $formKp->rencana_tgl_selesai->format('Y-m-d') : null,
                'no_surat_permohonan' => $formKp->nomor_surat,
            ],
            'mahasiswa' => [
                'semester' => $academicInfo?->semester ?? 6,
                'total_sks' => $academicInfo?->sks ?? 0,
                'ipk' => $academicInfo?->ipk ?? 0.00,
                'status_lulus_statistik' => $academicInfo?->lulus_statistika ? 1 : 0,
                'status_ambil_metopel' => $academicInfo?->ambil_metopel ? 1 : 0,
                'no_telp' => $mhsProfile?->no_hp ?? '-',
                'email' => $studentUser?->email ?? '-',
            ],
            'signatures' => [
                'ttd_doswali' => $getTtdUrl($formKp->dosenWali),
                'ttd_koordinator' => $getTtdUrl($koordinatorUser),
                'ttd_dosbing' => $getTtdUrl($dosbingUser),
                'ttd_sekretariat' => $getTtdUrl($adminUser),
                'ttd_mhs' => $getTtdUrl($studentUser),
            ],
        ];
    }

    /**
     * Get print data for KP-A2 form.
     */
    public function getKpa2PrintData(FormKP $formKp): array
    {
        $formKp->load([
            'mahasiswa.digitalSign',
            'matakuliah',
            'lokasiKp',
            'kpA2s',
            'koordinator.digitalSign',
        ]);

        $studentUser = $formKp->mahasiswa;
        $studentProdi = $formKp->prodi ?? $studentUser?->mahasiswa?->prodi;
        $koordinatorUser = $formKp->koordinator
            ?? ProdiService::resolveActiveKoordinator($studentProdi, $formKp->matakuliah, 'KOORDINATOR_KP')
            ?? User::whereHas('roles', fn ($q) => $q->where('name', 'Koordinator'))->with('digitalSign')->first();

        $getTtdUrl = function (?User $user) {
            if ($user && $user->digitalSign && $user->digitalSign->signature) {
                return \App\Services\StorageService::url($user->digitalSign->signature);
            }
            return null;
        };

        return [
            'pengajuan' => [
                'id' => $formKp->id,
                'nama_mahasiswa' => $studentUser?->name ?? '',
                'nim_mahasiswa' => $studentUser?->npp_nim ?? '-',
                'prodi' => $studentProdi ? "{$studentProdi->nama} {$studentProdi->jenjang}" : ProdiService::resolve(null, $studentUser?->npp_nim),
                'nama_perusahaan' => $formKp->lokasiKp?->nama_perusahaan ?? '-',
                'tgl_mulai_aktual' => $formKp->tanggal_mulai_aktual ? $formKp->tanggal_mulai_aktual->format('Y-m-d') : null,
                'tgl_selesai_aktual' => $formKp->tanggal_selesai_aktual ? $formKp->tanggal_selesai_aktual->format('Y-m-d') : null,
                'rencana_tgl_mulai' => $formKp->rencana_tgl_mulai ? $formKp->rencana_tgl_mulai->format('Y-m-d') : null,
                'rencana_tgl_selesai' => $formKp->rencana_tgl_selesai ? $formKp->rencana_tgl_selesai->format('Y-m-d') : null,
            ],
            'kp_a2_list' => $formKp->kpA2s->map(fn ($a2) => [
                'id' => $a2->id,
                'nama_mk' => $a2->nama_mk,
                'kelompok' => $a2->kelompok,
                'nama_dosen' => $a2->nama_dosen,
            ]),
            'koordinator_name' => $koordinatorUser?->name ?? 'Koordinator Program Studi',
            'signatures' => [
                'ttd_koordinator' => $getTtdUrl($koordinatorUser),
                'ttd_mhs' => $getTtdUrl($studentUser),
            ],
        ];
    }

    /**
     * Store new KpA2 course item.
     */
    public function storeKpA2(FormKP $formKp, array $validatedData): KpA2
    {
        return KpA2::create([
            'form_kp_id' => $formKp->id,
            'nama_mk' => $validatedData['nama_mk'],
            'kelompok' => $validatedData['kelompok'],
            'nama_dosen' => $validatedData['nama_dosen'],
        ]);
    }

    /**
     * Delete KpA2 course item.
     */
    public function destroyKpA2(KpA2 $kpA2): void
    {
        $kpA2->delete();
    }
}

