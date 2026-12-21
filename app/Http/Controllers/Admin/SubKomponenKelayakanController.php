<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SubKomponenKelayakanStoreRequest;
use App\Http\Requests\Admin\SubKomponenKelayakanUpdateRequest;
use App\Models\KomponenKelayakan;
use App\Models\Matakuliah;
use App\Models\SubKomponenKelayakan;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SubKomponenKelayakanController extends Controller
{
    private function authorizeKomponenKelayakan(int $komponenKelayakanId): KomponenKelayakan
    {
        $kk = KomponenKelayakan::findOrFail($komponenKelayakanId);
        $mk = Matakuliah::findOrFail($kk->matakuliah_id);
        if (! ProdiService::canUserManageMatakuliah(Auth::user(), $mk)) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola mata kuliah di luar program studi Anda.');
        }

        return $kk;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(int $id): Response
    {
        $komponen_kelayakan = $this->authorizeKomponenKelayakan($id);
        $matakuliah = Matakuliah::find($komponen_kelayakan->matakuliah_id);
        $sub_komponen_kelayakan = SubKomponenKelayakan::where('komponen_kelayakan_id', $id)
            ->orderBy('urutan', 'asc')
            ->get();

        return Inertia::render(
            'admin/matakuliah/komponen_kelayakan/sub_komponen_kelayakan/index',
            compact('komponen_kelayakan', 'sub_komponen_kelayakan', 'matakuliah')
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(int $id): RedirectResponse
    {
        return redirect()->route('sub_komponen_kelayakan.index', $id);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SubKomponenKelayakanStoreRequest $request): RedirectResponse
    {
        $this->authorizeKomponenKelayakan((int) $request->komponen_kelayakan_id);
        SubKomponenKelayakan::create($request->validated());

        return redirect()->route('sub_komponen_kelayakan.index', $request->komponen_kelayakan_id)
            ->with('success', 'Sub komponen kelayakan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(mixed $id): RedirectResponse
    {
        $subKomponenKelayakan = $id instanceof SubKomponenKelayakan ? $id : SubKomponenKelayakan::findOrFail($id);

        return redirect()->route('sub_komponen_kelayakan.index', $subKomponenKelayakan->komponen_kelayakan_id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SubKomponenKelayakanUpdateRequest $request, mixed $id): RedirectResponse
    {
        $subKomponenKelayakan = $id instanceof SubKomponenKelayakan ? $id : SubKomponenKelayakan::findOrFail($id);
        $this->authorizeKomponenKelayakan((int) $subKomponenKelayakan->komponen_kelayakan_id);
        $subKomponenKelayakan->update($request->validated());

        return redirect()->route('sub_komponen_kelayakan.index', $subKomponenKelayakan->komponen_kelayakan_id)
            ->with('success', 'Sub komponen kelayakan berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(mixed $id): RedirectResponse
    {
        $subKomponenKelayakan = $id instanceof SubKomponenKelayakan ? $id : SubKomponenKelayakan::findOrFail($id);
        $komponenKelayakanId = $subKomponenKelayakan->komponen_kelayakan_id;
        $this->authorizeKomponenKelayakan((int) $komponenKelayakanId);
        $subKomponenKelayakan->delete();

        return redirect()->route('sub_komponen_kelayakan.index', $komponenKelayakanId)
            ->with('success', 'Sub komponen kelayakan berhasil dihapus.');
    }
}
