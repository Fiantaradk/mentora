<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KomponenPenilaianStoreRequest;
use App\Http\Requests\Admin\KomponenPenilaianUpdateRequest;
use App\Models\KomponenPenilaian;
use App\Models\Matakuliah;
use App\Services\KomponenPenilaianService;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class KomponenPenilaianController extends Controller
{
    public function __construct(
        protected KomponenPenilaianService $komponenPenilaianService
    ) {}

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
        $komponen_penilaian = KomponenPenilaian::where('matakuliah_id', $id)->orderBy('urutan', 'asc')->get();
        $bobotSummary = $this->komponenPenilaianService->getBobotSummary($id);
        $sisaBobot = $bobotSummary['sisa_bobot_penguji'];

        return Inertia::render('admin/matakuliah/komponen_penilaian/index', compact(
            'matakuliah',
            'komponen_penilaian',
            'sisaBobot',
            'bobotSummary'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(int $id): RedirectResponse
    {
        return redirect()->route('matakuliah.komponen_penilaian.index', $id);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(KomponenPenilaianStoreRequest $request): RedirectResponse
    {
        $this->authorizeMatakuliah((int) $request->matakuliah_id);
        KomponenPenilaian::create($request->validated());

        return redirect()->route('matakuliah.komponen_penilaian.index', $request->matakuliah_id)
            ->with('success', 'Komponen penilaian berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(mixed $id): RedirectResponse
    {
        $komponenPenilaian = $id instanceof KomponenPenilaian ? $id : KomponenPenilaian::findOrFail($id);

        return redirect()->route('matakuliah.komponen_penilaian.index', $komponenPenilaian->matakuliah_id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(KomponenPenilaianUpdateRequest $request, mixed $id): RedirectResponse
    {
        $komponenPenilaian = $id instanceof KomponenPenilaian ? $id : KomponenPenilaian::findOrFail($id);
        $this->authorizeMatakuliah((int) $komponenPenilaian->matakuliah_id);
        $komponenPenilaian->update($request->validated());

        return redirect()->route('matakuliah.komponen_penilaian.index', $komponenPenilaian->matakuliah_id)
            ->with('success', 'Komponen penilaian berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(mixed $id): RedirectResponse
    {
        $komponenPenilaian = $id instanceof KomponenPenilaian ? $id : KomponenPenilaian::findOrFail($id);
        $matakuliahId = $komponenPenilaian->matakuliah_id;
        $this->authorizeMatakuliah((int) $matakuliahId);
        $komponenPenilaian->delete();

        return redirect()->route('matakuliah.komponen_penilaian.index', $matakuliahId)
            ->with('success', 'Komponen penilaian berhasil dihapus.');
    }
}
