<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TerbitkanSuratKpRequest;
use App\Http\Requests\Admin\TerbitkanSuratMbkmRequest;
use App\Models\FormKP;
use App\Models\FormMBKM;
use App\Services\PenerbitanSuratKpService;
use App\Services\PenerbitanSuratMbkmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class PenerbitanSuratController extends Controller
{
    public function __construct(
        protected PenerbitanSuratKpService $penerbitanSuratKpService,
        protected PenerbitanSuratMbkmService $penerbitanSuratMbkmService
    ) {}

    /**
     * Display listing of KP & MBKM applications for letter issuance.
     */
    public function index(): Response
    {
        $kpData = $this->penerbitanSuratKpService->getPenerbitanSuratData();
        $mbkmData = $this->penerbitanSuratMbkmService->getPenerbitanSuratMbkmData();

        return Inertia::render('admin/penerbitan_surat/index', [
            'applications' => $kpData['applications'],
            'stats' => $kpData['stats'],
            'kp' => [
                'applications' => $kpData['applications'],
                'stats' => $kpData['stats'],
            ],
            'mbkm' => [
                'applications' => $mbkmData['applications'],
                'stats' => $mbkmData['stats'],
            ],
        ]);
    }

    /**
     * Issue letter number for selected KP applications.
     */
    public function terbitkan(TerbitkanSuratKpRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $count = $this->penerbitanSuratKpService->terbitkanNomorSurat(
            formKpIds: $validated['form_kp_ids'],
            nomorSurat: $validated['nomor_surat'],
            tanggalPenerbitan: $validated['tanggal_penerbitan_surat'] ?? null,
            adminUserId: Auth::id()
        );

        return redirect()->back()->with(
            'success',
            "Nomor surat {$validated['nomor_surat']} berhasil diterbitkan untuk {$count} mahasiswa."
        );
    }

    /**
     * Issue letter number for selected MBKM applications.
     */
    public function terbitkanMbkm(TerbitkanSuratMbkmRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $count = $this->penerbitanSuratMbkmService->terbitkanNomorSurat(
            formMbkmIds: $validated['form_mbkm_ids'],
            nomorSurat: $validated['nomor_surat'],
            tanggalPenerbitan: $validated['tanggal_penerbitan_surat'] ?? null,
            adminUserId: Auth::id(),
            tanggalMulai: $validated['tanggal_mulai'] ?? null,
            tanggalSelesai: $validated['tanggal_selesai'] ?? null
        );

        return redirect()->back()->with(
            'success',
            "Nomor surat {$validated['nomor_surat']} dan periode magang berhasil diterbitkan untuk {$count} mahasiswa MBKM."
        );
    }

    /**
     * Render KP Letter print view.
     */
    public function cetak(FormKP $formKp): Response
    {
        return Inertia::render(
            'admin/penerbitan_surat/cetak',
            $this->penerbitanSuratKpService->getPrintData($formKp)
        );
    }

    /**
     * Render MBKM Letter print view.
     */
    public function cetakMbkm(FormMBKM $formMbkm): Response
    {
        return Inertia::render(
            'admin/penerbitan_surat/cetak_mbkm',
            $this->penerbitanSuratMbkmService->getPrintData($formMbkm)
        );
    }

    /**
     * Notify student that KP letter is ready for pickup.
     */
    public function notify(FormKP $formKp): RedirectResponse
    {
        $this->penerbitanSuratKpService->notifyMahasiswa($formKp);

        return redirect()->back()->with(
            'success',
            "Notifikasi berhasil dikirimkan ke mahasiswa! Mahasiswa kini dapat mengonfirmasi status balasan perusahaan."
        );
    }

    /**
     * Notify student that MBKM letter is ready for pickup.
     */
    public function notifyMbkm(FormMBKM $formMbkm): RedirectResponse
    {
        $this->penerbitanSuratMbkmService->notifyMahasiswa($formMbkm);

        return redirect()->back()->with(
            'success',
            "Notifikasi berhasil dikirimkan ke mahasiswa MBKM! Mahasiswa kini dapat mengonfirmasi status balasan perusahaan."
        );
    }

    /**
     * Update issued KP letter number and publication date.
     */
    public function updateSuratKp(Request $request, FormKP $formKp): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_surat' => ['required', 'string', 'max:255'],
            'tanggal_penerbitan_surat' => ['nullable', 'date'],
            'update_group' => ['boolean'],
        ], [
            'nomor_surat.required' => 'Nomor surat wajib diisi.',
            'nomor_surat.max' => 'Nomor surat maksimal 255 karakter.',
            'tanggal_penerbitan_surat.date' => 'Format tanggal penerbitan surat tidak valid.',
        ]);

        $count = $this->penerbitanSuratKpService->updateNomorSurat(
            formKp: $formKp,
            nomorSurat: $validated['nomor_surat'],
            tanggalPenerbitan: $validated['tanggal_penerbitan_surat'] ?? null,
            adminUserId: Auth::id(),
            updateGroup: (bool) ($validated['update_group'] ?? false)
        );

        return redirect()->back()->with(
            'success',
            "Nomor surat KP berhasil diperbarui menjadi {$validated['nomor_surat']} ({$count} data)."
        );
    }

    /**
     * Update issued MBKM letter number and internship dates.
     */
    public function updateSuratMbkm(Request $request, FormMBKM $formMbkm): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_surat' => ['required', 'string', 'max:255'],
            'tanggal_penerbitan_surat' => ['nullable', 'date'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'update_group' => ['boolean'],
        ], [
            'nomor_surat.required' => 'Nomor surat wajib diisi.',
            'nomor_surat.max' => 'Nomor surat maksimal 255 karakter.',
            'tanggal_penerbitan_surat.date' => 'Format tanggal penerbitan surat tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $count = $this->penerbitanSuratMbkmService->updateNomorSurat(
            formMbkm: $formMbkm,
            nomorSurat: $validated['nomor_surat'],
            tanggalPenerbitan: $validated['tanggal_penerbitan_surat'] ?? null,
            adminUserId: Auth::id(),
            tanggalMulai: $validated['tanggal_mulai'] ?? null,
            tanggalSelesai: $validated['tanggal_selesai'] ?? null,
            updateGroup: (bool) ($validated['update_group'] ?? false)
        );

        return redirect()->back()->with(
            'success',
            "Nomor surat MBKM berhasil diperbarui menjadi {$validated['nomor_surat']} ({$count} data)."
        );
    }
}
