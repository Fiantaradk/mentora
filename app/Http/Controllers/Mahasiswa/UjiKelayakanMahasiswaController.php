<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelompok;
use App\Models\JadwalUjiKelayakan;
use App\Models\KomponenKelayakan;
use App\Models\PenilaianKelayakan;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class UjiKelayakanMahasiswaController extends Controller
{
    public function index(): Response
    {
        $mahasiswaUserId = Auth::id();

        // Get groups student belongs to
        $kelompokList = AnggotaKelompok::where('mahasiswa_id', $mahasiswaUserId)
            ->with(['kelompok.kelas.matakuliah'])
            ->get();

        $kelompokIds = $kelompokList->pluck('kelompok_id');

        // Check if student's course has komponen_kelayakan
        $hasKomponenKelayakan = $kelompokList->contains(function ($ak) {
            $mkId = $ak->kelompok?->kelas?->matakuliah_id;
            return $mkId && KomponenKelayakan::where('matakuliah_id', $mkId)->exists();
        });

        $schedules = JadwalUjiKelayakan::with([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'timPenguji.dosen',
            'penilaian.komponenKelayakan',
            'penilaian.dosen',
        ])
        ->whereIn('kelompok_id', $kelompokIds)
        ->whereHas('kelompok.kelas.matakuliah', function ($q) {
            $q->whereIn('id', KomponenKelayakan::pluck('matakuliah_id')->unique());
        })
        ->latest('tanggal_uji')
        ->get()
        ->map(function ($j) {
            $k = $j->kelompok;
            $mk = $k?->kelas?->matakuliah;

            $komponenList = KomponenKelayakan::where('matakuliah_id', $mk?->id)
                ->with(['subKomponenKelayakan' => function ($q) {
                    $q->orderBy('urutan', 'asc');
                }])
                ->orderBy('urutan', 'asc')
                ->get();

            // Group all evaluations by sub_komponen_kelayakan_id
            $evaluationsBySub = $j->penilaian->groupBy('sub_komponen_kelayakan_id');

            $komponenBreakdown = $komponenList->map(function ($komp) use ($evaluationsBySub) {
                $subs = $komp->subKomponenKelayakan->map(function ($sub) use ($evaluationsBySub) {
                    $evals = $evaluationsBySub->get($sub->id, collect([]));

                    return [
                        'id' => $sub->id,
                        'sub_komponen' => $sub->sub_komponen,
                        'is_kritis' => (bool) $sub->is_kritis,
                        'urutan' => $sub->urutan,
                        'evaluasi_dosen' => $evals->map(fn($e) => [
                            'dosen_name' => $e->dosen?->name ?? '-',
                            'hasil_penilaian' => $e->hasil_penilaian,
                            'is_layak' => (bool) $e->is_layak,
                            'catatan' => $e->catatan,
                        ]),
                    ];
                });

                return [
                    'id' => $komp->id,
                    'komponen' => $komp->komponen,
                    'urutan' => $komp->urutan,
                    'subs' => $subs,
                ];
            });

            $anggotaList = $k?->anggotaKelompok->map(fn($ak) => [
                'name' => $ak->mahasiswa?->name ?? '-',
                'nim' => $ak->mahasiswa?->npp_nim ?? '-',
            ]);

            return [
                'id' => $j->id,
                'nama_kelompok' => $k?->nama_kelompok ?? '-',
                'matakuliah_nama' => $mk?->nama ?? '-',
                'matakuliah_kode' => $mk?->kode ?? '-',
                'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                'anggota' => $anggotaList,
                'ketua_penguji_name' => $j->ketuaPenguji?->name ?? '-',
                'tim_penguji' => $j->timPenguji->map(fn($tp) => [
                    'name' => $tp->dosen?->name ?? '-',
                    'peran' => $tp->peran,
                ]),
                'tanggal_uji' => $j->tanggal_uji,
                'jam_mulai' => $j->jam_mulai,
                'jam_selesai' => $j->jam_selesai,
                'ruang' => $j->ruang,
                'status_final' => $j->status_final,
                'catatan_final' => $j->catatan_final,
                'revisi_wajib' => $j->revisi_wajib,
                'batas_penyelesaian' => $j->batas_penyelesaian ? $j->batas_penyelesaian->format('d M Y') : null,
                'tanggal_review_ulang' => $j->tanggal_review_ulang ? $j->tanggal_review_ulang->format('d M Y') : null,
                'decided_at' => $j->decided_at ? $j->decided_at->format('d M Y H:i') : null,
                'komponen_breakdown' => $komponenBreakdown,
            ];
        });

        return Inertia::render('mahasiswa/uji_kelayakan/index', [
            'has_komponen_kelayakan' => $hasKomponenKelayakan,
            'schedules' => $schedules,
        ]);
    }
}
