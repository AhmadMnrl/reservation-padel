<?php

namespace App\Mail;

use App\Models\Reservasi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservationStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Reservasi $reservasi,
        public string $status,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->status === 'disetujui'
            ? 'Reservasi disetujui — MILL PADEL'
            : 'Reservasi kedaluwarsa — MILL PADEL';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.reservation-status');
    }
}
