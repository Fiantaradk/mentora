<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\JadwalUjiKelayakan;
use App\Models\JadwalUjian;
use App\Models\Kelompok;
use App\Models\KomponenBimbingan;
use App\Models\KomponenKelayakan;
use App\Models\Logbook;
use App\Models\PengujiUjian;
use App\Models\PesertaKelas;
use App\Models\PesertaUjian;
use App\Models\MbkmMatakuliahKonversi;
use App\Models\MbkmJadwalDosenMk;
use App\Models\User;
use App\Services\JadwalNotificationService;
use App\Services\KoordinatorPeriodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class UjianKoordinatorController extends Controller
{
    public function index(): Response
    {
        /** @var User|null $user */
        $user = Auth::user();
        $filterByKoordinator = (bool) ($user && $user->hasRole('Koordinator'));

        return Inertia::render('koordinator/ujian/index', [
            'eligible_kelompoks' => $this->getEligibleKelompoks($user, $filterByKoordinator),
            'dosen_list' => $this->getDosenList(),
            'matakuliah_all_list' => \App\Models\Matakuliah::orderBy('nama', 'asc')->get(['id', 'kode', 'nama']),
            'mbkm_matakuliah_all_list' => MbkmMatakuliahKonversi::with('cpmks')->where('is_active', true)->orderBy('nama_mk', 'asc')->get(),
            'schedules' => $this->getSchedules($user, $filterByKoordinator),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateScheduleRequest($request, true);

        $ketuaId = $this->determineKetuaPengujiId($validated);

        // Check ownership of kelompok
        $kelompok = Kelompok::with('kelas')->findOrFail($validated['kelompok_id']);
        $this->authorizeKelompok($kelompok);

        $schedule = JadwalUjian::create([
            'kelompok_id' => $validated['kelompok_id'],
            'koordinator_id' => Auth::id(),
            'ketua_penguji_id' => $ketuaId ?? Auth::id(),
            'tanggal_ujian' => $validated['tanggal_ujian'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'ruang' => $validated['ruang'],
            'konversi_matakuliah_ids' => $validated['konversi_matakuliah_ids'] ?? null,
            'status_final' => 'scheduled',
            'is_locked' => false,
            'unlocked_by_koordinator_id' => null,
        ]);

        $this->syncPenguji($schedule, $validated);
        $this->syncPeserta($schedule, $validated, $kelompok);
        $this->syncMbkmPlotDosen($schedule, $validated);

        // Send notification email asynchronously after response
        app(JadwalNotificationService::class)->dispatchUjianTANotification($schedule->id, false);

        return redirect()->back()->with('success', 'Jadwal Ujian berhasil ditambahkan.');
    }

    public function update(Request $request, JadwalUjian $jadwalUjian): RedirectResponse
    {
        $this->checkAuthorization($jadwalUjian);
        $validated = $this->validateScheduleRequest($request, false);

        $ketuaId = $this->determineKetuaPengujiId($validated, $jadwalUjian->ketua_penguji_id);

        $jadwalUjian->update([
            'ketua_penguji_id' => $ketuaId,
            'tanggal_ujian' => $validated['tanggal_ujian'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'ruang' => $validated['ruang'],
            'konversi_matakuliah_ids' => $validated['konversi_matakuliah_ids'] ?? null,
        ]);

        $this->syncPenguji($jadwalUjian, $validated, true);
        $this->syncPeserta($jadwalUjian, $validated, $jadwalUjian->kelompok);
        $this->syncMbkmPlotDosen($jadwalUjian, $validated);

        // Send notification email asynchronously after response
        app(JadwalNotificationService::class)->dispatchUjianTANotification($jadwalUjian->id, true);

        return redirect()->back()->with('success', 'Jadwal Ujian berhasil diperbarui.');
    }

    public function toggleLock(JadwalUjian $jadwalUjian): RedirectResponse
    {
        $this->checkAuthorization($jadwalUjian);

        if ($jadwalUjian->isEffectiveLocked()) {
            $jadwalUjian->update([
                'is_locked' => false,
                'unlocked_by_koordinator_id' => Auth::id(),
            ]);
            $message = 'Penguncian jadwal berhasil dibuka oleh Koordinator.';
        } else {
            $jadwalUjian->update([
                'is_locked' => true,
                'unlocked_by_koordinator_id' => null,
            ]);
            $message = 'Jadwal berhasil dikunci secara manual.';
        }

        return redirect()->back()->with('success', $message);
    }

    public function destroy(JadwalUjian $jadwalUjian): RedirectResponse
    {
        $this->checkAuthorization($jadwalUjian);
        $jadwalUjian->delete();

        return redirect()->back()->with('success', 'Jadwal Ujian berhasil dihapus.');
    }

    // --- Private Helper Methods ---

    private function getDosenList(): Collection
    {
        return User::whereHas('roles', fn ($q) => $q->where('name', 'Dosen'))
            ->get(['id', 'name', 'npp_nim']);
    }

    private function getEligibleKelompoks(?User $user, bool $isKoordinatorOnly): Collection
    {
        $matakuliahWithKelayakanIds = KomponenKelayakan::pluck('matakuliah_id')->unique()->toArray();

        $eligibleQuery = Kelompok::with([
            'kelas.matakuliah',
            'kelas.dosen',
            'anggotaKelompok.mahasiswa',
            'judul',
        ]);
        KoordinatorPeriodeService::applyPeriodeFilter($eligibleQuery, 'kelas.periode');

        if ($isKoordinatorOnly && $user) {
            $eligibleQuery->whereHas('kelas', fn ($q) => $q->where('koordinator_id', $user->id));
        }

        $rawKelompoks = $eligibleQuery->get();

        if ($rawKelompoks->isEmpty()) {
            return collect();
        }

        // Bulk pre-fetching dependencies
        $kelompokIds = $rawKelompoks->pluck('id')->toArray();
        $kelasIds = $rawKelompoks->pluck('kelas_id')->filter()->unique()->toArray();
        $mhsIds = $rawKelompoks->flatMap(fn ($k) => $k->anggotaKelompok->pluck('mahasiswa_id'))->filter()->unique()->toArray();
        $matakuliahIds = $rawKelompoks->map(fn ($k) => $k->kelas?->matakuliah_id)->filter()->unique()->toArray();

        $pesertaKelasMap = PesertaKelas::whereIn('kelas_id', $kelasIds)
            ->whereIn('mahasiswa_id', $mhsIds)
            ->with('berkasUjian')
            ->get()
            ->keyBy(fn ($pk) => "{$pk->mahasiswa_id}_{$pk->kelas_id}");

        $ujiKelayakanMap = JadwalUjiKelayakan::whereIn('kelompok_id', $kelompokIds)
            ->orderBy('updated_at', 'desc')
            ->get()
            ->groupBy('kelompok_id');

        $prevExamMap = JadwalUjian::whereIn('kelompok_id', $kelompokIds)
            ->orderBy('updated_at', 'desc')
            ->get()
            ->groupBy('kelompok_id');

        $komponenBimbinganMap = KomponenBimbingan::whereIn('matakuliah_id', $matakuliahIds)
            ->get()
            ->groupBy('matakuliah_id');

        $logbookMap = Logbook::whereIn('kelompok_id', $kelompokIds)
            ->whereIn('mahasiswa_id', $mhsIds)
            ->with('reviews')
            ->get()
            ->groupBy(fn ($l) => "{$l->kelompok_id}_{$l->mahasiswa_id}");

        return $rawKelompoks->map(function ($k) use (
            $matakuliahWithKelayakanIds,
            $pesertaKelasMap,
            $ujiKelayakanMap,
            $prevExamMap,
            $komponenBimbinganMap,
            $logbookMap
        ) {
            $mk = $k->kelas?->matakuliah;
            $hasUjiKelayakan = $mk ? in_array($mk->id, $matakuliahWithKelayakanIds) : false;

            $ujiKelayakanStatus = null;
            if ($hasUjiKelayakan) {
                $ujiKelayakanJadwal = $ujiKelayakanMap->get($k->id)?->first();
                $ujiKelayakanStatus = $ujiKelayakanJadwal ? $ujiKelayakanJadwal->status_final : 'belum_uji';
            }

            $anggotaDetails = $this->buildAnggotaDetails($k, $pesertaKelasMap, $komponenBimbinganMap, $logbookMap);
            $anggotaNames = $anggotaDetails->map(fn ($a) => "{$a['name']} ({$a['nim']})")->join(', ');

            $prevExamSchedule = $prevExamMap->get($k->id)?->first();
            $isRescheduleNeeded = false;
            $rescheduleStatus = null;

            if ($prevExamSchedule && in_array($prevExamSchedule->status_final, ['revisi', 'tidak_layak'])) {
                $isRescheduleNeeded = true;
                $rescheduleStatus = $prevExamSchedule->status_final;
            }

            // Calculate overall group process status
            if ($hasUjiKelayakan && $ujiKelayakanStatus !== 'layak') {
                $prosesKondisi = 'Proses Uji Kelayakan';
                $prosesKondisiCode = 'uji_kelayakan';
                $prosesKondisiColor = 'purple';
            } else {
                $allMembersCanPrintLogbook = $anggotaDetails->every(fn ($a) => $a['stage'] === 'pemberkasan' || $a['stage'] === 'menunggu_dijadwalkan');
                $allMembersVerified = $anggotaDetails->every(fn ($a) => $a['berkas_status'] === 'verified');

                if (! $allMembersCanPrintLogbook) {
                    $prosesKondisi = 'Proses Bimbingan';
                    $prosesKondisiCode = 'bimbingan';
                    $prosesKondisiColor = 'amber';
                } elseif (! $allMembersVerified) {
                    $prosesKondisi = 'Pemberkasan';
                    $prosesKondisiCode = 'pemberkasan';
                    $prosesKondisiColor = 'blue';
                } else {
                    $prosesKondisi = 'Menunggu dijadwalkan';
                    $prosesKondisiCode = 'menunggu_dijadwalkan';
                    $prosesKondisiColor = 'emerald';
                }
            }

            return [
                'id' => $k->id,
                'nama_kelompok' => $k->nama_kelompok,
                'matakuliah_nama' => $mk?->nama ?? '-',
                'matakuliah_kode' => $mk?->kode ?? '-',
                'judul_proyek' => $k->judul?->judul_proyek ?? '-',
                'has_uji_kelayakan' => $hasUjiKelayakan,
                'uji_kelayakan_status' => $ujiKelayakanStatus,
                'proses_kondisi' => $prosesKondisi,
                'proses_kondisi_code' => $prosesKondisiCode,
                'proses_kondisi_color' => $prosesKondisiColor,
                'anggota_str' => $anggotaNames,
                'anggota_details' => $anggotaDetails,
                'label' => "{$k->nama_kelompok} - {$mk?->nama} [{$anggotaNames}]",
                'is_reschedule_needed' => $isRescheduleNeeded,
                'reschedule_status' => $rescheduleStatus,
            ];
        });
    }

    private function buildAnggotaDetails(
        Kelompok $k,
        Collection $pesertaKelasMap,
        Collection $komponenBimbinganMap,
        Collection $logbookMap
    ): Collection {
        return $k->anggotaKelompok->map(function ($ak) use ($k, $komponenBimbinganMap, $logbookMap, $pesertaKelasMap) {
            $mhs = $ak->mahasiswa;
            $peserta = $mhs ? $pesertaKelasMap->get("{$mhs->id}_{$k->kelas_id}") : null;
            $berkas = $peserta?->berkasUjian;

            $canPrintLogbook = false;
            if ($mhs && $k->kelas?->matakuliah_id) {
                $komponenList = $komponenBimbinganMap->get($k->kelas->matakuliah_id) ?? collect([]);
                if ($komponenList->isNotEmpty()) {
                    $studentLogs = $logbookMap->get("{$k->id}_{$mhs->id}") ?? collect([]);
                    $canPrintLogbook = true;
                    foreach ($komponenList as $komponen) {
                        $hasApproved = $studentLogs->where('bimbingan_id', $komponen->id)->contains(function ($log) {
                            $latest = $log->reviews->first();
                            return $latest && $latest->status === 'diterima';
                        });
                        if (! $hasApproved) {
                            $canPrintLogbook = false;
                            break;
                        }
                    }
                }
            }

            if (! $canPrintLogbook) {
                $stage = 'bimbingan';
                $berkasStatus = 'bimbingan';
                $statusLabel = 'Proses Bimbingan';
                $statusColor = 'amber';
            } else {
                if (! $berkas) {
                    $stage = 'pemberkasan';
                    $berkasStatus = 'belum_upload';
                    $statusLabel = 'Pemberkasan (Belum Unggah)';
                    $statusColor = 'amber';
                } elseif ($berkas->status === 'pending') {
                    $stage = 'pemberkasan';
                    $berkasStatus = 'pending';
                    $statusLabel = 'Pemberkasan (Pending Admin)';
                    $statusColor = 'blue';
                } elseif ($berkas->status === 'verified') {
                    $stage = 'menunggu_dijadwalkan';
                    $berkasStatus = 'verified';
                    $statusLabel = 'Menunggu dijadwalkan';
                    $statusColor = 'emerald';
                } else {
                    $stage = 'pemberkasan';
                    $berkasStatus = 'not_verified';
                    $statusLabel = 'Berkas Ditolak Admin';
                    $statusColor = 'red';
                }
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
    }

    private function getSchedules(?User $user, bool $isKoordinatorOnly): Collection
    {
        $schedulesQuery = JadwalUjian::with([
            'kelompok.kelas.matakuliah',
            'kelompok.anggotaKelompok.mahasiswa',
            'kelompok.judul',
            'ketuaPenguji',
            'timPenguji',
            'peserta.mahasiswa',
            'koordinator',
            'mbkmPlotDosenMk.matakuliahKonversi',
            'mbkmPlotDosenMk.dosen',
        ]);
        KoordinatorPeriodeService::applyPeriodeFilter($schedulesQuery, 'kelompok.kelas.periode');

        // Filter strictly by kelas.koordinator_id = Auth::id() for Koordinator
        if ($isKoordinatorOnly && $user) {
            $schedulesQuery->whereHas('kelompok.kelas', function ($q) use ($user) {
                $q->where('koordinator_id', $user->id);
            });
        }

        return $schedulesQuery
            ->latest('updated_at')
            ->get()
            ->map(fn ($j) => $this->formatScheduleItem($j));
    }

    private function formatScheduleItem(JadwalUjian $j): array
    {
        $k = $j->kelompok;
        $mk = $k?->kelas?->matakuliah;

        $pesertaMhsIds = $j->pesertaUjian->pluck('mahasiswa_user_id')->toArray();
        if (! empty($pesertaMhsIds)) {
            $anggotaNames = $k?->anggotaKelompok
                ->whereIn('mahasiswa_id', $pesertaMhsIds)
                ->map(fn ($ak) => $ak->mahasiswa?->name.' ('.($ak->mahasiswa?->npp_nim ?? '-').')')
                ->join(', ');
        } else {
            $pesertaMhsIds = $k?->anggotaKelompok->pluck('mahasiswa_id')->toArray() ?? [];
            $anggotaNames = $k?->anggotaKelompok
                ->map(fn ($ak) => $ak->mahasiswa?->name.' ('.($ak->mahasiswa?->npp_nim ?? '-').')')
                ->join(', ');
        }

        $pengujiAnggotaIds = $j->pengujiUjian
            ->where('peran', 'anggota')
            ->pluck('dosen_id')
            ->values()
            ->toArray();

        $pengujiPembimbingId = $j->pengujiUjian
            ->where('peran', 'pembimbing')
            ->value('dosen_id');

        $timPengujiFormatted = $j->pengujiUjian->map(fn ($tp) => [
            'dosen_id' => $tp->dosen_id,
            'name' => $tp->dosen?->name ?? '-',
            'peran' => $tp->peran,
        ]);

        return [
            'id' => $j->id,
            'kelompok_id' => $j->kelompok_id,
            'nama_kelompok' => $k?->nama_kelompok ?? '-',
            'matakuliah_nama' => $mk?->nama ?? '-',
            'judul_proyek' => $k?->judul?->judul_proyek ?? '-',
            'anggota_str' => $anggotaNames,
            'ketua_penguji_id' => $j->ketua_penguji_id,
            'ketua_penguji_name' => $j->ketuaPenguji?->name ?? '-',
            'penguji_anggota_ids' => $pengujiAnggotaIds,
            'penguji_pembimbing_id' => $pengujiPembimbingId,
            'peserta_mahasiswa_ids' => $pesertaMhsIds,
            'tim_penguji' => $timPengujiFormatted,
            'tanggal_ujian' => $j->tanggal_ujian,
            'jam_mulai' => $j->jam_mulai,
            'jam_selesai' => $j->jam_selesai,
            'ruang' => $j->ruang,
            'status_final' => $j->status_final,
            'catatan_final' => $j->catatan_final,
            'decided_at' => $j->decided_at ? $j->decided_at->format('d M Y H:i') : null,
            'koordinator_name' => $j->koordinator?->name ?? '-',
            'is_locked' => (bool) $j->is_locked,
            'unlocked_by_koordinator' => $j->unlocked_by_koordinator_id !== null,
            'is_effective_locked' => $j->isEffectiveLocked(),
            'konversi_matakuliah_ids' => $j->konversi_matakuliah_ids ?? [],
            'mbkm_plots' => $j->mbkmPlotDosenMk->map(fn ($p) => [
                'mbkm_matakuliah_konversi_id' => $p->mbkm_matakuliah_konversi_id,
                'dosen_id' => $p->dosen_id,
                'nama_mk' => $p->matakuliahKonversi?->nama_mk ?? '-',
                'kode_mk' => $p->matakuliahKonversi?->kode_mk ?? '-',
                'sks' => $p->matakuliahKonversi?->sks ?? 0,
                'dosen_name' => $p->dosen?->name ?? '-',
            ])->values()->toArray(),
        ];
    }

    private function validateScheduleRequest(Request $request, bool $isStore = false): array
    {
        $rules = [
            'ketua_penguji_id' => ['nullable', 'exists:users,id'],
            'penguji' => ['nullable', 'array'],
            'penguji.*.dosen_id' => ['required', 'exists:users,id'],
            'penguji.*.peran' => ['required', 'string'],
            'penguji_anggota_ids' => ['nullable', 'array'],
            'penguji_anggota_ids.*' => ['exists:users,id'],
            'penguji_pembimbing_id' => ['nullable', 'exists:users,id'],
            'peserta_mahasiswa_ids' => ['nullable', 'array'],
            'peserta_mahasiswa_ids.*' => ['exists:users,id'],
            'konversi_matakuliah_ids' => ['nullable', 'array'],
            'konversi_matakuliah_ids.*' => ['nullable'],
            'mbkm_plots' => ['nullable', 'array'],
            'mbkm_plots.*.mbkm_matakuliah_konversi_id' => ['required', 'exists:mbkm_matakuliah_konversi,id'],
            'mbkm_plots.*.dosen_id' => ['required', 'exists:users,id'],
            'tanggal_ujian' => ['required', 'date'],
            'jam_mulai' => ['required'],
            'jam_selesai' => ['required'],
            'ruang' => ['required', 'string', 'max:255'],
        ];

        if ($isStore) {
            $rules['kelompok_id'] = ['required', 'exists:kelompok,id'];
        }

        return $request->validate($rules);
    }

    private function determineKetuaPengujiId(array $validated, ?int $default = null): ?int
    {
        $ketuaId = $validated['ketua_penguji_id'] ?? $default;
        if (! empty($validated['penguji'])) {
            foreach ($validated['penguji'] as $p) {
                if (($p['peran'] ?? '') === 'ketua') {
                    return $p['dosen_id'];
                }
            }
        }
        return $ketuaId;
    }

    private function authorizeKelompok(Kelompok $kelompok): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('Koordinator') && ! $user->hasRole('Admin')) {
            if ((int) $kelompok->kelas?->koordinator_id !== (int) $user->id) {
                abort(403, 'Anda tidak berhak menjadwalkan ujian untuk kelompok dari kelas lain.');
            }
        }
    }

    private function syncPenguji(JadwalUjian $schedule, array $validated, bool $isUpdate = false): void
    {
        if ($isUpdate) {
            PengujiUjian::where('jadwal_ujian_id', $schedule->id)->delete();
        }

        if (! empty($validated['penguji'])) {
            foreach ($validated['penguji'] as $p) {
                PengujiUjian::create([
                    'jadwal_ujian_id' => $schedule->id,
                    'dosen_id' => $p['dosen_id'],
                    'peran' => $p['peran'],
                ]);
            }
            return;
        }

        if (! empty($validated['ketua_penguji_id'])) {
            PengujiUjian::create([
                'jadwal_ujian_id' => $schedule->id,
                'dosen_id' => $validated['ketua_penguji_id'],
                'peran' => 'ketua',
            ]);
        }

        if (! empty($validated['penguji_pembimbing_id'])) {
            PengujiUjian::create([
                'jadwal_ujian_id' => $schedule->id,
                'dosen_id' => $validated['penguji_pembimbing_id'],
                'peran' => 'pembimbing',
            ]);
        }

        if (! empty($validated['penguji_anggota_ids'])) {
            $idx = 1;
            foreach ($validated['penguji_anggota_ids'] as $dosenId) {
                if ((int) $dosenId !== (int) ($validated['ketua_penguji_id'] ?? 0)) {
                    PengujiUjian::create([
                        'jadwal_ujian_id' => $schedule->id,
                        'dosen_id' => $dosenId,
                        'peran' => 'penguji '.$idx,
                    ]);
                    $idx++;
                }
            }
        }
    }

    private function syncPeserta(JadwalUjian $schedule, array $validated, ?Kelompok $kelompok = null): void
    {
        PesertaUjian::where('jadwal_ujian_id', $schedule->id)->delete();

        if (! empty($validated['peserta_mahasiswa_ids'])) {
            foreach ($validated['peserta_mahasiswa_ids'] as $mhsId) {
                PesertaUjian::create([
                    'jadwal_ujian_id' => $schedule->id,
                    'mahasiswa_user_id' => $mhsId,
                ]);
            }
        } elseif ($kelompok) {
            foreach ($kelompok->anggotaKelompok as $ak) {
                PesertaUjian::create([
                    'jadwal_ujian_id' => $schedule->id,
                    'mahasiswa_user_id' => $ak->mahasiswa_id,
                ]);
            }
        }
    }

    private function syncMbkmPlotDosen(JadwalUjian $schedule, array $validated): void
    {
        MbkmJadwalDosenMk::where('jadwal_ujian_id', $schedule->id)->delete();

        if (! empty($validated['mbkm_plots'])) {
            foreach ($validated['mbkm_plots'] as $plot) {
                if (! empty($plot['mbkm_matakuliah_konversi_id']) && ! empty($plot['dosen_id'])) {
                    MbkmJadwalDosenMk::create([
                        'jadwal_ujian_id' => $schedule->id,
                        'mbkm_matakuliah_konversi_id' => $plot['mbkm_matakuliah_konversi_id'],
                        'dosen_id' => $plot['dosen_id'],
                    ]);
                }
            }
        }
    }

    private function checkAuthorization(JadwalUjian $jadwal): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('Koordinator') && ! $user->hasRole('Admin')) {
            $isOwner = (int) $jadwal->koordinator_id === (int) $user->id
                || (int) $jadwal->kelompok?->kelas?->koordinator_id === (int) $user->id;
            if (! $isOwner) {
                abort(403, 'Anda tidak memiliki akses ke jadwal Ujian ini.');
            }
        }
    }
}
