<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\JadwalUjiKelayakan;
use App\Models\KomponenKelayakan;
use App\Models\PengujiUjiKelayakan;
use App\Models\PenilaianKelayakan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class UjiKelayakanDosenController extends Controller
{
    public function index(): Response
    {
        $dosenId = Auth::id();

        // Get all schedules where logged-in dosen is an assigned examiner
        $schedules = JadwalUjiKelayakan::with([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'timPenguji.dosen',
            'penilaian',
        ])
        ->whereHas('kelompok.kelas.periode', fn ($q) => $q->where('is_active', true))
        ->whereHas('timPenguji', function ($q) use ($dosenId) {
            $q->where('dosen_id', $dosenId);
        })
        ->latest('tanggal_uji')
        ->get()
        ->map(function ($j) use ($dosenId) {
            $k = $j->kelompok;
            $mk = $k?->kelas?->matakuliah;
            $isKetua = (int) $j->ketua_penguji_id === $dosenId;
            $isEffectiveLocked = $j->isEffectiveLocked();
            $isDecided = $j->status_final !== 'scheduled';
            $regularExaminersLocked = $isEffectiveLocked || $isDecided;
            $canEditSelf = $isKetua ? true : !$regularExaminersLocked;

            $anggotaNames = $k?->anggotaKelompok->map(fn($ak) => $ak->mahasiswa?->name . ' (' . ($ak->mahasiswa?->npp_nim ?? '-') . ')')->join(', ');

            $mahasiswaIds = $k?->anggotaKelompok->pluck('mahasiswa_id')->filter() ?? collect([]);
            $linkBerkas = \App\Models\BerkasUjian::whereHas('pesertaKelas', function ($q) use ($mahasiswaIds, $k) {
                $q->whereIn('mahasiswa_id', $mahasiswaIds)->where('kelas_id', $k?->kelas_id);
            })->whereNotNull('link_berkas')->value('link_berkas');

            $submittedExaminersCount = $j->penilaian->pluck('dosen_id')->unique()->count();
            $totalExaminersCount = $j->timPenguji->count();

            return [
                'id' => $j->id,
                'kelompok_id' => $j->kelompok_id,
                'nama_kelompok' => $k?->nama_kelompok ?? '-',
                'matakuliah_nama' => $mk?->nama ?? '-',
                'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                'anggota_str' => $anggotaNames,
                'link_berkas' => $linkBerkas,
                'ketua_penguji_id' => $j->ketua_penguji_id,
                'ketua_penguji_name' => $j->ketuaPenguji?->name ?? '-',
                'is_ketua' => $isKetua,
                'tanggal_uji' => $j->tanggal_uji,
                'jam_mulai' => $j->jam_mulai,
                'jam_selesai' => $j->jam_selesai,
                'ruang' => $j->ruang,
                'status_final' => $j->status_final,
                'catatan_final' => $j->catatan_final,
                'decided_at' => $j->decided_at ? $j->decided_at->format('d M Y H:i') : null,
                'is_effective_locked' => $isEffectiveLocked,
                'can_edit_self' => $canEditSelf,
                'submitted_examiners_count' => $submittedExaminersCount,
                'total_examiners_count' => $totalExaminersCount,
            ];
        });

        return Inertia::render('dosen/uji_kelayakan/index', [
            'schedules' => $schedules,
        ]);
    }

    public function show(JadwalUjiKelayakan $jadwalUjiKelayakan): Response
    {
        $dosenId = Auth::id();

        // Verify dosen belongs to tim_penguji
        $isPenguji = PengujiUjiKelayakan::where('jadwal_uji_kelayakan_id', $jadwalUjiKelayakan->id)
            ->where('dosen_id', $dosenId)
            ->exists();

        if (!$isPenguji) {
            abort(403, 'Anda tidak terdaftar sebagai penguji pada jadwal Uji Kelayakan ini.');
        }

        $jadwalUjiKelayakan->load([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'timPenguji.dosen',
            'penilaian.komponenKelayakan',
        ]);

        $k = $jadwalUjiKelayakan->kelompok;
        $mk = $k?->kelas?->matakuliah;
        $isKetua = (int) $jadwalUjiKelayakan->ketua_penguji_id === $dosenId;
        $isEffectiveLocked = $jadwalUjiKelayakan->isEffectiveLocked();
        $isDecided = $jadwalUjiKelayakan->status_final !== 'scheduled';
        $regularExaminersLocked = $isEffectiveLocked || $isDecided;

        $canEditSelf = $isKetua ? true : !$regularExaminersLocked;
        $canEditOthers = $isKetua && $regularExaminersLocked;

        // Fetch components with their sub-components for this matakuliah
        $komponenList = KomponenKelayakan::where('matakuliah_id', $mk?->id)
            ->with(['subKomponenKelayakan' => function ($q) {
                $q->orderBy('urutan', 'asc');
            }])
            ->orderBy('urutan', 'asc')
            ->get();

        // Fetch logged-in dosen's evaluation keyed by sub_komponen_kelayakan_id
        $dosenPenilaian = PenilaianKelayakan::where('jadwal_uji_kelayakan_id', $jadwalUjiKelayakan->id)
            ->where('dosen_id', $dosenId)
            ->get()
            ->keyBy('sub_komponen_kelayakan_id');

        $groupsEvaluations = $komponenList->map(function ($komp) use ($dosenPenilaian) {
            $subs = $komp->subKomponenKelayakan->map(function ($sub) use ($komp, $dosenPenilaian) {
                $p = $dosenPenilaian->get($sub->id);

                return [
                    'sub_komponen_id' => $sub->id,
                    'sub_komponen_nama' => $sub->sub_komponen,
                    'is_kritis' => (bool) $sub->is_kritis,
                    'urutan' => $sub->urutan,
                    'komponen_kelayakan_id' => $komp->id,
                    'hasil_penilaian' => $p?->hasil_penilaian ?? null,
                    'catatan' => $p?->catatan ?? '',
                    'has_saved' => $p !== null && !empty($p->hasil_penilaian),
                ];
            });

            return [
                'komponen_kelayakan_id' => $komp->id,
                'komponen_nama' => $komp->komponen,
                'urutan' => $komp->urutan,
                'subs' => $subs,
            ];
        });

        // Flatten sub evaluations for initial form state
        $subEvaluationsFlat = [];
        foreach ($groupsEvaluations as $grp) {
            foreach ($grp['subs'] as $s) {
                $subEvaluationsFlat[] = $s;
            }
        }

        // Fetch all examiners' evaluations summary (ONLY for Ketua Penguji)
        $allPenilaianMap = $isKetua ? PenilaianKelayakan::where('jadwal_uji_kelayakan_id', $jadwalUjiKelayakan->id)
            ->get()
            ->groupBy('dosen_id') : collect([]);

        $rekapPenguji = $isKetua ? $jadwalUjiKelayakan->timPenguji->map(function ($tp) use ($allPenilaianMap, $komponenList) {
            $evals = ($allPenilaianMap->get($tp->dosen_id) ?? collect([]))->keyBy('sub_komponen_kelayakan_id');

            $hasSubmitted = $evals->isNotEmpty();
            $mCount = $evals->where('hasil_penilaian', 'M')->count();
            $bmCount = $evals->where('hasil_penilaian', 'BM')->count();
            $trCount = $evals->where('hasil_penilaian', 'TR')->count();

            $allSubs = $komponenList->flatMap->subKomponenKelayakan;
            $kritisBmCount = 0;
            foreach ($allSubs as $sub) {
                if ($sub->is_kritis && ($evals->get($sub->id)?->hasil_penilaian === 'BM')) {
                    $kritisBmCount++;
                }
            }

            $groups = $komponenList->map(function ($komp) use ($evals) {
                $subs = $komp->subKomponenKelayakan->map(function ($sub) use ($evals) {
                    $ev = $evals->get($sub->id);

                    return [
                        'sub_komponen_id' => $sub->id,
                        'sub_komponen_nama' => $sub->sub_komponen,
                        'is_kritis' => (bool) $sub->is_kritis,
                        'hasil_penilaian' => $ev?->hasil_penilaian ?? null,
                        'catatan' => $ev?->catatan ?? '',
                    ];
                });

                return [
                    'komponen_id' => $komp->id,
                    'komponen_nama' => $komp->komponen,
                    'subs' => $subs,
                ];
            });

            return [
                'dosen_id' => $tp->dosen_id,
                'name' => $tp->dosen?->name ?? '-',
                'peran' => $tp->peran,
                'has_submitted' => $hasSubmitted,
                'm_count' => $mCount,
                'bm_count' => $bmCount,
                'tr_count' => $trCount,
                'kritis_bm_count' => $kritisBmCount,
                'total_count' => $allSubs->count(),
                'groups' => $groups,
            ];
        }) : [];

        $anggotaNames = $k?->anggotaKelompok->map(fn($ak) => $ak->mahasiswa?->name . ' (' . ($ak->mahasiswa?->npp_nim ?? '-') . ')')->join(', ');

        $mahasiswaIds = $k?->anggotaKelompok->pluck('mahasiswa_id')->filter() ?? collect([]);
        $linkBerkas = \App\Models\BerkasUjian::whereHas('pesertaKelas', function ($q) use ($mahasiswaIds, $k) {
            $q->whereIn('mahasiswa_id', $mahasiswaIds)->where('kelas_id', $k?->kelas_id);
        })->whereNotNull('link_berkas')->value('link_berkas');

        $scheduleData = [
            'id' => $jadwalUjiKelayakan->id,
            'kelompok_id' => $jadwalUjiKelayakan->kelompok_id,
            'nama_kelompok' => $k?->nama_kelompok ?? '-',
            'matakuliah_nama' => $mk?->nama ?? '-',
            'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
            'anggota_str' => $anggotaNames,
            'link_berkas' => $linkBerkas,
            'ketua_penguji_id' => $jadwalUjiKelayakan->ketua_penguji_id,
            'ketua_penguji_name' => $jadwalUjiKelayakan->ketuaPenguji?->name ?? '-',
            'is_ketua' => $isKetua,
            'tanggal_uji' => $jadwalUjiKelayakan->tanggal_uji,
            'jam_mulai' => $jadwalUjiKelayakan->jam_mulai,
            'jam_selesai' => $jadwalUjiKelayakan->jam_selesai,
            'ruang' => $jadwalUjiKelayakan->ruang,
            'status_final' => $jadwalUjiKelayakan->status_final,
            'catatan_final' => $jadwalUjiKelayakan->catatan_final,
            'revisi_wajib' => $jadwalUjiKelayakan->revisi_wajib,
            'batas_penyelesaian' => $jadwalUjiKelayakan->batas_penyelesaian ? $jadwalUjiKelayakan->batas_penyelesaian->format('Y-m-d') : null,
            'tanggal_review_ulang' => $jadwalUjiKelayakan->tanggal_review_ulang ? $jadwalUjiKelayakan->tanggal_review_ulang->format('Y-m-d') : null,
            'decided_at' => $jadwalUjiKelayakan->decided_at ? $jadwalUjiKelayakan->decided_at->format('d M Y H:i') : null,
            'groups_evaluations' => $groupsEvaluations,
            'sub_evaluations_flat' => $subEvaluationsFlat,
            'rekap_penguji' => $rekapPenguji,
            'tim_penguji' => $jadwalUjiKelayakan->timPenguji->map(fn($tp) => [
                'dosen_id' => $tp->dosen_id,
                'name' => $tp->dosen?->name ?? '-',
                'peran' => $tp->peran,
            ]),
            'is_effective_locked' => $isEffectiveLocked,
            'can_edit_self' => $canEditSelf,
            'can_edit_others' => $canEditOthers,
            'regular_examiners_locked' => $regularExaminersLocked,
        ];

        return Inertia::render('dosen/uji_kelayakan/show', [
            'schedule' => $scheduleData,
        ]);
    }

    public function storePenilaian(Request $request, JadwalUjiKelayakan $jadwalUjiKelayakan): RedirectResponse
    {
        $dosenId = Auth::id();

        // Verify dosen belongs to tim_penguji
        $isPenguji = PengujiUjiKelayakan::where('jadwal_uji_kelayakan_id', $jadwalUjiKelayakan->id)
            ->where('dosen_id', $dosenId)
            ->exists();

        if (! $isPenguji) {
            abort(403, 'Anda tidak terdaftar sebagai penguji pada jadwal Uji Kelayakan ini.');
        }

        $isKetua = (int) $jadwalUjiKelayakan->ketua_penguji_id === $dosenId;
        $isEffectiveLocked = $jadwalUjiKelayakan->isEffectiveLocked();
        $isDecided = $jadwalUjiKelayakan->status_final !== 'scheduled';
        $regularExaminersLocked = $isEffectiveLocked || $isDecided;

        // If regular examiner and locked out, disallow editing
        if (!$isKetua && $regularExaminersLocked) {
            abort(403, 'Pengisian nilai Uji Kelayakan sudah ditutup atau telah ditetapkan Keputusan Final.');
        }

        $validated = $request->validate([
            'evaluations' => 'required|array',
            'evaluations.*.sub_komponen_id' => 'required|exists:sub_komponen_kelayakan,id',
            'evaluations.*.komponen_kelayakan_id' => 'required|exists:komponen_kelayakan,id',
            'evaluations.*.hasil_penilaian' => 'nullable|string|in:M,BM,TR',
            'evaluations.*.catatan' => 'nullable|string',
            'status_final' => 'nullable|string',
            'catatan_final' => 'nullable|string',
            'revisi_wajib' => 'nullable|string',
            'batas_penyelesaian' => 'nullable|date',
            'tanggal_review_ulang' => 'nullable|date',
        ]);

        // Save sub-component evaluations for logged in dosen
        foreach ($validated['evaluations'] as $eval) {
            PenilaianKelayakan::updateOrCreate(
                [
                    'jadwal_uji_kelayakan_id' => $jadwalUjiKelayakan->id,
                    'dosen_id' => $dosenId,
                    'sub_komponen_kelayakan_id' => $eval['sub_komponen_id'],
                ],
                [
                    'komponen_kelayakan_id' => $eval['komponen_kelayakan_id'],
                    'hasil_penilaian' => $eval['hasil_penilaian'] ?? null,
                    'is_layak' => ($eval['hasil_penilaian'] ?? '') === 'M',
                    'catatan' => $eval['catatan'] ?? null,
                ]
            );
        }

        // If logged-in dosen is Ketua Penguji and submitted final status & notes
        if ($isKetua && !empty($validated['status_final'])) {
            $jadwalUjiKelayakan->update([
                'status_final' => $validated['status_final'],
                'catatan_final' => $validated['catatan_final'] ?? null,
                'revisi_wajib' => $validated['revisi_wajib'] ?? null,
                'batas_penyelesaian' => $validated['batas_penyelesaian'] ?? null,
                'tanggal_review_ulang' => $validated['tanggal_review_ulang'] ?? null,
                'decided_at' => now(),
            ]);
        }

        return redirect()->back()->with('success', 'Penilaian Uji Kelayakan berhasil disimpan.');
    }

    public function storePenilaianDosenLain(Request $request, JadwalUjiKelayakan $jadwalUjiKelayakan, int $targetDosenId): RedirectResponse
    {
        $dosenId = Auth::id();

        // Must be Ketua Penguji
        $isKetua = (int) $jadwalUjiKelayakan->ketua_penguji_id === $dosenId;
        if (!$isKetua) {
            abort(403, 'Hanya Ketua Penguji yang dapat mengedit nilai penguji lain.');
        }

        // Target dosen must be an assigned examiner
        $isTargetPenguji = PengujiUjiKelayakan::where('jadwal_uji_kelayakan_id', $jadwalUjiKelayakan->id)
            ->where('dosen_id', $targetDosenId)
            ->exists();

        if (!$isTargetPenguji) {
            abort(404, 'Dosen target tidak terdaftar dalam tim penguji.');
        }

        $validated = $request->validate([
            'evaluations' => 'required|array',
            'evaluations.*.sub_komponen_id' => 'required|exists:sub_komponen_kelayakan,id',
            'evaluations.*.komponen_kelayakan_id' => 'required|exists:komponen_kelayakan,id',
            'evaluations.*.hasil_penilaian' => 'nullable|string|in:M,BM,TR',
            'evaluations.*.catatan' => 'nullable|string',
        ]);

        foreach ($validated['evaluations'] as $eval) {
            PenilaianKelayakan::updateOrCreate(
                [
                    'jadwal_uji_kelayakan_id' => $jadwalUjiKelayakan->id,
                    'dosen_id' => $targetDosenId,
                    'sub_komponen_kelayakan_id' => $eval['sub_komponen_id'],
                ],
                [
                    'komponen_kelayakan_id' => $eval['komponen_kelayakan_id'],
                    'hasil_penilaian' => $eval['hasil_penilaian'] ?? null,
                    'is_layak' => ($eval['hasil_penilaian'] ?? '') === 'M',
                    'catatan' => $eval['catatan'] ?? null,
                ]
            );
        }

        return redirect()->back()->with('success', 'Penilaian dosen lain berhasil diperbarui oleh Ketua Penguji.');
    }
}
