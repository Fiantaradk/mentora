<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\DokumenUjian;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DokumenUjianDosenController extends Controller
{
    public function index(): Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        $query = DokumenUjian::with([
            'jadwalUjian.kelompok.kelas.matakuliah',
            'jadwalUjian.kelompok.judul',
            'jadwalUjian.pengujiUjian',
            'mahasiswa',
            'periode',
        ])
        ->whereHas('jadwalUjian.kelompok.kelas.periode', fn ($q) => $q->where('is_active', true));

        if ($user) {
            $query->whereHas('jadwalUjian', function ($q) use ($user) {
                $q->whereHas('pengujiUjian', fn ($pu) => $pu->where('dosen_id', $user->id))
                  ->orWhereHas('kelompok.kelas', fn ($c) => $c->where('dosen_id', $user->id));
            });
        }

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

        $dokumenList = $query->latest('updated_at')
            ->get()
            ->map(function ($d) use ($getUrl) {
                $j = $d->jadwalUjian;
                $k = $j?->kelompok;

                return [
                    'id' => $d->id,
                    'jadwal_id' => $d->jadwal_id,
                    'mahasiswa_name' => $d->mahasiswa?->name ?? '-',
                    'npp_nim' => $d->mahasiswa?->npp_nim ?? '-',
                    'judul' => $d->judul,
                    'tipe_kelas' => $d->tipe_kelas,
                    'matakuliah_nama' => $k?->kelas?->matakuliah?->nama ?? $d->tipe_kelas,
                    'nama_kelompok' => $k?->nama_kelompok ?? '-',
                    'file_pdf' => $getUrl($d->file_pdf),
                    'lembar_pengesahan' => $getUrl($d->lembar_pengesahan),
                    'file_doc' => $getUrl($d->file_doc),
                    'link' => $d->link,
                    'dokumen_pendukung' => $getUrl($d->dokumen_pendukung),
                    'verify' => (bool) $d->verify,
                    'verify_publish' => (bool) $d->verify_publish,
                    'updated_at' => $d->updated_at?->format('d/m/Y H:i'),
                ];
            });

        return Inertia::render('dosen/dokumen_final/index', [
            'dokumen_list' => $dokumenList,
        ]);
    }

    public function updateLink(Request $request, DokumenUjian $dokumenUjian): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        $dokumenUjian->loadMissing('jadwalUjian.kelompok.kelas', 'jadwalUjian.pengujiUjian');
        $isAuthorized = (int) $dokumenUjian->jadwalUjian?->kelompok?->kelas?->dosen_id === (int) $user->id
            || (bool) $dokumenUjian->jadwalUjian?->pengujiUjian->contains('dosen_id', $user->id);

        if (! $isAuthorized) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah tautan manuscript ini.');
        }

        $request->validate([
            'link' => ['nullable', 'string', 'max:2000'],
        ]);

        $dokumenUjian->link = $request->input('link');
        $dokumenUjian->save();

        return redirect()->back()->with('success', 'Link manuscript berhasil diperbarui.');
    }
}
