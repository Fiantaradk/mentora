<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dosen\DosenMbkmVerifyRequest;
use App\Models\FormMBKM;
use App\Services\MbkmVerifikasiDosenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class MbkmVerifikasiDosenController extends Controller
{
    public function __construct(
        protected MbkmVerifikasiDosenService $verifikasiService
    ) {}

    public function index(): Response
    {
        return Inertia::render(
            'dosen/verifikasi-mbkm/index',
            $this->verifikasiService->getDosenMbkmData(Auth::id())
        );
    }

    public function verify(DosenMbkmVerifyRequest $request, FormMBKM $formMbkm): RedirectResponse
    {
        $this->verifikasiService->verifyByDosenWali($formMbkm, $request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Verifikasi pengajuan MBKM oleh Dosen Wali berhasil disimpan.');
    }
}
