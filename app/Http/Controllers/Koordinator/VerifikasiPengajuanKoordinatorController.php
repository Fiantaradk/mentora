<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Services\KoordinatorKpVerifikasiService;
use App\Services\MbkmVerifikasiKoordinatorService;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiPengajuanKoordinatorController extends Controller
{
    public function __construct(
        protected KoordinatorKpVerifikasiService $kpService,
        protected MbkmVerifikasiKoordinatorService $mbkmService
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if ($user && ! ProdiService::isActingAsAdmin($user)) {
            $isKp = ! empty(ProdiService::getManagedAssignmentsForType($user, 'KP')['prodi_ids']);
            $isMbkm = ! empty(ProdiService::getManagedAssignmentsForType($user, 'MBKM')['prodi_ids']);
            if (! $isKp && ! $isMbkm) {
                return redirect()->route('dashboard')
                    ->with('error', 'Menu Verifikasi Pengajuan hanya tersedia untuk Koordinator KP atau Koordinator MBKM.');
            }
        }

        $selectedProdiId = $request->filled('prodi_id') ? (int) $request->query('prodi_id') : null;
        $kpData = $this->kpService->getKoordinatorKpData($selectedProdiId);
        $mbkmData = $this->mbkmService->getKoordinatorMbkmData($selectedProdiId);

        return Inertia::render('koordinator/verifikasi-pengajuan/index', [
            'kp' => $kpData,
            'mbkm' => $mbkmData,
            'selected_prodi_id' => $selectedProdiId,
        ]);
    }
}
