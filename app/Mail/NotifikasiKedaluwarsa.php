<?php

namespace App\Mail;

use App\Models\Notifikasi;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotifikasiKedaluwarsa extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, Notifikasi>  $daftarNotifikasi
     */
    public function __construct(public Collection $daftarNotifikasi) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "HealTI: {$this->daftarNotifikasi->count()} batch obat perlu perhatian",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.notifikasi-kedaluwarsa',
        );
    }
}
