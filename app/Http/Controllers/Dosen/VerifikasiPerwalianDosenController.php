<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Services\DosenKpVerifikasiService;
use App\Services\MbkmVerifikasiDosenService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiPerwalianDosenController extends Controller
{
    public function __construct(
        protected DosenKpVerifikasiService $kpService,
        protected MbkmVerifikasiDosenService $mbkmService
    ) {}

    public function index(): Response
    {
        $dosenId = Auth::id();
        $kpData = $this->kpService->getPerwalianKpData($dosenId);
        $mbkmData = $this->mbkmService->getDosenMbkmData($dosenId);

        return Inertia::render('dosen/verifikasi-perwalian/index', [
            'kp' => $kpData,
            'mbkm' => $mbkmData,
        ]);
    }
}
