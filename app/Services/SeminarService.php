<?php

namespace App\Services;

use App\Models\AnggotaKelompok;
use App\Models\JudulProyek;
use App\Models\Kelas;
use App\Models\Kelompok;
use App\Models\Matakuliah;
use App\Models\PeriodeAkademik;
use App\Models\PesertaKelas;
use App\Models\Seminar;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SeminarService
{
    public function __construct(
        protected MahasiswaEligibilityService $eligibilityService
    ) {}

    /**
     * Get data required for the Mahasiswa Seminar page.
     */
    public function getMahasiswaSeminarData(int $mahasiswaUserId): array
    {
        $activePeriod = PeriodeAkademik::where('is_active', true)->first();
        $eligibility = $this->eligibilityService->checkEligibility($mahasiswaUserId);

        // Available lecturers dropdown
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

        // Matakuliah ID 4 details
        $matakuliah = Matakuliah::find(4);

        // Fetch student's seminar records
        $seminarList = Seminar::where('mahasiswa_id', $mahasiswaUserId)
            ->with(['matakuliah', 'periode', 'kelompok.kelas.dosen'])
            ->latest('created_at')
            ->get()
            ->map(function ($s) {
                $k = $s->kelompok;
                $kelas = $k?->kelas;
                $dosen = $kelas?->dosen;
                $mk = $s->matakuliah;

                return [
                    'id' => $s->id,
                    'matakuliah_kode' => $mk?->kode ?? '-',
                    'matakuliah_nama' => $mk?->nama ?? '-',
                    'dosen_name' => $dosen?->name ?? '-',
                    'kelompok_nama' => $k?->nama_kelompok ?? '-',
                    'judul_seminar' => $s->judul_seminar,
                    'link_seminar' => $s->link_seminar,
                    'status_publikasi' => (bool) $s->status_publikasi,
                    'status_publikasi_label' => $s->status_publikasi ? 'Sudah Dipublikasikan' : 'Belum Dipublikasikan',
                    'created_at' => $s->created_at ? $s->created_at->format('d M Y H:i') : '-',
                ];
            });

        $hasRegistered = $activePeriod ? Seminar::where('mahasiswa_id', $mahasiswaUserId)
            ->where('matakuliah_id', 4)
            ->where('periode_id', $activePeriod->id)
            ->exists() : false;

        return [
            'active_periode' => $activePeriod ? [
                'id' => $activePeriod->id,
                'tahun_ajaran' => $activePeriod->tahun_ajaran,
                'semester' => $activePeriod->semester,
                'label' => "{$activePeriod->tahun_ajaran} ({$activePeriod->semester})",
            ] : null,
            'matakuliah' => $matakuliah ? [
                'id' => $matakuliah->id,
                'kode' => $matakuliah->kode,
                'nama' => $matakuliah->nama,
            ] : null,
            'dosen_options' => $dosenOptions,
            'seminar_list' => $seminarList,
            'has_registered' => $hasRegistered,
            'eligibility' => $eligibility,
        ];
    }

    /**
     * Store new seminar registration and auto-create class, participant, group, member, and project title.
     */
    public function storeSeminar(array $data, int $mahasiswaUserId): Seminar
    {
        $activePeriod = PeriodeAkademik::where('is_active', true)->firstOrFail();
        $studentUser = User::findOrFail($mahasiswaUserId);
        $studentProdi = $studentUser->mahasiswa?->prodi ?? ProdiService::resolveModel(null, $studentUser->npp_nim);
        $matakuliah = ProdiService::findMatakuliahForProdiByType($studentProdi, 'SEMINAR')
            ?? Matakuliah::find(4)
            ?? Matakuliah::where('nama', 'like', '%Seminar%')->first();
        $matakuliahId = $matakuliah?->id ?? 4;

        $alreadyRegistered = Seminar::where('mahasiswa_id', $mahasiswaUserId)
            ->where('matakuliah_id', $matakuliahId)
            ->where('periode_id', $activePeriod->id)
            ->exists();

        if ($alreadyRegistered) {
            abort(422, 'Anda sudah mendaftar Seminar Publikasi pada periode akademik ini. Pendaftaran hanya dapat dilakukan 1 kali.');
        }

        return DB::transaction(function () use ($data, $mahasiswaUserId, $activePeriod, $studentUser, $studentProdi, $matakuliah, $matakuliahId) {
            $dosenId = (int) $data['dosen_id'];
            $koordinatorId = ProdiService::resolveActiveKoordinator($studentProdi, $matakuliah)?->id
                ?? $matakuliah?->koordinator_id
                ?? $dosenId;

            // 1. Create individual class
            $kelas = Kelas::create([
                'matakuliah_id' => $matakuliahId,
                'periode_id' => $activePeriod->id,
                'koordinator_id' => $koordinatorId,
                'dosen_id' => $dosenId,
                'tipe_kelas' => 'Individu',
            ]);

            // 2. Create PesertaKelas
            $peserta = PesertaKelas::create([
                'kelas_id' => $kelas->id,
                'mahasiswa_id' => $mahasiswaUserId,
            ]);

            // 3. Create Kelompok
            $kelompok = Kelompok::create([
                'kelas_id' => $kelas->id,
                'nama_kelompok' => 'Seminar - ' . $studentUser->npp_nim,
            ]);

            // 4. Create AnggotaKelompok
            AnggotaKelompok::create([
                'kelompok_id' => $kelompok->id,
                'mahasiswa_id' => $mahasiswaUserId,
            ]);

            // 5. Create JudulProyek
            JudulProyek::create([
                'kelompok_id' => $kelompok->id,
                'judul_proyek' => $data['judul_seminar'],
            ]);

            // 6. Create Seminar record
            $seminar = Seminar::create([
                'mahasiswa_id' => $mahasiswaUserId,
                'matakuliah_id' => $matakuliahId,
                'periode_id' => $activePeriod->id,
                'kelompok_id' => $kelompok->id,
                'judul_seminar' => $data['judul_seminar'],
                'link_seminar' => $data['link_seminar'],
                'status_publikasi' => (bool) $data['status_publikasi'],
            ]);

            return $seminar;
        });
    }
}
