<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\JadwalUjiKelayakan;
use App\Models\JadwalUjian;
use App\Models\Matakuliah;
use App\Models\PeriodeAkademik;
use App\Services\ProdiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RekapJadwalController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->getRekapResponse($request, false);
    }

    public function indexAdmin(Request $request): Response
    {
        return $this->getRekapResponse($request, true);
    }

    public function cetak(Request $request): Response
    {
        return $this->getCetakResponse($request, false);
    }

    public function cetakAdmin(Request $request): Response
    {
        return $this->getCetakResponse($request, true);
    }

    private function getRekapResponse(Request $request, bool $isAdmin): Response
    {
        $user = Auth::user();

        $periodeList = PeriodeAkademik::orderBy('tahun_ajaran', 'desc')
            ->orderBy('semester', 'desc')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'tahun_ajaran' => $p->tahun_ajaran,
                'semester' => $p->semester,
                'label' => "{$p->tahun_ajaran} ({$p->semester})",
                'is_active' => (bool) $p->is_active,
            ]);

        $activePeriode = PeriodeAkademik::where('is_active', true)->first();

        // 1. Fetch Jadwal Ujian Final / KP / MBKM
        $ujianQuery = JadwalUjian::with([
            'kelompok.kelas.matakuliah',
            'kelompok.kelas.periode',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'pengujiUjian.dosen',
            'pesertaUjian.mahasiswa',
        ]);

        if (! $isAdmin && $user) {
            $ujianQuery->whereHas('kelompok.kelas', fn ($c) => $c->where('koordinator_id', $user->id));
        }

        $ujianSchedules = $ujianQuery
            ->latest('tanggal_ujian')
            ->get()
            ->map(function ($j) {
                $k = $j->kelompok;
                $mk = $k?->kelas?->matakuliah;
                $periode = $k?->kelas?->periode;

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
                    'npp_nim' => $tp->dosen?->npp_nim ?? '-',
                    'peran' => $tp->peran,
                ]);

                return [
                    'id' => 'ujian_'.$j->id,
                    'raw_id' => $j->id,
                    'type' => 'ujian',
                    'type_label' => 'Ujian Final / KP / MBKM',
                    'kelompok_id' => $j->kelompok_id,
                    'nama_kelompok' => $k?->nama_kelompok ?? '-',
                    'matakuliah_nama' => $mk?->nama ?? '-',
                    'periode_id' => $periode?->id,
                    'periode_label' => $periode ? "{$periode->tahun_ajaran} ({$periode->semester})" : '-',
                    'is_active_periode' => (bool) ($periode?->is_active ?? false),
                    'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                    'anggota_str' => $anggotaNames,
                    'tanggal_ujian' => $j->tanggal_ujian,
                    'jam_mulai' => $j->jam_mulai,
                    'jam_selesai' => $j->jam_selesai,
                    'ruang' => $j->ruang,
                    'status_final' => $j->status_final ?? 'scheduled',
                    'tim_penguji' => $timPengujiFormatted,
                ];
            });

        // 2. Fetch Jadwal Uji Kelayakan
        $kelayakanQuery = JadwalUjiKelayakan::with([
            'kelompok.kelas.matakuliah',
            'kelompok.kelas.periode',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'timPenguji.dosen',
        ]);

        if (! $isAdmin && $user) {
            $kelayakanQuery->whereHas('kelompok.kelas', fn ($c) => $c->where('koordinator_id', $user->id));
        }

        $kelayakanSchedules = $kelayakanQuery
            ->latest('tanggal_uji')
            ->get()
            ->map(function ($jk) {
                $k = $jk->kelompok;
                $mk = $k?->kelas?->matakuliah;
                $periode = $k?->kelas?->periode;

                $anggotaNames = $k?->anggotaKelompok->map(fn ($ak) => $ak->mahasiswa?->name.' ('.($ak->mahasiswa?->npp_nim ?? '-').')')->join(', ');

                $timPengujiFormatted = $jk->timPenguji->map(fn ($p) => [
                    'dosen_id' => $p->dosen_id,
                    'name' => $p->dosen?->name ?? '-',
                    'npp_nim' => $p->dosen?->npp_nim ?? '-',
                    'peran' => $p->peran ?? 'Penguji',
                ]);

                return [
                    'id' => 'kelayakan_'.$jk->id,
                    'raw_id' => $jk->id,
                    'type' => 'kelayakan',
                    'type_label' => 'Uji Kelayakan',
                    'kelompok_id' => $jk->kelompok_id,
                    'nama_kelompok' => $k?->nama_kelompok ?? '-',
                    'matakuliah_nama' => $mk?->nama ?? '-',
                    'periode_id' => $periode?->id,
                    'periode_label' => $periode ? "{$periode->tahun_ajaran} ({$periode->semester})" : '-',
                    'is_active_periode' => (bool) ($periode?->is_active ?? false),
                    'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                    'anggota_str' => $anggotaNames,
                    'tanggal_ujian' => $jk->tanggal_uji,
                    'jam_mulai' => $jk->jam_mulai,
                    'jam_selesai' => $jk->jam_selesai,
                    'ruang' => $jk->ruang,
                    'status_final' => $jk->status_kelayakan ?? 'scheduled',
                    'tim_penguji' => $timPengujiFormatted,
                ];
            });

        $matakuliahList = Matakuliah::orderBy('nama', 'asc')->pluck('nama')->toArray();

        return Inertia::render('koordinator/rekap_jadwal/index', [
            'schedules_ujian' => $ujianSchedules,
            'schedules_kelayakan' => $kelayakanSchedules,
            'matakuliah_list' => $matakuliahList,
            'periode_list' => $periodeList,
            'active_periode' => $activePeriode ? [
                'id' => $activePeriode->id,
                'tahun_ajaran' => $activePeriode->tahun_ajaran,
                'semester' => $activePeriode->semester,
                'label' => "{$activePeriode->tahun_ajaran} ({$activePeriode->semester})",
            ] : null,
            'page_title' => $isAdmin ? 'Jadwal Ujian' : 'Rekap Jadwal Ujian & Uji Kelayakan',
            'is_admin' => $isAdmin,
            'koordinator_info' => [
                'name' => $user->name,
                'npp_nim' => $user->npp_nim,
            ],
        ]);
    }

    private function getCetakResponse(Request $request, bool $isAdmin): Response
    {
        $user = Auth::user();
        $idsParam = $request->query('ids');
        $selectedIds = $idsParam ? explode(',', $idsParam) : [];

        // 1. Fetch Ujian Final
        $ujianQuery = JadwalUjian::with([
            'kelompok.kelas.matakuliah',
            'kelompok.kelas.periode',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'pengujiUjian.dosen',
            'pesertaUjian.mahasiswa',
        ]);

        if (! $isAdmin && $user) {
            $ujianQuery->whereHas('kelompok.kelas', fn ($c) => $c->where('koordinator_id', $user->id));
        }

        $ujianSchedules = $ujianQuery
            ->latest('tanggal_ujian')
            ->get()
            ->map(function ($j) {
                $k = $j->kelompok;
                $mk = $k?->kelas?->matakuliah;
                $periode = $k?->kelas?->periode;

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
                    'npp_nim' => $tp->dosen?->npp_nim ?? '-',
                    'peran' => $tp->peran,
                ]);

                $firstStudentNim = $j->pesertaUjian->first()?->mahasiswa?->npp_nim
                    ?? $k?->anggotaKelompok->first()?->mahasiswa?->npp_nim;
                $prodi = ProdiService::resolve($mk?->kode, $firstStudentNim);

                return [
                    'id' => 'ujian_'.$j->id,
                    'raw_id' => $j->id,
                    'type' => 'ujian',
                    'type_label' => 'Ujian Final / KP / MBKM',
                    'kelompok_id' => $j->kelompok_id,
                    'nama_kelompok' => $k?->nama_kelompok ?? '-',
                    'matakuliah_nama' => $mk?->nama ?? '-',
                    'periode_id' => $periode?->id,
                    'periode_label' => $periode ? "{$periode->tahun_ajaran} ({$periode->semester})" : '-',
                    'is_active_periode' => (bool) ($periode?->is_active ?? false),
                    'prodi' => $prodi,
                    'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                    'anggota_str' => $anggotaNames,
                    'tanggal_ujian' => $j->tanggal_ujian,
                    'jam_mulai' => $j->jam_mulai,
                    'jam_selesai' => $j->jam_selesai,
                    'ruang' => $j->ruang,
                    'status_final' => $j->status_final ?? 'scheduled',
                    'tim_penguji' => $timPengujiFormatted,
                ];
            });

        // 2. Fetch Uji Kelayakan
        $kelayakanQuery = JadwalUjiKelayakan::with([
            'kelompok.kelas.matakuliah',
            'kelompok.kelas.periode',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'timPenguji.dosen',
        ]);

        if (! $isAdmin && $user) {
            $kelayakanQuery->whereHas('kelompok.kelas', fn ($c) => $c->where('koordinator_id', $user->id));
        }

        $kelayakanSchedules = $kelayakanQuery
            ->latest('tanggal_uji')
            ->get()
            ->map(function ($jk) {
                $k = $jk->kelompok;
                $mk = $k?->kelas?->matakuliah;
                $periode = $k?->kelas?->periode;

                $anggotaNames = $k?->anggotaKelompok->map(fn ($ak) => $ak->mahasiswa?->name.' ('.($ak->mahasiswa?->npp_nim ?? '-').')')->join(', ');

                $timPengujiFormatted = $jk->timPenguji->map(fn ($p) => [
                    'dosen_id' => $p->dosen_id,
                    'name' => $p->dosen?->name ?? '-',
                    'npp_nim' => $p->dosen?->npp_nim ?? '-',
                    'peran' => $p->peran ?? 'Penguji',
                ]);

                $firstStudentNim = $k?->anggotaKelompok->first()?->mahasiswa?->npp_nim;
                $prodi = ProdiService::resolve($mk?->kode, $firstStudentNim);

                return [
                    'id' => 'kelayakan_'.$jk->id,
                    'raw_id' => $jk->id,
                    'type' => 'kelayakan',
                    'type_label' => 'Uji Kelayakan',
                    'kelompok_id' => $jk->kelompok_id,
                    'nama_kelompok' => $k?->nama_kelompok ?? '-',
                    'matakuliah_nama' => $mk?->nama ?? '-',
                    'periode_id' => $periode?->id,
                    'periode_label' => $periode ? "{$periode->tahun_ajaran} ({$periode->semester})" : '-',
                    'is_active_periode' => (bool) ($periode?->is_active ?? false),
                    'prodi' => $prodi,
                    'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                    'anggota_str' => $anggotaNames,
                    'tanggal_ujian' => $jk->tanggal_uji,
                    'jam_mulai' => $jk->jam_mulai,
                    'jam_selesai' => $jk->jam_selesai,
                    'ruang' => $jk->ruang,
                    'status_final' => $jk->status_kelayakan ?? 'scheduled',
                    'tim_penguji' => $timPengujiFormatted,
                ];
            });

        if (! empty($selectedIds)) {
            $ujianSchedules = $ujianSchedules->filter(fn ($item) => in_array($item['id'], $selectedIds))->values();
            $kelayakanSchedules = $kelayakanSchedules->filter(fn ($item) => in_array($item['id'], $selectedIds))->values();
        }

        $allSchedules = $ujianSchedules->concat($kelayakanSchedules);
        $resolvedProdi = $allSchedules->pluck('prodi')->first() ?? 'Teknik Industri S-1';

        return Inertia::render('koordinator/rekap_jadwal/cetak', [
            'schedules_ujian' => $ujianSchedules,
            'schedules_kelayakan' => $kelayakanSchedules,
            'page_title' => $isAdmin ? 'Jadwal Ujian' : 'Rekap Jadwal Ujian & Uji Kelayakan',
            'is_admin' => $isAdmin,
            'prodi' => $resolvedProdi,
            'koordinator_info' => [
                'name' => $user->name,
                'npp_nim' => $user->npp_nim,
            ],
        ]);
    }
}
