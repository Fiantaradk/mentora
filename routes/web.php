<?php

use App\Http\Controllers\Admin\KomponenBimbinganController;
use App\Http\Controllers\Admin\KomponenKelayakanController;
use App\Http\Controllers\Admin\SubKomponenKelayakanController;
use App\Http\Controllers\Admin\KomponenPenilaianController;
use App\Http\Controllers\Admin\LokasiKpController;
use App\Http\Controllers\Admin\MatakuliahController;
use App\Http\Controllers\Admin\ProdiController;
use App\Http\Controllers\Admin\PeriodeAkademikController;
use App\Http\Controllers\Admin\PenerbitanSuratController;
use App\Http\Controllers\Admin\MbkmMatakuliahKonversiController;
use App\Http\Controllers\Admin\SubKomponenPenilaianController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VerifikasiBerkasController;
use App\Http\Controllers\Dosen\KelompokController;
use App\Http\Controllers\Dosen\KpVerifikasiController;
use App\Http\Controllers\Dosen\LogbookReviewController;
use App\Http\Controllers\Dosen\MbkmVerifikasiDosenController;
use App\Http\Controllers\Dosen\UjiKelayakanDosenController;
use App\Http\Controllers\Dosen\VerifikasiPerwalianDosenController;
use App\Http\Controllers\Koordinator\KelasController;
use App\Http\Controllers\Koordinator\KpVerifikasiKoordinatorController;
use App\Http\Controllers\Koordinator\MbkmVerifikasiKoordinatorController;
use App\Http\Controllers\Koordinator\PeriodeSettingController;
use App\Http\Controllers\Koordinator\VerifikasiPengajuanKoordinatorController;
use App\Http\Controllers\Koordinator\RekapJadwalController;
use App\Http\Controllers\Koordinator\RekapNilaiKoordinatorController;
use App\Http\Controllers\Koordinator\UjiKelayakanKoordinatorController;
use App\Http\Controllers\Koordinator\UjianKoordinatorController;
use App\Http\Controllers\Dosen\DokumenUjianDosenController;
use App\Http\Controllers\Dosen\UjianDosenController;
use App\Http\Controllers\Mahasiswa\KpPengajuanController;
use App\Http\Controllers\Mahasiswa\LogbookController;
use App\Http\Controllers\Mahasiswa\MbkmPengajuanController;
use App\Http\Controllers\Mahasiswa\SeminarController;
use App\Http\Controllers\Mahasiswa\UjiKelayakanMahasiswaController;
use App\Http\Controllers\Mahasiswa\JadwalUjianMahasiswaController;
use App\Http\Controllers\Mahasiswa\DokumenUjianMahasiswaController;
use App\Http\Controllers\Koordinator\DokumenUjianKoordinatorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RoleSwitchController;
use App\Http\Controllers\VerifikasiSuratController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::get('/verifikasi-surat', [VerifikasiSuratController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('verifikasi-surat.show');
Route::post('/verifikasi-surat', [VerifikasiSuratController::class, 'verify'])
    ->middleware('throttle:15,1')
    ->name('verifikasi-surat.verify');

Route::get('/cron/auto-cleanup/{token}', function (string $token) {
    $validToken = (string) config('cron.auto_cleanup_token');
    if (! hash_equals($validToken, $token)) {
        return response()->json(['error' => 'Unauthorized cron token.'], 403);
    }

    $exitCode = Artisan::call('app:clean-old-dokumen');
    $output = Artisan::output();

    return response()->json([
        'status' => 'success',
        'exit_code' => $exitCode,
        'output' => trim($output),
    ]);
})->name('cron.auto-cleanup');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pilih-role', [RoleSwitchController::class, 'index'])->name('pilih-role.index');
    Route::post('/switch-role', [RoleSwitchController::class, 'switch'])->name('pilih-role.switch');

    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Super Admin exclusive routes (Master Data)
    Route::middleware(['role:Super Admin'])->group(function () {
        Route::resource('prodi', ProdiController::class);
        Route::post('prodi/{prodi}/assign-koordinator', [ProdiController::class, 'assignKoordinator'])->name('prodi.assign-koordinator');
        Route::delete('prodi/{prodi}/remove-koordinator', [ProdiController::class, 'removeKoordinator'])->name('prodi.remove-koordinator');

        Route::post('user/import', [UserController::class, 'import'])->name('user.import');
        Route::get('user/template', [UserController::class, 'downloadTemplate'])->name('user.template');
        Route::resource('user', UserController::class);
        Route::resource('periode-akademik', PeriodeAkademikController::class);
        Route::resource('lokasi-kp', LokasiKpController::class);
    });

    // Super Admin & Koordinator shared Master Data routes (scoped for Koordinator)
    Route::middleware(['role:Super Admin,Koordinator'])->group(function () {
        Route::resource('matakuliah', MatakuliahController::class);
        Route::get('matakuliah/{id}/komponen-bimbingan', [KomponenBimbinganController::class, 'index'])->name('matakuliah.komponen_bimbingan.index');
        Route::get('matakuliah/{id}/komponen-bimbingan/create', [KomponenBimbinganController::class, 'create'])->name('matakuliah.komponen_bimbingan.create');
        Route::get('komponen-bimbingan/{id}/edit', [KomponenBimbinganController::class, 'edit'])->name('matakuliah.komponen_bimbingan.edit');
        Route::resource('komponen-bimbingan', KomponenBimbinganController::class)->except(['index', 'create', 'edit']);

        Route::get('matakuliah/{id}/komponen-kelayakan', [KomponenKelayakanController::class, 'index'])->name('matakuliah.komponen_kelayakan.index');
        Route::get('matakuliah/{id}/komponen-kelayakan/create', [KomponenKelayakanController::class, 'create'])->name('matakuliah.komponen_kelayakan.create');
        Route::get('komponen-kelayakan/{id}/edit', [KomponenKelayakanController::class, 'edit'])->name('matakuliah.komponen_kelayakan.edit');
        Route::resource('komponen-kelayakan', KomponenKelayakanController::class)->except(['index', 'create', 'edit']);
        Route::get('komponen-kelayakan/{id}/sub-komponen-kelayakan', [SubKomponenKelayakanController::class, 'index'])->name('sub_komponen_kelayakan.index');
        Route::get('komponen-kelayakan/{id}/sub-komponen-kelayakan/create', [SubKomponenKelayakanController::class, 'create'])->name('sub_komponen_kelayakan.create');
        Route::get('sub-komponen-kelayakan/{id}/edit', [SubKomponenKelayakanController::class, 'edit'])->name('sub_komponen_kelayakan.edit');
        Route::resource('sub-komponen-kelayakan', SubKomponenKelayakanController::class)->except(['index', 'create', 'edit']);

        Route::get('matakuliah/{id}/komponen-penilaian', [KomponenPenilaianController::class, 'index'])->name('matakuliah.komponen_penilaian.index');
        Route::get('matakuliah/{id}/komponen-penilaian/create', [KomponenPenilaianController::class, 'create'])->name('matakuliah.komponen_penilaian.create');
        Route::get('komponen-penilaian/{id}/edit', [KomponenPenilaianController::class, 'edit'])->name('matakuliah.komponen_penilaian.edit');
        Route::resource('komponen-penilaian', KomponenPenilaianController::class)->except(['index', 'create', 'edit']);
        Route::get('komponen-penilaian/{id}/sub-komponen-penilaian', [SubKomponenPenilaianController::class, 'index'])->name('sub_komponen_penilaian.index');
        Route::get('komponen-penilaian/{id}/sub-komponen-penilaian/create', [SubKomponenPenilaianController::class, 'create'])->name('sub_komponen_penilaian.create');
        Route::get('sub-komponen-penilaian/{id}/edit', [SubKomponenPenilaianController::class, 'edit'])->name('sub_komponen_penilaian.edit');
        Route::resource('sub-komponen-penilaian', SubKomponenPenilaianController::class)->except(['index', 'create', 'edit']);

        Route::resource('mbkm-matakuliah', MbkmMatakuliahKonversiController::class);
        Route::post('mbkm-matakuliah/{mbkmMatakuliah}/cpmk', [MbkmMatakuliahKonversiController::class, 'storeCpmk'])->name('mbkm-matakuliah.cpmk.store');
        Route::put('mbkm-cpmk/{cpmk}', [MbkmMatakuliahKonversiController::class, 'updateCpmk'])->name('mbkm-cpmk.update');
        Route::delete('mbkm-cpmk/{cpmk}', [MbkmMatakuliahKonversiController::class, 'destroyCpmk'])->name('mbkm-cpmk.destroy');
    });

    // Admin & Super Admin shared routes (Operasional Sekretariat / TU)
    Route::middleware(['role:Super Admin,Admin'])->group(function () {
        Route::get('verifikasi-berkas', [VerifikasiBerkasController::class, 'index'])->name('verifikasi-berkas.index');
        Route::post('verifikasi-berkas/{berkasUjian}/verify', [VerifikasiBerkasController::class, 'verify'])->name('verifikasi-berkas.verify');
        Route::get('penerbitan-surat', [PenerbitanSuratController::class, 'index'])->name('penerbitan-surat.index');
        Route::post('penerbitan-surat', [PenerbitanSuratController::class, 'terbitkan'])->name('penerbitan-surat.terbitkan');
        Route::put('penerbitan-surat/{formKp}', [PenerbitanSuratController::class, 'updateSuratKp'])->name('penerbitan-surat.update');
        Route::get('penerbitan-surat/{formKp}/cetak', [PenerbitanSuratController::class, 'cetak'])->name('penerbitan-surat.cetak');
        Route::post('penerbitan-surat/{formKp}/notify', [PenerbitanSuratController::class, 'notify'])->name('penerbitan-surat.notify');
        Route::post('penerbitan-surat-mbkm', [PenerbitanSuratController::class, 'terbitkanMbkm'])->name('penerbitan-surat-mbkm.terbitkan');
        Route::put('penerbitan-surat-mbkm/{formMbkm}', [PenerbitanSuratController::class, 'updateSuratMbkm'])->name('penerbitan-surat-mbkm.update');
        Route::get('penerbitan-surat-mbkm/{formMbkm}/cetak', [PenerbitanSuratController::class, 'cetakMbkm'])->name('penerbitan-surat-mbkm.cetak');
        Route::post('penerbitan-surat-mbkm/{formMbkm}/notify', [PenerbitanSuratController::class, 'notifyMbkm'])->name('penerbitan-surat-mbkm.notify');
        Route::get('admin/rekap-jadwal', [RekapJadwalController::class, 'indexAdmin'])->name('admin.rekap-jadwal.index');
        Route::get('admin/rekap-jadwal/cetak', [RekapJadwalController::class, 'cetakAdmin'])->name('admin.rekap-jadwal.cetak');
    });

    // Koordinator routes
    Route::middleware(['role:Koordinator'])->group(function () {
        Route::post('koordinator/switch-periode', [PeriodeSettingController::class, 'update'])->name('koordinator.switch-periode');
        Route::post('kelas/import', [KelasController::class, 'import'])->name('kelas.import');
        Route::get('kelas/template', [KelasController::class, 'downloadTemplate'])->name('kelas.template');
        Route::post('kelas/{kelas}/peserta', [KelasController::class, 'syncPeserta'])->name('kelas.peserta.sync');
        Route::resource('kelas', KelasController::class)->parameters(['kelas' => 'kelas']);
        Route::get('koordinator/verifikasi-pengajuan', [VerifikasiPengajuanKoordinatorController::class, 'index'])->name('koordinator.verifikasi-pengajuan.index');
        Route::redirect('koordinator/verifikasi-kp', '/koordinator/verifikasi-pengajuan?tab=kp');
        Route::redirect('koordinator/verifikasi-mbkm', '/koordinator/verifikasi-pengajuan?tab=mbkm');
        Route::post('koordinator/verifikasi-kp/{formKp}', [KpVerifikasiKoordinatorController::class, 'verify'])->name('koordinator.verifikasi-kp.verify');
        Route::post('koordinator/verifikasi-mbkm/{formMbkm}', [MbkmVerifikasiKoordinatorController::class, 'verify'])->name('koordinator.verifikasi-mbkm.verify');

        Route::get('koordinator/uji-kelayakan', [UjiKelayakanKoordinatorController::class, 'index'])->name('koordinator.uji-kelayakan.index');
        Route::post('koordinator/uji-kelayakan', [UjiKelayakanKoordinatorController::class, 'store'])->name('koordinator.uji-kelayakan.store');
        Route::put('koordinator/uji-kelayakan/{jadwalUjiKelayakan}', [UjiKelayakanKoordinatorController::class, 'update'])->name('koordinator.uji-kelayakan.update');
        Route::post('koordinator/uji-kelayakan/{jadwalUjiKelayakan}/toggle-lock', [UjiKelayakanKoordinatorController::class, 'toggleLock'])->name('koordinator.uji-kelayakan.toggle-lock');
        Route::delete('koordinator/uji-kelayakan/{jadwalUjiKelayakan}', [UjiKelayakanKoordinatorController::class, 'destroy'])->name('koordinator.uji-kelayakan.destroy');

        Route::get('koordinator/ujian', [UjianKoordinatorController::class, 'index'])->name('koordinator.ujian.index');
        Route::post('koordinator/ujian', [UjianKoordinatorController::class, 'store'])->name('koordinator.ujian.store');
        Route::put('koordinator/ujian/{jadwalUjian}', [UjianKoordinatorController::class, 'update'])->name('koordinator.ujian.update');
        Route::post('koordinator/ujian/{jadwalUjian}/toggle-lock', [UjianKoordinatorController::class, 'toggleLock'])->name('koordinator.ujian.toggle-lock');
        Route::delete('koordinator/ujian/{jadwalUjian}', [UjianKoordinatorController::class, 'destroy'])->name('koordinator.ujian.destroy');

        Route::get('koordinator/rekap-jadwal', [RekapJadwalController::class, 'index'])->name('koordinator.rekap-jadwal.index');
        Route::get('koordinator/rekap-jadwal/cetak', [RekapJadwalController::class, 'cetak'])->name('koordinator.rekap-jadwal.cetak');

        Route::get('koordinator/rekap-nilai', [RekapNilaiKoordinatorController::class, 'index'])->name('koordinator.rekap-nilai.index');
        Route::get('koordinator/rekap-nilai/{jadwalUjian}/cetak', [RekapNilaiKoordinatorController::class, 'cetak'])->name('koordinator.rekap-nilai.cetak');

        Route::get('koordinator/dokumen-final', [DokumenUjianKoordinatorController::class, 'index'])->name('koordinator.dokumen-final.index');
        Route::post('koordinator/dokumen-final/{dokumenUjian}/verify', [DokumenUjianKoordinatorController::class, 'verify'])->name('koordinator.dokumen-final.verify');
        Route::post('koordinator/dokumen-final/{dokumenUjian}/verify-publish', [DokumenUjianKoordinatorController::class, 'verifyPublish'])->name('koordinator.dokumen-final.verify-publish');
    });

    // Dosen routes
    Route::middleware(['role:Dosen'])->prefix('dosen')->name('dosen.')->group(function () {
        Route::get('verifikasi-perwalian', [VerifikasiPerwalianDosenController::class, 'index'])->name('verifikasi-perwalian.index');
        Route::redirect('verifikasi-kp', '/dosen/verifikasi-perwalian?tab=kp');
        Route::redirect('verifikasi-mbkm', '/dosen/verifikasi-perwalian?tab=mbkm');
        Route::get('verifikasi-kp/{formKp}/transkrip', [KpVerifikasiController::class, 'streamTranskrip'])->name('verifikasi-kp.transkrip');
        Route::post('verifikasi-kp/{formKp}', [KpVerifikasiController::class, 'verify'])->name('verifikasi-kp.verify');
        Route::post('verifikasi-mbkm/{formMbkm}', [MbkmVerifikasiDosenController::class, 'verify'])->name('verifikasi-mbkm.verify');

        Route::get('kelompok', [KelompokController::class, 'index'])->name('kelompok.index');
        Route::get('kelompok/{kelas}', [KelompokController::class, 'show'])->name('kelompok.show');
        Route::post('kelompok/{kelas}', [KelompokController::class, 'store'])->name('kelompok.store');
        Route::put('kelompok/item/{kelompok}', [KelompokController::class, 'update'])->name('kelompok.update');
        Route::delete('kelompok/item/{kelompok}', [KelompokController::class, 'destroy'])->name('kelompok.destroy');
        Route::post('kelompok/item/{kelompok}/anggota', [KelompokController::class, 'syncAnggota'])->name('kelompok.anggota.sync');
        Route::get('logbook-review', [LogbookReviewController::class, 'index'])->name('logbook-review.index');
        Route::post('logbook-review', [LogbookReviewController::class, 'store'])->name('logbook-review.store');
        Route::get('logbook-review/cetak', [LogbookReviewController::class, 'cetak'])->name('logbook-review.cetak');

        Route::get('uji-kelayakan', [UjiKelayakanDosenController::class, 'index'])->name('uji-kelayakan.index');
        Route::get('uji-kelayakan/{jadwalUjiKelayakan}', [UjiKelayakanDosenController::class, 'show'])->name('uji-kelayakan.show');
        Route::post('uji-kelayakan/{jadwalUjiKelayakan}', [UjiKelayakanDosenController::class, 'storePenilaian'])->name('uji-kelayakan.store');
        Route::post('uji-kelayakan/{jadwalUjiKelayakan}/dosen-lain/{targetDosenId}', [UjiKelayakanDosenController::class, 'storePenilaianDosenLain'])->name('uji-kelayakan.store-dosen-lain');

        Route::get('ujian', [UjianDosenController::class, 'index'])->name('ujian.index');
        Route::get('ujian/{jadwalUjian}', [UjianDosenController::class, 'show'])->name('ujian.show');
        Route::post('ujian/{jadwalUjian}', [UjianDosenController::class, 'storePenilaian'])->name('ujian.store');
        Route::post('ujian/{jadwalUjian}/mbkm-cpmk', [UjianDosenController::class, 'storeMbkmPenilaianCpmk'])->name('ujian.store-mbkm-cpmk');
        Route::get('ujian/{jadwalUjian}/cetak-berita-acara', [UjianDosenController::class, 'cetakBeritaAcara'])->name('ujian.cetak-berita-acara');
        Route::get('dokumen-final', [DokumenUjianDosenController::class, 'index'])->name('dokumen-final.index');
        Route::post('dokumen-final/{dokumenUjian}/update-link', [DokumenUjianDosenController::class, 'updateLink'])->name('dokumen-final.update-link');
    });

    // Mahasiswa routes
    Route::middleware(['role:Mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('logbook', [LogbookController::class, 'index'])->name('logbook.index');
        Route::post('logbook', [LogbookController::class, 'store'])->name('logbook.store');
        Route::post('logbook/judul-proyek', [LogbookController::class, 'storeJudulProyek'])->name('logbook.judul.store');
        Route::post('logbook/berkas-ujian', [LogbookController::class, 'storeBerkasUjian'])->name('logbook.berkas.store');
        Route::get('logbook/cetak', [LogbookController::class, 'cetak'])->name('logbook.cetak');
        Route::get('seminar', [SeminarController::class, 'index'])->name('seminar.index');
        Route::post('seminar', [SeminarController::class, 'store'])->name('seminar.store');
        Route::get('kp-pengajuan', [KpPengajuanController::class, 'index'])->name('kp-pengajuan.index');
        Route::post('kp-pengajuan', [KpPengajuanController::class, 'store'])->name('kp-pengajuan.store');
        Route::post('kp-pengajuan/{formKp}/verifikasi-balasan', [KpPengajuanController::class, 'submitVerifikasiBalasan'])->name('kp-pengajuan.verifikasi-balasan');
        Route::get('kp-pengajuan/{formKp}/cetak-kpa1', [KpPengajuanController::class, 'cetakKpa1'])->name('kp-pengajuan.cetak-kpa1');
        Route::get('kp-pengajuan/{formKp}/cetak-kpa2', [KpPengajuanController::class, 'cetakKpa2'])->name('kp-pengajuan.cetak-kpa2');
        Route::get('kp-pengajuan/{formKp}/cetak-surat', [KpPengajuanController::class, 'cetakSuratKp'])->name('kp-pengajuan.cetak-surat');
        Route::post('kp-pengajuan/{formKp}/kp-a2', [KpPengajuanController::class, 'storeKpA2'])->name('kp-pengajuan.kp-a2.store');
        Route::delete('kp-a2/{kpA2}', [KpPengajuanController::class, 'destroyKpA2'])->name('kp-a2.destroy');

        Route::get('mbkm-pengajuan', [MbkmPengajuanController::class, 'index'])->name('mbkm-pengajuan.index');
        Route::post('mbkm-pengajuan', [MbkmPengajuanController::class, 'store'])->name('mbkm-pengajuan.store');
        Route::post('mbkm-pengajuan/{formMbkm}/upload-link', [MbkmPengajuanController::class, 'uploadLink'])->name('mbkm-pengajuan.upload-link');
        Route::post('mbkm-pengajuan/{formMbkm}/verifikasi-balasan', [MbkmPengajuanController::class, 'submitVerifikasiBalasan'])->name('mbkm-pengajuan.verifikasi-balasan');
        Route::get('mbkm-pengajuan/{formMbkm}/cetak', [MbkmPengajuanController::class, 'cetak'])->name('mbkm-pengajuan.cetak');
        Route::get('mbkm-pengajuan/{formMbkm}/cetak-surat', [MbkmPengajuanController::class, 'cetakSuratMbkm'])->name('mbkm-pengajuan.cetak-surat');

        Route::get('jadwal-ujian', [JadwalUjianMahasiswaController::class, 'index'])->name('jadwal-ujian.index');
        Route::get('dokumen-final', [DokumenUjianMahasiswaController::class, 'index'])->name('dokumen-final.index');
        Route::post('dokumen-final', [DokumenUjianMahasiswaController::class, 'store'])->name('dokumen-final.store');

        Route::get('uji-kelayakan', fn () => redirect()->route('mahasiswa.logbook.index'))->name('uji-kelayakan.index');
    });
});

require __DIR__.'/settings.php';
