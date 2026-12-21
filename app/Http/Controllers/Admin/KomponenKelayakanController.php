<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KomponenKelayakanStoreRequest;
use App\Http\Requests\Admin\KomponenKelayakanUpdateRequest;
use App\Models\KomponenKelayakan;
use App\Models\Matakuliah;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class KomponenKelayakanController extends Controller
{
    private function authorizeMatakuliah(int $matakuliahId): Matakuliah
    {
        $mk = Matakuliah::findOrFail($matakuliahId);
        if (! ProdiService::canUserManageMatakuliah(Auth::user(), $mk)) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola mata kuliah di luar program studi Anda.');
        }

        return $mk;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(int $id): Response
    {
        $matakuliah = $this->authorizeMatakuliah($id);
        $komponen_kelayakan = KomponenKelayakan::where('matakuliah_id', $id)
            ->withCount('subKomponenKelayakan')
            ->orderBy('urutan', 'asc')
            ->get();

        return Inertia::render('admin/matakuliah/komponen_kelayakan/index', compact('matakuliah', 'komponen_kelayakan'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(int $id): RedirectResponse
    {
        return redirect()->route('matakuliah.komponen_kelayakan.index', $id);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(KomponenKelayakanStoreRequest $request): RedirectResponse
    {
        $this->authorizeMatakuliah((int) $request->matakuliah_id);
        KomponenKelayakan::create($request->validated());

        return redirect()->route('matakuliah.komponen_kelayakan.index', $request->matakuliah_id)
            ->with('success', 'Komponen uji kelayakan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(mixed $id): RedirectResponse
    {
        $komponenKelayakan = $id instanceof KomponenKelayakan ? $id : KomponenKelayakan::findOrFail($id);

        return redirect()->route('matakuliah.komponen_kelayakan.index', $komponenKelayakan->matakuliah_id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(KomponenKelayakanUpdateRequest $request, mixed $id): RedirectResponse
    {
        $komponenKelayakan = $id instanceof KomponenKelayakan ? $id : KomponenKelayakan::findOrFail($id);
        $this->authorizeMatakuliah((int) $komponenKelayakan->matakuliah_id);
        $komponenKelayakan->update($request->validated());

        return redirect()->route('matakuliah.komponen_kelayakan.index', $komponenKelayakan->matakuliah_id)
            ->with('success', 'Komponen uji kelayakan berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(mixed $id): RedirectResponse
    {
        $komponenKelayakan = $id instanceof KomponenKelayakan ? $id : KomponenKelayakan::findOrFail($id);
        $matakuliahId = $komponenKelayakan->matakuliah_id;
        $this->authorizeMatakuliah((int) $matakuliahId);
        $komponenKelayakan->delete();

        return redirect()->route('matakuliah.komponen_kelayakan.index', $matakuliahId)
            ->with('success', 'Komponen uji kelayakan berhasil dihapus.');
    }
}
