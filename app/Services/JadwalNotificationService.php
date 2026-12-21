<?php

namespace App\Services;

use App\Jobs\SendJadwalNotificationJob;
use App\Mail\JadwalNotificationMail;
use App\Models\JadwalUjiKelayakan;
use App\Models\JadwalUjian;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class JadwalNotificationService
{
    /**
     * Dispatch non-blocking background queue job after HTTP response.
     */
    public function dispatchUjiKelayakanNotification(int $jadwalId, bool $isUpdate = false): void
    {
        SendJadwalNotificationJob::dispatch('uji_kelayakan', $jadwalId, $isUpdate)->afterResponse();
    }

    /**
     * Dispatch non-blocking background queue job after HTTP response.
     */
    public function dispatchUjianTANotification(int $jadwalId, bool $isUpdate = false): void
    {
        SendJadwalNotificationJob::dispatch('ujian_ta', $jadwalId, $isUpdate)->afterResponse();
    }

    /**
     * Send email notifications for Uji Kelayakan schedule.
     */
    public function sendUjiKelayakanNotification(JadwalUjiKelayakan $jadwal, bool $isUpdate = false): void
    {
        try {
            $jadwal->loadMissing([
                'kelompok.kelas.matakuliah',
                'kelompok.judul',
                'ketuaPenguji',
                'timPenguji.dosen',
                'pesertaUji.mahasiswa',
                'kelompok.anggotaKelompok.mahasiswa',
            ]);

            $kelompok = $jadwal->kelompok;
            $matakuliah = $kelompok?->kelas?->matakuliah;

            $tanggalFormatted = $jadwal->tanggal_uji
                ? Carbon::parse($jadwal->tanggal_uji)->locale('id')->isoFormat('D MMMM YYYY')
                : '-';

            // Tim Penguji list
            $pengujiList = [];
            foreach ($jadwal->timPenguji as $tp) {
                if ($tp->dosen) {
                    $pengujiList[] = [
                        'name' => $tp->dosen->name,
                        'peran' => $tp->peran ?? 'Penguji',
                    ];
                }
            }

            // Peserta list
            $pesertaList = [];
            $pesertaUsers = collect();

            if ($jadwal->pesertaUji->isNotEmpty()) {
                foreach ($jadwal->pesertaUji as $pu) {
                    if ($pu->mahasiswa) {
                        $pesertaList[] = [
                            'name' => $pu->mahasiswa->name,
                            'nim' => $pu->mahasiswa->npp_nim ?? '-',
                        ];
                        $pesertaUsers->push($pu->mahasiswa);
                    }
                }
            } else if ($kelompok && $kelompok->anggotaKelompok->isNotEmpty()) {
                foreach ($kelompok->anggotaKelompok as $ak) {
                    if ($ak->mahasiswa) {
                        $pesertaList[] = [
                            'name' => $ak->mahasiswa->name,
                            'nim' => $ak->mahasiswa->npp_nim ?? '-',
                        ];
                        $pesertaUsers->push($ak->mahasiswa);
                    }
                }
            }

            $details = [
                'matakuliah' => $matakuliah?->nama ?? '-',
                'kelompok' => $kelompok?->nama_kelompok ?? '-',
                'judul' => $kelompok?->judul?->judul_proyek ?? '-',
                'tanggal' => $jadwal->tanggal_uji,
                'tanggal_formatted' => $tanggalFormatted,
                'jam_mulai' => $jadwal->jam_mulai,
                'jam_selesai' => $jadwal->jam_selesai,
                'ruang' => $jadwal->ruang,
                'penguji_list' => $pengujiList,
                'peserta_list' => $pesertaList,
            ];

            $sentEmails = [];

            // 1. Send to Dosen Penguji
            foreach ($jadwal->timPenguji as $tp) {
                $dosen = $tp->dosen;
                if ($dosen && !empty($dosen->email) && !in_array($dosen->email, $sentEmails)) {
                    $roleLabel = ($tp->peran === 'ketua')
                        ? 'Ketua Penguji Uji Kelayakan'
                        : 'Dosen Penguji Uji Kelayakan';

                    $this->sendMailSafely(
                        $dosen->email,
                        $dosen->name,
                        $roleLabel,
                        'Uji Kelayakan',
                        $isUpdate,
                        $details
                    );
                    $sentEmails[] = $dosen->email;
                }
            }

            // Fallback for ketua penguji if not in timPenguji list
            if ($jadwal->ketuaPenguji && !empty($jadwal->ketuaPenguji->email) && !in_array($jadwal->ketuaPenguji->email, $sentEmails)) {
                $this->sendMailSafely(
                    $jadwal->ketuaPenguji->email,
                    $jadwal->ketuaPenguji->name,
                    'Ketua Penguji Uji Kelayakan',
                    'Uji Kelayakan',
                    $isUpdate,
                    $details
                );
                $sentEmails[] = $jadwal->ketuaPenguji->email;
            }

            // 2. Send to Mahasiswa Peserta
            foreach ($pesertaUsers as $mhs) {
                if (!empty($mhs->email) && !in_array($mhs->email, $sentEmails)) {
                    $this->sendMailSafely(
                        $mhs->email,
                        $mhs->name,
                        'Peserta Uji Kelayakan',
                        'Uji Kelayakan',
                        $isUpdate,
                        $details
                    );
                    $sentEmails[] = $mhs->email;
                }
            }
        } catch (\Throwable $e) {
            Log::error('Error processing Uji Kelayakan email notifications: ' . $e->getMessage(), [
                'jadwal_id' => $jadwal->id ?? null,
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Send email notifications for Ujian TA schedule.
     */
    public function sendUjianTANotification(JadwalUjian $jadwal, bool $isUpdate = false): void
    {
        try {
            $jadwal->loadMissing([
                'kelompok.kelas.matakuliah',
                'kelompok.judul',
                'ketuaPenguji',
                'pengujiUjian.dosen',
                'pesertaUjian.mahasiswa',
                'kelompok.anggotaKelompok.mahasiswa',
            ]);

            $kelompok = $jadwal->kelompok;
            $matakuliah = $kelompok?->kelas?->matakuliah;

            $tanggalFormatted = $jadwal->tanggal_ujian
                ? Carbon::parse($jadwal->tanggal_ujian)->locale('id')->isoFormat('D MMMM YYYY')
                : '-';

            // Tim Penguji list
            $pengujiList = [];
            foreach ($jadwal->pengujiUjian as $pu) {
                if ($pu->dosen) {
                    $pengujiList[] = [
                        'name' => $pu->dosen->name,
                        'peran' => $pu->peran ?? 'Penguji',
                    ];
                }
            }

            // Peserta list
            $pesertaList = [];
            $pesertaUsers = collect();

            if ($jadwal->pesertaUjian->isNotEmpty()) {
                foreach ($jadwal->pesertaUjian as $pu) {
                    if ($pu->mahasiswa) {
                        $pesertaList[] = [
                            'name' => $pu->mahasiswa->name,
                            'nim' => $pu->mahasiswa->npp_nim ?? '-',
                        ];
                        $pesertaUsers->push($pu->mahasiswa);
                    }
                }
            } else if ($kelompok && $kelompok->anggotaKelompok->isNotEmpty()) {
                foreach ($kelompok->anggotaKelompok as $ak) {
                    if ($ak->mahasiswa) {
                        $pesertaList[] = [
                            'name' => $ak->mahasiswa->name,
                            'nim' => $ak->mahasiswa->npp_nim ?? '-',
                        ];
                        $pesertaUsers->push($ak->mahasiswa);
                    }
                }
            }

            $details = [
                'matakuliah' => $matakuliah?->nama ?? '-',
                'kelompok' => $kelompok?->nama_kelompok ?? '-',
                'judul' => $kelompok?->judul?->judul_proyek ?? '-',
                'tanggal' => $jadwal->tanggal_ujian,
                'tanggal_formatted' => $tanggalFormatted,
                'jam_mulai' => $jadwal->jam_mulai,
                'jam_selesai' => $jadwal->jam_selesai,
                'ruang' => $jadwal->ruang,
                'penguji_list' => $pengujiList,
                'peserta_list' => $pesertaList,
            ];

            $sentEmails = [];

            // 1. Send to Dosen Penguji
            foreach ($jadwal->pengujiUjian as $pu) {
                $dosen = $pu->dosen;
                if ($dosen && !empty($dosen->email) && !in_array($dosen->email, $sentEmails)) {
                    $roleLabel = 'Dosen Ujian TA (' . ucfirst($pu->peran ?? 'Penguji') . ')';

                    $this->sendMailSafely(
                        $dosen->email,
                        $dosen->name,
                        $roleLabel,
                        'Ujian ',
                        $isUpdate,
                        $details
                    );
                    $sentEmails[] = $dosen->email;
                }
            }

            // Fallback for ketua penguji if not in pengujiUjian list
            if ($jadwal->ketuaPenguji && !empty($jadwal->ketuaPenguji->email) && !in_array($jadwal->ketuaPenguji->email, $sentEmails)) {
                $this->sendMailSafely(
                    $jadwal->ketuaPenguji->email,
                    $jadwal->ketuaPenguji->name,
                    'Ketua Penguji Ujian ',
                    'Ujian ',
                    $isUpdate,
                    $details
                );
                $sentEmails[] = $jadwal->ketuaPenguji->email;
            }

            // 2. Send to Mahasiswa Peserta
            foreach ($pesertaUsers as $mhs) {
                if (!empty($mhs->email) && !in_array($mhs->email, $sentEmails)) {
                    $this->sendMailSafely(
                        $mhs->email,
                        $mhs->name,
                        'Peserta Ujian',
                        'Ujian',
                        $isUpdate,
                        $details
                    );
                    $sentEmails[] = $mhs->email;
                }
            }
        } catch (\Throwable $e) {
            Log::error('Error processing Ujian TA email notifications: ' . $e->getMessage(), [
                'jadwal_id' => $jadwal->id ?? null,
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Send email safely with exception handling and slight delay to lower spam detection risk.
     */
    private function sendMailSafely(
        string $email,
        string $recipientName,
        string $recipientRole,
        string $tipeJadwal,
        bool $isUpdate,
        array $details
    ): void {
        try {
            Mail::to($email)->send(
                new JadwalNotificationMail(
                    $recipientName,
                    $recipientRole,
                    $tipeJadwal,
                    $isUpdate,
                    $details
                )
            );

            // Small 0.2s pause between email dispatches to prevent rate-limit / spam flags from SMTP server
            usleep(200000);
        } catch (\Throwable $e) {
            Log::warning("Failed sending {$tipeJadwal} email to {$email}: " . $e->getMessage());
        }
    }
}
