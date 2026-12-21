<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\KpPengajuanStoreRequest;
use App\Services\KpPengajuanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

use App\Models\FormKP;
use App\Models\KpA2;
use Illuminate\Http\Request;

class KpPengajuanController extends Controller
{
    public function __construct(
        protected KpPengajuanService $kpPengajuanService
    ) {}

    public function index(): Response
    {
        return Inertia::render(
            'mahasiswa/kp/index',
            $this->kpPengajuanService->getMahasiswaKpData(Auth::id())
        );
    }

    public function store(KpPengajuanStoreRequest $request): RedirectResponse
    {
        $file = $request->file('transkrip_nilai');
        $this->kpPengajuanService->storeKpPengajuan($request->validated(), Auth::id(), $file);

        return redirect()->back()->with('success', 'Pengajuan Kerja Praktek (KP) berhasil diajukan.');
    }

    public function submitVerifikasiBalasan(Request $request, FormKP $formKp): RedirectResponse
    {
        $this->authorize('update', $formKp);

        $validated = $request->validate([
            'status_diterima_perusahaan' => ['required', 'string', 'in:DITERIMA,DITOLAK'],
            'tanggal_mulai_aktual' => ['required', 'date'],
            'tanggal_selesai_aktual' => ['required', 'date', 'after_or_equal:tanggal_mulai_aktual'],
            'bukti_balasan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'status_diterima_perusahaan.required' => 'Status balasan perusahaan wajib dipilih.',
            'tanggal_mulai_aktual.required' => 'Tanggal mulai aktual wajib diisi.',
            'tanggal_selesai_aktual.required' => 'Tanggal selesai aktual wajib diisi.',
            'tanggal_selesai_aktual.after_or_equal' => 'Tanggal selesai aktual tidak boleh sebelum tanggal mulai.',
            'bukti_balasan.mimes' => 'File bukti balasan harus berformat PDF, JPG, JPEG, atau PNG.',
            'bukti_balasan.max' => 'Ukuran file bukti balasan maksimal 5 MB.',
        ]);

        $file = $request->file('bukti_balasan');

        $this->kpPengajuanService->submitVerifikasiBalasan($formKp, $validated, $file);

        return redirect()->back()->with('success', 'Status balasan perusahaan berhasil disimpan!');
    }

    /**
     * Render KP-A1 print view.
     */
    public function cetakKpa1(FormKP $formKp): Response
    {
        if ($formKp->mahasiswa_id !== Auth::id() || $formKp->status_diterima_perusahaan !== 'DITERIMA') {
            abort(403, 'Cetak KP-A1 hanya dapat diakses untuk pengajuan yang telah diterima perusahaan.');
        }

        return Inertia::render(
            'mahasiswa/kp/cetak_kpa1',
            $this->kpPengajuanService->getKpa1PrintData($formKp)
        );
    }

    /**
     * Render KP-A2 print view.
     */
    public function cetakKpa2(FormKP $formKp): Response
    {
        if ($formKp->mahasiswa_id !== Auth::id() || $formKp->status_diterima_perusahaan !== 'DITERIMA') {
            abort(403, 'Cetak KP-A2 hanya dapat diakses untuk pengajuan yang telah diterima perusahaan.');
        }

        return Inertia::render(
            'mahasiswa/kp/cetak_kpa2',
            $this->kpPengajuanService->getKpa2PrintData($formKp)
        );
    }

    /**
     * Store new KpA2 course permission entry.
     */
    public function storeKpA2(Request $request, FormKP $formKp): RedirectResponse
    {
        if ($formKp->mahasiswa_id !== Auth::id() || $formKp->status_diterima_perusahaan !== 'DITERIMA') {
            abort(403, 'Form KP-A2 hanya dapat diisi untuk pengajuan yang telah diterima perusahaan.');
        }

        $validated = $request->validate([
            'nama_mk' => ['required', 'string', 'max:255'],
            'kelompok' => ['required', 'string', 'max:50'],
            'nama_dosen' => ['required', 'string', 'max:255'],
        ], [
            'nama_mk.required' => 'Nama mata kuliah wajib diisi.',
            'kelompok.required' => 'Kelompok wajib diisi.',
            'nama_dosen.required' => 'Nama dosen pengampu wajib diisi.',
        ]);

        $this->kpPengajuanService->storeKpA2($formKp, $validated);

        return redirect()->back()->with('success', 'Mata kuliah izin perkuliahan KP-A2 berhasil ditambahkan!');
    }

    /**
     * Destroy KpA2 entry.
     */
    public function destroyKpA2(KpA2 $kpA2): RedirectResponse
    {
        if ($kpA2->formKp?->mahasiswa_id !== Auth::id()) {
            abort(403, 'Anda tidak berhak menghapus data ini.');
        }

        $this->kpPengajuanService->destroyKpA2($kpA2);
    }
    /**
     * Render official KP letter for student to print independently.
     */
    public function cetakSuratKp(FormKP $formKp, \App\Services\PenerbitanSuratKpService $penerbitanSuratKpService): Response
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($formKp->mahasiswa_id !== Auth::id() && (! $user || ! $user->hasAnyRole(['Admin', 'Koordinator']))) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak surat ini.');
        }

        if (empty($formKp->nomor_surat)) {
            abort(400, 'Nomor surat belum diterbitkan untuk pengajuan KP ini.');
        }

        return Inertia::render(
            'admin/penerbitan_surat/cetak',
            $penerbitanSuratKpService->getPrintData($formKp)
        );
    }
}

