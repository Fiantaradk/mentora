<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\SeminarStoreRequest;
use App\Services\ProdiService;
use App\Services\SeminarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SeminarController extends Controller
{
    public function __construct(
        protected SeminarService $seminarService
    ) {}

    public function index(): Response|RedirectResponse
    {
        if (! ProdiService::studentProdiHasSeminar(Auth::user())) {
            return redirect()->route('dashboard')
                ->with('error', 'Pengajuan Seminar Publikasi tidak tersedia untuk Program Studi Anda.');
        }

        return Inertia::render('mahasiswa/seminar/index', $this->seminarService->getMahasiswaSeminarData(Auth::id()));
    }

    public function store(SeminarStoreRequest $request): RedirectResponse
    {
        if (! ProdiService::studentProdiHasSeminar(Auth::user())) {
            return redirect()->route('dashboard')
                ->with('error', 'Pengajuan Seminar Publikasi tidak tersedia untuk Program Studi Anda.');
        }

        $this->seminarService->storeSeminar($request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Pendaftaran seminar publikasi berhasil diajukan.');
    }
}
