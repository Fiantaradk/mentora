<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\BerkasUjian;
use App\Models\JadwalUjiKelayakan;
use App\Models\Kelompok;
use App\Models\KomponenKelayakan;
use App\Models\PengujiUjiKelayakan;
use App\Models\PesertaKelas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

use App\Models\PesertaUjiKelayakan;
use App\Services\JadwalNotificationService;
use App\Services\KoordinatorPeriodeService;

class UjiKelayakanKoordinatorController extends Controller
{
    public function index(): Response
    {
        // 1. Fetch all available lecturers (Dosen) for examiner options
        $dosenList = User::whereHas('roles', function ($q) {
            $q->where('name', 'Dosen');
        })->get(['id', 'name', 'npp_nim']);

        /** @var User|null $user */
        $user = Auth::user();
        $isKoordinatorOnly = (bool) ($user && $user->hasRole('Koordinator'));

        $mkWithKelayakanIds = KomponenKelayakan::pluck('matakuliah_id')->unique();

        // 2. Fetch eligible groups:
        // Cukup cek apakah ada anggota kelompok dengan berkas ujian verified di periode aktif (atau sudah ada jadwal),
        // karena mahasiswa yang masuk ke verifikasi berkas dipastikan sudah menyelesaikan bimbingan.
        $eligibleQuery = Kelompok::with([
            'kelas.matakuliah',
            'kelas.dosen',
            'anggotaKelompok.mahasiswa',
            'judul',
        ])
        ->whereHas('kelas.matakuliah', function ($q) use ($mkWithKelayakanIds) {
            $q->whereIn('id', $mkWithKelayakanIds);
        })
        ->where(function ($q) {
            $q->whereHas('anggotaKelompok', function ($akQuery) {
                $akQuery->whereExists(function ($sub) {
                    $sub->selectRaw(1)
                        ->from('peserta_kelas')
                        ->join('berkas_ujian', 'berkas_ujian.peserta_kelas_id', '=', 'peserta_kelas.id')
                        ->whereColumn('peserta_kelas.mahasiswa_id', 'anggota_kelompok.mahasiswa_id')
                        ->whereColumn('peserta_kelas.kelas_id', 'kelompok.kelas_id')
                        ->where('berkas_ujian.status', 'verified');
                });
            })
            ->orWhereIn('id', JadwalUjiKelayakan::select('kelompok_id'));
        });
        KoordinatorPeriodeService::applyPeriodeFilter($eligibleQuery, 'kelas.periode');

        if ($isKoordinatorOnly && $user) {
            $eligibleQuery->whereHas('kelas', function ($q) use ($user) {
                $q->where('koordinator_id', $user->id);
            });
        }

        $rawKelompoks = $eligibleQuery->get();

        if ($rawKelompoks->isEmpty()) {
            $eligibleKelompoks = collect();
        } else {
            $kelasIds = $rawKelompoks->pluck('kelas_id')->filter()->unique()->toArray();
            $mhsIds = $rawKelompoks->flatMap(fn ($k) => $k->anggotaKelompok->pluck('mahasiswa_id'))->filter()->unique()->toArray();
            $kelompokIds = $rawKelompoks->pluck('id')->toArray();

            $pesertaKelasMap = PesertaKelas::whereIn('kelas_id', $kelasIds)
                ->whereIn('mahasiswa_id', $mhsIds)
                ->with('berkasUjian')
                ->get()
                ->keyBy(fn ($pk) => "{$pk->mahasiswa_id}_{$pk->kelas_id}");

            $prevScheduleMap = JadwalUjiKelayakan::whereIn('kelompok_id', $kelompokIds)
                ->latest('updated_at')
                ->get()
                ->groupBy('kelompok_id');

            $eligibleKelompoks = $rawKelompoks->map(function ($k) use ($pesertaKelasMap, $prevScheduleMap) {
                $mk = $k->kelas?->matakuliah;

                $anggotaDetails = $k->anggotaKelompok->map(function ($ak) use ($k, $pesertaKelasMap) {
                    $mhs = $ak->mahasiswa;
                    $key = "{$mhs?->id}_{$k->kelas_id}";
                    $peserta = $pesertaKelasMap->get($key);
                    $berkas = $peserta?->berkasUjian;

                    if (! $berkas) {
                        $stage = 'belum_upload';
                        $berkasStatus = 'belum_upload';
                        $statusLabel = 'Belum Unggah Berkas';
                        $statusColor = 'red';
                    } elseif ($berkas->status === 'pending') {
                        $stage = 'pemberkasan';
                        $berkasStatus = 'pending';
                        $statusLabel = 'Pending Verifikasi Admin';
                        $statusColor = 'blue';
                    } elseif ($berkas->status === 'verified') {
                        $stage = 'pemberkasan';
                        $berkasStatus = 'verified';
                        $statusLabel = 'Berkas Verified Admin';
                        $statusColor = 'emerald';
                    } else {
                        $stage = 'pemberkasan';
                        $berkasStatus = 'not_verified';
                        $statusLabel = 'Berkas Ditolak Admin';
                        $statusColor = 'red';
                    }

                    return [
                        'id' => $mhs?->id,
                        'name' => $mhs?->name ?? '-',
                        'nim' => $mhs?->npp_nim ?? '-',
                        'stage' => $stage,
                        'berkas_status' => $berkasStatus,
                        'status_label' => $statusLabel,
                        'status_color' => $statusColor,
                    ];
                });

                $anggotaNames = $anggotaDetails->map(fn ($a) => "{$a['name']} ({$a['nim']})")->join(', ');

                $prevSchedule = $prevScheduleMap->get($k->id)?->first();
                $isRescheduleNeeded = false;
                $rescheduleStatus = null;

                if ($prevSchedule && in_array($prevSchedule->status_final, ['revisi', 'tidak_layak'])) {
                    $isRescheduleNeeded = true;
                    $rescheduleStatus = $prevSchedule->status_final;
                }

                return [
                    'id' => $k->id,
                    'nama_kelompok' => $k->nama_kelompok,
                    'matakuliah_nama' => $mk?->nama ?? '-',
                    'matakuliah_kode' => $mk?->kode ?? '-',
                    'judul_proyek' => $k->judul?->judul_proyek ?? '-',
                    'anggota_str' => $anggotaNames,
                    'anggota_details' => $anggotaDetails,
                    'label' => "{$k->nama_kelompok} - {$mk?->nama} [{$anggotaNames}]",
                    'is_reschedule_needed' => $isRescheduleNeeded,
                    'reschedule_status' => $rescheduleStatus,
                ];
            });
        }

        // 3. Fetch existing schedules
        $scheduleQuery = JadwalUjiKelayakan::with([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'timPenguji.dosen',
            'pesertaUji.mahasiswa',
            'koordinator',
        ])
        ->whereHas('kelompok.kelas.matakuliah', function ($q) {
            $q->whereIn('id', KomponenKelayakan::pluck('matakuliah_id')->unique());
        });
        KoordinatorPeriodeService::applyPeriodeFilter($scheduleQuery, 'kelompok.kelas.periode');

        if ($isKoordinatorOnly && $user) {
            $scheduleQuery->whereHas('kelompok.kelas', function ($q) use ($user) {
                $q->where('koordinator_id', $user->id);
            });
        }

        $schedules = $scheduleQuery
        ->latest('updated_at')
        ->get()
        ->map(function ($j) {
            $k = $j->kelompok;
            $mk = $k?->kelas?->matakuliah;

            $pesertaMhsIds = $j->pesertaUji->pluck('mahasiswa_id')->toArray();
            if (!empty($pesertaMhsIds)) {
                $anggotaNames = $k?->anggotaKelompok
                    ->whereIn('mahasiswa_id', $pesertaMhsIds)
                    ->map(fn($ak) => $ak->mahasiswa?->name . ' (' . ($ak->mahasiswa?->npp_nim ?? '-') . ')')
                    ->join(', ');
            } else {
                $pesertaMhsIds = $k?->anggotaKelompok->pluck('mahasiswa_id')->toArray() ?? [];
                $anggotaNames = $k?->anggotaKelompok->map(fn($ak) => $ak->mahasiswa?->name . ' (' . ($ak->mahasiswa?->npp_nim ?? '-') . ')')->join(', ');
            }

            return [
                'id' => $j->id,
                'kelompok_id' => $j->kelompok_id,
                'nama_kelompok' => $k?->nama_kelompok ?? '-',
                'matakuliah_nama' => $mk?->nama ?? '-',
                'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
                'anggota_str' => $anggotaNames,
                'peserta_mahasiswa_ids' => $pesertaMhsIds,
                'ketua_penguji_id' => $j->ketua_penguji_id,
                'ketua_penguji_name' => $j->ketuaPenguji?->name ?? '-',
                'penguji_anggota_ids' => $j->timPenguji->where('peran', 'anggota')->pluck('dosen_id')->toArray(),
                'tim_penguji' => $j->timPenguji->map(fn($tp) => [
                    'dosen_id' => $tp->dosen_id,
                    'name' => $tp->dosen?->name ?? '-',
                    'peran' => $tp->peran,
                ]),
                'tanggal_uji' => $j->tanggal_uji,
                'jam_mulai' => $j->jam_mulai,
                'jam_selesai' => $j->jam_selesai,
                'ruang' => $j->ruang,
                'status_final' => $j->status_final,
                'catatan_final' => $j->catatan_final,
                'decided_at' => $j->decided_at ? $j->decided_at->format('d M Y H:i') : null,
                'koordinator_name' => $j->koordinator?->name ?? '-',
                'is_locked' => (bool) $j->is_locked,
                'unlocked_by_koordinator' => (bool) $j->unlocked_by_koordinator,
                'is_auto_locked' => $j->tanggal_uji ? now()->greaterThan(\Carbon\Carbon::parse($j->tanggal_uji)->addDay()->endOfDay()) : false,
                'is_effective_locked' => $j->isEffectiveLocked(),
            ];
        });

        return Inertia::render('koordinator/uji_kelayakan/index', [
            'eligible_kelompoks' => $eligibleKelompoks,
            'dosen_list' => $dosenList,
            'schedules' => $schedules,
        ]);
    }

