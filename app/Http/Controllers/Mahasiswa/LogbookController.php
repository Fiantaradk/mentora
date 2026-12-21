<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\BerkasUjianStoreRequest;
use App\Http\Requests\Mahasiswa\JudulProyekStoreRequest;
use App\Http\Requests\Mahasiswa\LogbookStoreRequest;
use App\Services\LogbookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LogbookController extends Controller
{
    public function __construct(
        protected LogbookService $logbookService
    ) {}

    public function index(Request $request): Response
    {
        $selectedKelompokId = $request->query('kelompok_id') ? (int) $request->query('kelompok_id') : null;

        return Inertia::render('mahasiswa/logbook/index', $this->logbookService->getMahasiswaLogbookData(Auth::id(), $selectedKelompokId));
    }

    public function store(LogbookStoreRequest $request): RedirectResponse
    {
        $this->logbookService->storeLogbook($request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Bimbingan logbook berhasil diajukan.');
    }

    public function storeJudulProyek(JudulProyekStoreRequest $request): RedirectResponse
    {
        $this->logbookService->storeJudulProyek($request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Judul proyek berhasil disimpan.');
    }

    public function storeBerkasUjian(BerkasUjianStoreRequest $request): RedirectResponse
    {
        $this->logbookService->storeBerkasUjian($request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Berkas ujian berhasil diunggah dan menunggu verifikasi admin.');
    }

    public function cetak(Request $request): Response
    {
        $kelompokId = (int) $request->query('kelompok_id');
        $mahasiswaId = Auth::id();

        $printData = $this->logbookService->getLogbookPrintData($kelompokId, $mahasiswaId, Auth::id(), 'Mahasiswa');

        return Inertia::render('logbook/cetak', $printData);
    }
}
