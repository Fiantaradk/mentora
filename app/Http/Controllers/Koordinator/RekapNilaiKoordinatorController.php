<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\FormMBKM;
use App\Models\JadwalUjian;
use App\Models\KomponenPenilaian;
use App\Models\PenilaianUjian;
use App\Models\Seminar;
use App\Models\User;
use App\Services\KoordinatorPeriodeService;
use App\Services\PenilaianUjianScoreService;
use App\Services\ProdiService;
use App\Services\StorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RekapNilaiKoordinatorController extends Controller
{
    public function __construct(
        protected PenilaianUjianScoreService $scoreService
    ) {}
    public function index(): Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        $query = JadwalUjian::with([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'pengujiUjian.dosen',
            'pesertaUjian.mahasiswa.mahasiswa',
            'penilaian.komponenPenilaian',
            'penilaian.subKomponenPenilaian',
            'mbkmPlotDosenMk.matakuliahKonversi',
            'mbkmPlotDosenMk.dosen',
            'mbkmNilaiMatakuliah.matakuliahKonversi',
            'mbkmPenilaianCpmk',
        ]);
        KoordinatorPeriodeService::applyPeriodeFilter($query, 'kelompok.kelas.periode');

        if ($user && ($user->hasRole('Koordinator') || ! $user->hasRole('Admin'))) {
            $query->where(function ($q) use ($user) {
                $q->where('koordinator_id', $user->id)
                  ->orWhereHas('kelompok.kelas', fn ($c) => $c->where('koordinator_id', $user->id));
            });
        }

        $rawSchedules = $query->latest('updated_at')->get();

        $allPesertaMhsIds = $rawSchedules->flatMap(fn ($j) => $j->pesertaUjian->pluck('mahasiswa_user_id'))->filter()->unique()->toArray();
        $allPesertaUsersMap = User::with('mahasiswa')->whereIn('id', $allPesertaMhsIds)->get()->keyBy('id');
        $seminarMap = \App\Models\Seminar::whereIn('mahasiswa_id', $allPesertaMhsIds)->latest('id')->get()->keyBy('mahasiswa_id');

        $mkIds = $rawSchedules->pluck('kelompok.kelas.matakuliah.id')
            ->concat($rawSchedules->flatMap(function ($j) {
                $ids = $j->konversi_matakuliah_ids;
                return is_array($ids) ? $ids : (is_string($ids) ? json_decode($ids, true) : []);
            }))
            ->filter()->unique()->toArray();

        $komponenMap = KomponenPenilaian::whereIn('matakuliah_id', $mkIds)
            ->with(['matakuliah', 'sub_komponen' => fn ($q) => $q->orderBy('urutan', 'asc')])
            ->orderBy('urutan', 'asc')
            ->get()
            ->groupBy('matakuliah_id');

        $schedules = $rawSchedules->map(function ($j) use ($komponenMap, $allPesertaUsersMap, $seminarMap) {
            $k = $j->kelompok;
            $mk = $k?->kelas?->matakuliah;

            // 1. Participant students list
            $pesertaMhsIds = $j->pesertaUjian->pluck('mahasiswa_user_id')->toArray();
            if (! empty($pesertaMhsIds)) {
                $pesertaUsers = collect($pesertaMhsIds)->map(fn ($id) => $allPesertaUsersMap->get($id))->filter();
            } else {
                $pesertaUsers = $k?->anggotaKelompok->map(fn ($ak) => $ak->mahasiswa)->filter() ?? collect([]);
            }

            // Check if MBKM
            $isMbkm = str_contains(strtolower($mk?->nama ?? ''), 'mbkm')
                || str_contains(strtolower($mk?->kode ?? ''), 'mbkm')
                || $j->mbkmPlotDosenMk->isNotEmpty();

            if ($isMbkm && $j->mbkmPlotDosenMk->isNotEmpty()) {
                // 2. Examiners progress based on Dosen Pengampu per MK
                $totalPenguji = $j->mbkmPlotDosenMk->count();
                $submittedDosenIds = [];

                $timPengujiFormatted = $j->mbkmPlotDosenMk->map(function ($plot) use ($j, &$submittedDosenIds) {
                    $hasSubmitted = $j->mbkmNilaiMatakuliah
                        ->where('mbkm_matakuliah_konversi_id', $plot->mbkm_matakuliah_konversi_id)
                        ->where('dosen_id', $plot->dosen_id)
                        ->count() > 0
                        || $j->mbkmPenilaianCpmk
                        ->where('mbkm_matakuliah_konversi_id', $plot->mbkm_matakuliah_konversi_id)
                        ->where('dosen_id', $plot->dosen_id)
                        ->count() > 0;

                    if ($hasSubmitted) {
                        $submittedDosenIds[] = $plot->dosen_id;
                    }

                    return [
                        'dosen_id' => $plot->dosen_id,
                        'name' => $plot->dosen?->name ?? '-',
                        'npp_nim' => $plot->dosen?->npp_nim ?? '-',
                        'peran' => 'Pengampu ' . ($plot->matakuliahKonversi?->kode_mk ?? 'MK'),
                        'has_submitted' => $hasSubmitted,
                        'submitted_count' => $hasSubmitted ? 1 : 0,
                    ];
                });

                $submittedDosenCount = count(array_unique($submittedDosenIds));
                $progressPercent = $totalPenguji > 0 ? round(($submittedDosenCount / $totalPenguji) * 100, 1) : 0;

                // 3. Calculate MBKM conversion scores per student
                $pesertaListFormatted = $pesertaUsers->map(function ($u) use ($j, $totalPenguji) {
                    $studentNilaiMk = $j->mbkmNilaiMatakuliah->where('mahasiswa_user_id', $u->id);
                    $gradedCount = $studentNilaiMk->count();

                    if ($gradedCount > 0) {
                        $avgScore = round($studentNilaiMk->avg('nilai_angka'), 2);
                        $allPassed = $studentNilaiMk->every(fn ($n) => (float) $n->bobot_mutu >= 2.0);
                        $status = ($gradedCount >= $totalPenguji)
                            ? ($allPassed ? 'LULUS' : 'TIDAK LULUS')
                            : 'PROSES';

                        return [
                            'id' => $u->id,
                            'name' => $u->name,
                            'npp_nim' => $u->npp_nim ?? '-',
                            'nilai_akhir' => $avgScore,
                            'status' => $status,
                        ];
                    }

                    return [
                        'id' => $u->id,
                        'name' => $u->name,
                        'npp_nim' => $u->npp_nim ?? '-',
                        'nilai_akhir' => null,
                        'status' => null,
                    ];
                });
            } else {
                // Assessment components for score calculation
                $konversiIds = $j->konversi_matakuliah_ids;
                if (is_string($konversiIds)) {
                    $konversiIds = json_decode($konversiIds, true);
                }
                if (! empty($konversiIds) && is_array($konversiIds)) {
                    $komponenList = KomponenPenilaian::whereIn('matakuliah_id', $konversiIds)
                        ->with(['matakuliah', 'sub_komponen' => fn ($q) => $q->orderBy('urutan', 'asc')])
                        ->orderBy('matakuliah_id', 'asc')
                        ->orderBy('urutan', 'asc')
                        ->get();
                } else {
                    $komponenList = $komponenMap->get($mk?->id) ?? collect([]);
                }

                // 2. Examiners input status progress
                $totalPenguji = $j->pengujiUjian->count();
                $submittedDosenIds = [];

                $timPengujiFormatted = $j->pengujiUjian->map(function ($pu) use ($j, &$submittedDosenIds) {
                    $isPembimbingPeran = ($pu->peran === 'pembimbing');
                    $submittedCount = $j->penilaian->where('dosen_id', $pu->dosen_id)
                        ->filter(function ($p) use ($isPembimbingPeran) {
                            $kat = strtolower($p->komponenPenilaian?->kategori_penilai ?? 'penguji');
                            return $isPembimbingPeran ? ($kat === 'pembimbing') : ($kat !== 'pembimbing');
                        })
                        ->count();

                    $hasSubmitted = $submittedCount > 0;
                    if ($hasSubmitted) {
                        $submittedDosenIds[] = $pu->dosen_id . '_' . $pu->peran;
                    }

                    return [
                        'dosen_id' => $pu->dosen_id,
                        'name' => $pu->dosen?->name ?? '-',
                        'npp_nim' => $pu->dosen?->npp_nim ?? '-',
                        'peran' => $pu->peran,
                        'has_submitted' => $hasSubmitted,
                        'submitted_count' => $submittedCount,
                    ];
                });

                $submittedDosenCount = count(array_unique($submittedDosenIds));
                $progressPercent = $totalPenguji > 0 ? round(($submittedDosenCount / $totalPenguji) * 100, 1) : 0;

                // 3. Calculate scores per student using centralized score service
                $pesertaListFormatted = $pesertaUsers->map(function ($u) use ($j, $komponenList, $seminarMap) {
                    $examinerEntries = [];

                    foreach ($j->pengujiUjian as $pu) {
                        $dosenPenilaian = $j->penilaian
                            ->where('dosen_id', $pu->dosen_id)
                            ->where('mahasiswa_user_id', $u->id);

                        $eval = $this->scoreService->calculateExaminerScore(
                            $dosenPenilaian,
                            $komponenList,
                            (string) $pu->peran
                        );

                        $examinerEntries[] = [
                            'role' => (string) $pu->peran,
                            'score' => $eval['score'],
                            'has_score' => $eval['has_score'],
                        ];
                    }

                    $applySeminarCap = $this->scoreService->shouldApplySeminarCap($j, (int) $u->id, $seminarMap);
                    $result = $this->scoreService->calculateStudentFinalResult(
                        $examinerEntries,
                        $komponenList,
                        $applySeminarCap,
                        false
                    );

                    $finalScore = $result['has_any_score'] ? $result['nilai_akhir'] : null;
                    $status = $result['has_any_score'] ? $result['status_lulus'] : null;

                    return [
                        'id' => $u->id,
                        'name' => $u->name,
                        'npp_nim' => $u->npp_nim ?? '-',
                        'nilai_akhir' => $finalScore,
                        'status' => $status,
                    ];
                });
            }

            // Group overall average score
            $validGroupScores = $pesertaListFormatted->pluck('nilai_akhir')->filter(fn ($v) => $v !== null)->toArray();
            $groupNilaiAkhir = ! empty($validGroupScores) ? round(array_sum($validGroupScores) / count($validGroupScores), 2) : null;

            return [
                'id' => $j->id,
                'kelompok_id' => $j->kelompok_id,
                'nama_kelompok' => $k?->nama_kelompok ?? '-',
                'matakuliah_nama' => $mk?->nama ?? '-',
                'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                'tanggal_ujian' => $j->tanggal_ujian,
                'jam_mulai' => $j->jam_mulai,
                'jam_selesai' => $j->jam_selesai,
                'ruang' => $j->ruang,
                'status_final' => $j->status_final,
                'ketua_penguji_name' => $j->ketuaPenguji?->name ?? '-',
                'tim_penguji' => $timPengujiFormatted,
                'total_penguji' => $totalPenguji,
                'submitted_penguji_count' => $submittedDosenCount,
                'progress_percent' => $progressPercent,
                'nilai_akhir_kelompok' => $groupNilaiAkhir,
                'peserta_list' => $pesertaListFormatted,
            ];
        });

        return Inertia::render('koordinator/rekap_nilai/index', [
            'schedules' => $schedules,
        ]);
    }

    public function cetak(Request $request, JadwalUjian $jadwalUjian): Response
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('Koordinator') && ! $user->hasRole('Admin')) {
            $isOwner = (int) $jadwalUjian->koordinator_id === (int) $user->id
                || (int) $jadwalUjian->kelompok?->kelas?->koordinator_id === (int) $user->id;
            if (! $isOwner) {
                abort(403, 'Anda tidak memiliki akses ke rekap nilai jadwal ini.');
            }
        }

        $k = $jadwalUjian->kelompok;
        $mk = $k?->kelas?->matakuliah;

        // Check if MBKM
        $isMbkm = str_contains(strtolower($mk?->nama ?? ''), 'mbkm')
            || str_contains(strtolower($mk?->kode ?? ''), 'mbkm')
            || $jadwalUjian->mbkmPlotDosenMk()->exists();

        if ($isMbkm) {
            return $this->renderCetakMbkm($request, $jadwalUjian);
        }

        $jadwalUjian->load([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji.digitalSign',
            'pengujiUjian.dosen.digitalSign',
            'pesertaUjian.mahasiswa.mahasiswa',
            'penilaian.komponenPenilaian',
            'penilaian.subKomponenPenilaian',
        ]);

        $requestedMhsId = $request->input('mahasiswa_id');

        // Fetch participant students
        $pesertaMhsIds = $jadwalUjian->pesertaUjian->pluck('mahasiswa_user_id')->toArray();
        if (! empty($pesertaMhsIds)) {
            $pesertaUsers = User::with('mahasiswa')->whereIn('id', $pesertaMhsIds)->get();
        } else {
            $pesertaUsers = $k?->anggotaKelompok->map(fn ($ak) => $ak->mahasiswa)->filter() ?? collect([]);
        }

        // Filter single student if specified, otherwise include all students in group
        if ($requestedMhsId) {
            $pesertaUsers = $pesertaUsers->where('id', (int) $requestedMhsId);
        }

        if ($pesertaUsers->isEmpty()) {
            abort(404, 'Data peserta ujian tidak ditemukan.');
        }

        // Assessment components for course (or converted courses for MBKM)
        $konversiIds = $jadwalUjian->konversi_matakuliah_ids;
        if (is_string($konversiIds)) {
            $konversiIds = json_decode($konversiIds, true);
        }
        if (! empty($konversiIds) && is_array($konversiIds)) {
            $komponenList = KomponenPenilaian::whereIn('matakuliah_id', $konversiIds)
                ->with(['matakuliah', 'sub_komponen' => fn ($q) => $q->orderBy('urutan', 'asc')])
                ->orderBy('matakuliah_id', 'asc')
                ->orderBy('urutan', 'asc')
                ->get();
        } else {
            $komponenList = KomponenPenilaian::where('matakuliah_id', $mk?->id)
                ->with(['matakuliah', 'sub_komponen' => fn ($q) => $q->orderBy('urutan', 'asc')])
                ->orderBy('urutan', 'asc')
                ->get();
        }

        $getTtdUrl = function (?User $user) {
            if ($user && $user->digitalSign && $user->digitalSign->signature) {
                return \App\Services\StorageService::url($user->digitalSign->signature);
            }
            return null;
        };

        // Dekan info
        $dekanUser = User::whereHas('roles', fn ($q) => $q->where('name', 'Dekan'))->first()
            ?? User::whereHas('roles', fn ($q) => $q->where('name', 'Admin'))->first();

        $ttdDekan = [
            'nama_lengkap' => $dekanUser?->name ?? 'Dr. Ir. Dekan Fakultas Teknologi Cerdas, M.T.',
            'npp_nim' => $dekanUser?->npp_nim ?? '0686.11.1990.001',
            'ttd_digital' => $getTtdUrl($dekanUser),
        ];

        $schema = $this->scoreService->analyzeKomponenSchema($komponenList);
        $seminarMap = Seminar::whereIn('mahasiswa_id', $pesertaUsers->pluck('id')->toArray())
            ->latest('id')
            ->get()
            ->keyBy('mahasiswa_id');

        // Format data for each student
        $reportCards = [];
        foreach ($pesertaUsers as $studentUser) {
            $rekapNilai = [];
            $examinerEntries = [];

            foreach ($jadwalUjian->pengujiUjian as $pu) {
                $dosen = $pu->dosen;
                if (! $dosen) {
                    continue;
                }

                $isPembimbingPeran = strtolower((string) $pu->peran) === 'pembimbing';
                if ($isPembimbingPeran && ! $schema['ada_komponen_pembimbing']) {
                    continue;
                }

                $dosenPenilaian = PenilaianUjian::where('jadwal_ujian_id', $jadwalUjian->id)
                    ->where('dosen_id', $dosen->id)
                    ->where('mahasiswa_user_id', $studentUser->id)
                    ->get();

                $eval = $this->scoreService->calculateExaminerScore(
                    $dosenPenilaian,
                    $komponenList,
                    (string) $pu->peran,
                    true
                );

                $catatanExaminer = $dosenPenilaian->pluck('catatan')->filter(fn ($c) => ! empty(trim($c ?? '')))->first() ?: '-';

                $rekapNilai[] = [
                    'npp' => $dosen->npp_nim ?? '-',
                    'nama' => $dosen->name ?? '-',
                    'role' => $pu->peran,
                    'nilai' => $eval['score'],
                    'ttd' => $getTtdUrl($dosen),
                    'catatan' => $catatanExaminer,
                    'detail_nilai' => $eval['detail_nilai'],
                ];

                $examinerEntries[] = [
                    'role' => (string) $pu->peran,
                    'score' => $eval['score'],
                    'has_score' => $eval['has_score'],
                    'nama' => $dosen->name ?? '-',
                ];
            }

            $applySeminarCap = $this->scoreService->shouldApplySeminarCap($jadwalUjian, (int) $studentUser->id, $seminarMap);
            $finalResult = $this->scoreService->calculateStudentFinalResult(
                $examinerEntries,
                $komponenList,
                $applySeminarCap,
                true
            );

            $tglLahir = $studentUser->mahasiswa?->tanggal_lahir;
            $tglLahirFormatted = null;
            if ($tglLahir instanceof \DateTimeInterface) {
                $tglLahirFormatted = $tglLahir->format('Y-m-d');
            } elseif (is_string($tglLahir) && ! empty($tglLahir)) {
                $tglLahirFormatted = (string) $tglLahir;
            }

            $reportCards[] = [
                'data_ujian' => [
                    'jadwal_id' => $jadwalUjian->id,
                    'nama_matkul' => $mk?->nama ?? 'TUGAS AKHIR',
                    'prodi' => ProdiService::resolve($mk?->kode, $studentUser->npp_nim),
                    'nama_mahasiswa' => $studentUser->name,
                    'npp_nim' => $studentUser->npp_nim ?? '-',
                    'tempat_lahir' => $studentUser->mahasiswa?->tempat_lahir ?? 'Semarang',
                    'tanggal_lahir' => $tglLahirFormatted,
                    'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                    'tgl_ujian' => $jadwalUjian->tanggal_ujian,
                    'ruang' => $jadwalUjian->ruang ?? 'R. Ujian',
                    'catatan_final' => $jadwalUjian->catatan_final ?? null,
                ],
                'rekap_nilai' => $rekapNilai,
                'ada_komponen_pembimbing' => $finalResult['ada_komponen_pembimbing'],
                'skema_penilaian' => $finalResult['skema'],
                'bobot_pembimbing' => $finalResult['bobot_pembimbing'],
                'bobot_penguji' => $finalResult['bobot_penguji'],
                'rumus_pembagi' => $finalResult['rumus_pembagi'],
                'rumus_text' => $finalResult['rumus_text'],
                'nilai_akhir' => $finalResult['nilai_akhir'],
                'status_lulus' => $finalResult['status_lulus'],
            ];
        }

        return Inertia::render('koordinator/rekap_nilai/cetak', [
            'report_cards' => $reportCards,
            'ttd_dekan' => $ttdDekan,
            'nama_kelompok' => $k?->nama_kelompok ?? '-',
        ]);
    }

    private function renderCetakMbkm(Request $request, JadwalUjian $jadwalUjian): Response
    {
        $jadwalUjian->load([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji.digitalSign',
            'pengujiUjian.dosen.digitalSign',
            'peserta.mahasiswa',
            'mbkmPlotDosenMk.matakuliahKonversi.cpmks',
            'mbkmPlotDosenMk.dosen.digitalSign',
            'mbkmPenilaianCpmk.cpmk',
            'mbkmNilaiMatakuliah.matakuliahKonversi',
        ]);

        $mhsId = $request->input('mahasiswa_id');
        $k = $jadwalUjian->kelompok;
        $mk = $k?->kelas?->matakuliah;

        // Fetch participant students
        $pesertaMhsIds = $jadwalUjian->pesertaUjian->pluck('mahasiswa_user_id')->toArray();
        if (! empty($pesertaMhsIds)) {
            $pesertaUsers = User::with('mahasiswa')->whereIn('id', $pesertaMhsIds)->get();
        } else {
            $pesertaUsers = $k?->anggotaKelompok->map(fn ($ak) => $ak->mahasiswa)->filter() ?? collect([]);
        }

        if ($mhsId) {
            $pesertaUsers = $pesertaUsers->where('id', (int) $mhsId);
        }

        if ($pesertaUsers->isEmpty()) {
            abort(404, 'Data peserta ujian MBKM tidak ditemukan.');
        }

        $getTtdUrl = function (?User $user) {
            if ($user && $user->digitalSign && $user->digitalSign->signature) {
                return StorageService::url($user->digitalSign->signature);
            }
            return null;
        };

        // Dekan info
        $dekanUser = User::whereHas('roles', fn ($q) => $q->where('name', 'Dekan'))->first()
            ?? User::whereHas('roles', fn ($q) => $q->where('name', 'Admin'))->first();

        $ttdDekan = [
            'nama_lengkap' => $dekanUser?->name ?? 'Dr. Ir. Dekan Fakultas Teknologi Cerdas, M.T.',
            'npp_nim' => $dekanUser?->npp_nim ?? '0686.11.1990.001',
            'ttd_digital' => $getTtdUrl($dekanUser),
        ];

        // Plotted courses
        $plots = $jadwalUjian->mbkmPlotDosenMk;

        $studentRecords = [];
        foreach ($pesertaUsers as $studentUser) {
            $formMbkm = FormMBKM::where('mahasiswa_id', $studentUser->id)->latest()->first();
            $namaMitra = $formMbkm?->lokasiKp?->nama ?? $formMbkm?->nama_perusahaan ?? '-';
            $alamatMitra = $formMbkm?->lokasiKp?->alamat ?? $formMbkm?->alamat_perusahaan ?? '-';

            $konversiList = [];
            $totalSks = 0;
            $totalMutuSks = 0.0;

            foreach ($plots as $plot) {
                $mkKonversi = $plot->matakuliahKonversi;
                if (! $mkKonversi) continue;

                $nilaiMk = $jadwalUjian->mbkmNilaiMatakuliah
                    ->where('mahasiswa_user_id', $studentUser->id)
                    ->where('mbkm_matakuliah_konversi_id', $mkKonversi->id)
                    ->first();

                // Detailed CPMK scores
                $cpmkList = [];
                foreach ($mkKonversi->cpmks as $cpmk) {
                    $cScore = $jadwalUjian->mbkmPenilaianCpmk
                        ->where('mahasiswa_user_id', $studentUser->id)
                        ->where('mbkm_cpmk_id', $cpmk->id)
                        ->first();

                    $cpmkList[] = [
                        'id' => $cpmk->id,
                        'kode_cpmk' => $cpmk->kode_cpmk,
                        'deskripsi' => $cpmk->deskripsi,
                        'bobot' => (float) $cpmk->bobot,
                        'nilai' => $cScore ? (float) $cScore->nilai : 0.0,
                    ];
                }

                $sks = (int) $mkKonversi->sks;
                $nilaiAngka = $nilaiMk ? (float) $nilaiMk->nilai_angka : 0.0;
                $nilaiHuruf = $nilaiMk ? $nilaiMk->nilai_huruf : 'E';
                $bobotMutu = $nilaiMk ? (float) $nilaiMk->bobot_mutu : 0.0;
                $sksXMutu = round($sks * $bobotMutu, 2);

                $totalSks += $sks;
                $totalMutuSks += $sksXMutu;

                $konversiList[] = [
                    'id' => $mkKonversi->id,
                    'kode_mk' => $mkKonversi->kode_mk,
                    'nama_mk' => $mkKonversi->nama_mk,
                    'sks' => $sks,
                    'dosen_pengampu_name' => $plot->dosen?->name ?? '-',
                    'dosen_pengampu_npp' => $plot->dosen?->npp_nim ?? '-',
                    'dosen_pengampu_ttd' => $getTtdUrl($plot->dosen),
                    'nilai_angka' => $nilaiAngka,
                    'nilai_huruf' => $nilaiHuruf,
                    'bobot_mutu' => $bobotMutu,
                    'sks_x_mutu' => $sksXMutu,
                    'status' => $nilaiMk?->status ?? ($bobotMutu >= 2.0 ? 'LULUS' : 'TIDAK LULUS'),
                    'cpmk_list' => $cpmkList,
                ];
            }

            $ipKonversi = $totalSks > 0 ? round($totalMutuSks / $totalSks, 2) : 0.0;
            $allPassed = ! empty($konversiList) && collect($konversiList)->every(fn ($item) => $item['status'] === 'LULUS');

            $studentRecords[] = [
                'nama_mahasiswa' => $studentUser->name,
                'npp_nim' => $studentUser->npp_nim,
                'tempat_lahir' => $studentUser->mahasiswa?->tempat_lahir ?? '-',
                'tanggal_lahir' => $studentUser->mahasiswa?->tanggal_lahir,
                'prodi' => ProdiService::resolve($mk?->kode, $studentUser->npp_nim),
                'mitra_perusahaan' => $namaMitra,
                'alamat_mitra' => $alamatMitra,
                'konversi_matakuliah' => $konversiList,
                'total_sks' => $totalSks,
                'total_sks_x_mutu' => $totalMutuSks,
                'ip_konversi' => $ipKonversi,
                'status_lulus' => $allPassed ? 'LULUS KONVERSI MBKM' : 'BELUM LULUS',
            ];
        }

        // Examiners list
        $timPenguji = $jadwalUjian->pengujiUjian->map(fn ($pu) => [
            'dosen_id' => $pu->dosen_id,
            'name' => $pu->dosen?->name ?? '-',
            'npp_nim' => $pu->dosen?->npp_nim ?? '-',
            'peran' => $pu->peran,
            'ttd_digital' => $getTtdUrl($pu->dosen),
        ]);

        return Inertia::render('dosen/ujian/cetak_berita_acara_mbkm', [
            'data_ujian' => [
                'jadwal_id' => $jadwalUjian->id,
                'nama_matkul' => $mk?->nama ?? 'MBKM',
                'nama_kelompok' => $k?->nama_kelompok ?? '-',
                'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                'tgl_ujian' => $jadwalUjian->tanggal_ujian,
                'jam_mulai' => $jadwalUjian->jam_mulai,
                'jam_selesai' => $jadwalUjian->jam_selesai,
                'ruang' => $jadwalUjian->ruang,
                'catatan_final' => $jadwalUjian->catatan_final,
            ],
            'student_records' => $studentRecords,
            'tim_penguji' => $timPenguji,
            'ttd_dekan' => $ttdDekan,
        ]);
    }
}
