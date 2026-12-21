<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\JadwalUjian;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class JadwalUjianMahasiswaController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        // Get schedules where user is a participant or member of the group
        $schedules = JadwalUjian::with([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'pengujiUjian.dosen',
            'pesertaUjian.mahasiswa.mahasiswa',
            'dokumenUjian',
        ])
        ->whereHas('kelompok.kelas.periode', fn ($q) => $q->where('is_active', true))
        ->where(function ($q) use ($user) {
            $q->whereHas('pesertaUjian', fn ($pu) => $pu->where('mahasiswa_user_id', $user->id))
              ->orWhereHas('kelompok.anggotaKelompok', fn ($ak) => $ak->where('mahasiswa_id', $user->id));
        })
        ->latest('tanggal_ujian')
        ->get()
        ->map(function ($j) {
            $k = $j->kelompok;
            $mk = $k?->kelas?->matakuliah;

            $timPengujiFormatted = $j->pengujiUjian->map(function ($pu) {
                return [
                    'dosen_id' => $pu->dosen_id,
                    'name' => $pu->dosen?->name ?? '-',
                    'npp_nim' => $pu->dosen?->npp_nim ?? '-',
                    'peran' => $pu->peran,
                ];
            });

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
                'ketua_penguji_name' => $j->ketuaPenguji?->name ?? '-',
                'tim_penguji' => $timPengujiFormatted,
                'catatan_final' => $j->catatan_final,
            ];
        });

        return Inertia::render('mahasiswa/jadwal_ujian/index', [
            'schedules' => $schedules,
        ]);
    }
}
