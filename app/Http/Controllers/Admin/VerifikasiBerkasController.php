<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyBerkasRequest;
use App\Models\BerkasUjian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class VerifikasiBerkasController extends Controller
{
    public function index(): Response
    {
        $berkasList = BerkasUjian::with([
            'pesertaKelas.mahasiswa',
            'pesertaKelas.kelas.matakuliah',
            'pesertaKelas.kelas.dosen',
            'verifiedBy',
        ])
        ->latest('updated_at')
        ->get()
        ->map(function ($b) {
            $peserta = $b->pesertaKelas;
            $mhs = $peserta?->mahasiswa;
            $kelas = $peserta?->kelas;
            $mk = $kelas?->matakuliah;
            $dosen = $kelas?->dosen;
            $verifier = $b->verifiedBy;

            return [
                'id' => $b->id,
                'peserta_kelas_id' => $b->peserta_kelas_id,
                'mahasiswa_id' => $mhs?->id,
                'mahasiswa_name' => $mhs?->name ?? '-',
                'mahasiswa_nim' => $mhs?->npp_nim ?? '-',
                'matakuliah_kode' => $mk?->kode ?? '-',
                'matakuliah_nama' => $mk?->nama ?? '-',
                'dosen_name' => $dosen?->name ?? '-',
                'link_berkas' => $b->link_berkas,
                'status' => $b->status,
                'catatan' => $b->catatan,
                'verified_by_name' => $verifier?->name ?? null,
                'created_at' => $b->created_at ? $b->created_at->format('d M Y H:i') : '-',
                'updated_at' => $b->updated_at ? $b->updated_at->format('d M Y H:i') : '-',
            ];
        });

        $matakuliahOptions = \App\Models\Matakuliah::select('id', 'kode', 'nama')->orderBy('nama', 'asc')->get();

        return Inertia::render('admin/verifikasi_berkas/index', [
            'berkas_list' => $berkasList,
            'matakuliah_options' => $matakuliahOptions,
        ]);
    }

    public function verify(VerifyBerkasRequest $request, BerkasUjian $berkasUjian): RedirectResponse
    {
        $data = $request->validated();

        $berkasUjian->update([
            'status' => $data['status'],
            'catatan' => $data['catatan'] ?? null,
            'verified_by' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'Status verifikasi berkas berhasil diperbarui.');
    }
}
