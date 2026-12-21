<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class JadwalNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $recipientName;
    public string $recipientRole;
    public string $tipeJadwal;
    public bool $isUpdate;
    public array $details;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $recipientName,
        string $recipientRole,
        string $tipeJadwal,
        bool $isUpdate,
        array $details
    ) {
        $this->recipientName = $recipientName;
        $this->recipientRole = $recipientRole;
        $this->tipeJadwal = $tipeJadwal;
        $this->isUpdate = $isUpdate;
        $this->details = $details;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $status = $this->isUpdate ? 'Perubahan' : 'Pemberitahuan';
        $subject = "[Mentora] {$status} Jadwal {$this->tipeJadwal} - " . ($this->details['matakuliah'] ?? 'KPTA');

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.jadwal_notification',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
