<?php

namespace App\Services;

use App\Models\AnggotaKelompok;
use App\Models\BerkasUjian;
use App\Models\JadwalUjiKelayakan;
use App\Models\JudulProyek;
use App\Models\Kelompok;
use App\Models\KomponenBimbingan;
use App\Models\KomponenKelayakan;
use App\Models\Logbook;
use App\Models\LogbookReview;
use App\Models\PesertaKelas;
use App\Models\User;

class LogbookService
{
    /**
     * Get all logbook data for the logged in student (supports multi-groups).
     */
    public function getMahasiswaLogbookData(int $mahasiswaUserId, ?int $selectedKelompokId = null): array
    {
        $allMemberships = AnggotaKelompok::where('mahasiswa_id', $mahasiswaUserId)
            ->whereHas('kelompok.kelas.periode', fn ($q) => $q->where('is_active', true))
            ->with(['kelompok.kelas.matakuliah', 'kelompok.kelas.dosen', 'kelompok.anggotaKelompok.mahasiswa'])
            ->get();

        if ($allMemberships->isEmpty()) {
            return [
                'has_kelompok' => false,
                'user_kelompoks' => [],
                'selected_kelompok_id' => null,
                'kelompok' => null,
                'komponen_options' => [],
                'logbook_history' => [],
                'can_print' => false,
            ];
        }

        // List of all groups student belongs to
        $userKelompoks = $allMemberships->map(function ($ak) {
            $k = $ak->kelompok;
            $mk = $k?->kelas?->matakuliah;

            return [
                'id' => $k->id,
                'nama_kelompok' => $k->nama_kelompok,
                'matakuliah_kode' => $mk?->kode ?? '-',
                'matakuliah_nama' => $mk?->nama ?? '-',
                'label' => "{$mk?->kode} - {$mk?->nama} ({$k->nama_kelompok})",
            ];
        })->values()->toArray();

        // Determine active selected kelompok_id
        $validKelompokIds = collect($userKelompoks)->pluck('id')->toArray();

        if ($selectedKelompokId && in_array($selectedKelompokId, $validKelompokIds)) {
            $activeKelompokId = $selectedKelompokId;
        } else {
            $activeKelompokId = $validKelompokIds[0];
        }

        $activeMembership = $allMemberships->firstWhere('kelompok_id', $activeKelompokId);
        $kelompok = $activeMembership->kelompok;
        $kelas = $kelompok->kelas;
        $matakuliah = $kelas?->matakuliah;
        $dosen = $kelas?->dosen;

        // Active group members list
        $anggotaList = $kelompok->anggotaKelompok->map(function ($ak) {
            $user = $ak->mahasiswa;

            return [
                'id' => $user?->id,
                'name' => $user?->name ?? '-',
                'npp_nim' => $user?->npp_nim ?? '-',
                'email' => $user?->email ?? '-',
            ];
        });

        // Fetch guidance components for active group course ordered by urutan ASC
        $komponenList = KomponenBimbingan::where('matakuliah_id', $matakuliah?->id)
            ->orderBy('urutan', 'asc')
            ->get();

        // Fetch logbook history for active group (only for logged-in student)
        $logbookHistory = Logbook::where('kelompok_id', $kelompok->id)
            ->where('mahasiswa_id', $mahasiswaUserId)
            ->with(['mahasiswa', 'bimbingan', 'reviews.dosen'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Determine status per bimbingan_id for active student
        $statusMap = [];
        foreach ($komponenList as $komponen) {
            $logsForKomponen = $logbookHistory->where('bimbingan_id', $komponen->id);

            if ($logsForKomponen->isEmpty()) {
                $statusMap[$komponen->id] = [
                    'status' => 'unsubmitted',
                    'label' => 'Belum Diisi',
                    'is_disabled' => false,
                ];
            } else {
                $hasApproved = $logsForKomponen->contains(function ($log) {
                    $latest = $log->reviews->first();

                    return $latest && $latest->status === 'diterima';
                });

                if ($hasApproved) {
                    $statusMap[$komponen->id] = [
                        'status' => 'diterima',
                        'label' => 'Disetujui Dosen',
                        'is_disabled' => true,
                    ];
                } else {
                    $latestLog = $logsForKomponen->first();
                    $latestReview = $latestLog?->reviews->first();
                    $latestStatus = $latestReview ? $latestReview->status : 'pending';

                    if ($latestStatus === 'pending') {
                        $statusMap[$komponen->id] = [
                            'status' => 'pending',
                            'label' => 'Pending Review Dosen',
                            'is_disabled' => true,
                        ];
                    } elseif ($latestStatus === 'revisi') {
                        $statusMap[$komponen->id] = [
                            'status' => 'revisi',
                            'label' => 'Perlu Perbaikan (Revisi)',
                            'is_disabled' => false,
                            'catatan_revisi' => $latestReview?->catatan,
                        ];
                    } else {
                        $statusMap[$komponen->id] = [
                            'status' => 'unsubmitted',
                            'label' => 'Belum Diisi',
                            'is_disabled' => false,
                        ];
                    }
                }
            }
        }

        // Format dropdown options for frontend
        $komponenOptions = $komponenList->map(function ($komp) use ($statusMap) {
            $info = $statusMap[$komp->id] ?? [
                'status' => 'unsubmitted',
                'label' => 'Belum Diisi',
                'is_disabled' => false,
            ];

            return [
                'id' => $komp->id,
                'komponen' => $komp->komponen,
                'urutan' => $komp->urutan,
                'status' => $info['status'],
                'status_label' => $info['label'],
                'is_disabled' => $info['is_disabled'],
                'catatan_revisi' => $info['catatan_revisi'] ?? null,
            ];
        });

        // Format logbook history for active group
        $formattedHistory = $logbookHistory->map(function ($log) {
            $latestReview = $log->reviews->first();

            return [
                'id' => $log->id,
                'bimbingan_komponen' => $log->bimbingan?->komponen ?? '-',
                'bimbingan_urutan' => $log->bimbingan?->urutan ?? 0,
                'mahasiswa_name' => $log->mahasiswa?->name ?? '-',
                'mahasiswa_nim' => $log->mahasiswa?->npp_nim ?? '-',
                'deskripsi' => $log->deskripsi,
                'link_drive' => $log->link_drive,
                'created_at' => $log->created_at ? $log->created_at->format('d M Y H:i') : '-',
                'status' => $latestReview ? $latestReview->status : 'pending',
                'catatan' => $latestReview?->catatan ?? null,
                'dosen_name' => $latestReview?->dosen?->name ?? '-',
                'reviewed_at' => $latestReview?->updated_at ? $latestReview->updated_at->format('d M Y H:i') : null,
            ];
        });

        $kelompok->load('judul');

        $peserta = PesertaKelas::where('mahasiswa_id', $mahasiswaUserId)
            ->where('kelas_id', $kelompok->kelas_id)
            ->with('berkasUjian')
            ->first();

        $berkas = $peserta?->berkasUjian;

        $kelompokInfo = [
            'id' => $kelompok->id,
            'nama_kelompok' => $kelompok->nama_kelompok,
            'judul_proyek' => $kelompok->judul?->judul_proyek ?? null,
            'matakuliah_kode' => $matakuliah?->kode ?? '-',
            'matakuliah_nama' => $matakuliah?->nama ?? '-',
            'dosen_name' => $dosen?->name ?? '-',
            'anggota' => $anggotaList,
        ];

        $canPrint = $this->canPrintLogbook($kelompok->id, $mahasiswaUserId);

        // Fetch Uji Kelayakan info for this kelompok
        $ujiKelayakanJadwal = JadwalUjiKelayakan::where('kelompok_id', $kelompok->id)
            ->with(['ketuaPenguji', 'timPenguji.dosen', 'penilaian.komponenKelayakan', 'penilaian.dosen'])
            ->latest('tanggal_uji')
            ->first();

        $ujiKelayakanInfo = null;
        if ($ujiKelayakanJadwal) {
            $komponenKelayakanList = KomponenKelayakan::where('matakuliah_id', $matakuliah?->id)
                ->with(['subKomponenKelayakan' => function ($q) {
                    $q->orderBy('urutan', 'asc');
                }])
                ->orderBy('urutan', 'asc')
                ->get();

            $evaluationsBySub = $ujiKelayakanJadwal->penilaian
                ->whereNotNull('sub_komponen_kelayakan_id')
                ->groupBy('sub_komponen_kelayakan_id');

            $evaluationsByKomponen = $ujiKelayakanJadwal->penilaian
                ->whereNull('sub_komponen_kelayakan_id')
                ->groupBy('komponen_kelayakan_id');

            $komponenBreakdown = $komponenKelayakanList->map(function ($komp) use ($evaluationsBySub, $evaluationsByKomponen) {
                $subs = $komp->subKomponenKelayakan->map(function ($sub) use ($evaluationsBySub) {
                    $evals = $evaluationsBySub->get($sub->id, collect([]));

                    return [
                        'id' => $sub->id,
                        'sub_komponen' => $sub->sub_komponen,
                        'is_kritis' => (bool) $sub->is_kritis,
                        'evaluasi_dosen' => $evals->map(fn ($e) => [
                            'dosen_name' => $e->dosen?->name ?? '-',
                            'hasil_penilaian' => $e->hasil_penilaian,
                            'is_layak' => (bool) $e->is_layak,
                            'catatan' => $e->catatan,
                        ])->values()->all(),
                    ];
                })->values()->all();

                $legacyEvals = $evaluationsByKomponen->get($komp->id, collect([]));

                return [
                    'id' => $komp->id,
                    'komponen' => $komp->komponen,
                    'subs' => $subs,
                    'evaluasi_dosen' => $legacyEvals->map(fn ($e) => [
                        'dosen_name' => $e->dosen?->name ?? '-',
                        'hasil_penilaian' => $e->hasil_penilaian,
                        'is_layak' => (bool) $e->is_layak,
                        'catatan' => $e->catatan,
                    ])->values()->all(),
                ];
            })->values()->all();

            $ujiKelayakanInfo = [
                'id' => $ujiKelayakanJadwal->id,
                'tanggal_uji' => $ujiKelayakanJadwal->tanggal_uji,
                'jam_mulai' => $ujiKelayakanJadwal->jam_mulai,
                'jam_selesai' => $ujiKelayakanJadwal->jam_selesai,
                'ruang' => $ujiKelayakanJadwal->ruang,
                'ketua_penguji_name' => $ujiKelayakanJadwal->ketuaPenguji?->name ?? '-',
                'tim_penguji' => $ujiKelayakanJadwal->timPenguji->map(fn ($tp) => [
                    'name' => $tp->dosen?->name ?? '-',
                    'peran' => $tp->peran,
                ])->values()->all(),
                'status_final' => $ujiKelayakanJadwal->status_final,
                'catatan_final' => $ujiKelayakanJadwal->catatan_final,
                'revisi_wajib' => $ujiKelayakanJadwal->revisi_wajib,
                'batas_penyelesaian' => $ujiKelayakanJadwal->batas_penyelesaian ? $ujiKelayakanJadwal->batas_penyelesaian->format('d M Y') : null,
                'decided_at' => $ujiKelayakanJadwal->decided_at ? $ujiKelayakanJadwal->decided_at->format('d M Y H:i') : null,
                'komponen_breakdown' => $komponenBreakdown,
            ];
        }

        return [
            'has_kelompok' => true,
            'user_kelompoks' => $userKelompoks,
            'selected_kelompok_id' => $activeKelompokId,
            'kelompok' => $kelompokInfo,
            'komponen_options' => $komponenOptions,
            'logbook_history' => $formattedHistory,
            'can_print' => $canPrint,
            'berkas_ujian' => $berkas ? [
                'id' => $berkas->id,
                'link_berkas' => $berkas->link_berkas,
                'status' => $berkas->status,
                'catatan' => $berkas->catatan,
                'updated_at' => $berkas->updated_at ? $berkas->updated_at->format('d M Y H:i') : null,
            ] : null,
            'uji_kelayakan_info' => $ujiKelayakanInfo,
        ];
    }

    /**
     * Check if all logbook components for a student in a group have been approved by lecturer.
     */
    public function canPrintLogbook(int $kelompokId, int $mahasiswaId): bool
    {
        $kelompok = Kelompok::with(['kelas.matakuliah'])->find($kelompokId);
        if (! $kelompok || ! $kelompok->kelas || ! $kelompok->kelas->matakuliah) {
            return false;
        }

        $komponenList = KomponenBimbingan::where('matakuliah_id', $kelompok->kelas->matakuliah->id)->get();
        if ($komponenList->isEmpty()) {
            return false;
        }

        $logbooks = Logbook::where('kelompok_id', $kelompokId)
            ->where('mahasiswa_id', $mahasiswaId)
            ->with('reviews')
            ->get();

        foreach ($komponenList as $komponen) {
            $hasApproved = $logbooks->where('bimbingan_id', $komponen->id)->contains(function ($log) {
                $latest = $log->reviews->first();

                return $latest && $latest->status === 'diterima';
            });

            if (! $hasApproved) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get complete printable data for guidance logbook.
     */
    public function getLogbookPrintData(int $kelompokId, int $mahasiswaId, int $requestingUserId, string $role): array
    {
        if ($role === 'Mahasiswa' && $requestingUserId !== $mahasiswaId) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak logbook ini.');
        }

        $kelompok = Kelompok::with([
            'kelas.matakuliah',
            'kelas.dosen.digitalSign',
            'anggotaKelompok.mahasiswa',
            'judul',
        ])->findOrFail($kelompokId);

        if ($role === 'Mahasiswa') {
            $isMember = $kelompok->anggotaKelompok->pluck('mahasiswa_id')->contains($mahasiswaId);
            if (! $isMember) {
                abort(403, 'Anda tidak terdaftar dalam kelompok ini.');
            }
        } elseif ($role === 'Dosen') {
            if ((int) $kelompok->kelas?->dosen_id !== $requestingUserId) {
                abort(403, 'Anda tidak memiliki akses untuk mencetak logbook kelas ini.');
            }
        }

        if (! $this->canPrintLogbook($kelompokId, $mahasiswaId)) {
            abort(403, 'Logbook belum dapat dicetak karena belum semua komponen bimbingan disetujui oleh Dosen.');
        }

        $studentUser = User::findOrFail($mahasiswaId);
        $matakuliah = $kelompok->kelas?->matakuliah;
        $dosenUser = $kelompok->kelas?->dosen;

        $logbooks = Logbook::where('kelompok_id', $kelompokId)
            ->where('mahasiswa_id', $mahasiswaId)
            ->with(['bimbingan', 'reviews.dosen'])
            ->orderBy('created_at', 'asc')
            ->get();

        $formattedEntries = $logbooks->map(function ($log, $index) {
            $latestReview = $log->reviews->first();

            return [
                'no' => $index + 1,
                'tanggal' => $log->created_at ? $log->created_at->format('d/m/Y') : '-',
                'materi' => $log->bimbingan?->komponen ?? '-',
                'keterangan' => $log->deskripsi,
                'catatan_dosen' => $latestReview?->catatan ?? '-',
                'status' => $latestReview ? $latestReview->status : 'pending',
            ];
        });

        $signatureUrl = null;
        if ($dosenUser?->digitalSign?->signature) {
            $signatureUrl = \App\Services\StorageService::url($dosenUser->digitalSign->signature);
        }

        return [
            'institution_header' => [
                'line1' => 'FAKULTAS TEKNOLOGI CERDAS',
                'line2' => 'UNIVERSITAS DIAN NUSWANTORO',
            ],
            'title' => 'LEMBAR BIMBINGAN',
            'subtitle' => strtoupper($matakuliah?->nama ?? ''),
            'kode_form' => (str_contains(strtolower($matakuliah?->nama ?? ''), 'kerja prak') || str_contains(strtolower($matakuliah?->kode ?? ''), 'kp')) ? 'KP-B3' : null,
            'student' => [
                'name' => strtoupper($studentUser->name),
                'nim' => $studentUser->npp_nim ?? '-',
                'prodi' => ProdiService::resolve($matakuliah?->kode, $studentUser->npp_nim),
                'judul_proyek' => $kelompok->judul?->judul_proyek ?? $kelompok->nama_kelompok,
            ],
            'dosen' => [
                'name' => $dosenUser?->name ?? '-',
                'npp_nim' => $dosenUser?->npp_nim ?? '-',
                'signature_url' => $signatureUrl,
            ],
            'entries' => $formattedEntries,
            'print_date' => now()->translatedFormat('d F Y'),
        ];
    }

    /**
     * Store a new guidance logbook entry for the specified group.
     */
    public function storeLogbook(array $data, int $mahasiswaUserId): Logbook
    {
        $kelompokId = (int) $data['kelompok_id'];

        // Verify student belongs to this kelompok_id
        $isMember = AnggotaKelompok::where('mahasiswa_id', $mahasiswaUserId)
            ->where('kelompok_id', $kelompokId)
            ->exists();

        if (! $isMember) {
            abort(403, 'Anda tidak terdaftar dalam kelompok ini.');
        }

        $bimbinganId = (int) $data['bimbingan_id'];

        // Verify component status for this student in this group
        $existingLogs = Logbook::where('kelompok_id', $kelompokId)
            ->where('bimbingan_id', $bimbinganId)
            ->where('mahasiswa_id', $mahasiswaUserId)
            ->with('reviews')
            ->get();

        foreach ($existingLogs as $log) {
            $latest = $log->reviews->first();
            $status = $latest ? $latest->status : 'pending';

            if ($status === 'pending') {
                abort(422, 'Pengajuan bimbingan untuk komponen ini masih menunggu review dari Dosen.');
            }
            if ($status === 'diterima') {
                abort(422, 'Pengajuan bimbingan untuk komponen ini sudah disetujui oleh Dosen.');
            }
        }

        $anggota = AnggotaKelompok::where('mahasiswa_id', $mahasiswaUserId)
            ->where('kelompok_id', $kelompokId)
            ->with('kelompok.kelas')
            ->first();

        $dosenId = $anggota?->kelompok?->kelas?->dosen_id;

        $logbook = Logbook::create([
            'kelompok_id' => $kelompokId,
            'bimbingan_id' => $bimbinganId,
            'mahasiswa_id' => $mahasiswaUserId,
            'deskripsi' => $data['deskripsi'],
            'link_drive' => $data['link_drive'],
        ]);

        LogbookReview::create([
            'logbook_id' => $logbook->id,
            'dosen_id' => $dosenId,
            'status' => 'pending',
            'catatan' => null,
        ]);

        return $logbook;
    }

    /**
     * Store or update project title for a group.
     */
    public function storeJudulProyek(array $data, int $mahasiswaUserId): JudulProyek
    {
        $kelompokId = (int) $data['kelompok_id'];

        $isMember = AnggotaKelompok::where('mahasiswa_id', $mahasiswaUserId)
            ->where('kelompok_id', $kelompokId)
            ->exists();

        if (! $isMember) {
            abort(403, 'Anda tidak terdaftar dalam kelompok ini.');
        }

        return JudulProyek::updateOrCreate(
            ['kelompok_id' => $kelompokId],
            ['judul_proyek' => $data['judul_proyek']]
        );
    }

    /**
     * Store or update Google Drive exam files link for student.
     */
    public function storeBerkasUjian(array $data, int $mahasiswaUserId): BerkasUjian
    {
        $kelompokId = (int) $data['kelompok_id'];

        $isMember = AnggotaKelompok::where('mahasiswa_id', $mahasiswaUserId)
            ->where('kelompok_id', $kelompokId)
            ->exists();

        if (! $isMember) {
            abort(403, 'Anda tidak terdaftar dalam kelompok ini.');
        }

        if (! $this->canPrintLogbook($kelompokId, $mahasiswaUserId)) {
            abort(422, 'Berkas ujian hanya dapat diunggah setelah seluruh komponen logbook disetujui Dosen.');
        }

        $kelompok = Kelompok::findOrFail($kelompokId);
        $peserta = PesertaKelas::firstOrCreate([
            'mahasiswa_id' => $mahasiswaUserId,
            'kelas_id' => $kelompok->kelas_id,
        ]);

        $existingBerkas = BerkasUjian::where('peserta_kelas_id', $peserta->id)->first();
        $ujiJadwal = JadwalUjiKelayakan::where('kelompok_id', $kelompokId)->latest('tanggal_uji')->first();
        $statusFinal = $ujiJadwal?->status_final;

        if ($statusFinal === 'layak') {
            abort(422, 'Berkas ujian tidak dapat diubah karena status Uji Kelayakan sudah LAYAK.');
        }

        if ($existingBerkas && $existingBerkas->status === 'verified' && $statusFinal !== 'tidak_layak') {
            abort(422, 'Berkas ujian tidak dapat diubah karena telah diverifikasi oleh Admin.');
        }

        return BerkasUjian::updateOrCreate(
            ['peserta_kelas_id' => $peserta->id],
            [
                'link_berkas' => $data['link_berkas'],
                'status' => 'pending',
                'catatan' => null,
            ]
        );
    }
}
