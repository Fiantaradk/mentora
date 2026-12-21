<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Matakuliah;
use App\Models\MbkmCpmk;
use App\Models\MbkmMatakuliahKonversi;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class MbkmMatakuliahKonversiController extends Controller
{
    private function authorizeMbkmMaster(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        if (ProdiService::isActingAsAdmin($user)) {
            return;
        }

        $hasMbkmProdi = ! empty(ProdiService::getManagedAssignmentsForType($user, 'MBKM')['prodi_ids']);
        if (! $hasMbkmProdi) {
            abort(403, 'Akses ditolak. Menu ini hanya untuk Super Admin atau Koordinator MBKM.');
        }
    }

    public function index(): Response
    {
        $this->authorizeMbkmMaster();
        $mbkmList = MbkmMatakuliahKonversi::with(['cpmks', 'matakuliah'])
            ->orderBy('kode_mk', 'asc')
            ->get();

        $masterMatakuliahOptions = Matakuliah::orderBy('nama', 'asc')->get(['id', 'kode', 'nama']);

        return Inertia::render('admin/mbkm_matakuliah/index', [
            'mbkm_matakuliah_list' => $mbkmList,
            'matakuliah_options' => $masterMatakuliahOptions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeMbkmMaster();
        $validated = $request->validate([
            'kode_mk' => ['required', 'string', 'max:50'],
            'nama_mk' => ['required', 'string', 'max:255'],
            'sks' => ['required', 'integer', 'min:1', 'max:20'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'matakuliah_id' => ['nullable', 'exists:matakuliah,id'],
            'is_active' => ['boolean'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        MbkmMatakuliahKonversi::create($validated);

        return redirect()->back()->with('success', 'Mata kuliah konversi MBKM berhasil ditambahkan.');
    }

    public function update(Request $request, MbkmMatakuliahKonversi $mbkmMatakuliah): RedirectResponse
    {
        $this->authorizeMbkmMaster();
        $validated = $request->validate([
            'kode_mk' => ['required', 'string', 'max:50'],
            'nama_mk' => ['required', 'string', 'max:255'],
            'sks' => ['required', 'integer', 'min:1', 'max:20'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'matakuliah_id' => ['nullable', 'exists:matakuliah,id'],
            'is_active' => ['boolean'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $mbkmMatakuliah->update($validated);

        return redirect()->back()->with('success', 'Mata kuliah konversi MBKM berhasil diperbarui.');
    }

    public function destroy(MbkmMatakuliahKonversi $mbkmMatakuliah): RedirectResponse
    {
        $this->authorizeMbkmMaster();
        $mbkmMatakuliah->delete();

        return redirect()->back()->with('success', 'Mata kuliah konversi MBKM berhasil dihapus.');
    }

    public function storeCpmk(Request $request, MbkmMatakuliahKonversi $mbkmMatakuliah): RedirectResponse
    {
        $this->authorizeMbkmMaster();
        $validated = $request->validate([
            'kode_cpmk' => ['required', 'string', 'max:50'],
            'deskripsi' => ['required', 'string'],
            'bobot' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ]);

        $urutan = $validated['urutan'] ?? ($mbkmMatakuliah->cpmks()->max('urutan') + 1);

        $mbkmMatakuliah->cpmks()->create([
            'kode_cpmk' => $validated['kode_cpmk'],
            'deskripsi' => $validated['deskripsi'],
            'bobot' => $validated['bobot'] ?? 0.00,
            'urutan' => $urutan,
        ]);

        return redirect()->back()->with('success', 'CPMK berhasil ditambahkan.');
    }

    public function updateCpmk(Request $request, MbkmCpmk $cpmk): RedirectResponse
    {
        $this->authorizeMbkmMaster();
        $validated = $request->validate([
            'kode_cpmk' => ['required', 'string', 'max:50'],
            'deskripsi' => ['required', 'string'],
            'bobot' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ]);

        $cpmk->update($validated);

        return redirect()->back()->with('success', 'CPMK berhasil diperbarui.');
    }

    public function destroyCpmk(MbkmCpmk $cpmk): RedirectResponse
    {
        $this->authorizeMbkmMaster();
        $cpmk->delete();

        return redirect()->back()->with('success', 'CPMK berhasil dihapus.');
    }
}
