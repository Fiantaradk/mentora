<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Matakuliah;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\User;
use App\Models\UserProdi;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProdiController extends Controller
{
    /**
     * Display a listing of program studi and their active per-matakuliah coordinators.
     */
    public function index(): Response
    {
        $allProdisRaw = Prodi::withCount(['mahasiswa', 'formKps'])
            ->orderBy('kode', 'asc')
            ->get();

        $allMatakuliah = Matakuliah::orderBy('kode', 'asc')->get(['id', 'kode', 'nama']);

        $activeAssignments = UserProdi::where('is_active', true)
            ->with(['user:id,name,npp_nim', 'matakuliah:id,kode,nama'])
            ->get();

        $prodis = $allProdisRaw->map(function (Prodi $prodi) use ($allProdisRaw, $allMatakuliah, $activeAssignments) {
            $prodiAssignments = $activeAssignments->where('prodi_id', $prodi->id);
            $matchedMks = ProdiService::getMatakuliahForProdi($prodi, $allProdisRaw, $allMatakuliah);
            $cleanProdiKode = ProdiService::normalizeCode($prodi->kode);

            $matakuliahCoordinators = $matchedMks->map(function (Matakuliah $mk) use ($prodiAssignments, $cleanProdiKode) {
                $direct = $prodiAssignments->first(
                    fn (UserProdi $up) => (int) $up->matakuliah_id === (int) $mk->id
                );

                $assignedUser = $direct?->user;
                if (! $assignedUser) {
                    $legacyPeran = ProdiService::inferLegacyPeran($mk);
                    if ($legacyPeran) {
                        $legacy = $prodiAssignments->first(
                            fn (UserProdi $up) => $up->matakuliah_id === null && strtoupper((string) $up->peran) === $legacyPeran
                        );
                        $assignedUser = $legacy?->user;
                    }
                }

                return [
                    'matakuliah_id' => $mk->id,
                    'kode' => $mk->kode,
                    'nama' => $mk->nama,
                    'is_shared' => $cleanProdiKode === '' || ! str_starts_with(ProdiService::normalizeCode($mk->kode), $cleanProdiKode),
                    'koordinator' => $assignedUser ? [
                        'id' => $assignedUser->id,
                        'name' => $assignedUser->name,
                        'npp_nim' => $assignedUser->npp_nim ?? '-',
                    ] : null,
                ];
            })->values();

            $kaprodi = $prodiAssignments->first(fn (UserProdi $up) => strtoupper((string) $up->peran) === 'KAPRODI')?->user;

            return [
                'id' => $prodi->id,
                'kode' => $prodi->kode,
                'nama' => $prodi->nama,
                'jenjang' => $prodi->jenjang,
                'fakultas' => $prodi->fakultas,
                'nim_prefixes' => $prodi->nim_prefixes,
                'kode_surat' => $prodi->kode_surat,
                'format_nomor_surat' => $prodi->format_nomor_surat,
                'is_active' => (bool) $prodi->is_active,
                'mahasiswa_count' => $prodi->mahasiswa_count,
                'form_kps_count' => $prodi->form_kps_count,
                'kaprodi' => $kaprodi ? [
                    'id' => $kaprodi->id,
                    'name' => $kaprodi->name,
                    'npp_nim' => $kaprodi->npp_nim ?? '-',
                ] : null,
                'matakuliah_coordinators' => $matakuliahCoordinators,
            ];
        });

        // Dosen options for assigning koordinator
        $dosenList = User::whereHas('roles', function ($q) {
            $q->where('name', 'Dosen');
        })
        ->orderBy('name', 'asc')
        ->get(['id', 'name', 'npp_nim'])
        ->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'npp_nim' => $u->npp_nim ?? '-',
                'label' => $u->name . ($u->npp_nim ? " ({$u->npp_nim})" : ''),
            ];
        });

        $activePeriode = PeriodeAkademik::where('is_active', true)->first();

        return Inertia::render('admin/prodi/index', [
            'prodis' => $prodis,
            'dosen_options' => $dosenList,
            'active_periode' => $activePeriode ? [
                'id' => $activePeriode->id,
                'label' => "{$activePeriode->tahun_ajaran} ({$activePeriode->semester})",
            ] : null,
        ]);
    }

    /**
     * Store a newly created program studi.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:20|unique:prodis,kode',
            'nama' => 'required|string|max:150',
            'jenjang' => 'required|string|in:D3,D4,S1,S2,Profesi',
            'fakultas' => 'nullable|string|max:100',
            'nim_prefixes' => 'nullable|string|max:255',
            'kode_surat' => 'nullable|string|max:30',
            'format_nomor_surat' => 'nullable|string|max:150',
            'is_active' => 'boolean',
        ]);

        $prodi = Prodi::create([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'jenjang' => $validated['jenjang'],
            'fakultas' => $validated['fakultas'] ?? 'Teknologi Cerdas',
            'nim_prefixes' => ! empty($validated['nim_prefixes']) ? strtoupper(trim($validated['nim_prefixes'])) : strtoupper(trim($validated['kode'])),
            'kode_surat' => $validated['kode_surat'] ?? null,
            'format_nomor_surat' => $validated['format_nomor_surat'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->back()->with('success', "Program Studi {$prodi->nama} berhasil ditambahkan.");
    }

    /**
     * Update the specified program studi.
     */
    public function update(Request $request, Prodi $prodi): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:20|unique:prodis,kode,' . $prodi->id,
            'nama' => 'required|string|max:150',
            'jenjang' => 'required|string|in:D3,D4,S1,S2,Profesi',
            'fakultas' => 'nullable|string|max:100',
            'nim_prefixes' => 'nullable|string|max:255',
            'kode_surat' => 'nullable|string|max:30',
            'format_nomor_surat' => 'nullable|string|max:150',
            'is_active' => 'boolean',
        ]);

        $prodi->update([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'jenjang' => $validated['jenjang'],
            'fakultas' => $validated['fakultas'] ?? $prodi->fakultas,
            'nim_prefixes' => ! empty($validated['nim_prefixes']) ? strtoupper(trim($validated['nim_prefixes'])) : $prodi->nim_prefixes,
            'kode_surat' => $validated['kode_surat'] ?? $prodi->kode_surat,
            'format_nomor_surat' => $validated['format_nomor_surat'] ?? $prodi->format_nomor_surat,
            'is_active' => $validated['is_active'] ?? $prodi->is_active,
        ]);

        return redirect()->back()->with('success', "Data Program Studi {$prodi->nama} berhasil diperbarui.");
    }

    /**
     * Remove the specified program studi.
     */
    public function destroy(Prodi $prodi): RedirectResponse
    {
        if ($prodi->mahasiswa()->exists() || $prodi->formKps()->exists()) {
            return redirect()->back()->with('error', "Program Studi {$prodi->nama} tidak dapat dihapus karena sudah memiliki data mahasiswa atau pengajuan KP.");
        }

        $nama = $prodi->nama;
        $prodi->delete();

        return redirect()->back()->with('success', "Program Studi {$nama} berhasil dihapus.");
    }

    /**
     * Assign or update active coordinator (per Matakuliah) or Kaprodi for a prodi.
     */
    public function assignKoordinator(Request $request, Prodi $prodi): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'peran' => 'required|string|in:KOORDINATOR_MK,KAPRODI,KOORDINATOR_KP,KOORDINATOR_TA,KOORDINATOR_MBKM',
            'matakuliah_id' => 'nullable|exists:matakuliah,id|required_if:peran,KOORDINATOR_MK',
            'periode_id' => 'nullable|exists:periode_akademik,id',
        ]);

        $dosen = User::findOrFail($validated['user_id']);
        $peran = $validated['peran'];

        if ($peran === 'KOORDINATOR_MK') {
            $mk = Matakuliah::findOrFail($validated['matakuliah_id']);

            if (! ProdiService::getMatakuliahForProdi($prodi)->contains('id', $mk->id)) {
                return redirect()->back()->with('error', "Mata kuliah {$mk->kode} tidak termasuk dalam lingkup Program Studi {$prodi->nama}.");
            }

            $koorRole = Role::firstOrCreate(['name' => 'Koordinator']);
            if (! $dosen->hasRole('Koordinator')) {
                $dosen->roles()->syncWithoutDetaching([$koorRole->id]);
            }

            // Deactivate previous active coordinator for this (prodi, matakuliah)
            UserProdi::where('prodi_id', $prodi->id)
                ->where('matakuliah_id', $mk->id)
                ->update(['is_active' => false]);

            // Also deactivate any legacy null-MK assignment for the same course type in this prodi
            if ($legacyPeran = ProdiService::inferLegacyPeran($mk)) {
                UserProdi::where('prodi_id', $prodi->id)
                    ->whereNull('matakuliah_id')
                    ->where('peran', $legacyPeran)
                    ->update(['is_active' => false]);
            }

            UserProdi::updateOrCreate(
                [
                    'prodi_id' => $prodi->id,
                    'user_id' => $dosen->id,
                    'matakuliah_id' => $mk->id,
                    'peran' => 'KOORDINATOR_MK',
                    'periode_id' => $validated['periode_id'] ?? null,
                ],
                [
                    'is_active' => true,
                ]
            );

            return redirect()->back()->with('success', "{$dosen->name} berhasil ditugaskan sebagai Koordinator {$mk->kode} - {$mk->nama} untuk {$prodi->nama}.");
        }

        // Structural / legacy role (KAPRODI or legacy KOORDINATOR_*)
        if ($peran !== 'KAPRODI') {
            $koorRole = Role::firstOrCreate(['name' => 'Koordinator']);
            if (! $dosen->hasRole('Koordinator')) {
                $dosen->roles()->syncWithoutDetaching([$koorRole->id]);
            }
        }

        UserProdi::where('prodi_id', $prodi->id)
            ->whereNull('matakuliah_id')
            ->where('peran', $peran)
            ->update(['is_active' => false]);

        UserProdi::updateOrCreate(
            [
                'prodi_id' => $prodi->id,
                'user_id' => $dosen->id,
                'matakuliah_id' => null,
                'peran' => $peran,
                'periode_id' => $validated['periode_id'] ?? null,
            ],
            [
                'is_active' => true,
            ]
        );

        $peranLabel = match ($peran) {
            'KOORDINATOR_KP' => 'Koordinator KP',
            'KOORDINATOR_TA' => 'Koordinator Tugas Akhir / Skripsi',
            'KOORDINATOR_MBKM' => 'Koordinator MBKM',
            'KAPRODI' => 'Ketua Program Studi (Kaprodi)',
            default => $peran,
        };

        return redirect()->back()->with('success', "{$dosen->name} berhasil ditugaskan sebagai {$peranLabel} untuk {$prodi->nama}.");
    }

    /**
     * Unassign / deactivate an official or per-matakuliah coordinator role for a prodi.
     */
    public function removeKoordinator(Request $request, Prodi $prodi): RedirectResponse
    {
        $validated = $request->validate([
            'peran' => 'required|string|in:KOORDINATOR_MK,KAPRODI,KOORDINATOR_KP,KOORDINATOR_TA,KOORDINATOR_MBKM',
            'matakuliah_id' => 'nullable|exists:matakuliah,id',
        ]);

        if ($validated['peran'] === 'KOORDINATOR_MK' && ! empty($validated['matakuliah_id'])) {
            $mk = Matakuliah::find($validated['matakuliah_id']);

            UserProdi::where('prodi_id', $prodi->id)
                ->where('matakuliah_id', $validated['matakuliah_id'])
                ->update(['is_active' => false]);

            if ($mk && ($legacyPeran = ProdiService::inferLegacyPeran($mk))) {
                UserProdi::where('prodi_id', $prodi->id)
                    ->whereNull('matakuliah_id')
                    ->where('peran', $legacyPeran)
                    ->update(['is_active' => false]);
            }

            return redirect()->back()->with('success', "Penugasan koordinator mata kuliah untuk {$prodi->nama} berhasil dinonaktifkan.");
        }

        UserProdi::where('prodi_id', $prodi->id)
            ->whereNull('matakuliah_id')
            ->where('peran', $validated['peran'])
            ->update(['is_active' => false]);

        return redirect()->back()->with('success', "Penugasan jabatan untuk {$prodi->nama} berhasil dinonaktifkan.");
    }
}
