<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Koordinator\KoordinatorMbkmVerifyRequest;
use App\Models\FormMBKM;
use App\Services\MbkmVerifikasiKoordinatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class MbkmVerifikasiKoordinatorController extends Controller
{
    public function __construct(
        protected MbkmVerifikasiKoordinatorService $verifikasiService
    ) {}

    public function index(): Response
    {
        return Inertia::render(
            'koordinator/verifikasi-mbkm/index',
            $this->verifikasiService->getKoordinatorMbkmData()
        );
    }

    public function verify(KoordinatorMbkmVerifyRequest $request, FormMBKM $formMbkm): RedirectResponse
    {
        $this->authorize('verifyByKoordinator', $formMbkm);

        $this->verifikasiService->verifyByKoordinator($formMbkm, $request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Verifikasi berkas & pemplotan Dosen Pembimbing MBKM berhasil disimpan.');
    }
}
