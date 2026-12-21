<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeriodeAkademikStoreRequest;
use App\Http\Requests\Admin\PeriodeAkademikUpdateRequest;
use App\Models\PeriodeAkademik;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PeriodeAkademikController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('admin/periode_akademik/index', [
            'periode' => PeriodeAkademik::orderBy('tahun_ajaran', 'desc')
                ->orderBy('semester', 'desc')
                ->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('periode-akademik.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PeriodeAkademikStoreRequest $request): RedirectResponse
    {
        PeriodeAkademik::create($request->validated());

        return redirect()->route('periode-akademik.index')->with('success', 'Periode akademik berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(mixed $periodeAkademik): RedirectResponse
    {
        return redirect()->route('periode-akademik.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PeriodeAkademikUpdateRequest $request, mixed $periodeAkademik): RedirectResponse
    {
        $model = $periodeAkademik instanceof PeriodeAkademik ? $periodeAkademik : PeriodeAkademik::findOrFail($periodeAkademik);
        $model->update($request->validated());

        return redirect()->route('periode-akademik.index')->with('success', 'Periode akademik berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(mixed $periodeAkademik): RedirectResponse
    {
        $model = $periodeAkademik instanceof PeriodeAkademik ? $periodeAkademik : PeriodeAkademik::findOrFail($periodeAkademik);
        $model->delete();

        return redirect()->route('periode-akademik.index')->with('success', 'Periode akademik berhasil dihapus.');
    }
}
