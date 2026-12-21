<?php

namespace App\Http\Controllers;

use App\Models\BerkasUjian;
use App\Models\DokumenUjian;
use App\Models\FormKP;
use App\Models\JadwalUjian;
use App\Models\Kelompok;
use App\Models\Logbook;
use App\Models\PeriodeAkademik;
use App\Models\PesertaKelas;
use App\Models\Prodi;
use App\Models\User;
use App\Models\UserProdi;
use App\Services\KoordinatorPeriodeService;
use App\Services\ProdiService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $kpSummary = null;

        $activeRoleId = session('active_role_id');
        $activeRole = $user->roles->firstWhere('id', $activeRoleId) ?? $user->roles->first();
        $roleName = strtolower($activeRole?->name ?? '');

        $academicStats = null;
        $roleStats = null;

        $activePeriod = PeriodeAkademik::where('is_active', true)->first();

        $displayActivePeriode = $activePeriod ? [
            'id' => $activePeriod->id,
            'label' => "{$activePeriod->tahun_ajaran} ({$activePeriod->semester})",
        ] : null;

        if ($roleName === 'mahasiswa') {
            $kpSummary = $this->resolveMahasiswaKpSummary($user->id);
            $academicStats = $this->resolveAcademicStats($user);
            $roleStats = $this->resolveMahasiswaStats($user, $kpSummary);
        } elseif (in_array($roleName, ['super admin', 'admin'])) {
            $roleStats = $this->resolveAdminStats($activePeriod?->id);
        } elseif ($roleName === 'koordinator') {
            $koordinatorContext = KoordinatorPeriodeService::getSharedContext();
            $koordinatorPeriodeId = KoordinatorPeriodeService::getSelectedPeriodeId();
            $roleStats = $this->resolveKoordinatorStats($user, $koordinatorPeriodeId);
            $displayActivePeriode = [
                'id' => $koordinatorPeriodeId,
                'label' => $koordinatorContext['selected_label'],
            ];
        } elseif ($roleName === 'dosen') {
            $roleStats = $this->resolveDosenStats($user, $activePeriod?->id);
        }

        return Inertia::render('Dashboard', [
            'kp_summary' => $kpSummary,
            'academic_stats' => $academicStats,
            'role_stats' => $roleStats,
            'active_periode' => $displayActivePeriode,
            'pengumuman_kelas' => $this->getPengumumanKelas(),
            'panduan_akademik' => $this->getPanduanAkademik(),
            'announcements' => $this->getAnnouncements(),
            'system_features' => $this->getSystemFeatures(),
        ]);
    }

    /**
     * Resolve the student's current KP progression summary.
     */
    protected function resolveMahasiswaKpSummary(int $userId): array
    {
        // 1. Fetch latest FormKP
        $formKp = FormKP::where('mahasiswa_id', $userId)
            ->with(['lokasiKp', 'dosenWali', 'pembimbing', 'kelompok.judul'])
            ->latest('created_at')
            ->first();

        // 2. Fetch Logbook info
        $logbookTotal = Logbook::where('mahasiswa_id', $userId)->count();
        $logbookApproved = Logbook::where('mahasiswa_id', $userId)
            ->whereHas('reviews', fn ($q) => $q->where('status', 'APPROVED'))
            ->count();

        // 3. Fetch Berkas Ujian
        $pesertaKelasIds = PesertaKelas::where('mahasiswa_id', $userId)->pluck('id');
        $berkasUjian = BerkasUjian::whereIn('peserta_kelas_id', $pesertaKelasIds)
            ->latest('created_at')
            ->first();

        // 4. Fetch Jadwal Ujian
        $jadwalUjian = JadwalUjian::where(function ($q) use ($userId) {
            $q->whereHas('pesertaUjian', fn ($pu) => $pu->where('mahasiswa_user_id', $userId))
              ->orWhereHas('kelompok.anggotaKelompok', fn ($ak) => $ak->where('mahasiswa_id', $userId));
        })
        ->latest('tanggal_ujian')
        ->first();

        // 5. Fetch Dokumen Ujian Final
        $dokumenFinal = DokumenUjian::where('mahasiswa_user_id', $userId)
            ->latest('created_at')
            ->first();

        // Resolve current stage & status
        $currentStage = 1;
        $stageStatus = 'BELUM_PENGAJUAN';
        $progressPercent = 10;
        $statusBadge = 'Belum Mengajukan';
        $statusDescription = 'Silakan periksa kelayakan akademik dan ajukan permohonan KP ke perusahaan/instansi.';
        $actionUrl = '/mahasiswa/kp-pengajuan';
        $actionLabel = 'Ajukan KP Sekarang';

        if (! $formKp) {
            // Still in stage 1 - not yet submitted
            $currentStage = 1;
            $stageStatus = 'BELUM_PENGAJUAN';
            $progressPercent = 10;
            $statusBadge = 'Belum Mengajukan';
            $statusDescription = 'Periksa kelayakan SKS melalui transkrip nilai akademik lalu pilih instansi tujuan KP.';
            $actionUrl = '/mahasiswa/kp-pengajuan';
            $actionLabel = 'Buat Pengajuan KP';
        } elseif ($formKp->status === 'DITOLAK') {
            $currentStage = 1;
            $stageStatus = 'DITOLAK';
            $progressPercent = 15;
            $statusBadge = 'Pengajuan Ditolak';
            $statusDescription = 'Pengajuan KP Anda ditolak. Silakan periksa catatan dan ajukan permohonan baru.';
            $actionUrl = '/mahasiswa/kp-pengajuan';
            $actionLabel = 'Ajukan Ulang KP';
        } elseif ($dokumenFinal && $dokumenFinal->verify) {
            $currentStage = 5;
            $stageStatus = 'SELESAI_LULUS';
            $progressPercent = 100;
            $statusBadge = 'Lulus Kerja Praktik';
            $statusDescription = 'Selamat! Dokumen final telah diverifikasi dan seluruh tahapan KP Anda telah selesai.';
            $actionUrl = '/mahasiswa/dokumen-final';
            $actionLabel = 'Lihat Dokumen Final';
        } elseif ($dokumenFinal) {
            $currentStage = 5;
            $stageStatus = 'DOKUMEN_FINAL_TERKIRIM';
            $progressPercent = 95;
            $statusBadge = 'Verifikasi Dokumen Final';
            $statusDescription = 'Dokumen final telah diunggah dan sedang dalam proses verifikasi koordinator.';
            $actionUrl = '/mahasiswa/dokumen-final';
            $actionLabel = 'Cek Status Dokumen Final';
        } elseif ($jadwalUjian) {
            $isUjianPassed = $jadwalUjian->penilaian()->exists();
            if ($isUjianPassed) {
                $currentStage = 5;
                $stageStatus = 'REVISI_DOKUMEN_FINAL';
                $progressPercent = 90;
                $statusBadge = 'Unggah Dokumen Final';
                $statusDescription = 'Ujian selesai! Silakan lakukan revisi laporan dan unggah dokumen final yang telah disahkan.';
                $actionUrl = '/mahasiswa/dokumen-final';
                $actionLabel = 'Unggah Dokumen Final';
            } else {
                $currentStage = 4;
                $stageStatus = 'UJIAN_TERJADWAL';
                $progressPercent = 80;
                $statusBadge = 'Ujian Terjadwal';
                $statusDescription = 'Jadwal ujian Anda telah diterbitkan. Siapkan presentasi dan materi ujian.';
                $actionUrl = '/mahasiswa/jadwal-ujian';
                $actionLabel = 'Lihat Jadwal Ujian';
            }
        } elseif ($berkasUjian) {
            $currentStage = 4;
            $stageStatus = 'BERKAS_UJIAN_TERVERIFIKASI';
            $progressPercent = 75;
            $statusBadge = 'Menunggu Jadwal Ujian';
            $statusDescription = 'Berkas syarat ujian telah diunggah dan sedang dalam proses penjadwalan oleh koordinator.';
            $actionUrl = '/mahasiswa/jadwal-ujian';
            $actionLabel = 'Cek Status Ujian';
        } elseif ($formKp->status_diterima_perusahaan === 'DITERIMA' || $formKp->status === 'AKTIF') {
            $currentStage = 3;
            $stageStatus = 'PELAKSANAAN_BIMBINGAN';
            $progressPercent = 60;
            $statusBadge = 'Pelaksanaan & Bimbingan';
            $statusDescription = 'Status KP Aktif. Catat logbook kegiatan harian/mingguan dan lakukan bimbingan secara rutin.';
            $actionUrl = '/mahasiswa/logbook';
            $actionLabel = 'Buka Logbook Bimbingan';
        } elseif ($formKp->status_diterima_perusahaan === 'DITOLAK') {
            $currentStage = 2;
            $stageStatus = 'BALASAN_DITOLAK';
            $progressPercent = 35;
            $statusBadge = 'Balasan Ditolak Instansi';
            $statusDescription = 'Permohonan ditolak perusahaan. Silakan cari instansi alternatif dan ajukan surat pengantar baru.';
            $actionUrl = '/mahasiswa/kp-pengajuan';
            $actionLabel = 'Ajukan Ulang Instansi';
        } elseif ($formKp->nomor_surat || $formKp->status === 'SURAT_DITERBITKAN') {
            $currentStage = 2;
            $stageStatus = 'SURAT_DITERBITKAN';
            $progressPercent = 40;
            $statusBadge = 'Surat Pengantar Diterbitkan';
            $statusDescription = 'Cetak Surat Pengantar mandiri, minta paraf Koordinator & TTD Dekan di TU, lalu serahkan ke instansi.';
            $actionUrl = '/mahasiswa/kp-pengajuan';
            $actionLabel = 'Cetak & Lapor Balasan';
        } else {
            // Submitted, waiting for verification
            $currentStage = 1;
            $stageStatus = 'MENUNGGU_VERIFIKASI';
            $progressPercent = 25;
            $statusBadge = 'Menunggu Verifikasi';
            $statusDescription = 'Pengajuan KP Anda sedang menunggu persetujuan Dosen Wali dan Koordinator KP.';
            $actionUrl = '/mahasiswa/kp-pengajuan';
            $actionLabel = 'Lihat Status Pengajuan';
        }

        return [
            'has_kp' => $formKp !== null,
            'current_stage' => $currentStage,
            'stage_status' => $stageStatus,
            'progress_percent' => $progressPercent,
            'status_badge' => $statusBadge,
            'status_description' => $statusDescription,
            'action_url' => $actionUrl,
            'action_label' => $actionLabel,
            'detail' => [
                'nama_perusahaan' => $formKp?->lokasiKp?->nama_perusahaan ?? null,
                'rencana_topik' => $formKp?->rencana_topik ?? null,
                'nomor_surat' => $formKp?->nomor_surat ?? null,
                'status_diterima_perusahaan' => $formKp?->status_diterima_perusahaan ?? null,
                'dosen_wali' => $formKp?->dosenWali?->name ?? null,
                'pembimbing' => $formKp?->pembimbing?->name ?? null,
                'judul_proyek' => $formKp?->kelompok?->judul?->judul_proyek ?? null,
                'logbook_total' => $logbookTotal,
                'logbook_approved' => $logbookApproved,
                'tanggal_ujian' => $jadwalUjian?->tanggal_ujian ? Carbon::parse($jadwalUjian->tanggal_ujian)->format('d M Y') : null,
                'dokumen_final_verified' => (bool) ($dokumenFinal?->verify ?? false),
            ],
        ];
    }

    /**
     * Get active announcements and updates.
     */
    protected function getAnnouncements(): array
    {
        return [
            [
                'id' => 1,
                'category' => 'penting',
                'category_label' => 'Penting',
                'badge_variant' => 'destructive',
                'title' => 'Batas Akhir Pendaftaran & Validasi Berkas Kerja Praktik (KP)',
                'date' => Carbon::now()->format('d M Y'),
                'author' => 'Koordinator KP',
                'excerpt' => 'Batas akhir pengajuan surat pengantar KP dan unggah transkrip nilai akademik untuk semester aktif adalah tanggal 20 bulan ini.',
                'content' => "Diberitahukan kepada seluruh mahasiswa peserta Kerja Praktik (KP):\n\n1. Pengajuan permohonan KP wajib memenuhi syarat kelayakan SKS (minimal 80 SKS lulus).\n2. Mahasiswa wajib mengunggah file transkrip nilai resmi terbaru dalam format PDF.\n3. Pastikan instansi/perusahaan tujuan telah sesuai dan disetujui oleh Dosen Wali Anda.\n4. Pengajuan yang melewati batas waktu akan dialihkan ke periode semester berikutnya.",
                'action_url' => '/mahasiswa/kp-pengajuan',
                'action_label' => 'Buka Pengajuan KP',
            ],
            [
                'id' => 2,
                'category' => 'panduan',
                'category_label' => 'Panduan Sistem',
                'badge_variant' => 'default',
                'title' => 'Ketentuan Pengisian Logbook Bimbingan & Validasi Pembimbing',
                'date' => Carbon::now()->subDays(3)->format('d M Y'),
                'author' => 'Tim Pengelola KPTA',
                'excerpt' => 'Mahasiswa berstatus KP Aktif wajib mengisi catatan aktivitas berkala setiap minggu beserta bukti dokumentasi untuk diverifikasi dosen.',
                'content' => "Tata tertib pengisian logbook bimbingan digital:\n\n1. Logbook diisi secara rutin setiap minggu pelaksanaan kegiatan di instansi.\n2. Cantumkan tautan Google Drive dokumentasi foto/laporan pekerjaan mingguan.\n3. Dosen Pembimbing akan melakukan review berkala dan memberikan persetujuan (approval).\n4. Minimal bimbingan logbook yang disetujui adalah syarat wajib pendaftaran ujian sidang KP.",
                'action_url' => '/mahasiswa/logbook',
                'action_label' => 'Isi Logbook Sekarang',
            ],
            [
                'id' => 3,
                'category' => 'jadwal',
                'category_label' => 'Jadwal Sidang',
                'badge_variant' => 'secondary',
                'title' => 'Pendaftaran Ujian Sidang KP & Kelengkapan Berkas Persyaratan',
                'date' => Carbon::now()->subDays(6)->format('d M Y'),
                'author' => 'Sekretariat Fakultas',
                'excerpt' => 'Pendaftaran sidang evaluasi KP dibuka melalui menu Logbook dengan mengunggah draft naskah laporan dan surat selesai instansi.',
                'content' => "Syarat pendaftaran ujian sidang evaluasi Kerja Praktik:\n\n1. Draft Laporan KP yang telah diperiksa oleh Dosen Pembimbing.\n2. Lembar Persetujuan Bimbingan yang ditandatangani pembimbing lapangan & dosen.\n3. Formulir KP-A1 / KP-A2 dan Surat Keterangan Selesai KP dari perusahaan.\n4. Judul Proyek KP sudah ditetapkan dan disahkan pada sistem.",
                'action_url' => '/mahasiswa/jadwal-ujian',
                'action_label' => 'Cek Jadwal Ujian',
            ],
            [
                'id' => 4,
                'category' => 'informasi',
                'category_label' => 'Informasi',
                'badge_variant' => 'outline',
                'title' => 'Prosedur Unggah Dokumen Final Pasca Sidang & Kelulusan KP',
                'date' => Carbon::now()->subDays(10)->format('d M Y'),
                'author' => 'Koordinator KP',
                'excerpt' => 'Mahasiswa yang telah menempuh sidang wajib menyelesaikan revisi laporan dan mengunggah dokumen final bertanda tangan lengkap.',
                'content' => "Langkah penyelesaian akhir pasca ujian sidang:\n\n1. Selesaikan revisi laporan sesuai catatan tim dosen penguji.\n2. Mintalah tanda tangan lembar pengesahan kepada penguji dan pembimbing.\n3. Unggah PDF Laporan Final yang disahkan, naskah publikasi (manuscript), dan tautan repositori program.\n4. Setelah divalidasi koordinator, nilai resmi akan diterbitkan dan status dinyatakan Lulus KP.",
                'action_url' => '/mahasiswa/dokumen-final',
                'action_label' => 'Upload Dokumen Final',
            ],
        ];
    }

    /**
     * Get system features guide.
     */
    protected function getSystemFeatures(): array
    {
        return [
            [
                'id' => 'kp',
                'code' => 'KP-01',
                'title' => 'Pengajuan Kerja Praktik (KP)',
                'tag' => 'Modul KP Mandiri',
                'target_role' => 'Mahasiswa & Dosen Wali',
                'icon' => 'Briefcase',
                'color' => 'blue',
                'description' => 'Pendaftaran permohonan KP, verifikasi kelayakan SKS melalui transkrip nilai PDF, penentuan instansi tujuan, dan persetujuan Dosen Wali secara online.',
                'action_url' => '/mahasiswa/kp-pengajuan',
                'action_label' => 'Buka Pengajuan KP',
                'steps' => [
                    'Unggah file transkrip nilai akademik terbaru (format PDF) untuk pengecekan otomatis.',
                    'Pilih lokasi perusahaan atau daftarkan perusahaan baru beserta usulan rencana topik.',
                    'Pilih Dosen Wali dan kirimkan pengajuan permohonan.',
                    'Pantau persetujuan Dosen Wali dan verifikasi dari Koordinator KP prodi.',
                ],
                'features' => ['Analisis Transkrip Otomatis', 'Database Lokasi Perusahaan', 'Verifikasi Dosen Wali Digital'],
            ],
            [
                'id' => 'mbkm',
                'code' => 'MBKM-02',
                'title' => 'Program Magang MBKM',
                'tag' => 'Merdeka Belajar',
                'target_role' => 'Mahasiswa & Koordinator',
                'icon' => 'GraduationCap',
                'color' => 'indigo',
                'description' => 'Pendaftaran program magang bersertifikat, studi independen (MSIB), pemetaan konversi mata kuliah, dan penerbitan surat rekomendasi resmi.',
                'action_url' => '/mahasiswa/mbkm-pengajuan',
                'action_label' => 'Buka Program MBKM',
                'steps' => [
                    'Pilih jenis program MBKM dan instansi mitra penyelenggara.',
                    'Tentukan mata kuliah yang diajukan untuk proses konversi SKS kurikulum.',
                    'Kirim pengajuan konversi dan tunggu persetujuan dari Koordinator Program Studi.',
                    'Unduh surat rekomendasi resmi bertanda tangan dari sistem.',
                ],
                'features' => ['Konversi SKS Fleksibel', 'Sinkronisasi CPMK', 'Surat Rekomendasi Resmi'],
            ],
            [
                'id' => 'logbook',
                'code' => 'LOG-03',
                'title' => 'Logbook Bimbingan Digital',
                'tag' => 'Bimbingan Online',
                'target_role' => 'Mahasiswa & Dosen Pembimbing',
                'icon' => 'BookOpen',
                'color' => 'emerald',
                'description' => 'Pencatatan kegiatan kerja praktik harian/mingguan, upload dokumentasi kerja, review & feedback pembimbing online, serta penguncian Judul Proyek KP.',
                'action_url' => '/mahasiswa/logbook',
                'action_label' => 'Buka Logbook Bimbingan',
                'steps' => [
                    'Sistem otomatis membuat kelas & kelompok bimbingan setelah surat diterima instansi.',
                    'Isi deskripsi kegiatan mingguan dan lampirkan tautan Google Drive dokumentasi.',
                    'Dosen Pembimbing memeriksa berkas dan memberikan persetujuan (approval).',
                    'Tetapkan Judul Proyek KP final bersama Dosen Pembimbing.',
                ],
                'features' => ['Pencatatan Berkala', 'Tinjauan & Komentar Real-time', 'Kunci Judul Proyek'],
            ],
            [
                'id' => 'ujian',
                'code' => 'EXAM-04',
                'title' => 'Penjadwalan & Sidang Ujian',
                'tag' => 'Evaluasi Sidang',
                'target_role' => 'Mahasiswa, Penguji, Koordinator',
                'icon' => 'Calendar',
                'color' => 'purple',
                'description' => 'Pengunggahan berkas syarat ujian, penentuan jadwal sidang dan tim dosen penguji oleh koordinator, serta berita acara penilaian digital.',
                'action_url' => '/mahasiswa/jadwal-ujian',
                'action_label' => 'Lihat Jadwal Ujian',
                'steps' => [
                    'Unggah draft laporan naskah dan bukti selesai KP di menu pendaftaran ujian.',
                    'Koordinator memvalidasi berkas dan menetapkan jadwal, ruangan, serta dosen penguji.',
                    'Mahasiswa melihat jadwal sidang dan mempersiapkan materi presentasi.',
                    'Tim dosen penguji menginput nilai berita acara secara terintegrasi.',
                ],
                'features' => ['Jadwal Ruang Terintegrasi', 'Penilaian Penguji Digital', 'Cetak Berita Acara'],
            ],
            [
                'id' => 'dokumen-final',
                'code' => 'DOC-05',
                'title' => 'Dokumen Final & Manuscript',
                'tag' => 'Kelulusan KP',
                'target_role' => 'Mahasiswa & Koordinator',
                'icon' => 'FileCheck',
                'color' => 'teal',
                'description' => 'Pengunggahan naskah laporan KP final yang telah disahkan penguji, naskah publikasi (manuscript), repositori program, dan penerbitan nilai akhir.',
                'action_url' => '/mahasiswa/dokumen-final',
                'action_label' => 'Upload Dokumen Final',
                'steps' => [
                    'Lakukan perbaikan naskah sesuai catatan revisi saat ujian sidang.',
                    'Mintalah tanda tangan lembar pengesahan kepada penguji dan pembimbing.',
                    'Unggah PDF Laporan Final, naskah publikasi, dan tautan repositori proyek.',
                    'Validasi akhir oleh koordinator untuk penerbitan nilai resmi dan status Lulus.',
                ],
                'features' => ['Verifikasi Dokumen Final', 'Arsip Digital Fakultas', 'Publikasi Manuscript'],
            ],
            [
                'id' => 'surat',
                'code' => 'SURAT-06',
                'title' => 'Penerbitan Surat & Form KP',
                'tag' => 'Administrasi Mandiri',
                'target_role' => 'Admin, Koordinator, Mahasiswa',
                'icon' => 'Printer',
                'color' => 'amber',
                'description' => 'Penerbitan otomatis Surat Pengantar KP resmi ber-nomor surat dinas, cetak mandiri formulir KP-A1 permohonan, dan form KP-A2 izin mata kuliah.',
                'action_url' => '/mahasiswa/kp-pengajuan',
                'action_label' => 'Cetak Dokumen Surat',
                'steps' => [
                    'Admin/Sekretariat menerbitkan nomor surat resmi permohonan KP.',
                    'Mahasiswa mencetak surat permohonan secara mandiri pada kertas A4 putih.',
                    'Mintalah paraf Koordinator KP dan tanda tangan Dekan di loket TU Fakultas.',
                    'Serahkan surat ke instansi tujuan dan laporkan jawaban penerimaan di sistem.',
                ],
                'features' => ['Penomoran Otomatis', 'Cetak Form KP-A1 & A2', 'Pelaporan Balasan Online'],
            ],
        ];
    }

    /**
     * Resolve KPI metrics for Mahasiswa matching the unified dashboard layout.
     */
    protected function resolveMahasiswaStats(User $user, array $kpSummary): array
    {
        $user->loadMissing(['mahasiswa.academicInfo', 'mahasiswa.prodi']);
        $academicInfo = $user->mahasiswa?->academicInfo;
        $prodiModel = $user->mahasiswa?->prodi ?? ProdiService::resolveModel(null, $user->npp_nim);
        $prodiLabel = $prodiModel
            ? "{$prodiModel->kode} - {$prodiModel->nama} {$prodiModel->jenjang}"
            : ProdiService::resolve(null, $user->npp_nim);

        $scopeLabel = ($user->npp_nim ? "NIM {$user->npp_nim} • " : '') . $prodiLabel;
        $logbookApproved = (int) ($kpSummary['detail']['logbook_approved'] ?? 0);
        $logbookTotal = (int) ($kpSummary['detail']['logbook_total'] ?? 0);

        return [
            'managed_prodi_names' => $scopeLabel,
            'metrics' => [
                [
                    'label' => 'Progres KP',
                    'value' => ($kpSummary['progress_percent'] ?? 0) . '%',
                    'subtext' => $kpSummary['status_badge'] ?? 'Belum Mengajukan',
                    'icon' => 'Briefcase',
                    'color' => 'blue',
                ],
                [
                    'label' => 'Logbook Disetujui',
                    'value' => "{$logbookApproved} / {$logbookTotal}",
                    'subtext' => 'Bimbingan',
                    'icon' => 'BookOpen',
                    'color' => 'emerald',
                ],
                [
                    'label' => 'Total SKS',
                    'value' => $academicInfo?->sks ?? 0,
                    'subtext' => 'Kredit Lulus',
                    'icon' => 'School',
                    'color' => 'amber',
                ],
                [
                    'label' => 'IPK Terakhir',
                    'value' => $academicInfo?->ipk ? number_format((float) $academicInfo->ipk, 2, '.', '') : '-',
                    'subtext' => 'Prestasi Akademik',
                    'icon' => 'CheckCircle2',
                    'color' => 'purple',
                ],
            ],
        ];
    }

    /**
     * Resolve academic statistics for student (courses, SKS, IPK).
     */
    protected function resolveAcademicStats($user): array
    {
        $user->loadMissing(['mahasiswa.academicInfo']);
        $academicInfo = $user->mahasiswa?->academicInfo;
        $mkCount = PesertaKelas::where('mahasiswa_id', $user->id)->count();

        $totalMk = $mkCount > 0 ? $mkCount : 6;
        $totalSks = $academicInfo?->sks ?: 18;
        $ipk = $academicInfo?->ipk ?: 3.82;

        return [
            'matakuliah' => $totalMk,
            'sks' => $totalSks,
            'ipk' => number_format((float) $ipk, 2, '.', ''),
        ];
    }

    /**
     * Get class announcements / WhatsApp coordination links.
     */
    protected function getPengumumanKelas(): array
    {
        return [
            [
                'id' => 1,
                'title' => 'Link Grup WA',
                'badge' => 'KALKULUS',
                'link' => 'https://chat.whatsapp.com/F3McfaffF6Af7MfRYtaO0rH',
            ],
            [
                'id' => 2,
                'title' => 'Grup WA Kelas',
                'badge' => 'FISIKA',
                'link' => 'https://chat.whatsapp.com/ElpQPu2a5er6siSPfbl3jg',
            ],
            [
                'id' => 3,
                'title' => 'Grup Koordinasi KP & TA',
                'badge' => 'KERJA PRAKTIK',
                'link' => 'https://chat.whatsapp.com/KpUdinusFTC2026',
            ],
        ];
    }

    /**
     * Get academic guide accordion items for students.
     */
    protected function getPanduanAkademik(): array
    {
        return [
            [
                'id' => 1,
                'title' => 'Panduan KP (Kerja Praktik)',
                'category' => 'Kerja Praktik',
                'summary' => 'Panduan lengkap tata cara pendaftaran, pemilihan instansi, penerbitan surat pengantar, hingga pelaporan balasan perusahaan.',
                'requirements' => [
                    'Telah menempuh dan lulus minimal 80 SKS.',
                    'Mengunggah transkrip nilai akademik resmi terbaru (format PDF).',
                    'Mendapatkan persetujuan Dosen Wali (Pembimbing Akademik).',
                ],
                'steps' => [
                    'Akses menu Pengajuan KP pada sidebar.',
                    'Lakukan pengecekan kelayakan SKS & unggah file transkrip nilai resmi.',
                    'Pilih lokasi instansi/perusahaan tujuan atau daftarkan perusahaan baru.',
                    'Pilih Dosen Wali dan kirim permohonan pengajuan.',
                    'Setelah disetujui, cetak Surat Pengantar mandiri di kertas A4, minta paraf Koordinator & TTD Dekan di TU Fakultas.',
                    'Serahkan surat ke instansi tujuan lalu laporkan status balasan diterima/ditolak di sistem.',
                ],
                'action_url' => '/mahasiswa/kp-pengajuan',
                'action_label' => 'Buka Pengajuan KP',
            ],
            [
                'id' => 2,
                'title' => 'Panduan MBKM (Merdeka Belajar)',
                'category' => 'Program MBKM',
                'summary' => 'Ketentuan pendaftaran program magang bersertifikat / studi independen MSIB, konversi SKS mata kuliah, dan penerbitan surat rekomendasi.',
                'requirements' => [
                    'Mahasiswa aktif terdaftar pada semester berjalan.',
                    'Memiliki proposal atau bukti penerimaan mitra program MBKM.',
                    'Mendapatkan rekomendasi dari Koordinator Program Studi.',
                ],
                'steps' => [
                    'Pilih menu Pengajuan MBKM pada sidebar.',
                    'Tentukan jenis program MBKM (Magang / Studi Independen / MSIB).',
                    'Pilih mata kuliah kurikulum yang diajukan untuk proses konversi nilai SKS.',
                    'Kirim pengajuan konversi dan tunggu persetujuan dari Koordinator Program Studi.',
                    'Unduh surat rekomendasi resmi bertanda tangan dari sistem.',
                ],
                'action_url' => '/mahasiswa/mbkm-pengajuan',
                'action_label' => 'Buka Pengajuan MBKM',
            ],
            [
                'id' => 3,
                'title' => 'Panduan Seminar Publikasi',
                'category' => 'Seminar & Publikasi',
                'summary' => 'Prosedur diseminar publikasi.',
                'requirements' => [
                    'Telah menyelesaikan proyek dan memiliki draft naskah artikel / manuscript.'
                ],
                'steps' => [
                    'Buka menu Pengajuan Seminar Publikasi.',
                    'Isi form yang sudah disediakan',
                    'Isi logbook bimbingan'
                ],
                'action_url' => '/mahasiswa/seminar',
                'action_label' => 'Buka Seminar Publikasi',
            ],
            [
                'id' => 4,
                'title' => 'Panduan Mengisi Logbimbingan (Logbook)',
                'category' => 'Bimbingan Digital',
                'summary' => 'Tata tertib pencatatan aktivitas kerja mingguan di instansi dan konsultasi bimbingan bersama Dosen Pembimbing KP.',
                'requirements' => [
                    'Memiliki Kelompok TA aktif, mendaftar Seminar Publikasi atau pengajuan KP atau MBKM telah disetujui dan berstatus AKTIF (Balasan Diterima).',
                    'Memiliki tautan Google Drive dokumentasi bukti kegiatan kerja mingguan.',
                ],
                'steps' => [
                    'Buka menu Logbook Bimbingan pada sidebar.',
                    'Pilih kelompok bimbingan yang aktif.',
                    'Klik "Tambah Logbook" untuk mengisi tanggal, deskripsi pekerjaan, dan link dokumentasi.',
                    'Lakukan konsultasi berkala dengan Dosen Pembimbing untuk mendapatkan status APPROVED.',
                    'Masukkan dan kunci Judul Proyek.',
                ],
                'action_url' => '/mahasiswa/logbook',
                'action_label' => 'Buka Logbook Bimbingan',
            ],
            [
                'id' => 5,
                'title' => 'Panduan Upload Berkas',
                'category' => 'Syarat Sidang & Dokumen Final',
                'summary' => 'Ketentuan pengunggahan berkas persyaratan ujian sidang evaluasi dan naskah laporan akhir yang telah disahkan untuk kelulusan.',
                'requirements' => [
                    'Untuk Sidang: Draft Laporan KP, Form KP-A1/A2, Lembar Persetujuan Dosen, dan Surat Selesai Perusahaan.',
                    'Untuk Dokumen Final: Naskah revisi sidang dan lembar pengesahan bertanda tangan lengkap.',
                ],
                'steps' => [
                    'Tahap Sidang: Masuk ke menu Logbook bagian "Berkas Persyaratan Ujian" dan unggah link berkas lengkap.',
                    'Pantau verifikasi berkas oleh admin/koordinator hingga jadwal sidang diterbitkan di menu Jadwal Ujian.',
                    'Tahap Pasca Sidang: Selesaikan revisi sesuai catatan tim penguji sidang.',
                    'Scan lembar pengesahan yang sudah ditandatangani pembimbing dan penguji.',
                    'Masuk ke menu Dokumen Final dan unggah file PDF Laporan Final serta link repositori source code untuk penerbitan nilai resmi.',
                ],
                'action_url' => '/mahasiswa/dokumen-final',
                'action_label' => 'Buka Upload Berkas',
            ],
        ];
    }

    /**
     * Resolve KPI metrics and pending tasks for Super Admin & Admin.
     */
    protected function resolveAdminStats(?int $periodeId): array
    {
        $kpQuery = FormKP::query();
        if ($periodeId) {
            $kpQuery->where('periode_id', $periodeId);
        }

        $totalKp = (clone $kpQuery)->count();
        $menungguSurat = (clone $kpQuery)->where('status', 'MENUNGGU_SEKERTARIAT')->count();
        $berkasPending = BerkasUjian::whereNull('verified_by')->count();
        $totalProdi = Prodi::where('is_active', true)->count();

        $recentSubmissions = (clone $kpQuery)
            ->with(['mahasiswa', 'prodi'])
            ->latest('created_at')
            ->take(5)
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'student_name' => $k->mahasiswa?->name ?? '-',
                'student_nim' => $k->mahasiswa?->npp_nim ?? '-',
                'prodi' => $k->prodi?->nama ?? 'Kerja Praktik',
                'prodi_kode' => $k->prodi?->kode ?? '-',
                'status' => $k->status,
                'created_at' => $k->created_at?->diffForHumans() ?? '-',
            ]);

        return [
            'metrics' => [
                ['label' => 'Total Pengajuan KP', 'value' => $totalKp, 'subtext' => 'Periode Aktif', 'icon' => 'Briefcase', 'color' => 'blue'],
                ['label' => 'Menunggu No. Surat', 'value' => $menungguSurat, 'subtext' => 'Perlu Tindakan', 'icon' => 'FileSignature', 'color' => 'amber'],
                ['label' => 'Berkas Ujian Masuk', 'value' => $berkasPending, 'subtext' => 'Syarat Sidang', 'icon' => 'FileCheck', 'color' => 'emerald'],
                ['label' => 'Program Studi Aktif', 'value' => $totalProdi, 'subtext' => 'Fakultas', 'icon' => 'Building2', 'color' => 'purple'],
            ],
            'recent_submissions' => $recentSubmissions,
        ];
    }

    /**
     * Resolve KPI metrics and pending tasks for Koordinator.
     */
    protected function resolveKoordinatorStats(User $user, ?int $periodeId): array
    {
        $managedProdis = $user->prodis()
            ->wherePivot('is_active', true)
            ->get()
            ->unique('id')
            ->values();

        $managedKp = ProdiService::getManagedAssignmentsForType($user, 'KP');

        $kpQuery = FormKP::query();
        if ($periodeId) {
            $kpQuery->where('periode_id', $periodeId);
        }
        if (! empty($managedKp['pairs'])) {
            $kpQuery->where(function ($q) use ($managedKp) {
                foreach ($managedKp['pairs'] as $pair) {
                    $q->orWhere(function ($sub) use ($pair) {
                        $sub->where('prodi_id', $pair['prodi_id']);
                        if (! empty($pair['matakuliah_id'])) {
                            $sub->where('matakuliah_id', $pair['matakuliah_id']);
                        }
                    });
                }
            });
        } else {
            $kpQuery->whereNull('prodi_id')->where('koordinator_id', $user->id);
        }

        $totalPengajuan = (clone $kpQuery)->count();
        $menungguAcc = (clone $kpQuery)->where('status', 'MENUNGGU_KOORDINATOR')->count();
        $disetujui = (clone $kpQuery)->whereIn('status', ['MENUNGGU_DOSEN_PEMBIMBING', 'MENUNGGU_SEKERTARIAT', 'ONPROCESS', 'SURAT_DITERBITKAN'])->count();
        $ujianCount = JadwalUjian::where(function ($q) use ($user) {
            $q->where('koordinator_id', $user->id);
        })->count();

        $recentQueue = (clone $kpQuery)
            ->where('status', 'MENUNGGU_KOORDINATOR')
            ->with(['mahasiswa', 'prodi'])
            ->latest('created_at')
            ->take(5)
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'student_name' => $k->mahasiswa?->name ?? '-',
                'student_nim' => $k->mahasiswa?->npp_nim ?? '-',
                'prodi' => $k->prodi?->nama ?? 'Kerja Praktik',
                'prodi_kode' => $k->prodi?->kode ?? '-',
                'status' => $k->status,
                'created_at' => $k->created_at?->diffForHumans() ?? '-',
            ]);

        return [
            'managed_prodi_names' => $managedProdis->pluck('nama')->implode(', ') ?: 'Seluruh Prodi',
            'metrics' => [
                ['label' => 'Pengajuan di Prodi Anda', 'value' => $totalPengajuan, 'subtext' => 'Periode Aktif', 'icon' => 'Briefcase', 'color' => 'blue'],
                ['label' => 'Menunggu ACC Anda', 'value' => $menungguAcc, 'subtext' => $menungguAcc > 0 ? 'Perlu Di-review' : 'Semua Bersih', 'icon' => 'Clock', 'color' => 'amber'],
                ['label' => 'Usulan Disetujui', 'value' => $disetujui, 'subtext' => 'On Progress', 'icon' => 'CheckCircle2', 'color' => 'emerald'],
                ['label' => 'Jadwal Ujian', 'value' => $ujianCount, 'subtext' => 'Sidang Terjadwal', 'icon' => 'Calendar', 'color' => 'purple'],
            ],
            'recent_queue' => $recentQueue,
        ];
    }

    /**
     * Resolve KPI metrics for Dosen Pembimbing / Wali.
     */
    protected function resolveDosenStats(User $user, ?int $periodeId): array
    {
        $bimbinganCount = FormKP::where('pembimbing_id', $user->id)
            ->when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))
            ->count();

        $perwalianPending = FormKP::where('dosen_wali_id', $user->id)
            ->where('status', 'MENUNGGU_DOSEN_WALI')
            ->count();

        $logbookPending = Logbook::whereHas('mahasiswa.mahasiswa', fn ($q) => $q->where('pembimbing_id', $user->id))
            ->whereDoesntHave('reviews')
            ->count();

        $kelompokCount = Kelompok::whereHas('kelas', fn ($q) => $q->where('dosen_id', $user->id))->count();

        return [
            'metrics' => [
                ['label' => 'Mahasiswa Bimbingan', 'value' => $bimbinganCount, 'subtext' => 'Aktif KP', 'icon' => 'Users', 'color' => 'blue'],
                ['label' => 'Perwalian Menunggu ACC', 'value' => $perwalianPending, 'subtext' => $perwalianPending > 0 ? 'Perlu Validasi' : 'Nihil', 'icon' => 'UserCheck', 'color' => 'amber'],
                ['label' => 'Logbook Belum Review', 'value' => $logbookPending, 'subtext' => 'Bimbingan', 'icon' => 'BookOpen', 'color' => 'emerald'],
                ['label' => 'Kelompok Bimbingan', 'value' => $kelompokCount, 'subtext' => 'Kelas Dibina', 'icon' => 'School', 'color' => 'purple'],
            ],
        ];
    }
}
