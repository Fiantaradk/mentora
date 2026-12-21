<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MatakuliahStoreRequest;
use App\Http\Requests\Admin\MatakuliahUpdateRequest;
use App\Models\Matakuliah;
use App\Models\Prodi;
use App\Models\User;
use App\Models\UserProdi;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class MatakuliahController extends Controller
{
    /**
     * Display a listing of the resource (scoped to the coordinator's prodis if not Admin/Super Admin).
     */
    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();
        $isActingAdmin = ProdiService::isActingAsAdmin($user);
        $managedProdis = ProdiService::getAllManagedProdisForUser($user);

        $allProdis = Prodi::orderBy('kode', 'asc')->get(['id', 'kode', 'nama', 'jenjang']);
        $activeMkAssignCounts = UserProdi::where('is_active', true)
            ->whereNotNull('matakuliah_id')
            ->get()
            ->groupBy('matakuliah_id')
            ->map(fn ($group) => $group->count());

        $matakuliah = Matakuliah::orderBy('kode', 'asc')
            ->get()
            ->filter(fn (Matakuliah $mk) => $isActingAdmin || ProdiService::canUserManageMatakuliah($user, $mk))
            ->map(function (Matakuliah $mk) use ($allProdis, $activeMkAssignCounts, $user) {
                $matchedProdis = ProdiService::resolveProdisForMatakuliah($mk, $allProdis);

                return [
                    'id' => $mk->id,
                    'kode' => $mk->kode,
                    'nama' => $mk->nama,
                    'koordinator_id' => $mk->koordinator_id,
                    'prodi_badges' => $matchedProdis->map(fn (Prodi $p) => [
                        'id' => $p->id,
                        'kode' => $p->kode,
                        'nama' => $p->nama,
                    ])->values(),
                    'assigned_count' => (int) ($activeMkAssignCounts[$mk->id] ?? 0),
                    'can_delete' => ProdiService::canUserDeleteMatakuliah($user, $mk),
                ];
            })
            ->values();

        $dosenList = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['Dosen', 'Koordinator']);
        })
        ->orderBy('name', 'asc')
        ->get(['id', 'name', 'npp_nim']);

        return Inertia::render('admin/matakuliah/index', [
            'matakuliah' => $matakuliah,
            'dosenOptions' => $dosenList,
            'is_koordinator_scope' => ! $isActingAdmin,
            'managed_prodis' => $managedProdis->map(fn (Prodi $p) => [
                'id' => $p->id,
                'kode' => $p->kode,
                'nama' => $p->nama,
            ])->values(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('matakuliah.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MatakuliahStoreRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $validated = $request->validated();

        if (! ProdiService::canUserManageMatakuliahCode($user, $validated['kode'])) {
            $allowed = ProdiService::getAllManagedProdisForUser($user)->pluck('kode')->implode(', ') ?: '-';

            return redirect()->back()
                ->withErrors(['kode' => "Kode mata kuliah harus sesuai dengan prodi yang Anda kelola ({$allowed})."])
                ->withInput();
        }

        Matakuliah::create($validated);

        return redirect()->route('matakuliah.index')->with('success', 'Matakuliah berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(mixed $matakuliah): RedirectResponse
    {
        return redirect()->route('matakuliah.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MatakuliahUpdateRequest $request, mixed $matakuliah): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $model = $matakuliah instanceof Matakuliah ? $matakuliah : Matakuliah::findOrFail($matakuliah);

        if (! ProdiService::canUserManageMatakuliah($user, $model)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah mata kuliah di luar program studi Anda.');
        }

        $validated = $request->validated();
        if (! ProdiService::canUserManageMatakuliahCode($user, $validated['kode'])) {
            $allowed = ProdiService::getAllManagedProdisForUser($user)->pluck('kode')->implode(', ') ?: '-';

            return redirect()->back()
                ->withErrors(['kode' => "Kode mata kuliah harus sesuai dengan prodi yang Anda kelola ({$allowed})."])
                ->withInput();
        }

        $model->update($validated);

        return redirect()->route('matakuliah.index')->with('success', 'Matakuliah berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(mixed $matakuliah): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $model = $matakuliah instanceof Matakuliah ? $matakuliah : Matakuliah::findOrFail($matakuliah);

        if (! ProdiService::canUserDeleteMatakuliah($user, $model)) {
            return redirect()->route('matakuliah.index')
                ->with('error', 'Anda tidak dapat menghapus mata kuliah di luar prodi Anda atau mata kuliah bersama lintas prodi.');
        }

        $model->delete();

        return redirect()->route('matakuliah.index')->with('success', 'Matakuliah berhasil dihapus.');
    }
}
