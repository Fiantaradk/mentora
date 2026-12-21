<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LokasiKpStoreRequest;
use App\Http\Requests\Admin\LokasiKpUpdateRequest;
use App\Models\LokasiKp;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LokasiKpController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('admin/lokasi_kp/index', [
            'lokasi_kp' => LokasiKp::all(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('lokasi-kp.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(LokasiKpStoreRequest $request): RedirectResponse
    {
        LokasiKp::create($request->validated());

        return redirect()->route('lokasi-kp.index')->with('success', 'Lokasi KP berhasil ditambahkan');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(mixed $lokasiKp): RedirectResponse
    {
        return redirect()->route('lokasi-kp.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(LokasiKpUpdateRequest $request, mixed $lokasiKp): RedirectResponse
    {
        $model = $lokasiKp instanceof LokasiKp ? $lokasiKp : LokasiKp::findOrFail($lokasiKp);
        $model->update($request->validated());

        return redirect()->route('lokasi-kp.index')->with('success', 'Lokasi KP berhasil diupdate');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(mixed $lokasiKp): RedirectResponse
    {
        $model = $lokasiKp instanceof LokasiKp ? $lokasiKp : LokasiKp::findOrFail($lokasiKp);
        $model->delete();

        return redirect()->route('lokasi-kp.index')->with('success', 'Lokasi KP berhasil dihapus.');
    }
}
