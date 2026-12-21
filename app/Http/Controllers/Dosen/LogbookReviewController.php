<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dosen\LogbookReviewStoreRequest;
use App\Services\LogbookReviewService;
use App\Services\LogbookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LogbookReviewController extends Controller
{
    public function __construct(
        protected LogbookReviewService $logbookReviewService,
        protected LogbookService $logbookService
    ) {}

    public function index(Request $request): Response
    {
        $selectedMatakuliahId = $request->query('matakuliah_id') ? (int) $request->query('matakuliah_id') : ($request->query('kelas_id') ? (int) $request->query('kelas_id') : null);

        return Inertia::render('dosen/logbook_review/index', $this->logbookReviewService->getDosenLogbookReviewData(Auth::id(), $selectedMatakuliahId));
    }

    public function store(LogbookReviewStoreRequest $request): RedirectResponse
    {
        $this->logbookReviewService->storeOrUpdateReview($request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Review logbook berhasil disimpan.');
    }

    public function cetak(Request $request): Response
    {
        $kelompokId = (int) $request->query('kelompok_id');
        $mahasiswaId = (int) $request->query('mahasiswa_id');

        $printData = $this->logbookService->getLogbookPrintData($kelompokId, $mahasiswaId, Auth::id(), 'Dosen');

        return Inertia::render('logbook/cetak', $printData);
    }
}
