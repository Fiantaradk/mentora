<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\MbkmPengajuanStoreRequest;
use App\Http\Requests\Mahasiswa\MbkmUploadLinkRequest;
use App\Models\FormMBKM;
use App\Services\MbkmPengajuanService;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class MbkmPengajuanController extends Controller
{
    public function __construct(
        protected MbkmPengajuanService $mbkmService
    ) {}

    public function index(): Response|RedirectResponse
    {
        if (! ProdiService::studentProdiHasMbkm(Auth::user())) {
            return redirect()->route('dashboard')
                ->with('error', 'Program Magang MBKM tidak tersedia untuk Program Studi Anda.');
        }

        return Inertia::render(
            'mahasiswa/mbkm/index',
            $this->mbkmService->getMahasiswaMbkmData(Auth::id())
        );
    }

    public function store(MbkmPengajuanStoreRequest $request): RedirectResponse
    {
        if (! ProdiService::studentProdiHasMbkm(Auth::user())) {
            return redirect()->route('dashboard')
                ->with('error', 'Program Magang MBKM tidak tersedia untuk Program Studi Anda.');
        }

        $this->mbkmService->storeMbkmPengajuan($request->validated(), Auth::id());

        return redirect()->back()->with('success', 'Pengajuan MBKM berhasil dikirimkan ke Dosen Wali.');
    }

    public function uploadLink(MbkmUploadLinkRequest $request, FormMBKM $formMbkm): RedirectResponse
    {
        $this->authorize('update', $formMbkm);

        $this->mbkmService->uploadLinkDrive($formMbkm, $request->validated()['link_berkas_gdrive']);

        return redirect()->back()->with('success', 'Tautan Google Drive berkas MBKM berhasil disimpan dan dikirimkan ke Koordinator!');
    }

    public function submitVerifikasiBalasan(\Illuminate\Http\Request $request, FormMBKM $formMbkm): RedirectResponse
    {
        $this->authorize('update', $formMbkm);

        $validated = $request->validate([
            'status_diterima_perusahaan' => ['required', 'string', 'in:DITERIMA,DITOLAK'],
            'tanggal_mulai_aktual' => ['nullable', 'date'],
            'tanggal_selesai_aktual' => ['nullable', 'date', 'after_or_equal:tanggal_mulai_aktual'],
            'bukti_balasan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'status_diterima_perusahaan.required' => 'Status balasan perusahaan wajib dipilih.',
            'tanggal_selesai_aktual.after_or_equal' => 'Tanggal selesai aktual tidak boleh sebelum tanggal mulai.',
            'bukti_balasan.mimes' => 'File bukti balasan harus berformat PDF, JPG, JPEG, atau PNG.',
            'bukti_balasan.max' => 'Ukuran file bukti balasan maksimal 5 MB.',
        ]);

        $file = $request->file('bukti_balasan');

        $this->mbkmService->submitVerifikasiBalasan($formMbkm, $validated, $file);

        return redirect()->back()->with('success', 'Status balasan perusahaan berhasil disimpan!');
    }

    public function cetak(FormMBKM $formMbkm): Response
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($formMbkm->mahasiswa_id !== Auth::id() && (! $user || ! $user->hasAnyRole(['Dosen', 'Koordinator', 'Admin']))) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak form ini.');
        }

        return Inertia::render(
            'mahasiswa/mbkm/cetak',
            $this->mbkmService->getCetakData($formMbkm)
        );
    }

    /**
     * Render official MBKM letter for student to print independently.
     */
    public function cetakSuratMbkm(FormMBKM $formMbkm, \App\Services\PenerbitanSuratMbkmService $penerbitanSuratMbkmService): Response
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($formMbkm->mahasiswa_id !== Auth::id() && (! $user || ! $user->hasAnyRole(['Dosen', 'Koordinator', 'Admin']))) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak surat ini.');
        }

        if (empty($formMbkm->nomor_surat)) {
            abort(400, 'Nomor surat belum diterbitkan untuk pengajuan MBKM ini.');
        }

        return Inertia::render(
            'admin/penerbitan_surat/cetak_mbkm',
            $penerbitanSuratMbkmService->getPrintData($formMbkm)
        );
    }
}
