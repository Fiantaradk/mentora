<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KomponenBimbinganStoreRequest;
use App\Http\Requests\Admin\KomponenBimbinganUpdateRequest;
use App\Models\KomponenBimbingan;
use App\Models\Matakuliah;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class KomponenBimbinganController extends Controller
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
        $komponen_bimbingan = KomponenBimbingan::where('matakuliah_id', $id)->get();

        return Inertia::render('admin/matakuliah/komponen_bimbingan/index', compact('matakuliah', 'komponen_bimbingan'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(int $id): RedirectResponse
    {
        return redirect()->route('matakuliah.komponen_bimbingan.index', $id);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(KomponenBimbinganStoreRequest $request): RedirectResponse
    {
        $this->authorizeMatakuliah((int) $request->matakuliah_id);
        KomponenBimbingan::create($request->validated());

        return redirect()->route('matakuliah.komponen_bimbingan.index', $request->matakuliah_id)
            ->with('success', 'Komponen bimbingan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(mixed $id): RedirectResponse
    {
        $komponenBimbingan = $id instanceof KomponenBimbingan ? $id : KomponenBimbingan::findOrFail($id);

        return redirect()->route('matakuliah.komponen_bimbingan.index', $komponenBimbingan->matakuliah_id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(KomponenBimbinganUpdateRequest $request, mixed $id): RedirectResponse
    {
        $komponenBimbingan = $id instanceof KomponenBimbingan ? $id : KomponenBimbingan::findOrFail($id);
        $this->authorizeMatakuliah((int) $komponenBimbingan->matakuliah_id);
        $komponenBimbingan->update($request->validated());

        return redirect()->route('matakuliah.komponen_bimbingan.index', $komponenBimbingan->matakuliah_id)
            ->with('success', 'Komponen bimbingan berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(mixed $id): RedirectResponse
    {
        $komponenBimbingan = $id instanceof KomponenBimbingan ? $id : KomponenBimbingan::findOrFail($id);
        $matakuliahId = $komponenBimbingan->matakuliah_id;
        $this->authorizeMatakuliah((int) $matakuliahId);
        $komponenBimbingan->delete();

        return redirect()->route('matakuliah.komponen_bimbingan.index', $matakuliahId)
            ->with('success', 'Komponen bimbingan berhasil dihapus.');
    }
}