    public function toggleLock(JadwalUjiKelayakan $jadwalUjiKelayakan): RedirectResponse
    {
        $this->checkAuthorization($jadwalUjiKelayakan);
        $isCurrentlyLocked = $jadwalUjiKelayakan->isEffectiveLocked();

        if ($isCurrentlyLocked) {
            $jadwalUjiKelayakan->update([
                'is_locked' => false,
                'unlocked_by_koordinator' => true,
            ]);
            $msg = 'Jadwal Uji Kelayakan berhasil dibuka (unlocked). Dosen penguji dapat mengisi evaluasi kembali.';
        } else {
            $jadwalUjiKelayakan->update([
                'is_locked' => true,
                'unlocked_by_koordinator' => false,
            ]);
            $msg = 'Jadwal Uji Kelayakan berhasil dikunci (locked). Dosen anggota tidak dapat mengedit nilai.';
        }

        return redirect()->back()->with('success', $msg);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelompok_id' => 'required|exists:kelompok,id',
            'ketua_penguji_id' => 'required|exists:users,id',
            'penguji_anggota_ids' => 'nullable|array',
            'penguji_anggota_ids.*' => 'exists:users,id',
            'peserta_mahasiswa_ids' => 'nullable|array',
            'peserta_mahasiswa_ids.*' => 'exists:users,id',
            'tanggal_uji' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'ruang' => 'required|string|max:255',
        ]);

        $kelompok = Kelompok::with('kelas')->findOrFail($validated['kelompok_id']);
        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('Koordinator') && ! $user->hasRole('Admin')) {
            if ((int) $kelompok->kelas?->koordinator_id !== (int) $user->id) {
                abort(403, 'Anda tidak berhak menjadwalkan kelompok dari kelas lain.');
            }
        }

        $jadwal = JadwalUjiKelayakan::create([
            'kelompok_id' => $validated['kelompok_id'],
            'koordinator_id' => Auth::id(),
            'ketua_penguji_id' => $validated['ketua_penguji_id'],
            'tanggal_uji' => $validated['tanggal_uji'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'ruang' => $validated['ruang'],
            'status_final' => 'scheduled',
        ]);

        // Add Ketua Penguji to tim_penguji
        PengujiUjiKelayakan::create([
            'jadwal_uji_kelayakan_id' => $jadwal->id,
            'dosen_id' => $validated['ketua_penguji_id'],
            'peran' => 'ketua',
        ]);

        // Add Anggota Penguji
        if (!empty($validated['penguji_anggota_ids'])) {
            foreach ($validated['penguji_anggota_ids'] as $dosenId) {
                if ($dosenId != $validated['ketua_penguji_id']) {
                    PengujiUjiKelayakan::create([
                        'jadwal_uji_kelayakan_id' => $jadwal->id,
                        'dosen_id' => $dosenId,
                        'peran' => 'anggota',
                    ]);
                }
            }
        }

        // Add Selected Peserta Mahasiswa (Opsi B)
        if (!empty($validated['peserta_mahasiswa_ids'])) {
            foreach ($validated['peserta_mahasiswa_ids'] as $mhsId) {
                PesertaUjiKelayakan::create([
                    'jadwal_uji_kelayakan_id' => $jadwal->id,
                    'mahasiswa_id' => $mhsId,
                ]);
            }
        }

        // Send notification email asynchronously after response
        app(JadwalNotificationService::class)->dispatchUjiKelayakanNotification($jadwal->id, false);

        return redirect()->back()->with('success', 'Jadwal Uji Kelayakan berhasil ditambahkan.');
    }

    public function update(Request $request, JadwalUjiKelayakan $jadwalUjiKelayakan): RedirectResponse
    {
        $this->checkAuthorization($jadwalUjiKelayakan);
        $validated = $request->validate([
            'ketua_penguji_id' => 'required|exists:users,id',
            'penguji_anggota_ids' => 'nullable|array',
            'penguji_anggota_ids.*' => 'exists:users,id',
            'peserta_mahasiswa_ids' => 'nullable|array',
            'peserta_mahasiswa_ids.*' => 'exists:users,id',
            'tanggal_uji' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'ruang' => 'required|string|max:255',
        ]);

        $jadwalUjiKelayakan->update([
            'ketua_penguji_id' => $validated['ketua_penguji_id'],
            'tanggal_uji' => $validated['tanggal_uji'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'ruang' => $validated['ruang'],
        ]);

        // Sync Tim Penguji
        PengujiUjiKelayakan::where('jadwal_uji_kelayakan_id', $jadwalUjiKelayakan->id)->delete();

        PengujiUjiKelayakan::create([
            'jadwal_uji_kelayakan_id' => $jadwalUjiKelayakan->id,
            'dosen_id' => $validated['ketua_penguji_id'],
            'peran' => 'ketua',
        ]);

        if (!empty($validated['penguji_anggota_ids'])) {
            foreach ($validated['penguji_anggota_ids'] as $dosenId) {
                if ($dosenId != $validated['ketua_penguji_id']) {
                    PengujiUjiKelayakan::create([
                        'jadwal_uji_kelayakan_id' => $jadwalUjiKelayakan->id,
                        'dosen_id' => $dosenId,
                        'peran' => 'anggota',
                    ]);
                }
            }
        }

        // Sync Peserta Mahasiswa
        PesertaUjiKelayakan::where('jadwal_uji_kelayakan_id', $jadwalUjiKelayakan->id)->delete();
        if (!empty($validated['peserta_mahasiswa_ids'])) {
            foreach ($validated['peserta_mahasiswa_ids'] as $mhsId) {
                PesertaUjiKelayakan::create([
                    'jadwal_uji_kelayakan_id' => $jadwalUjiKelayakan->id,
                    'mahasiswa_id' => $mhsId,
                ]);
            }
        }

        // Send notification email asynchronously after response
        app(JadwalNotificationService::class)->dispatchUjiKelayakanNotification($jadwalUjiKelayakan->id, true);

        return redirect()->back()->with('success', 'Jadwal Uji Kelayakan berhasil diupdate.');
    }

    public function destroy(JadwalUjiKelayakan $jadwalUjiKelayakan): RedirectResponse
    {
        $this->checkAuthorization($jadwalUjiKelayakan);
        $jadwalUjiKelayakan->delete();

        return redirect()->back()->with('success', 'Jadwal Uji Kelayakan berhasil dihapus.');
    }

    private function checkAuthorization(JadwalUjiKelayakan $jadwal): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('Koordinator') && ! $user->hasRole('Admin')) {
            $isOwner = (int) $jadwal->koordinator_id === (int) $user->id
                || (int) $jadwal->kelompok?->kelas?->koordinator_id === (int) $user->id;
            if (! $isOwner) {
                abort(403, 'Anda tidak memiliki akses ke jadwal Uji Kelayakan ini.');
            }
        }
    }
}
