<?php

namespace App\Services;

use App\Models\AnggotaKelompok;
use App\Models\Kelas;
use App\Models\Kelompok;
use App\Models\PesertaKelas;

class KelompokService
{
    /**
     * Get list of classes assigned to the lecturer.
     */
    public function getIndexData(int $dosenUserId): array
    {
        $kelasList = Kelas::with(['matakuliah', 'periode', 'koordinator', 'pesertaKelas', 'kelompoks.anggotaKelompok'])
            ->where('dosen_id', $dosenUserId)
            ->where('tipe_kelas', 'Grup')
            ->whereHas('periode', fn ($q) => $q->where('is_active', true))
            ->get()
            ->map(function ($kelas) {
                $totalPeserta = $kelas->pesertaKelas->count();
                $totalKelompok = $kelas->kelompoks->count();

                // Count unique students who are already in a group in this class from eager-loaded relation (0 extra queries)
                $totalMahasiswaBerkelompok = $kelas->kelompoks
                    ->flatMap(fn ($kelompok) => $kelompok->anggotaKelompok)
                    ->pluck('mahasiswa_id')
                    ->unique()
                    ->count();

                return [
                    'id' => $kelas->id,
                    'matakuliah_kode' => $kelas->matakuliah?->kode ?? '-',
                    'matakuliah_nama' => $kelas->matakuliah?->nama ?? '-',
                    'matakuliah_sks' => $kelas->matakuliah?->sks ?? '-',
                    'periode' => $kelas->periode ? ($kelas->periode->tahun_ajaran.' '.$kelas->periode->semester) : '-',
                    'koordinator' => $kelas->koordinator?->name ?? '-',
                    'tipe_kelas' => $kelas->tipe_kelas,
                    'total_peserta' => $totalPeserta,
                    'total_kelompok' => $totalKelompok,
                    'total_mahasiswa_berkelompok' => $totalMahasiswaBerkelompok,
                ];
            });

        return [
            'kelas_list' => $kelasList,
        ];
    }

    /**
     * Get detailed group and student data for a specific class assigned to the lecturer.
     */
    public function getShowData(Kelas $kelas, int $dosenUserId): array
    {
        $this->authorizeDosenAccess($kelas, $dosenUserId);

        $kelas->loadMissing(['matakuliah', 'periode', 'koordinator', 'dosen']);

        // Fetch groups in this class with their members
        $kelompoks = Kelompok::where('kelas_id', $kelas->id)
            ->with(['anggotaKelompok.mahasiswa.mahasiswa.academicInfo'])
            ->get();

        // Build a mapping of student ID -> group info in this class
        $assignedMap = [];
        foreach ($kelompoks as $kelompokItem) {
            foreach ($kelompokItem->anggotaKelompok as $anggota) {
                $assignedMap[$anggota->mahasiswa_id] = [
                    'kelompok_id' => $kelompokItem->id,
                    'nama_kelompok' => $kelompokItem->nama_kelompok,
                ];
            }
        }

        // Format groups list
        $kelompokData = $kelompoks->map(function ($k) {
            $members = $k->anggotaKelompok->map(function ($anggota) {
                $user = $anggota->mahasiswa;
                $academicInfo = $user?->mahasiswa?->academicInfo;

                return [
                    'id' => $user?->id,
                    'name' => $user?->name ?? '-',
                    'npp_nim' => $user?->npp_nim ?? '-',
                    'email' => $user?->email ?? '-',
                    'phone' => $user?->phone ?? '-',
                    'semester' => $academicInfo?->semester ?? '-',
                    'sks' => $academicInfo?->sks ?? '-',
                    'ipk' => $academicInfo?->ipk ?? '-',
                ];
            });

            return [
                'id' => $k->id,
                'nama_kelompok' => $k->nama_kelompok,
                'total_anggota' => $members->count(),
                'anggota' => $members,
            ];
        });

        // Fetch participants in this class (peserta_kelas) matching registrasi_mk for this matakuliah & periode
        $pesertaList = PesertaKelas::where('kelas_id', $kelas->id)
            ->whereHas('mahasiswa.registrasiMk', function ($q) use ($kelas) {
                $q->where('matakuliah_id', $kelas->matakuliah_id)
                    ->where('periode_id', $kelas->periode_id);
            })
            ->with(['mahasiswa.mahasiswa.academicInfo'])
            ->get();

        $pesertaCandidates = $pesertaList->map(function ($peserta) use ($assignedMap) {
            $user = $peserta->mahasiswa;
            $academicInfo = $user?->mahasiswa?->academicInfo;
            $mhsId = $user?->id;

            $assignedGroup = $assignedMap[$mhsId] ?? null;

            return [
                'id' => $mhsId,
                'name' => $user?->name ?? '-',
                'npp_nim' => $user?->npp_nim ?? '-',
                'email' => $user?->email ?? '-',
                'phone' => $user?->phone ?? '-',
                'semester' => $academicInfo?->semester ?? '-',
                'sks' => $academicInfo?->sks ?? '-',
                'ipk' => $academicInfo?->ipk ?? '-',
                'assigned_kelompok_id' => $assignedGroup['kelompok_id'] ?? null,
                'assigned_kelompok_nama' => $assignedGroup['nama_kelompok'] ?? null,
            ];
        });

        $kelasData = [
            'id' => $kelas->id,
            'matakuliah_kode' => $kelas->matakuliah?->kode ?? '-',
            'matakuliah_nama' => $kelas->matakuliah?->nama ?? '-',
            'matakuliah_sks' => $kelas->matakuliah?->sks ?? '-',
            'periode' => $kelas->periode ? ($kelas->periode->tahun_ajaran.' '.$kelas->periode->semester) : '-',
            'koordinator' => $kelas->koordinator?->name ?? '-',
            'dosen' => $kelas->dosen?->name ?? '-',
            'tipe_kelas' => $kelas->tipe_kelas,
            'total_peserta' => $pesertaCandidates->count(),
            'total_kelompok' => $kelompokData->count(),
            'total_terbagi' => count($assignedMap),
        ];

        return [
            'kelas' => $kelasData,
            'kelompok_list' => $kelompokData,
            'peserta_candidates' => $pesertaCandidates,
        ];
    }

