<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class SuratDiterbitkanNotification extends Notification
{
    public function __construct(
        public readonly string $jenis,
        public readonly string $nomorSurat,
        public readonly string $namaPerusahaan,
        public readonly int $formId,
        public readonly string $url,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification for database storage.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $isMbkm = strtoupper($this->jenis) === 'MBKM';
        $jenisLabel = $isMbkm ? 'MBKM' : 'KP';

        return [
            'category' => $isMbkm ? 'surat_mbkm' : 'surat_kp',
            'title' => $isMbkm ? 'Surat Pengantar MBKM Siap Dicetak' : 'Surat Pengantar KP Siap Dicetak',
            'message' => "Surat pengantar {$jenisLabel} No. {$this->nomorSurat} untuk {$this->namaPerusahaan} sudah diterbitkan. Silakan cetak surat untuk proses paraf koordinator & TTD dekan, lalu laporkan balasan perusahaan.",
            'nomor_surat' => $this->nomorSurat,
            'perusahaan' => $this->namaPerusahaan,
            'form_id' => $this->formId,
            'url' => $this->url,
        ];
    }
}

