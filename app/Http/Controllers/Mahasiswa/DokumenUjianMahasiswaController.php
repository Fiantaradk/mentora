<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\DokumenUjian;
use App\Models\JadwalUjian;
use App\Models\KomponenPenilaian;
use App\Services\ProdiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DokumenUjianMahasiswaController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        // Get schedules where user is participant/member
        $allSchedules = JadwalUjian::with([
            'kelompok.kelas.matakuliah',
            'kelompok.kelas.periode',
            'kelompok.anggotaKelompok.mahasiswa.mahasiswa',
            'kelompok.judul',
            'pengujiUjian',
            'pesertaUjian',
            'penilaian',
            'dokumenUjian',
        ])
        ->whereHas('kelompok.kelas.periode', fn ($q) => $q->where('is_active', true))
        ->where(function ($q) use ($user) {
            $q->whereHas('pesertaUjian', fn ($pu) => $pu->where('mahasiswa_user_id', $user->id))
              ->orWhereHas('kelompok.anggotaKelompok', fn ($ak) => $ak->where('mahasiswa_id', $user->id));
        })
        ->get();

        $mkIds = $allSchedules->pluck('kelompok.kelas.matakuliah.id')->filter()->unique()->toArray();
        $komponenMap = KomponenPenilaian::whereIn('matakuliah_id', $mkIds)
            ->get()
            ->groupBy('matakuliah_id');

        $diskName = config('filesystems.default', 'public');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk($diskName);

        $getUrl = function (?string $path) use ($disk) {
            if (! $path) return null;
            try {
                if (config('filesystems.default') === 's3' || env('FILESYSTEM_DISK') === 's3') {
                    return $disk->temporaryUrl($path, now()->addMinutes(60));
                }
                return $disk->url($path);
            } catch (\Throwable $e) {
                return $disk->url($path);
            }
        };

        $passedSchedules = $allSchedules->filter(function ($j) use ($user, $komponenMap) {
            $mk = $j->kelompok?->kelas?->matakuliah;
            $komponenList = $komponenMap->get($mk?->id) ?? collect([]);

            $studentScores = [];
            foreach ($j->pengujiUjian as $pu) {
                $dosenPenilaian = $j->penilaian
                    ->where('dosen_id', $pu->dosen_id)
                    ->where('mahasiswa_user_id', $user->id);

                if ($dosenPenilaian->count() > 0) {
                    $totalWeighted = 0.0;
                    foreach ($komponenList as $komp) {
                        $p = $dosenPenilaian->firstWhere('komponen_penilaian_id', $komp->id);
                        $nilai = $p ? (float) $p->nilai : 0;
                        $totalWeighted += ($komp->bobot * $nilai);
                    }
                    $studentScores[] = $totalWeighted / 4;
                }
            }

            $finalScore = ! empty($studentScores) ? round(array_sum($studentScores) / count($studentScores), 2) : null;
            return $finalScore !== null && $finalScore >= 60.0;
        })->map(function ($j) use ($user, $getUrl) {
            $k = $j->kelompok;
            $mk = $k?->kelas?->matakuliah;
            $periode = $k?->kelas?->periode;
            $existingDokumen = DokumenUjian::where('jadwal_id', $j->id)
                ->where('mahasiswa_user_id', $user->id)
                ->first();

            return [
                'jadwal_id' => $j->id,
                'nama_kelompok' => $k?->nama_kelompok ?? '-',
                'matakuliah_nama' => $mk?->nama ?? 'TUGAS AKHIR',
                'tipe_kelas' => $mk?->nama ?? 'TUGAS AKHIR',
                'periode_id' => $periode?->id ?? 1,
                'prodi' => ProdiService::resolve($mk?->kode, $user->npp_nim),
                'judul' => $k?->judul?->judul_proyek ?? 'Judul Proyek / TA',
                'tanggal_ujian' => $j->tanggal_ujian,
                'dokumen' => $existingDokumen ? [
                    'id' => $existingDokumen->id,
                    'judul' => $existingDokumen->judul,
                    'tipe_kelas' => $existingDokumen->tipe_kelas,
                    'file_pdf' => $getUrl($existingDokumen->file_pdf),
                    'lembar_pengesahan' => $getUrl($existingDokumen->lembar_pengesahan),
                    'file_doc' => $getUrl($existingDokumen->file_doc),
                    'link' => $existingDokumen->link,
                    'dokumen_pendukung' => $getUrl($existingDokumen->dokumen_pendukung),
                    'verify' => (bool) $existingDokumen->verify,
                    'verify_publish' => (bool) $existingDokumen->verify_publish,
                ] : null,
            ];
        })->values();

        return Inertia::render('mahasiswa/dokumen_final/index', [
            'passed_schedules' => $passedSchedules,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'jadwal_id' => ['required', 'integer', 'exists:jadwal_ujian,id'],
            'file_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'lembar_pengesahan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'file_doc' => ['nullable', 'file', 'mimes:doc,docx', 'max:10240'],
            'link' => ['nullable', 'string'],
            'dokumen_pendukung' => ['nullable', 'file', 'max:25600'],
        ]);

        $user = Auth::user();
        $jadwal = JadwalUjian::with('kelompok.kelas.matakuliah', 'kelompok.kelas.periode', 'kelompok.judul')->findOrFail($request->jadwal_id);

        $existing = DokumenUjian::firstOrNew([
            'jadwal_id' => $jadwal->id,
            'mahasiswa_user_id' => $user->id,
        ]);

        $existing->judul = $request->input('judul') ?: ($jadwal->kelompok?->judul?->judul_proyek ?? 'Judul Dokumen');
        $existing->tipe_kelas = $jadwal->kelompok?->kelas?->matakuliah?->nama ?? 'TUGAS AKHIR';
        $existing->periode_id = $jadwal->kelompok?->kelas?->periode_akademik_id ?? 1;
        $existing->prodi = ProdiService::resolve($jadwal->kelompok?->kelas?->matakuliah?->kode, $user->npp_nim);

        $destinationPath = "dokumen_final/{$jadwal->id}";
        $diskName = config('filesystems.default', 'public');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk($diskName);

        if ($request->hasFile('file_pdf')) {
            if ($existing->file_pdf && $disk->exists($existing->file_pdf)) {
                $disk->delete($existing->file_pdf);
            }
            $existing->file_pdf = $request->file('file_pdf')->store($destinationPath, $diskName);
        }

        if ($request->hasFile('lembar_pengesahan')) {
            if ($existing->lembar_pengesahan && $disk->exists($existing->lembar_pengesahan)) {
                $disk->delete($existing->lembar_pengesahan);
            }
            $existing->lembar_pengesahan = $request->file('lembar_pengesahan')->store($destinationPath, $diskName);
        }

        if ($request->hasFile('file_doc')) {
            if ($existing->file_doc && $disk->exists($existing->file_doc)) {
                $disk->delete($existing->file_doc);
            }
            $existing->file_doc = $request->file('file_doc')->store($destinationPath, $diskName);
        }

        if ($request->hasFile('dokumen_pendukung')) {
            if ($existing->dokumen_pendukung && $disk->exists($existing->dokumen_pendukung)) {
                $disk->delete($existing->dokumen_pendukung);
            }
            $existing->dokumen_pendukung = $request->file('dokumen_pendukung')->store($destinationPath, $diskName);
        }

        if ($request->has('link')) {
            $existing->link = $request->input('link');
        }

        $existing->save();

        return redirect()->back()->with('success', 'Dokumen final berhasil disimpan.');
    }
}
