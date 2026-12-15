<?php

namespace App\Mail;

use App\Models\Reservasi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservationCreatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Reservasi $reservasi) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Reservasi diterima — MILL PADEL');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.reservation-created');
    }
}
