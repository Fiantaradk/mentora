<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Matakuliah;
use App\Models\PeriodeAkademik;
use App\Models\PesertaKelas;
use App\Models\RegistrasiMk;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class KelasService
{
    /**
     * Get data required for the index page.
     */
    public function getIndexData(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        $query = Kelas::with(['matakuliah', 'periode', 'koordinator', 'dosen'])
            ->where('tipe_kelas', 'Grup')
            ->where('koordinator_id', $user->id);
        KoordinatorPeriodeService::applyPeriodeFilter($query, '');

        if ($user && $user->hasRole('Koordinator') && ! $user->hasRole('Admin')) {
            $query->where('koordinator_id', $user->id);
        }

        $kelas = $query->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'matakuliah_id' => $item->matakuliah_id,
                    'matakuliah' => $item->matakuliah?->nama ?? '-',
                    'periode_id' => $item->periode_id,
                    'periode' => $item->periode ? ($item->periode->tahun_ajaran.' '.$item->periode->semester) : '-',
                    'koordinator_id' => $item->koordinator_id,
                    'koordinator' => $item->koordinator?->name ?? '-',
                    'dosen_id' => $item->dosen_id,
                    'dosen' => $item->dosen?->name ?? '-',
                    'tipe_kelas' => $item->tipe_kelas,
                ];
            });

        $matakuliahOptions = Matakuliah::all()->map(function ($m) {
            return [
                'value' => $m->id,
                'label' => "{$m->kode} - {$m->nama}",
            ];
        });

        $periodeOptions = PeriodeAkademik::all()->map(function ($p) {
            return [
                'value' => $p->id,
                'label' => "{$p->tahun_ajaran} ({$p->semester})",
            ];
        });

        $userOptions = User::with('roles')
            ->whereHas('roles', function ($query) {
                $query->where('name', 'Dosen')
                    ->orWhere('name', 'Koordinator');
            })
            ->get()
            ->map(function ($u) {
                return [
                    'value' => $u->id,
                    'label' => $u->name.($u->npp_nim ? " ({$u->npp_nim})" : ''),
                ];
            });

        return [
            'kelas' => $kelas,
            'matakuliah_options' => $matakuliahOptions,
            'periode_options' => $periodeOptions,
            'user_options' => $userOptions,
        ];
    }

    /**
     * Get data required for the show page.
     */
    public function getShowData(Kelas $kelas): array
    {
        $kelas->loadMissing(['matakuliah', 'periode', 'koordinator', 'dosen']);

        // Ambil semua ID kelas yang memiliki matakuliah_id dan periode_id yang sama
        $allClassIdsSameMk = Kelas::where('matakuliah_id', $kelas->matakuliah_id)
            ->where('periode_id', $kelas->periode_id)
            ->pluck('id')
            ->toArray();

        // Ambil data peserta_kelas untuk seluruh kelas di matakuliah & periode yang sama
        $allEnrolledRecords = PesertaKelas::whereIn('kelas_id', $allClassIdsSameMk)
            ->with(['kelas.dosen'])
            ->get();

        $enrolledInThisClass = [];
        $enrolledInOtherClasses = [];

        foreach ($allEnrolledRecords as $record) {
            if ($record->kelas_id == $kelas->id) {
                $enrolledInThisClass[] = $record->mahasiswa_id;
            } else {
                $dosenName = $record->kelas?->dosen?->name ?? 'Dosen Lain';
                $enrolledInOtherClasses[$record->mahasiswa_id] = "Kelas Dosen {$dosenName}";
            }
        }

        // Ambil daftar mahasiswa dari registrasi_mk yang sesuai dengan matakuliah_id dan periode_id kelas ini
        $registrasiList = RegistrasiMk::has('user')
            ->with(['user.mahasiswa.academicInfo'])
            ->where('matakuliah_id', $kelas->matakuliah_id)
            ->where('periode_id', $kelas->periode_id)
            ->get();

        $pesertaCandidates = $registrasiList->map(function ($reg) use ($enrolledInThisClass, $enrolledInOtherClasses) {
            $user = $reg->user;
            $academicInfo = $user?->mahasiswa?->academicInfo;
            $mhsId = $user?->id;
            $isEnrolled = in_array($mhsId, $enrolledInThisClass);
            $isEnrolledOther = isset($enrolledInOtherClasses[$mhsId]);
            $otherClassInfo = $isEnrolledOther ? $enrolledInOtherClasses[$mhsId] : null;

            return [
                'id' => $mhsId,
                'registrasi_id' => $reg->id,
                'name' => $user?->name ?? '-',
                'npp_nim' => $user?->npp_nim ?? '-',
                'email' => $user?->email ?? '-',
                'phone' => $user?->phone ?? '-',
                'semester' => $academicInfo?->semester ?? '-',
                'sks' => $academicInfo?->sks ?? '-',
                'ipk' => $academicInfo?->ipk ?? '-',
                'is_peserta' => $isEnrolled,
                'is_disabled' => $isEnrolledOther,
                'other_class_info' => $otherClassInfo,
                'tanggal_registrasi' => $reg->created_at ? $reg->created_at->format('d M Y H:i') : '-',
            ];
        });

        $kelasData = [
            'id' => $kelas->id,
            'matakuliah_id' => $kelas->matakuliah_id,
            'matakuliah_kode' => $kelas->matakuliah?->kode ?? '-',
            'matakuliah_nama' => $kelas->matakuliah?->nama ?? '-',
            'matakuliah_sks' => $kelas->matakuliah?->sks ?? '-',
            'periode_id' => $kelas->periode_id,
            'periode' => $kelas->periode ? ($kelas->periode->tahun_ajaran.' '.$kelas->periode->semester) : '-',
            'koordinator_id' => $kelas->koordinator_id,
            'koordinator' => $kelas->koordinator?->name ?? '-',
            'dosen_id' => $kelas->dosen_id,
            'dosen' => $kelas->dosen?->name ?? '-',
            'tipe_kelas' => $kelas->tipe_kelas,
            'total_peserta' => count($enrolledInThisClass),
            'total_kandidat' => $registrasiList->count(),
        ];

        return [
            'kelas' => $kelasData,
            'peserta_candidates' => $pesertaCandidates,
        ];
    }

    /**
     * Sync students assigned to the given class.
     */
    public function syncPeserta(Kelas $kelas, array $selectedIds): void
    {
        // Ambil kelas lain untuk MK dan Periode yang sama
        $otherClassIds = Kelas::where('matakuliah_id', $kelas->matakuliah_id)
            ->where('periode_id', $kelas->periode_id)
            ->where('id', '!=', $kelas->id)
            ->pluck('id')
            ->toArray();

        // Cari mahasiswa yang sudah terdaftar di kelas lain
        $alreadyInOtherClassIds = PesertaKelas::whereIn('kelas_id', $otherClassIds)
            ->pluck('mahasiswa_id')
            ->toArray();

        // Filter: Hapus mahasiswa yang sudah terdaftar di kelas lain dari daftar yang akan disimpan
        $selectedIds = array_values(array_diff($selectedIds, $alreadyInOtherClassIds));

        // Filter: Hanya mahasiswa yang terdaftar di registrasi_mk untuk matakuliah & periode akademik kelas ini
        $registeredUserIds = RegistrasiMk::where('matakuliah_id', $kelas->matakuliah_id)
            ->where('periode_id', $kelas->periode_id)
            ->whereIn('user_id', $selectedIds)
            ->pluck('user_id')
            ->toArray();

        $selectedIds = array_values(array_intersect($selectedIds, $registeredUserIds));

        // Hapus peserta yang tidak dicentang lagi di kelas ini
        PesertaKelas::where('kelas_id', $kelas->id)
            ->whereNotIn('mahasiswa_id', $selectedIds)
            ->delete();

        // Ambil data yang sudah ada di kelas ini
        $existingIds = PesertaKelas::where('kelas_id', $kelas->id)
            ->pluck('mahasiswa_id')
            ->toArray();

        // Tambah mahasiswa baru
        $newIds = array_diff($selectedIds, $existingIds);
        foreach ($newIds as $mhsId) {
            PesertaKelas::create([
                'kelas_id' => $kelas->id,
                'mahasiswa_id' => $mhsId,
            ]);
        }
    }
}
