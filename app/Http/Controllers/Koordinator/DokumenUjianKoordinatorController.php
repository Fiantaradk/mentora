<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\DokumenUjian;
use App\Models\User;
use App\Services\KoordinatorPeriodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DokumenUjianKoordinatorController extends Controller
{
    public function index(): Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        $query = DokumenUjian::with([
            'jadwalUjian.kelompok.kelas.matakuliah',
            'jadwalUjian.kelompok.judul',
            'mahasiswa',
            'periode',
        ]);
        KoordinatorPeriodeService::applyPeriodeFilter($query, 'jadwalUjian.kelompok.kelas.periode');

        // Filter strictly by Koordinator assigned classes
        if ($user) {
            $query->whereHas('jadwalUjian.kelompok.kelas', function ($c) use ($user) {
                $c->where('koordinator_id', $user->id);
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

        return Inertia::render('koordinator/dokumen_final/index', [
            'dokumen_list' => $dokumenList,
        ]);
    }

    public function verify(DokumenUjian $dokumenUjian): RedirectResponse
    {
        $this->checkAuthorization($dokumenUjian);
        $dokumenUjian->verify = ! $dokumenUjian->verify;
        $dokumenUjian->save();

        $statusStr = $dokumenUjian->verify ? 'Diverifikasi' : 'Dibatalkan Verifikasinya';

        return redirect()->back()->with('success', "Dokumen final berhasil {$statusStr}.");
    }

    public function verifyPublish(DokumenUjian $dokumenUjian): RedirectResponse
    {
        $this->checkAuthorization($dokumenUjian);
        $dokumenUjian->verify_publish = ! $dokumenUjian->verify_publish;
        $dokumenUjian->save();

        $statusStr = $dokumenUjian->verify_publish ? 'Dipublikasi' : 'Dibatalkan Publikasinya';

        return redirect()->back()->with('success', "Dokumen final berhasil {$statusStr}.");
    }

    private function checkAuthorization(DokumenUjian $dokumenUjian): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        $dokumenUjian->loadMissing('jadwalUjian.kelompok.kelas');
        $koordinatorMkIds = \App\Models\Kelas::where('koordinator_id', $user->id)
            ->pluck('matakuliah_id')
            ->filter()
            ->toArray();

        $isOwner = (int) $dokumenUjian->jadwalUjian?->koordinator_id === (int) $user->id
            || (int) $dokumenUjian->jadwalUjian?->kelompok?->kelas?->koordinator_id === (int) $user->id
            || in_array((int) $dokumenUjian->jadwalUjian?->kelompok?->kelas?->matakuliah_id, $koordinatorMkIds, true);

        if (! $isOwner) {
            abort(403, 'Anda tidak memiliki akses ke dokumen final ini.');
        }
    }
}
