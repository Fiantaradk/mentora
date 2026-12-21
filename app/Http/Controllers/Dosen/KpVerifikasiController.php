<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dosen\DosenKpVerifyRequest;
use App\Models\FormKP;
use App\Services\DosenKpVerifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class KpVerifikasiController extends Controller
{
    public function __construct(
        protected DosenKpVerifikasiService $verifikasiService
    ) {}

    public function index(): Response
    {
        return Inertia::render(
            'dosen/verifikasi-kp/index',
            $this->verifikasiService->getPerwalianKpData(Auth::id())
        );
    }

    public function verify(DosenKpVerifyRequest $request, FormKP $formKp): RedirectResponse
    {
        // If application is awaiting Dosen Pembimbing verification
        if ($formKp->status === 'MENUNGGU_DOSEN_PEMBIMBING') {
            $this->verifikasiService->verifyByDosenPembimbing($formKp, $request->validated(), Auth::id());
            return redirect()->back()->with('success', 'Persetujuan Dosen Pembimbing KP berhasil disimpan.');
        }

        // Default: Dosen Wali verification
        $this->verifikasiService->verifyByDosenWali($formKp, $request->validated(), Auth::id());
        return redirect()->back()->with('success', 'Verifikasi pengajuan KP perwalian berhasil disimpan.');
    }

    public function streamTranskrip(FormKP $formKp)
    {
        if ($formKp->dosen_wali_id !== Auth::id() && $formKp->pembimbing_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses melihat transkrip mahasiswa ini.');
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        if (! $formKp->transkrip_nilai || ! $disk->exists($formKp->transkrip_nilai)) {
            abort(404, 'File transkrip nilai tidak ditemukan atau telah otomatis dihapus setelah verifikasi.');
        }

        $fileName = 'Transkrip_' . ($formKp->mahasiswa?->npp_nim ?? 'Nilai') . '.pdf';

        return $disk->response(
            $formKp->transkrip_nilai,
            $fileName,
            [
                'Content-Type' => 'application/pdf',
            ]
        );
    }
}
