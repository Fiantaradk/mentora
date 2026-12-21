<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dosen\KelompokStoreRequest;
use App\Http\Requests\Dosen\KelompokUpdateRequest;
use App\Http\Requests\Dosen\SyncAnggotaKelompokRequest;
use App\Models\Kelas;
use App\Models\Kelompok;
use App\Services\KelompokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class KelompokController extends Controller
{
    public function __construct(
        protected KelompokService $kelompokService
    ) {}

    public function index(): Response
    {
        return Inertia::render('dosen/kelompok/index', $this->kelompokService->getIndexData(Auth::id()));
    }

    public function show(mixed $kelas): Response
    {
        $model = $kelas instanceof Kelas ? $kelas : Kelas::findOrFail($kelas);

        return Inertia::render('dosen/kelompok/show', $this->kelompokService->getShowData($model, Auth::id()));
    }

    public function store(KelompokStoreRequest $request, mixed $kelas): RedirectResponse
    {
        $model = $kelas instanceof Kelas ? $kelas : Kelas::findOrFail($kelas);
        $this->kelompokService->storeKelompok($model, $request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Kelompok berhasil dibuat.');
    }

    public function update(KelompokUpdateRequest $request, mixed $kelompok): RedirectResponse
    {
        $model = $kelompok instanceof Kelompok ? $kelompok : Kelompok::findOrFail($kelompok);
        $this->kelompokService->updateKelompok($model, $request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Nama kelompok berhasil diperbarui.');
    }

    public function destroy(mixed $kelompok): RedirectResponse
    {
        $model = $kelompok instanceof Kelompok ? $kelompok : Kelompok::findOrFail($kelompok);
        $this->kelompokService->deleteKelompok($model, Auth::id());

        return redirect()->back()->with('success', 'Kelompok berhasil dihapus.');
    }

    public function syncAnggota(SyncAnggotaKelompokRequest $request, mixed $kelompok): RedirectResponse
    {
        $model = $kelompok instanceof Kelompok ? $kelompok : Kelompok::findOrFail($kelompok);
        $mahasiswaIds = $request->validated()['mahasiswa_ids'] ?? [];

        $this->kelompokService->syncAnggota($model, $mahasiswaIds, Auth::id());

        return redirect()->back()->with('success', 'Anggota kelompok berhasil diperbarui.');
    }
}
