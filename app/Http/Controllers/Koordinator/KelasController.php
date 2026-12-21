<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Koordinator\KelasStoreRequest;
use App\Http\Requests\Koordinator\KelasUpdateRequest;
use App\Http\Requests\Koordinator\SyncPesertaKelasRequest;
use App\Models\Kelas;
use App\Services\KelasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class KelasController extends Controller
{
    public function __construct(
        protected KelasService $kelasService
    ) {}

    public function index(): Response
    {
        return Inertia::render('koordinator/kelas/index', $this->kelasService->getIndexData());
    }

    public function show(mixed $kelas): Response
    {
        $model = $kelas instanceof Kelas ? $kelas : Kelas::findOrFail($kelas);
        $this->checkAuthorization($model);

        return Inertia::render('koordinator/kelas/show', $this->kelasService->getShowData($model));
    }

    public function store(KelasStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['koordinator_id'] = Auth::id();
        Kelas::create($data);

        return redirect()->back()->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function update(KelasUpdateRequest $request, mixed $kelas): RedirectResponse
    {
        $model = $kelas instanceof Kelas ? $kelas : Kelas::findOrFail($kelas);
        $this->checkAuthorization($model);
        $model->update($request->validated());

        return redirect()->back()->with('success', 'Kelas berhasil diupdate.');
    }

    public function syncPeserta(SyncPesertaKelasRequest $request, mixed $kelas): RedirectResponse
    {
        $model = $kelas instanceof Kelas ? $kelas : Kelas::findOrFail($kelas);
        $this->checkAuthorization($model);
        $selectedIds = $request->validated()['mahasiswa_ids'] ?? [];
        $this->kelasService->syncPeserta($model, $selectedIds);

        return redirect()->back()->with('success', 'Daftar peserta kelas berhasil diperbarui.');
    }

    public function destroy(mixed $kelas): RedirectResponse
    {
        $model = $kelas instanceof Kelas ? $kelas : Kelas::findOrFail($kelas);
        $this->checkAuthorization($model);
        $model->delete();

        return redirect()->back()->with('success', 'Kelas berhasil dihapus.');
    }

    private function checkAuthorization(Kelas $kelas): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('Koordinator') && ! $user->hasRole('Admin')) {
            if ((int) $kelas->koordinator_id !== (int) $user->id) {
                abort(403, 'Anda tidak memiliki akses ke kelas ini.');
            }
        }
    }

    /**
     * Import Kelas and Peserta from Excel file.
     */
    public function import(\Illuminate\Http\Request $request, \App\Services\KelasImportService $importService): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'periode_id' => 'required|exists:periode_akademik,id',
        ], [
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'periode_id.required' => 'Periode Akademik wajib dipilih.',
        ]);

        $result = $importService->import(
            $request->file('file'),
            (int) $request->input('periode_id'),
            (int) Auth::id()
        );

        if (! $result['success']) {
            return redirect()->back()->with('error', $result['message']);
        }

        if (! empty($result['errors'])) {
            $errorSummary = implode(' ', array_slice($result['errors'], 0, 3));
            if (count($result['errors']) > 3) {
                $errorSummary .= ' dan ' . (count($result['errors']) - 3) . ' peringatan lainnya.';
            }
            return redirect()->back()->with('success', $result['message'])->with('warning', $errorSummary);
        }

        return redirect()->back()->with('success', $result['message']);
    }

    /**
     * Download Excel template for Kelas import.
     */
    public function downloadTemplate(\App\Services\KelasImportService $importService)
    {
        return $importService->downloadTemplate();
    }
}
