<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Koordinator\KoordinatorKpVerifyRequest;
use App\Models\FormKP;
use App\Services\KoordinatorKpVerifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class KpVerifikasiKoordinatorController extends Controller
{
    public function __construct(
        protected KoordinatorKpVerifikasiService $verifikasiService
    ) {}

    public function index(): Response
    {
        return Inertia::render(
            'koordinator/verifikasi-kp/index',
            $this->verifikasiService->getKoordinatorKpData()
        );
    }

    public function verify(KoordinatorKpVerifyRequest $request, FormKP $formKp): RedirectResponse
    {
        $this->authorize('verifyByKoordinator', $formKp);

        $this->verifikasiService->verifyByKoordinator($formKp, $request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Verifikasi pengajuan KP oleh Koordinator berhasil disimpan.');
    }
}
