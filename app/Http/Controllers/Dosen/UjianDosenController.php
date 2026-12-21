<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\BerkasUjian;
use App\Models\DokumenUjian;
use App\Models\FormMBKM;
use App\Models\JadwalUjian;
use App\Models\KomponenPenilaian;
use App\Models\MbkmCpmk;
use App\Models\MbkmJadwalDosenMk;
use App\Models\MbkmNilaiMatakuliah;
use App\Models\MbkmPenilaianCpmk;
use App\Models\PenilaianUjian;
use App\Models\Seminar;
use App\Models\User;
use App\Services\PenilaianUjianScoreService;
use App\Services\ProdiService;
use App\Services\StorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class UjianDosenController extends Controller
{
    public function __construct(
        protected PenilaianUjianScoreService $scoreService
    ) {}
    public function index(): Response
    {
        $dosenId = Auth::id();

        $schedules = JadwalUjian::with([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'timPenguji',
            'peserta.mahasiswa',
            'penilaian',
        ])
            ->whereHas('kelompok.kelas.periode', fn ($q) => $q->where('is_active', true))
            ->whereHas('pengujiUjian', function ($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId);
            })
            ->latest('updated_at')
            ->get()
            ->map(function ($j) use ($dosenId) {
                $k = $j->kelompok;
                $mk = $k?->kelas?->matakuliah;

                $isKetua = (int) $j->ketua_penguji_id === $dosenId;

                $pesertaMhsIds = $j->pesertaUjian->pluck('mahasiswa_user_id')->toArray();
                if (! empty($pesertaMhsIds)) {
                    $anggotaNames = $k?->anggotaKelompok
                        ->whereIn('mahasiswa_id', $pesertaMhsIds)
                        ->map(fn ($ak) => $ak->mahasiswa?->name.' ('.($ak->mahasiswa?->npp_nim ?? '-').')')
                        ->join(', ');
                } else {
                    $anggotaNames = $k?->anggotaKelompok->map(fn ($ak) => $ak->mahasiswa?->name.' ('.($ak->mahasiswa?->npp_nim ?? '-').')')->join(', ');
                }

                $timPengujiFormatted = $j->pengujiUjian->map(fn ($tp) => [
                    'dosen_id' => $tp->dosen_id,
                    'name' => $tp->dosen?->name ?? '-',
                    'peran' => $tp->peran,
                    'has_submitted' => $j->penilaian->where('dosen_id', $tp->dosen_id)->count() > 0,
                ]);

                return [
                    'id' => $j->id,
                    'kelompok_id' => $j->kelompok_id,
                    'nama_kelompok' => $k?->nama_kelompok ?? '-',
                    'matakuliah_nama' => $mk?->nama ?? '-',
                    'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                    'anggota_str' => $anggotaNames,
                    'is_ketua' => $isKetua,
                    'ketua_penguji_name' => $j->ketuaPenguji?->name ?? '-',
                    'tim_penguji' => $timPengujiFormatted,
                    'tanggal_ujian' => $j->tanggal_ujian,
                    'jam_mulai' => $j->jam_mulai,
                    'jam_selesai' => $j->jam_selesai,
                    'ruang' => $j->ruang,
                    'status_final' => $j->status_final,
                    'catatan_final' => $j->catatan_final,
                    'decided_at' => $j->decided_at ? $j->decided_at->format('d M Y H:i') : null,
                    'is_effective_locked' => $j->isEffectiveLocked(),
                ];
            });

        return Inertia::render('dosen/ujian/index', [
            'schedules' => $schedules,
        ]);
    }

    public function show(JadwalUjian $jadwalUjian): Response
    {
        /** @var User|null $user */
        $user = Auth::user();
        $dosenId = Auth::id();

        // Ensure current dosen is in tim penguji, or plotted as Dosen Pengampu MBKM, or Koordinator/Admin
        $isExaminer = $jadwalUjian->pengujiUjian()->where('dosen_id', $dosenId)->exists();
        $isPlottedLecturer = MbkmJadwalDosenMk::where('jadwal_ujian_id', $jadwalUjian->id)->where('dosen_id', $dosenId)->exists();
        $isKoordinatorOrAdmin = (bool) $user?->hasAnyRole(['Koordinator', 'Admin']);

        if (! $isExaminer && ! $isPlottedLecturer && ! $isKoordinatorOrAdmin) {
            abort(403, 'Anda tidak terdaftar sebagai tim penguji atau dosen pengampu pada jadwal ujian ini.');
        }

        $jadwalUjian->load([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'pengujiUjian.dosen',
            'peserta.mahasiswa',
            'penilaian.komponenPenilaian',
            'penilaian.subKomponenPenilaian',
            'mbkmPlotDosenMk.matakuliahKonversi.cpmks',
            'mbkmPlotDosenMk.dosen',
            'mbkmPenilaianCpmk',
            'mbkmNilaiMatakuliah',
        ]);

        $k = $jadwalUjian->kelompok;
        $mk = $k?->kelas?->matakuliah;
        $isKetua = (int) $jadwalUjian->ketua_penguji_id === $dosenId;
        $userPerans = $jadwalUjian->pengujiUjian->where('dosen_id', $dosenId)->pluck('peran')->unique()->values()->toArray();
        $isPembimbing = in_array('pembimbing', $userPerans);
        $isPenguji = collect($userPerans)->contains(fn ($p) => $p !== 'pembimbing') || $isKetua || ($isKoordinatorOrAdmin && empty($userPerans));
        $hasDualRole = ($isPembimbing && $isPenguji) || ($isKoordinatorOrAdmin && empty($userPerans) && $jadwalUjian->pengujiUjian->where('peran', 'pembimbing')->isNotEmpty());
        $currentPeran = ! empty($userPerans) ? implode(' & ', $userPerans) : ($isKoordinatorOrAdmin ? 'koordinator' : 'anggota');

        // Fetch participant students with link_berkas, status_publikasi, and profile_url
        $pesertaMhsIds = $jadwalUjian->pesertaUjian->pluck('mahasiswa_user_id')->toArray();
        if (! empty($pesertaMhsIds)) {
            $pesertaUsers = User::whereIn('id', $pesertaMhsIds)->with('mahasiswa')->get(['id', 'name', 'npp_nim']);
        } else {
            $pesertaUsers = $k?->anggotaKelompok->map(fn ($ak) => $ak->mahasiswa)->filter() ?? collect([]);
            $pesertaUsers->loadMissing('mahasiswa');
        }

        $mhsUserIds = $pesertaUsers->pluck('id')->toArray();
        $berkasMap = BerkasUjian::whereHas('pesertaKelas', fn ($q) => $q->whereIn('mahasiswa_id', $mhsUserIds))
            ->whereNotNull('link_berkas')
            ->latest('id')
            ->get()
            ->groupBy(fn ($b) => $b->pesertaKelas?->mahasiswa_id);

        $seminarMap = Seminar::whereIn('mahasiswa_id', $mhsUserIds)
            ->latest('id')
            ->get()
            ->keyBy('mahasiswa_id');

        $pesertaList = $pesertaUsers->map(function ($u) use ($berkasMap, $seminarMap) {
            $berkas = $berkasMap->get($u->id)?->first();
            $seminar = $seminarMap->get($u->id);

            return [
                'id' => $u->id,
                'name' => $u->name,
                'npp_nim' => $u->npp_nim,
                'link_berkas' => $berkas?->link_berkas ?? $seminar?->link_seminar ?? null,
                'status_publikasi' => $seminar ? (int) $seminar->status_publikasi : null,
                'profile_url' => $u->mahasiswa?->profile_url,
            ];
        });

        // Fetch assessment components for this course (or converted courses for MBKM)
        $komponenPenilaianList = $this->getKomponenPenilaianForJadwal($jadwalUjian);

        // Examiners progress (who has submitted / input scores per role)
        $pengujiStatus = $jadwalUjian->pengujiUjian->map(function ($pu) use ($jadwalUjian) {
            $isPembimbingPeran = ($pu->peran === 'pembimbing');
            $submittedCount = $jadwalUjian->penilaian->where('dosen_id', $pu->dosen_id)
                ->filter(function ($p) use ($isPembimbingPeran) {
                    $kat = strtolower($p->komponenPenilaian?->kategori_penilai ?? 'penguji');
                    return $isPembimbingPeran ? ($kat === 'pembimbing') : ($kat !== 'pembimbing');
                })
                ->count();

            return [
                'dosen_id' => $pu->dosen_id,
                'name' => $pu->dosen?->name ?? '-',
                'npp_nim' => $pu->dosen?->npp_nim ?? '-',
                'peran' => $pu->peran,
                'has_submitted' => $submittedCount > 0,
                'submitted_count' => $submittedCount,
            ];
        });

        // Group existing scores by dosen_id and mahasiswa_user_id
        $existingPenilaian = $jadwalUjian->penilaian->map(fn ($p) => [
            'id' => $p->id,
            'dosen_id' => $p->dosen_id,
            'mahasiswa_user_id' => $p->mahasiswa_user_id,
            'komponen_penilaian_id' => $p->komponen_penilaian_id,
            'sub_komponen_penilaian_id' => $p->sub_komponen_penilaian_id,
            'nilai' => $p->nilai,
            'catatan' => $p->catatan,
        ]);

        // Check if MBKM
        $isMbkm = str_contains(strtolower($mk?->nama ?? ''), 'mbkm')
            || str_contains(strtolower($mk?->kode ?? ''), 'mbkm')
            || $jadwalUjian->mbkmPlotDosenMk->isNotEmpty();

        $mbkmPlotCourses = $jadwalUjian->mbkmPlotDosenMk->map(function ($plot) use ($dosenId, $isKetua, $isKoordinatorOrAdmin) {
            $canEdit = ((int) $plot->dosen_id === (int) $dosenId) || $isKetua || $isKoordinatorOrAdmin;

            return [
                'mbkm_matakuliah_konversi_id' => $plot->mbkm_matakuliah_konversi_id,
                'kode_mk' => $plot->matakuliahKonversi?->kode_mk ?? '-',
                'nama_mk' => $plot->matakuliahKonversi?->nama_mk ?? '-',
                'sks' => $plot->matakuliahKonversi?->sks ?? 0,
                'dosen_id' => $plot->dosen_id,
                'dosen_name' => $plot->dosen?->name ?? '-',
                'dosen_npp' => $plot->dosen?->npp_nim ?? '-',
                'can_edit' => $canEdit,
                'cpmks' => $plot->matakuliahKonversi?->cpmks->map(fn ($c) => [
                    'id' => $c->id,
                    'kode_cpmk' => $c->kode_cpmk,
                    'deskripsi' => $c->deskripsi,
                    'bobot' => $c->bobot,
                    'urutan' => $c->urutan,
                ]) ?? [],
            ];
        });

        $existingMbkmCpmk = $jadwalUjian->mbkmPenilaianCpmk->map(fn ($p) => [
            'id' => $p->id,
            'mahasiswa_user_id' => $p->mahasiswa_user_id,
            'mbkm_matakuliah_konversi_id' => $p->mbkm_matakuliah_konversi_id,
            'mbkm_cpmk_id' => $p->mbkm_cpmk_id,
            'dosen_id' => $p->dosen_id,
            'nilai' => $p->nilai,
            'catatan' => $p->catatan,
        ]);

        $existingMbkmNilaiMk = $jadwalUjian->mbkmNilaiMatakuliah->map(fn ($n) => [
            'mahasiswa_user_id' => $n->mahasiswa_user_id,
            'mbkm_matakuliah_konversi_id' => $n->mbkm_matakuliah_konversi_id,
            'nilai_angka' => $n->nilai_angka,
            'nilai_huruf' => $n->nilai_huruf,
            'bobot_mutu' => $n->bobot_mutu,
            'status' => $n->status,
        ]);

        return Inertia::render('dosen/ujian/show', [
            'jadwal' => [
                'id' => $jadwalUjian->id,
                'kelompok_id' => $jadwalUjian->kelompok_id,
                'nama_kelompok' => $k?->nama_kelompok ?? '-',
                'matakuliah_nama' => $mk?->nama ?? '-',
                'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                'tanggal_ujian' => $jadwalUjian->tanggal_ujian,
                'jam_mulai' => $jadwalUjian->jam_mulai,
                'jam_selesai' => $jadwalUjian->jam_selesai,
                'ruang' => $jadwalUjian->ruang,
                'status_final' => $jadwalUjian->status_final,
                'catatan_final' => $jadwalUjian->catatan_final,
                'is_effective_locked' => $jadwalUjian->isEffectiveLocked(),
            ],
            'is_ketua' => $isKetua,
            'current_peran' => $currentPeran,
            'user_perans' => $userPerans,
            'is_pembimbing' => $isPembimbing,
            'is_penguji' => $isPenguji,
            'has_dual_role' => $hasDualRole,
            'ketua_penguji_id' => $jadwalUjian->ketua_penguji_id,
            'peserta_list' => $pesertaList,
            'komponen_penilaian' => $komponenPenilaianList,
            'bobot_summary' => $this->scoreService->analyzeKomponenSchema($komponenPenilaianList),
            'penguji_status' => $pengujiStatus,
            'existing_penilaian' => $existingPenilaian,
            'is_mbkm' => $isMbkm,
            'mbkm_plot_courses' => $mbkmPlotCourses,
            'mbkm_penilaian_cpmk' => $existingMbkmCpmk,
            'mbkm_nilai_matakuliah' => $existingMbkmNilaiMk,
        ]);
    }

    public function storePenilaian(Request $request, JadwalUjian $jadwalUjian): RedirectResponse
    {
        $dosenId = Auth::id();

        // Check lock
        if ($jadwalUjian->isEffectiveLocked()) {
            return redirect()->back()->with('error', 'Jadwal Ujian ini telah terkunci dan tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'penilaian' => ['required', 'array'],
            'penilaian.*.mahasiswa_user_id' => ['required', 'exists:users,id'],
            'penilaian.*.komponen_penilaian_id' => ['required', 'exists:komponen_penilaian,id'],
            'penilaian.*.sub_komponen_penilaian_id' => ['nullable', 'exists:sub_komponen_penilaian,id'],
            'penilaian.*.nilai' => ['required', 'integer', 'between:1,4'],
            'penilaian.*.catatan' => ['nullable', 'string'],
            'status_final' => ['nullable', 'string', 'in:scheduled,unscheduled,lulus,revisi,tidak_lulus'],
            'catatan_final' => ['nullable', 'string'],
        ]);

        foreach ($validated['penilaian'] as $item) {
            PenilaianUjian::updateOrCreate(
                [
                    'jadwal_ujian_id' => $jadwalUjian->id,
                    'dosen_id' => $dosenId,
                    'mahasiswa_user_id' => $item['mahasiswa_user_id'],
                    'komponen_penilaian_id' => $item['komponen_penilaian_id'],
                    'sub_komponen_penilaian_id' => $item['sub_komponen_penilaian_id'] ?? null,
                ],
                [
                    'nilai' => $item['nilai'],
                    'catatan' => $item['catatan'] ?? null,
                ]
            );
        }

        // Automatically calculate status_final using the centralized score service
        $jadwalUjian->load(['kelompok.kelas.matakuliah', 'pengujiUjian', 'pesertaUjian', 'penilaian']);
        $komponenList = $this->getKomponenPenilaianForJadwal($jadwalUjian);

        $pesertaMhsIds = $jadwalUjian->pesertaUjian->pluck('mahasiswa_user_id')->toArray();
        if (empty($pesertaMhsIds)) {
            $pesertaMhsIds = $jadwalUjian->kelompok?->anggotaKelompok->pluck('mahasiswa_id')->filter()->toArray() ?? [];
        }

        $seminarMap = Seminar::whereIn('mahasiswa_id', $pesertaMhsIds)
            ->latest('id')
            ->get()
            ->keyBy('mahasiswa_id');

        $studentFinalScores = [];
        foreach ($pesertaMhsIds as $mhsId) {
            $examinerEntries = [];
            foreach ($jadwalUjian->pengujiUjian as $pu) {
                $dosenPenilaian = $jadwalUjian->penilaian
                    ->where('dosen_id', $pu->dosen_id)
                    ->where('mahasiswa_user_id', $mhsId);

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

            $applySeminarCap = $this->scoreService->shouldApplySeminarCap($jadwalUjian, (int) $mhsId, $seminarMap);
            $result = $this->scoreService->calculateStudentFinalResult(
                $examinerEntries,
                $komponenList,
                $applySeminarCap,
                false
            );

            if ($result['has_any_score']) {
                $studentFinalScores[] = $result['nilai_akhir'];
            }
        }

        if (! empty($studentFinalScores)) {
            $avgScore = array_sum($studentFinalScores) / count($studentFinalScores);
            $autoStatus = $avgScore >= PenilaianUjianScoreService::PASSING_SCORE ? 'layak' : 'tidak_layak';
            $jadwalUjian->update([
                'status_final' => $autoStatus,
                'decided_at' => now(),
            ]);
        }

        return redirect()->back()->with('success', 'Penilaian Ujian berhasil disimpan.');
    }

    private function getKomponenPenilaianForJadwal(JadwalUjian $jadwalUjian)
    {
        $konversiIds = $jadwalUjian->konversi_matakuliah_ids;
        if (is_string($konversiIds)) {
            $konversiIds = json_decode($konversiIds, true);
        }

        if (! empty($konversiIds) && is_array($konversiIds)) {
            return KomponenPenilaian::whereIn('matakuliah_id', $konversiIds)
                ->with(['matakuliah', 'sub_komponen' => fn ($q) => $q->orderBy('urutan', 'asc')])
                ->orderBy('matakuliah_id', 'asc')
                ->orderBy('urutan', 'asc')
                ->get();
        }

        $mkId = $jadwalUjian->kelompok?->kelas?->matakuliah_id;

        return KomponenPenilaian::where('matakuliah_id', $mkId)
            ->with(['matakuliah', 'sub_komponen' => fn ($q) => $q->orderBy('urutan', 'asc')])
            ->orderBy('urutan', 'asc')
            ->get();
    }

    public function storeMbkmPenilaianCpmk(Request $request, JadwalUjian $jadwalUjian): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        $dosenId = Auth::id();

        if ($jadwalUjian->isEffectiveLocked()) {
            return redirect()->back()->with('error', 'Jadwal Ujian ini telah terkunci dan tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'cpmk_scores' => ['required', 'array'],
            'cpmk_scores.*.mahasiswa_user_id' => ['required', 'exists:users,id'],
            'cpmk_scores.*.mbkm_matakuliah_konversi_id' => ['required', 'exists:mbkm_matakuliah_konversi,id'],
            'cpmk_scores.*.mbkm_cpmk_id' => ['required', 'exists:mbkm_cpmk,id'],
            'cpmk_scores.*.nilai' => ['required', 'numeric', 'min:0', 'max:100'],
            'cpmk_scores.*.catatan' => ['nullable', 'string'],
        ]);

        $affectedPairs = [];

        foreach ($validated['cpmk_scores'] as $item) {
            $isPlotted = MbkmJadwalDosenMk::where('jadwal_ujian_id', $jadwalUjian->id)
                ->where('mbkm_matakuliah_konversi_id', $item['mbkm_matakuliah_konversi_id'])
                ->where('dosen_id', $dosenId)
                ->exists();

            $isKetua = (int) $jadwalUjian->ketua_penguji_id === $dosenId;

            if (! $isPlotted && ! $isKetua && ! $user?->hasAnyRole(['Koordinator', 'Admin'])) {
                continue;
            }

            MbkmPenilaianCpmk::updateOrCreate(
                [
                    'jadwal_ujian_id' => $jadwalUjian->id,
                    'mahasiswa_user_id' => $item['mahasiswa_user_id'],
                    'mbkm_cpmk_id' => $item['mbkm_cpmk_id'],
                ],
                [
                    'mbkm_matakuliah_konversi_id' => $item['mbkm_matakuliah_konversi_id'],
                    'dosen_id' => $dosenId,
                    'nilai' => $item['nilai'],
                    'catatan' => $item['catatan'] ?? null,
                ]
            );

            $pairKey = $item['mahasiswa_user_id'].'_'.$item['mbkm_matakuliah_konversi_id'];
            $affectedPairs[$pairKey] = [
                'mhs_id' => $item['mahasiswa_user_id'],
                'mk_id' => $item['mbkm_matakuliah_konversi_id'],
            ];
        }

        // Recalculate Per-Course Average (Independent Non-Merging)
        foreach ($affectedPairs as $pair) {
            $mhsId = $pair['mhs_id'];
            $mkId = $pair['mk_id'];

            $allCpmks = MbkmCpmk::where('mbkm_matakuliah_konversi_id', $mkId)->get();
            $scores = MbkmPenilaianCpmk::where('jadwal_ujian_id', $jadwalUjian->id)
                ->where('mahasiswa_user_id', $mhsId)
                ->where('mbkm_matakuliah_konversi_id', $mkId)
                ->get();

            if ($scores->isNotEmpty()) {
                $totalWeighted = 0;
                $hasCustomWeight = $allCpmks->sum('bobot') > 0;

                if ($hasCustomWeight) {
                    foreach ($allCpmks as $c) {
                        $p = $scores->firstWhere('mbkm_cpmk_id', $c->id);
                        $scoreVal = $p ? (float) $p->nilai : 0;
                        $totalWeighted += ($scoreVal * ($c->bobot / 100));
                    }
                    $courseFinalScore = round($totalWeighted, 2);
                } else {
                    $courseFinalScore = round($scores->avg('nilai'), 2);
                }

                $grade = MbkmNilaiMatakuliah::convertGrade($courseFinalScore);

                MbkmNilaiMatakuliah::updateOrCreate(
                    [
                        'jadwal_ujian_id' => $jadwalUjian->id,
                        'mahasiswa_user_id' => $mhsId,
                        'mbkm_matakuliah_konversi_id' => $mkId,
                    ],
                    [
                        'nilai_angka' => $courseFinalScore,
                        'nilai_huruf' => $grade['huruf'],
                        'bobot_mutu' => $grade['mutu'],
                        'status' => $grade['status'],
                    ]
                );
            }
        }

        return redirect()->back()->with('success', 'Penilaian CPMK MBKM berhasil disimpan.');
    }

    public function cetakBeritaAcara(Request $request, JadwalUjian $jadwalUjian): Response
    {
        $k = $jadwalUjian->kelompok;
        $mk = $k?->kelas?->matakuliah;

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
            'peserta.mahasiswa',
            'penilaian.komponenPenilaian',
            'penilaian.subKomponenPenilaian',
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
            abort(404, 'Data peserta ujian tidak ditemukan.');
        }

        // Fetch component structure for this course (or converted courses for MBKM)
        $komponenList = $this->getKomponenPenilaianForJadwal($jadwalUjian);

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

        $schema = $this->scoreService->analyzeKomponenSchema($komponenList);
        $seminarMap = Seminar::whereIn('mahasiswa_id', $pesertaUsers->pluck('id')->toArray())
            ->latest('id')
            ->get()
            ->keyBy('mahasiswa_id');

        $studentRecords = [];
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

            $dataUjian = [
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
            ];

            $studentRecords[] = [
                'data_ujian' => $dataUjian,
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

        $firstRecord = $studentRecords[0];

        return Inertia::render('dosen/ujian/cetak_berita_acara', [
            'student_records' => $studentRecords,
            'data_ujian' => $firstRecord['data_ujian'],
            'rekap_nilai' => $firstRecord['rekap_nilai'],
            'ada_komponen_pembimbing' => $firstRecord['ada_komponen_pembimbing'],
            'skema_penilaian' => $firstRecord['skema_penilaian'],
            'bobot_pembimbing' => $firstRecord['bobot_pembimbing'],
            'bobot_penguji' => $firstRecord['bobot_penguji'],
            'rumus_pembagi' => $firstRecord['rumus_pembagi'],
            'rumus_text' => $firstRecord['rumus_text'],
            'nilai_akhir' => $firstRecord['nilai_akhir'],
            'status_lulus' => $firstRecord['status_lulus'],
            'ttd_dekan' => $ttdDekan,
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
                if (! $mkKonversi) {
                    continue;
                }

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
            ],
            'student_records' => $studentRecords,
            'tim_penguji' => $timPenguji,
            'ttd_dekan' => $ttdDekan,
        ]);
    }

    public function updateDokumenLink(Request $request, DokumenUjian $dokumenUjian): RedirectResponse
    {
        $request->validate([
            'link' => ['nullable', 'string'],
        ]);

        $dokumenUjian->link = $request->input('link');
        $dokumenUjian->save();

        return redirect()->back()->with('success', 'Link dokumen final berhasil diperbarui.');
    }
}
