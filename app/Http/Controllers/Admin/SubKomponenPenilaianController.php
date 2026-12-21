<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SubKomponenPenilaianStoreRequest;
use App\Http\Requests\Admin\SubKomponenPenilaianUpdateRequest;
use App\Models\KomponenPenilaian;
use App\Models\Matakuliah;
use App\Models\SubKomponenPenilaian;
use App\Services\KomponenPenilaianService;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SubKomponenPenilaianController extends Controller
{
    public function __construct(
        protected KomponenPenilaianService $komponenPenilaianService
    ) {}

    private function authorizeKomponenPenilaian(int $komponenPenilaianId): KomponenPenilaian
    {
        $kp = KomponenPenilaian::findOrFail($komponenPenilaianId);
        $mk = Matakuliah::findOrFail($kp->matakuliah_id);
        if (! ProdiService::canUserManageMatakuliah(Auth::user(), $mk)) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola mata kuliah di luar program studi Anda.');
        }

        return $kp;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(int $id): Response
    {
        $komponen_penilaian = $this->authorizeKomponenPenilaian($id);
        $matakuliah = Matakuliah::find($komponen_penilaian->matakuliah_id);
        $sub_komponen_penilaian = SubKomponenPenilaian::where('komponen_penilaian_id', $id)->orderBy('urutan', 'asc')->get();
        $sisaBobot = $this->komponenPenilaianService->getSisaBobotSubKomponen($id);

        return Inertia::render(
            'admin/matakuliah/komponen_penilaian/sub_komponen_penilaian/index',
            compact('komponen_penilaian', 'sub_komponen_penilaian', 'matakuliah', 'sisaBobot')
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(int $id): RedirectResponse
    {
        return redirect()->route('sub_komponen_penilaian.index', $id);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SubKomponenPenilaianStoreRequest $request): RedirectResponse
    {
        $this->authorizeKomponenPenilaian((int) $request->komponen_penilaian_id);
        SubKomponenPenilaian::create($request->validated());

        return redirect()->route('sub_komponen_penilaian.index', $request->komponen_penilaian_id)
            ->with('success', 'Sub Komponen penilaian berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(mixed $id): RedirectResponse
    {
        $subKomponenPenilaian = $id instanceof SubKomponenPenilaian ? $id : SubKomponenPenilaian::findOrFail($id);

        return redirect()->route('sub_komponen_penilaian.index', $subKomponenPenilaian->komponen_penilaian_id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SubKomponenPenilaianUpdateRequest $request, mixed $id): RedirectResponse
    {
        $subKomponenPenilaian = $id instanceof SubKomponenPenilaian ? $id : SubKomponenPenilaian::findOrFail($id);
        $this->authorizeKomponenPenilaian((int) $subKomponenPenilaian->komponen_penilaian_id);
        $subKomponenPenilaian->update($request->validated());

        return redirect()->route('sub_komponen_penilaian.index', $subKomponenPenilaian->komponen_penilaian_id)
            ->with('success', 'Sub komponen penilaian berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(mixed $id): RedirectResponse
    {
        $subKomponenPenilaian = $id instanceof SubKomponenPenilaian ? $id : SubKomponenPenilaian::findOrFail($id);
        $komponenPenilaianId = $subKomponenPenilaian->komponen_penilaian_id;
        $this->authorizeKomponenPenilaian((int) $komponenPenilaianId);
        $subKomponenPenilaian->delete();

        return redirect()->route('sub_komponen_penilaian.index', $komponenPenilaianId)
            ->with('success', 'Sub komponen penilaian berhasil dihapus.');
    }
}