    /**
     * Store a new group in a class.
     */
    public function storeKelompok(Kelas $kelas, array $data, int $dosenUserId): Kelompok
    {
        $this->authorizeDosenAccess($kelas, $dosenUserId);

        return Kelompok::create([
            'kelas_id' => $kelas->id,
            'nama_kelompok' => $data['nama_kelompok'],
        ]);
    }

    /**
     * Update an existing group.
     */
    public function updateKelompok(Kelompok $kelompok, array $data, int $dosenUserId): void
    {
        $kelompok->loadMissing('kelas');
        $this->authorizeDosenAccess($kelompok->kelas, $dosenUserId);

        $kelompok->update([
            'nama_kelompok' => $data['nama_kelompok'],
        ]);
    }

    /**
     * Delete a group.
     */
    public function deleteKelompok(Kelompok $kelompok, int $dosenUserId): void
    {
        $kelompok->loadMissing('kelas');
        $this->authorizeDosenAccess($kelompok->kelas, $dosenUserId);

        $kelompok->delete();
    }

    /**
     * Sync group members strictly ensuring 1 student per group within the class.
     */
    public function syncAnggota(Kelompok $kelompok, array $mahasiswaIds, int $dosenUserId): void
    {
        $kelompok->loadMissing('kelas');
        $this->authorizeDosenAccess($kelompok->kelas, $dosenUserId);

        $kelasId = $kelompok->kelas_id;

        // Rule 1: Mahasiswa must exist in peserta_kelas for this class
        $validPesertaIds = PesertaKelas::where('kelas_id', $kelasId)
            ->whereIn('mahasiswa_id', $mahasiswaIds)
            ->pluck('mahasiswa_id')
            ->toArray();

        // Rule 2: Mahasiswa must NOT be assigned to another group in the same class
        $otherGroupIds = Kelompok::where('kelas_id', $kelasId)
            ->where('id', '!=', $kelompok->id)
            ->pluck('id')
            ->toArray();

        $alreadyInOtherGroups = AnggotaKelompok::whereIn('kelompok_id', $otherGroupIds)
            ->pluck('mahasiswa_id')
            ->toArray();

        $finalIds = array_values(array_diff($validPesertaIds, $alreadyInOtherGroups));

        // Delete removed members
        AnggotaKelompok::where('kelompok_id', $kelompok->id)
            ->whereNotIn('mahasiswa_id', $finalIds)
            ->delete();

        // Add new members
        $existingMemberIds = AnggotaKelompok::where('kelompok_id', $kelompok->id)
            ->pluck('mahasiswa_id')
            ->toArray();

        $newIds = array_diff($finalIds, $existingMemberIds);
        foreach ($newIds as $mhsId) {
            AnggotaKelompok::create([
                'kelompok_id' => $kelompok->id,
                'mahasiswa_id' => $mhsId,
            ]);
        }
    }

    /**
     * Helper to verify lecturer owns the class.
     */
    protected function authorizeDosenAccess(Kelas $kelas, int $dosenUserId): void
    {
        if ((int) $kelas->dosen_id !== (int) $dosenUserId) {
            abort(403, 'Anda tidak memiliki akses ke kelas ini.');
        }
    }
}
